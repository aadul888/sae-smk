<?php

namespace App\Services;

use App\Support\LaboranScope;
use App\Support\RombelScope;
use App\Support\Table;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Agregasi metrik dashboard Wakasek & Kaprog (Tahap 1) — semua data turunan,
 * tanpa tabel baru. Dipakai `DutyDashboardController` sebagai data spesifik
 * tiap tugas tambahan.
 *
 * Kontrak hasil: array{stats: array<int, array>, table: array{title,columns,rows}|null}
 *  - stats: kartu statistik (label, value, icon, tone, sub).
 *  - table: datatable opsional (judul, kolom, baris terformat).
 */
class WakasekMetricsService
{
    /** Standar beban mengajar guru per minggu (jam). ponytail: konstanta tetap; jadikan setting bila jam standar berbeda per sekolah. */
    private const STANDAR_JJM = 24;

    /** Ambang poin siswa dianggap berisiko. */
    private const AMBANG_POIN = 50;

    public static function kurikulum(): array
    {
        $totalJjm = 0;
        $tanpaGuru = 0;
        $perGuru = [];

        if (Table::exists('pembelajaran')) {
            $rows = DB::table('pembelajaran')
                ->select('ptk_id', 'jam_mengajar_per_minggu')
                ->get();
            foreach ($rows as $r) {
                $jjm = (int) ($r->jam_mengajar_per_minggu ?: 0);
                $totalJjm += $jjm;
                if (! $r->ptk_id) {
                    $tanpaGuru++;
                } else {
                    $perGuru[$r->ptk_id] = ($perGuru[$r->ptk_id] ?? 0) + $jjm;
                }
            }
        }

        $over = 0;
        $under = 0;
        foreach ($perGuru as $jjm) {
            if ($jjm > self::STANDAR_JJM) {
                $over++;
            } elseif ($jjm < self::STANDAR_JJM) {
                $under++;
            }
        }

        $jadwalBelumLengkap = Table::exists('jadwal_kbm')
            ? DB::table('pembelajaran as p')
                ->leftJoin('jadwal_kbm as j', function ($j) {
                    $j->on('j.pembelajaran_id', '=', 'p.pembelajaran_id')
                        ->orOn('j.rombongan_belajar_id', '=', 'p.rombongan_belajar_id');
                })
                ->whereNull('j.id')
                ->distinct()
                ->count('p.pembelajaran_id')
            : 0;

        $normal = count($perGuru) - $over - $under;

        // Cermin chart admin: tren kehadiran Peserta Didik vs Guru 7 hari (skala sekolah).
        $charts = self::presensiTrendSchool();

        // Lingkaran: distribusi guru menurut kecukupan beban jam.
        if (count($perGuru) > 0) {
            $charts[] = [
                'id' => 'chartKurikulumKelompokJam',
                'type' => 'doughnut',
                'title' => 'Distribusi Beban Jam Guru',
                'labels' => ['Kelebihan (>'.self::STANDAR_JJM.' jam)', 'Normal', 'Kurang (<'.self::STANDAR_JJM.' jam)'],
                'datasets' => [[
                    'label' => 'Guru',
                    'data' => [$over, $normal, $under],
                    'colors' => ['#f59e0b', '#10b981', '#ef4444'],
                ]],
            ];
        }

        // Rekap GTK (status kepegawaian, kelompok, jenis kelamin) & rekap Peserta Didik.
        $charts = array_merge($charts, self::kurikulumRekapCharts());

        return [
            'stats' => [
                ['label' => 'Total JJM Teralokasi', 'value' => $totalJjm, 'icon' => 'fa-hourglass-half', 'tone' => 'primary'],
                ['label' => 'Mapel Tanpa Guru', 'value' => $tanpaGuru, 'icon' => 'fa-user-slash', 'tone' => 'danger'],
                ['label' => 'Guru Kelebihan Jam', 'value' => $over, 'icon' => 'fa-arrow-trend-up', 'tone' => 'warning'],
                ['label' => 'Jadwal Belum Lengkap', 'value' => $jadwalBelumLengkap, 'icon' => 'fa-calendar-xmark', 'tone' => 'info'],
            ],
            'table' => null,
            'charts' => $charts,
        ];
    }

    /**
     * Tren kehadiran Peserta Didik vs Guru 7 hari terakhir, skala sekolah.
     * Cermin chart "Tren Kehadiran Presensi Harian" dashboard admin.
     *
     * @return array<int, array>
     */
    private static function presensiTrendSchool(string $id = 'chartKurikulumPresensiTrend'): array
    {
        if (! Table::exists('presensi_harian') && ! Table::exists('presensi_mengajar')) {
            return [];
        }

        $totalPd = Table::exists('peserta_didik') ? DB::table('peserta_didik')->count() : 0;
        $totalGuru = Table::exists('gtk') ? DB::table('gtk')->where(function ($q) {
            $q->where('jenis_ptk_id_str', 'LIKE', '%Guru%')
                ->orWhere('jenis_ptk_id_str', 'LIKE', '%Kepala Sekolah%')
                ->orWhereNull('jenis_ptk_id_str');
        })->count() : 0;

        $datesPd = Table::exists('presensi_harian')
            ? DB::table('presensi_harian')->select('tanggal')->distinct()->orderByDesc('tanggal')->limit(7)->pluck('tanggal')
            : collect();
        $datesPm = Table::exists('presensi_mengajar')
            ? DB::table('presensi_mengajar')->select('tanggal')->distinct()->orderByDesc('tanggal')->limit(7)->pluck('tanggal')
            : collect();
        $dates = $datesPd->merge($datesPm)->unique()->sort()->take(-7)->values();

        if ($dates->isEmpty()) {
            return [];
        }

        $labels = [];
        $valuesSiswa = [];
        $valuesGuru = [];

        foreach ($dates as $tgl) {
            $labels[] = Carbon::parse($tgl)->translatedFormat('d M');

            $recordsPd = Table::exists('presensi_harian')
                ? DB::table('presensi_harian')->whereDate('tanggal', $tgl)->get(['status'])
                : collect();
            $hadirPd = $recordsPd->whereIn('status', ['H', 'T'])->count();
            $valuesSiswa[] = $totalPd > 0 ? min(100.0, round(($hadirPd / $totalPd) * 100, 1)) : 0.0;

            $recordsGuru = Table::exists('presensi_mengajar')
                ? DB::table('presensi_mengajar')->whereDate('tanggal', $tgl)->get(['ptk_id', 'status'])
                : collect();
            $guruHadir = $recordsGuru->filter(fn ($it) => in_array(strtoupper($it->status ?? ''), ['H', 'T', 'HADIR'], true))
                ->pluck('ptk_id')->filter()->unique()->count();
            $hariNama = Carbon::parse($tgl)->translatedFormat('l');
            $scheduled = Table::exists('jadwal_kbm')
                ? DB::table('jadwal_kbm')
                    ->where('hari', $hariNama)->where('is_active', true)
                    ->whereNotNull('ptk_id')
                    ->whereNotIn('mata_pelajaran_id', ['UPACARA', 'PEMBIASAAN', 'ISTIRAHAT'])
                    ->distinct()->count('ptk_id')
                : 0;
            $targetGuru = $scheduled > 0 ? $scheduled : $totalGuru;
            $valuesGuru[] = $targetGuru > 0 ? min(100.0, round(($guruHadir / $targetGuru) * 100, 1)) : 0.0;
        }

        return [[
            'id' => $id,
            'type' => 'line',
            'title' => 'Tren Kehadiran Presensi Harian (7 Hari)',
            'subtitle' => 'Tingkat kehadiran Peserta Didik vs Guru',
            'unit' => '%',
            'col_span' => 3,
            'labels' => $labels,
            'datasets' => [
                ['label' => 'Peserta Didik', 'data' => $valuesSiswa, 'color' => '#6366f1'],
                ['label' => 'Guru', 'data' => $valuesGuru, 'color' => '#10b981'],
            ],
        ]];
    }

    /**
     * Rekap GTK (status kepegawaian, kelompok Guru/Tendik, jenis kelamin) + rekap PD.
     *
     * @return array<int, array>
     */
    private static function kurikulumRekapCharts(): array
    {
        return \App\Support\WakasekRekapCharts::all();
    }

    public static function kesiswaan(): array
    {
        $tahun = (int) date('Y');
        $awalTahun = $tahun.'-01-01';

        $totalPelanggaran = Table::exists('kedisiplinan_pelanggaran')
            ? DB::table('kedisiplinan_pelanggaran')->where('tanggal_kejadian', '>=', $awalTahun)->count()
            : 0;

        $pembinaanSelesai = Table::exists('kedisiplinan_pembinaan')
            ? DB::table('kedisiplinan_pembinaan')->where('status', 'selesai')->count()
            : 0;

        $totalPrestasi = Table::exists('kesiswaan_prestasi')
            ? DB::table('kesiswaan_prestasi')->where('tanggal_prestasi', '>=', $awalTahun)->count()
            : 0;

        // Siswa berisiko: akumulasi poin pelanggaran melewati ambang.
        $berisiko = collect();
        $siswaBerisiko = 0;
        if (Table::exists('kedisiplinan_pelanggaran')) {
            $berisiko = DB::table('kedisiplinan_pelanggaran as p')
                ->select('p.peserta_didik_id', DB::raw('SUM(p.poin) as total_poin'), DB::raw('MAX(p.tanggal_kejadian) as terakhir'))
                ->groupBy('p.peserta_didik_id')
                ->havingRaw('SUM(p.poin) >= ?', [self::AMBANG_POIN])
                ->orderByDesc('total_poin')
                ->limit(50)
                ->get();
            $siswaBerisiko = $berisiko->count();
        }

        $namaMap = collect();
        if ($berisiko->isNotEmpty() && Table::exists('peserta_didik')) {
            $namaMap = DB::table('peserta_didik')
                ->whereIn('peserta_didik_id', $berisiko->pluck('peserta_didik_id')->all())
                ->pluck('nama', 'peserta_didik_id');
        }

        $pembinaanMap = collect();
        if ($berisiko->isNotEmpty() && Table::exists('kedisiplinan_pembinaan')) {
            $pembinaanMap = DB::table('kedisiplinan_pembinaan')
                ->whereIn('peserta_didik_id', $berisiko->pluck('peserta_didik_id')->all())
                ->orderByDesc('tanggal_pembinaan')
                ->get()
                ->keyBy('peserta_didik_id');
        }

        $tableRows = $berisiko->map(fn ($r) => [
            'nama' => $namaMap[$r->peserta_didik_id] ?? $r->peserta_didik_id,
            'poin' => (int) $r->total_poin,
            'status' => $pembinaanMap[$r->peserta_didik_id]->status ?? 'belum',
        ]);

        // Semua rombel reguler (skala sekolah) untuk rekap & presensi harian peserta didik.
        $rombelIds = RombelScope::query()->pluck('rombongan_belajar_id');

        return [
            'stats' => [
                ['label' => 'Pelanggaran Tahun Ini', 'value' => $totalPelanggaran, 'icon' => 'fa-triangle-exclamation', 'tone' => 'danger'],
                ['label' => 'Siswa Berisiko (>'.self::AMBANG_POIN.' Poin)', 'value' => $siswaBerisiko, 'icon' => 'fa-user-shield', 'tone' => 'warning'],
                ['label' => 'Pembinaan Selesai', 'value' => $pembinaanSelesai, 'icon' => 'fa-hand-holding-heart', 'tone' => 'success'],
                ['label' => 'Prestasi Tahun Ini', 'value' => $totalPrestasi, 'icon' => 'fa-trophy', 'tone' => 'primary'],
            ],
            'table' => [
                'title' => 'Siswa Berisiko & Status Pembinaan',
                'columns' => [
                    ['label' => 'Peserta Didik', 'key' => 'nama'],
                    ['label' => 'Total Poin', 'key' => 'poin', 'align' => 'center'],
                    ['label' => 'Pembinaan', 'key' => 'status', 'align' => 'center'],
                ],
                'rows' => $tableRows,
            ],
            'charts' => array_merge(
                \App\Support\WakasekRekapCharts::pesertaDidik(),
                self::presensiHarianChart($rombelIds),
                self::presensiTrendSchool('chartKesiswaanPresensiTrend'),
            ),
        ];
    }

    public static function sarpras(): array
    {
        $totalNilai = 0;
        $rusak = 0;
        $peminjamanAktif = 0;

        if (Table::exists('sarpras_aset')) {
            $totalNilai = (float) DB::table('sarpras_aset')->sum('harga_perolehan');
            $rusak = DB::table('sarpras_aset')->whereIn('kondisi', ['rusak_ringan', 'rusak_berat'])->count();
        }

        if (Table::exists('sarpras_peminjaman')) {
            $peminjamanAktif = DB::table('sarpras_peminjaman')->where('status', 'dipinjam')->count();
        }

        $ruangPerbaikan = Table::exists('sarpras_ruang')
            ? DB::table('sarpras_ruang')->where('kondisi', '<>', 'baik')->count()
            : 0;

        $asetRusak = Table::exists('sarpras_aset')
            ? DB::table('sarpras_aset')
                ->where('kondisi', 'rusak_berat')
                ->orderByDesc('harga_perolehan')
                ->limit(50)
                ->get(['nama_barang', 'kategori', 'harga_perolehan', 'status_ketersediaan'])
            : collect();

        $tableRows = $asetRusak->map(fn ($r) => [
            'nama' => $r->nama_barang,
            'kategori' => $r->kategori,
            'nilai' => 'Rp '.number_format((float) $r->harga_perolehan, 0, ',', '.'),
            'tindak_lanjut' => $r->status_ketersediaan,
        ]);

        return [
            'stats' => [
                ['label' => 'Total Nilai Aset', 'value' => 'Rp '.number_format($totalNilai, 0, ',', '.'), 'icon' => 'fa-sack-dollar', 'tone' => 'primary'],
                ['label' => 'Aset Kondisi Rusak', 'value' => $rusak, 'icon' => 'fa-screwdriver-wrench', 'tone' => 'danger'],
                ['label' => 'Ruang Perlu Perbaikan', 'value' => $ruangPerbaikan, 'icon' => 'fa-building-circle-exclamation', 'tone' => 'warning'],
                ['label' => 'Peminjaman Aktif', 'value' => $peminjamanAktif, 'icon' => 'fa-handshake-angle', 'tone' => 'info'],
            ],
            'table' => [
                'title' => 'Aset Rusak Berat & Tindak Lanjut',
                'columns' => [
                    ['label' => 'Barang', 'key' => 'nama'],
                    ['label' => 'Kategori', 'key' => 'kategori'],
                    ['label' => 'Nilai', 'key' => 'nilai', 'align' => 'right'],
                    ['label' => 'Status', 'key' => 'tindak_lanjut', 'align' => 'center'],
                ],
                'rows' => $tableRows,
            ],
        ];
    }

    public static function hubin(): array
    {
        // Modul DUDI/PKL/MoU penuh = Tahap 2. Tahap 1 hanya agregasi jejak yang ada.
        $mitra = collect();
        $pklAktif = 0;

        if (Table::exists('buku_induk_pkl')) {
            $mitra = DB::table('buku_induk_pkl')
                ->whereNotNull('nama_dudi')
                ->where('nama_dudi', '<>', '')
                ->distinct()
                ->pluck('nama_dudi');
            $pklAktif = DB::table('buku_induk_pkl')
                ->whereNotNull('nama_dudi')
                ->where('nama_dudi', '<>', '')
                ->count();
        }

        $mouJatuhTempo = Table::exists('mou') ? DB::table('mou')->where('status', 'akan_berakhir')->count() : 0;
        $lulusanTerserap = Table::exists('tracer_alumni')
            ? DB::table('tracer_alumni')->whereIn('status', ['kerja', 'wirausaha'])->count()
            : 0;

        $rows = Table::exists('buku_induk_pkl')
            ? DB::table('buku_induk_pkl')
                ->whereNotNull('nama_dudi')
                ->where('nama_dudi', '<>', '')
                ->orderBy('nama_dudi')
                ->limit(50)
                ->get(['nama_dudi', 'nama_dudi as dudi'])
                ->map(fn ($r) => ['dudi' => $r->nama_dudi, 'keterangan' => 'Jejak PKL siswa'])
            : collect();

        return [
            'stats' => [
                ['label' => 'Mitra DUDI Terdata', 'value' => $mitra->count(), 'icon' => 'fa-industry', 'tone' => 'primary'],
                ['label' => 'Siswa PKL', 'value' => $pklAktif, 'icon' => 'fa-user-tie', 'tone' => 'success'],
                ['label' => 'MoU Akan Berakhir', 'value' => $mouJatuhTempo, 'icon' => 'fa-file-signature', 'tone' => 'warning'],
                ['label' => 'Lulusan Terserap', 'value' => $lulusanTerserap, 'icon' => 'fa-briefcase', 'tone' => 'info'],
            ],
            'table' => [
                'title' => 'Mitra DUDI dari Jejak PKL (Modul penuh menyusul)',
                'columns' => [
                    ['label' => 'DUDI', 'key' => 'dudi'],
                    ['label' => 'Keterangan', 'key' => 'keterangan'],
                ],
                'rows' => $rows,
            ],
        ];
    }

    public static function kaprog(): array
    {
        $ctx = LaboranScope::resolve();
        $ids = $ctx['jurusan_ids'];

        // Hanya rombel reguler (jenis_rombel='1'); mapel pilihan & ekskul bukan kelas.
        $rombelQuery = DB::table('rombongan_belajar')->where('jenis_rombel', '1');
        self::applyJurusan($rombelQuery, 'jurusan_id', $ids, $ctx['unrestricted']);

        $rombelIds = (clone $rombelQuery)->pluck('rombongan_belajar_id');
        $totalRombel = $rombelIds->count();

        $totalSiswa = ($rombelIds->isNotEmpty() && Table::exists('anggota_rombel'))
            ? DB::table('anggota_rombel')->whereIn('rombongan_belajar_id', $rombelIds->all())->distinct()->count('peserta_didik_id')
            : 0;

        $pembelajaranQuery = Table::exists('pembelajaran')
            ? DB::table('pembelajaran')->whereIn('rombongan_belajar_id', $rombelIds->all() ?: ['__none__'])
            : null;
        $totalJjm = $pembelajaranQuery ? (int) $pembelajaranQuery->get()->sum(fn ($r) => (int) ($r->jam_mengajar_per_minggu ?: 0)) : 0;

        $labQuery = Table::exists('sarpras_aset') ? DB::table('sarpras_aset') : null;
        if ($labQuery) {
            self::applyJurusan($labQuery, 'jurusan_id', $ids, $ctx['unrestricted']);
        }
        $kondisiLab = $labQuery ? (clone $labQuery)->whereIn('kondisi', ['rusak_ringan', 'rusak_berat'])->count() : 0;

        $rows = collect();
        if ($pembelajaranQuery) {
            $rombelMap = (clone $rombelQuery)->pluck('nama', 'rombongan_belajar_id');
            $rows = (clone $pembelajaranQuery)
                ->where(function ($q) {
                    $q->whereNull('ptk_id')->orWhere('ptk_id', '');
                })
                ->limit(50)
                ->get(['nama_mata_pelajaran', 'mata_pelajaran_id_str', 'rombongan_belajar_id'])
                ->map(fn ($r) => [
                    'mapel' => $r->nama_mata_pelajaran ?: $r->mata_pelajaran_id_str,
                    'rombel' => $rombelMap[$r->rombongan_belajar_id] ?? $r->rombongan_belajar_id,
                ]);
        }

        return [
            'stats' => [
                ['label' => 'Rombel Jurusan', 'value' => $totalRombel, 'icon' => 'fa-layer-group', 'tone' => 'primary'],
                ['label' => 'Total Siswa', 'value' => $totalSiswa, 'icon' => 'fa-users', 'tone' => 'success'],
                ['label' => 'JJM Mapel Jurusan', 'value' => $totalJjm, 'icon' => 'fa-hourglass-half', 'tone' => 'info'],
                ['label' => 'Aset Lab Rusak', 'value' => $kondisiLab, 'icon' => 'fa-flask-vial', 'tone' => 'warning'],
            ],
            'table' => [
                'title' => 'Mapel Konsentrasi Tanpa Guru',
                'columns' => [
                    ['label' => 'Mata Pelajaran', 'key' => 'mapel'],
                    ['label' => 'Rombel', 'key' => 'rombel'],
                ],
                'rows' => $rows,
            ],
            'charts' => array_merge(
                self::kaprogCharts($rombelQuery, $rombelIds),
                self::kaprogPresensiTrend($rombelIds, $totalSiswa),
                self::kaprogAsetChart($labQuery),
                self::presensiHarianChart($rombelIds),
            ),
            'scope_badge' => LaboranScope::badge($ctx),
        ];
    }

    /**
     * Tren kehadiran 7 hari terakhir untuk jurusan: Peserta Didik vs Guru.
     * Cermin chart "Tren Kehadiran Presensi Harian" dashboard admin (2 garis),
     * dibatasi rombel jurusan. Ditampilkan memanjang (full width).
     *
     * @param  \Illuminate\Support\Collection<int,string>  $rombelIds
     * @return array<int, array>
     */
    private static function kaprogPresensiTrend($rombelIds, int $totalSiswa): array
    {
        if ($rombelIds->isEmpty() || ! Table::exists('presensi_harian')) {
            return [];
        }

        $rombelIdArr = $rombelIds->all();

        $datesPd = DB::table('presensi_harian')
            ->whereIn('rombongan_belajar_id', $rombelIdArr)
            ->select('tanggal')->distinct()->orderByDesc('tanggal')->limit(7)->pluck('tanggal');
        $datesPm = Table::exists('presensi_mengajar')
            ? DB::table('presensi_mengajar')
                ->whereIn('rombongan_belajar_id', $rombelIdArr)
                ->select('tanggal')->distinct()->orderByDesc('tanggal')->limit(7)->pluck('tanggal')
            : collect();
        $dates = $datesPd->merge($datesPm)->unique()->sort()->take(-7)->values();

        if ($dates->isEmpty()) {
            return [];
        }

        // Total guru pengampu jurusan (fallback target saat jadwal hari itu kosong).
        $totalGuruJurusan = Table::exists('pembelajaran')
            ? DB::table('pembelajaran')->whereIn('rombongan_belajar_id', $rombelIdArr)
                ->whereNotNull('ptk_id')->where('ptk_id', '<>', '')
                ->distinct()->count('ptk_id')
            : 0;

        $labels = [];
        $valuesSiswa = [];
        $valuesGuru = [];

        foreach ($dates as $tgl) {
            $labels[] = Carbon::parse($tgl)->translatedFormat('d M');

            // Peserta didik: hadir (H/T) ÷ total siswa jurusan.
            $hadirPd = $totalSiswa > 0
                ? DB::table('presensi_harian')->where('tanggal', $tgl)
                    ->whereIn('rombongan_belajar_id', $rombelIdArr)
                    ->whereIn('status', ['H', 'T'])->count()
                : 0;
            $valuesSiswa[] = $totalSiswa > 0 ? min(100.0, round(($hadirPd / $totalSiswa) * 100, 1)) : 0.0;

            // Guru: guru hadir unik ÷ guru terjadwal (hari itu) di jurusan.
            $recordsGuru = Table::exists('presensi_mengajar')
                ? DB::table('presensi_mengajar')->whereDate('tanggal', $tgl)
                    ->whereIn('rombongan_belajar_id', $rombelIdArr)->get(['ptk_id', 'status'])
                : collect();
            if ($recordsGuru->isNotEmpty()) {
                $guruHadir = $recordsGuru->filter(fn ($it) => in_array(strtoupper($it->status ?? ''), ['H', 'T', 'HADIR'], true))
                    ->pluck('ptk_id')->filter()->unique()->count();
                $hariNama = Carbon::parse($tgl)->translatedFormat('l');
                $scheduled = Table::exists('jadwal_kbm')
                    ? DB::table('jadwal_kbm')
                        ->whereIn('rombongan_belajar_id', $rombelIdArr)
                        ->where('hari', $hariNama)->where('is_active', true)
                        ->whereNotNull('ptk_id')
                        ->whereNotIn('mata_pelajaran_id', ['UPACARA', 'PEMBIASAAN', 'ISTIRAHAT'])
                        ->distinct()->count('ptk_id')
                    : 0;
                $targetGuru = $scheduled > 0 ? $scheduled : $totalGuruJurusan;
                $valuesGuru[] = $targetGuru > 0 ? min(100.0, round(($guruHadir / $targetGuru) * 100, 1)) : 0.0;
            } else {
                $valuesGuru[] = 0.0;
            }
        }

        return [[
            'id' => 'chartKaprogPresensiTrend',
            'type' => 'line',
            'title' => 'Tren Kehadiran Presensi Harian Jurusan (7 Hari)',
            'subtitle' => 'Tingkat kehadiran Peserta Didik vs Guru jurusan',
            'unit' => '%',
            'col_span' => 3,
            'labels' => $labels,
            'datasets' => [
                ['label' => 'Peserta Didik', 'data' => $valuesSiswa, 'color' => '#6366f1'],
                ['label' => 'Guru', 'data' => $valuesGuru, 'color' => '#10b981'],
            ],
        ]];
    }

    /**
     * Presensi harian peserta didik (chart donat status kehadiran).
     * Menggantikan tabel lama; chart generik + tombol pintasan detail presensi.
     * Pakai tanggal terakhir yang ada data agar tetap tampil walau hari ini belum diisi.
     *
     * ponytail: agregat langsung ke tabel presensi_harian; upgrade ke rentang tanggal bila perlu.
     *
     * @param  \Illuminate\Support\Collection<int,string>  $rombelIds
     * @return array<int, array>
     */
    private static function presensiHarianChart($rombelIds): array
    {
        if (! Table::exists('presensi_harian') || $rombelIds->isEmpty()) {
            return [];
        }

        $tanggal = DB::table('presensi_harian')
            ->whereIn('rombongan_belajar_id', $rombelIds->all())
            ->max('tanggal');

        if (! $tanggal) {
            return [];
        }

        $s = DB::table('presensi_harian')
            ->where('tanggal', $tanggal)
            ->whereIn('rombongan_belajar_id', $rombelIds->all())
            ->selectRaw("SUM(CASE WHEN status IN ('H','T') THEN 1 ELSE 0 END) as hadir, SUM(CASE WHEN status = 'I' THEN 1 ELSE 0 END) as izin, SUM(CASE WHEN status = 'S' THEN 1 ELSE 0 END) as sakit, SUM(CASE WHEN status = 'A' THEN 1 ELSE 0 END) as alpha")
            ->first();

        $data = [(int) ($s->hadir ?? 0), (int) ($s->izin ?? 0), (int) ($s->sakit ?? 0), (int) ($s->alpha ?? 0)];
        if (array_sum($data) === 0) {
            return [];
        }

        return [[
            'id' => 'chartPresensiHarian',
            'type' => 'doughnut',
            'title' => 'Presensi Harian Peserta Didik',
            'subtitle' => Carbon::parse($tanggal)->translatedFormat('d M Y') . ' — status kehadiran seluruh rombel jurusan',
            'action_route' => 'dashboard.presensi.index',
            'labels' => ['Hadir', 'Izin', 'Sakit', 'Alpha'],
            'datasets' => [[
                'label' => 'Siswa',
                'data' => $data,
                'colors' => ['#10b981', '#f59e0b', '#06b6d4', '#ef4444'],
            ]],
        ]];
    }

    /**
     * Grafik pemantauan Kaprog (siswa per rombel + jam mengajar per tingkat + kondisi aset lab),
     * dibatasi jurusan.
     *
     * @return array<int, array{id:string,type:string,title:string,labels:array<int,string>,datasets:array<int,array>}>
     */
    /**
     * Grafik sebaran siswa per rombel (doughnut) + jam mengajar per tingkat (bar),
     * dibatasi jurusan.
     *
     * @return array<int, array>
     */
    private static function kaprogCharts($rombelQuery, $rombelIds): array
    {
        $charts = [];

        $rombelRows = (clone $rombelQuery)->orderBy('nama')->get(['rombongan_belajar_id', 'nama']);
        if ($rombelRows->isNotEmpty() && Table::exists('anggota_rombel')) {
            $counts = DB::table('anggota_rombel')
                ->whereIn('rombongan_belajar_id', $rombelRows->pluck('rombongan_belajar_id')->all())
                ->selectRaw('rombongan_belajar_id, COUNT(DISTINCT peserta_didik_id) as jml')
                ->groupBy('rombongan_belajar_id')
                ->pluck('jml', 'rombongan_belajar_id');

            if ($counts->sum() > 0) {
                $charts[] = [
                    'id' => 'chartKaprogRombel',
                    'type' => 'doughnut',
                    'title' => 'Sebaran Siswa per Rombel Jurusan',
                    'labels' => $rombelRows->pluck('nama')->map(fn ($n) => $n ?: 'Tanpa Nama')->all(),
                    'datasets' => [[
                        'label' => 'Siswa',
                        'data' => $rombelRows->pluck('rombongan_belajar_id')->map(fn ($id) => (int) ($counts[$id] ?? 0))->all(),
                        'colors' => ['#6366f1', '#10b981', '#f59e0b', '#ef4444', '#06b6d4', '#8b5cf6', '#ec4899', '#84cc16', '#f97316', '#14b8a6'],
                    ]],
                ];
            }
        }

        // Jam mengajar (JJM) per tingkat kelas — indikator beban kurikulum jurusan.
        if ($rombelIds->isNotEmpty() && Table::exists('pembelajaran') && Table::exists('rombongan_belajar')) {
            $perTingkat = DB::table('pembelajaran as p')
                ->join('rombongan_belajar as r', 'p.rombongan_belajar_id', '=', 'r.rombongan_belajar_id')
                ->whereIn('p.rombongan_belajar_id', $rombelIds->all())
                ->selectRaw("COALESCE(NULLIF(r.tingkat_pendidikan_id_str, ''), CONCAT('Tingkat ', r.tingkat_pendidikan_id)) as tk, SUM(COALESCE(p.jam_mengajar_per_minggu,0)) as jjm")
                ->groupBy('tk')
                ->orderBy('tk')
                ->get();

            if ($perTingkat->isNotEmpty()) {
                $charts[] = [
                    'id' => 'chartKaprogJjm',
                    'type' => 'bar',
                    'title' => 'Jam Mengajar per Tingkat Kelas',
                    'labels' => $perTingkat->pluck('tk')->all(),
                    'datasets' => [[
                        'label' => 'Total JJM',
                        'data' => $perTingkat->pluck('jjm')->map(fn ($v) => (int) $v)->all(),
                        'color' => '#10b981',
                    ]],
                ];
            }
        }

        return $charts;
    }

    /**
     * Grafik kondisi aset lab/bengkel jurusan (doughnut).
     *
     * @return array<int, array>
     */
    private static function kaprogAsetChart($labQuery): array
    {
        if (! $labQuery) {
            return [];
        }

        $kondisi = (clone $labQuery)
            ->selectRaw('kondisi, COUNT(*) as jml')
            ->groupBy('kondisi')
            ->pluck('jml', 'kondisi');

        if ($kondisi->sum() <= 0) {
            return [];
        }

        $labelMap = [
            'baik' => 'Baik',
            'rusak_ringan' => 'Rusak Ringan',
            'rusak_berat' => 'Rusak Berat',
            'rusak' => 'Rusak',
        ];
        $keys = $kondisi->keys()->all();

        return [[
            'id' => 'chartKaprogAset',
            'type' => 'doughnut',
            'title' => 'Kondisi Aset Lab/Bengkel Jurusan',
            'labels' => array_map(fn ($k) => $labelMap[$k] ?? ucfirst((string) $k), $keys),
            'datasets' => [[
                'label' => 'Unit',
                'data' => array_map(fn ($k) => (int) $kondisi[$k], $keys),
                'colors' => ['#10b981', '#f59e0b', '#ef4444', '#8b5cf6', '#06b6d4'],
            ]],
        ]];
    }

    /**
     * Metrik lengkap (4 kartu utama + baris pemantauan tambahan) per kode tugas.
     * Dipakai portal agar tiap bidang lebih informatif tanpa menambah tabel.
     *
     * @return array{stats: array<int, array>, table: ?array, scope_badge?: ?array, highlights: array<int, array>}
     */
    public static function forCode(string $kode): array
    {
        $table = match ($kode) {
            'WAKA_KURIKULUM', 'STAF_WAKA_KURIKULUM' => self::kurikulum(),
            'WAKA_KESISWAAN', 'STAF_WAKA_KESISWAAN', 'GURU_BK' => self::kesiswaan(),
            'WAKA_SARPRAS', 'STAF_WAKA_SARPRAS' => self::sarpras(),
            'WAKA_HUBIN', 'STAF_WAKA_HUBIN' => self::hubin(),
            'KAPROG' => self::kaprog(),
            default => ['stats' => [], 'table' => null],
        };

        $table['highlights'] = self::highlights($kode);
        $table['charts'] = $table['charts'] ?? [];

        return $table;
    }

    /**
     * Baris pemantauan ringkas per bidang (agregasi ringan, tanpa tabel baru).
     *
     * @return array<int, array{label:string,value:mixed,icon:string,tone:string}>
     */
    public static function highlights(string $kode): array
    {
        return match ($kode) {
            'WAKA_KURIKULUM', 'STAF_WAKA_KURIKULUM' => [
                ['label' => 'Rombel Reguler', 'value' => Table::exists('rombongan_belajar') ? DB::table('rombongan_belajar')->where('jenis_rombel', '1')->count() : 0, 'icon' => 'fa-layer-group', 'tone' => 'primary'],
                ['label' => 'Total Mata Pelajaran', 'value' => Table::exists('pembelajaran') ? DB::table('pembelajaran')->count() : 0, 'icon' => 'fa-book-bookmark', 'tone' => 'info'],
                ['label' => 'Total Guru', 'value' => Table::exists('gtk') ? DB::table('gtk')->count() : 0, 'icon' => 'fa-chalkboard-user', 'tone' => 'success'],
                ['label' => 'Slot Jadwal Tersusun', 'value' => Table::exists('jadwal_kbm') ? DB::table('jadwal_kbm')->count() : 0, 'icon' => 'fa-calendar-check', 'tone' => 'primary'],
                ['label' => 'Hari Libur Kalender', 'value' => Table::exists('kalender_pendidikan') ? DB::table('kalender_pendidikan')->where('libur_pd', true)->count() : 0, 'icon' => 'fa-calendar-xmark', 'tone' => 'warning'],
            ],
            'WAKA_KESISWAAN', 'STAF_WAKA_KESISWAAN', 'GURU_BK' => [
                ['label' => 'Anggota Rombel', 'value' => Table::exists('anggota_rombel') ? DB::table('anggota_rombel')->count() : 0, 'icon' => 'fa-users', 'tone' => 'primary'],
                ['label' => 'Panggilan Wali', 'value' => Table::exists('kedisiplinan_pemanggilan_wali') ? DB::table('kedisiplinan_pemanggilan_wali')->count() : 0, 'icon' => 'fa-envelope-open-text', 'tone' => 'warning'],
                ['label' => 'Pembinaan Berjalan', 'value' => Table::exists('kedisiplinan_pembinaan') ? DB::table('kedisiplinan_pembinaan')->where('status', '!=', 'selesai')->count() : 0, 'icon' => 'fa-hand-holding-heart', 'tone' => 'danger'],
                ['label' => 'Ekskul Terdaftar', 'value' => Table::exists('kegiatan_ekskul') ? DB::table('kegiatan_ekskul')->count() : 0, 'icon' => 'fa-futbol', 'tone' => 'success'],
                ['label' => 'Pengumuman Aktif', 'value' => Table::exists('pengumuman') ? DB::table('pengumuman')->where('is_active', true)->count() : 0, 'icon' => 'fa-bullhorn', 'tone' => 'info'],
            ],
            'WAKA_SARPRAS', 'STAF_WAKA_SARPRAS' => [
                ['label' => 'Total Ruang', 'value' => Table::exists('sarpras_ruang') ? DB::table('sarpras_ruang')->count() : 0, 'icon' => 'fa-building', 'tone' => 'primary'],
                ['label' => 'Total Item Aset', 'value' => Table::exists('sarpras_aset') ? DB::table('sarpras_aset')->count() : 0, 'icon' => 'fa-boxes-stacked', 'tone' => 'info'],
                ['label' => 'Peminjaman Terlambat', 'value' => Table::exists('sarpras_peminjaman') ? DB::table('sarpras_peminjaman')->where('status', 'terlambat')->count() : 0, 'icon' => 'fa-clock', 'tone' => 'danger'],
                ['label' => 'Menunggu Persetujuan', 'value' => Table::exists('sarpras_peminjaman') ? DB::table('sarpras_peminjaman')->where('status', 'menunggu')->count() : 0, 'icon' => 'fa-hourglass-half', 'tone' => 'warning'],
                ['label' => 'Persediaan BHP', 'value' => Table::exists('sarpras_persediaan') ? DB::table('sarpras_persediaan')->count() : 0, 'icon' => 'fa-boxes-packing', 'tone' => 'success'],
            ],
            'WAKA_HUBIN', 'STAF_WAKA_HUBIN' => [
                ['label' => 'Kunjungan Bulan Ini', 'value' => Table::exists('keamanan_buku_tamu') ? DB::table('keamanan_buku_tamu')->whereYear('tanggal', date('Y'))->whereMonth('tanggal', date('n'))->count() : 0, 'icon' => 'fa-book-open-reader', 'tone' => 'primary'],
                ['label' => 'Total Buku Tamu', 'value' => Table::exists('keamanan_buku_tamu') ? DB::table('keamanan_buku_tamu')->count() : 0, 'icon' => 'fa-users-rectangle', 'tone' => 'info'],
                ['label' => 'Pengumuman Aktif', 'value' => Table::exists('pengumuman') ? DB::table('pengumuman')->where('is_active', true)->count() : 0, 'icon' => 'fa-bullhorn', 'tone' => 'success'],
                ['label' => 'Mitra DUDI (Jejak PKL)', 'value' => Table::exists('buku_induk_pkl') ? DB::table('buku_induk_pkl')->whereNotNull('nama_dudi')->where('nama_dudi', '<>', '')->distinct()->count('nama_dudi') : 0, 'icon' => 'fa-industry', 'tone' => 'warning'],
                ['label' => 'Siswa PKL Terdata', 'value' => Table::exists('buku_induk_pkl') ? DB::table('buku_induk_pkl')->whereNotNull('nama_dudi')->where('nama_dudi', '<>', '')->count() : 0, 'icon' => 'fa-user-tie', 'tone' => 'primary'],
            ],
            'KAPROG' => self::kaprogHighlights(),
            default => [],
        };
    }

    /** Baris pemantauan tambahan Kaprog, dengan batas jurusan bila ada. */
    private static function kaprogHighlights(): array
    {
        $ctx = LaboranScope::resolve();
        $ids = $ctx['jurusan_ids'];

        $rombelQ = DB::table('rombongan_belajar')->where('jenis_rombel', '1');
        self::applyJurusan($rombelQ, 'jurusan_id', $ids, $ctx['unrestricted']);
        $rombelIds = (clone $rombelQ)->pluck('rombongan_belajar_id');

        $pembelajaranCount = 0;
        $guruIds = collect();
        if (Table::exists('pembelajaran') && $rombelIds->isNotEmpty()) {
            $rows = DB::table('pembelajaran')->whereIn('rombongan_belajar_id', $rombelIds->all())
                ->get(['ptk_id']);
            $pembelajaranCount = $rows->count();
            $guruIds = $rows->pluck('ptk_id')->filter();
        }

        $kelasParalel = $rombelIds->count();

        return [
            ['label' => 'Rombel / Kelas Jurusan', 'value' => $kelasParalel, 'icon' => 'fa-layer-group', 'tone' => 'primary'],
            ['label' => 'Mata Pelajaran Terdaftar', 'value' => $pembelajaranCount, 'icon' => 'fa-book-bookmark', 'tone' => 'info'],
            ['label' => 'Guru Pengampu', 'value' => $guruIds->unique()->count(), 'icon' => 'fa-chalkboard-user', 'tone' => 'success'],
            ['label' => 'Mapel Tanpa Guru', 'value' => Table::exists('pembelajaran') && $rombelIds->isNotEmpty() ? DB::table('pembelajaran')->whereIn('rombongan_belajar_id', $rombelIds->all())->where(fn ($q) => $q->whereNull('ptk_id')->orWhere('ptk_id', ''))->count() : 0, 'icon' => 'fa-user-slash', 'tone' => 'warning'],
            ['label' => 'Aset Lab/Bengkel', 'value' => Table::exists('sarpras_aset') && $ids && ! $ctx['unrestricted'] ? DB::table('sarpras_aset')->whereIn('jurusan_id', $ids)->count() : (Table::exists('sarpras_aset') ? DB::table('sarpras_aset')->count() : 0), 'icon' => 'fa-flask-vial', 'tone' => 'danger'],
        ];
    }

    /** Terapkan filter jurusan bila pengguna terbatas jurusan (Kaprog/Laboran). */
    private static function applyJurusan($query, string $column, array $ids, bool $unrestricted)
    {
        if ($unrestricted || empty($ids)) {
            return $query;
        }

        return $query->whereIn($column, $ids);
    }
}
