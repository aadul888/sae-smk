<?php

namespace App\Services;

use App\Models\Gtk;
use App\Models\JadwalPengaturan;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Laporan kepegawaian: DUK (Daftar Urut Kepangkatan) dan DSO (Daftar Statistik Organisasi).
 *
 * Dasar acuan DUK: PP No. 15 Tahun 1979 tentang Daftar Urut Kepangkatan PNS
 * (dicabut oleh PP No. 11 Tahun 2017 tentang Manajemen PNS, namun urutan kriteria
 * tetap dipakai sebagai pedoman praktik administrasi kepegawaian):
 * pangkat -> jabatan -> masa kerja -> latihan jabatan -> pendidikan -> usia.
 */
class KepegawaianLaporanService
{
    public function duk(?string $status = null, string $search = ''): Collection
    {
        $query = Gtk::query();

        if ($status && $status !== 'semua') {
            $query->where('status_kepegawaian_id_str', $status);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                    ->orWhere('nip', 'like', "%{$search}%")
                    ->orWhere('nik', 'like', "%{$search}%")
                    ->orWhere('nuptk', 'like', "%{$search}%");
            });
        }

        // Urutan kelompok status: PNS -> PPPK -> PPPK Paruh Waktu (PPPK PW) -> Non-ASN.
        return $query->get()
            ->map(fn (Gtk $g) => $this->dukRow($g))
            ->sort(fn ($a, $b) => $this->compareDuk($a, $b))
            ->values();
    }

    /**
     * Statistik organisasi (DSO): rekap jumlah GTK per dimensi kepegawaian.
     */
    public function dso(): array
    {
        $rows = Gtk::get([
            'ptk_id',
            'jenis_kelamin',
            'status_kepegawaian_id_str',
            'jenis_ptk_id_str',
            'jabatan_ptk_id_str',
            'pangkat_golongan_terakhir',
            'pendidikan_terakhir',
        ]);

        $total = $rows->count();
        $statusRows = collect();

        foreach ($rows as $row) {
            $status = $this->label($row->status_kepegawaian_id_str);
            $entry = $statusRows->get($status, ['label' => $status, 'l' => 0, 'p' => 0, 'jumlah' => 0]);
            if (strtoupper((string) $row->jenis_kelamin) === 'P') {
                $entry['p']++;
            } elseif (strtoupper((string) $row->jenis_kelamin) === 'L') {
                $entry['l']++;
            }
            $entry['jumlah']++;
            $statusRows->put($status, $entry);
        }

        $statusTable = $this->finalizeTable($statusRows->values(), $total, true);

        $asn = $rows->filter(fn ($r) => $this->isAsn($r->status_kepegawaian_id_str))->count();

        return [
            'total' => $total,
            'laki' => $rows->filter(fn ($r) => strtoupper((string) $r->jenis_kelamin) === 'L')->count(),
            'perempuan' => $rows->filter(fn ($r) => strtoupper((string) $r->jenis_kelamin) === 'P')->count(),
            'asn' => $asn,
            'non_asn' => $total - $asn,
            'analysis' => $this->analisisKebutuhan(),
            'tables' => [
                'status' => [
                    'title' => 'Rekap Menurut Status Kepegawaian',
                    'headers' => ['Status Kepegawaian', 'L', 'P', 'Jumlah', '%'],
                    'rows' => $statusTable,
                    'gender' => true,
                ],
                'jenis_ptk' => [
                    'title' => 'Rekap Menurut Jenis PTK',
                    'headers' => ['Jenis PTK', 'Jumlah', '%'],
                    'rows' => $this->groupTable($rows, fn ($r) => $this->label($r->jenis_ptk_id_str), $total),
                ],
                'jabatan' => [
                    'title' => 'Rekap Menurut Jabatan',
                    'headers' => ['Jabatan', 'Jumlah', '%'],
                    'rows' => $this->groupTable($rows, fn ($r) => $this->label($r->jabatan_ptk_id_str), $total),
                ],
                'golongan' => [
                    'title' => 'Rekap Menurut Pangkat / Golongan',
                    'headers' => ['Pangkat / Golongan', 'Jumlah', '%'],
                    'rows' => $this->groupTable($rows, fn ($r) => $this->label($r->pangkat_golongan_terakhir), $total),
                ],
                'pendidikan' => [
                    'title' => 'Rekap Menurut Pendidikan Terakhir',
                    'headers' => ['Pendidikan Terakhir', 'Jumlah', '%'],
                    'rows' => $this->groupTable($rows, fn ($r) => $this->label($r->pendidikan_terakhir), $total),
                ],
            ],
        ];
    }

    /**
     * Analisis kekurangan/kelebihan guru dan tenaga kependidikan
     * berdasarkan jadwal KBM yang sedang diberlakukan (mode aktif di JadwalPengaturan).
     *
     * Acuan:
     * - UU No. 14 Tahun 2005 Pasal 35 & Permendikbud No. 15 Tahun 2018:
     *   beban kerja guru 24-40 JP tatap muka per minggu (kebutuhan guru per mapel
     *   = ceil(total JP mapel / 24 JP)).
     * - Permendiknas No. 24/2008: tenaga administrasi minimal 1 per 6 rombel.
     * - Permendiknas No. 25/2008: minimal 1 tenaga perpustakaan per sekolah.
     * - Permendiknas No. 26/2008: minimal 1 tenaga laboratorium per sekolah.
     * - Permendikbud No. 111/2014: rasio guru BK 1 : 150 peserta didik.
     */
    private function analisisKebutuhan(): array
    {
        // Hanya jadwal dengan sumber = mode yang diberlakukan; abaikan kegiatan rutin (upacara/istirahat/pembiasaan).
        $mode = JadwalPengaturan::getModeAktif();
        $jadwal = ($mode === null ? collect() : DB::table('jadwal_kbm')
            ->where('is_active', 1)
            ->where('sumber', $mode)
            ->get(['ptk_id', 'pembelajaran_id', 'nama_mata_pelajaran', 'jam_ke_mulai', 'jam_ke_selesai']))
            ->reject(fn ($row) => str_starts_with((string) $row->pembelajaran_id, 'ROUTINE_'))
            ->values();

        $durasi = fn ($row) => max(1, (int) $row->jam_ke_selesai - (int) $row->jam_ke_mulai + 1);

        // 1. Analisis guru per mata pelajaran (hanya slot yang sudah ditugaskan ke guru).
        $perMapel = [];
        foreach ($jadwal->whereNotNull('ptk_id') as $row) {
            $nama = trim((string) $row->nama_mata_pelajaran) ?: 'Tanpa Nama Mapel';
            $perMapel[$nama] ??= ['mapel' => $nama, 'total_jp' => 0, 'guru' => []];
            $perMapel[$nama]['total_jp'] += $durasi($row);
            $perMapel[$nama]['guru'][$row->ptk_id] = true;
        }

        $mapelRows = collect($perMapel)->map(function ($item) {
            $tersedia = count($item['guru']);
            $kebutuhan = (int) ceil($item['total_jp'] / 24);
            $selisih = $tersedia - $kebutuhan;

            return [
                'mapel' => $item['mapel'],
                'total_jp' => $item['total_jp'],
                'kebutuhan' => $kebutuhan,
                'tersedia' => $tersedia,
                'selisih' => $selisih,
                'status' => $selisih < 0 ? 'kurang' : ($selisih > 0 ? 'lebih' : 'cukup'),
            ];
        })->sort(function ($a, $b) {
            $rank = ['kurang' => 0, 'cukup' => 1, 'lebih' => 2];

            return [$rank[$a['status']] ?? 3, $a['selisih'], $a['mapel']]
                <=> [$rank[$b['status']] ?? 3, $b['selisih'], $b['mapel']];
        })->values();

        // 2. Beban kerja tiap guru (jenis PTK Guru) terhadap 24-40 JP/minggu.
        $jpPerGuru = [];
        foreach ($jadwal->whereNotNull('ptk_id') as $row) {
            $jpPerGuru[$row->ptk_id] = ($jpPerGuru[$row->ptk_id] ?? 0) + $durasi($row);
        }

        $bebanGuru = Gtk::where('jenis_ptk_id_str', 'Guru')
            ->get(['ptk_id', 'nama', 'nip'])
            ->map(function ($g) use ($jpPerGuru) {
                $jp = (int) ($jpPerGuru[$g->ptk_id] ?? 0);

                return [
                    'ptk_id' => $g->ptk_id,
                    'nama' => $g->nama,
                    'nip' => $g->nip,
                    'jp' => $jp,
                    'status' => $jp < 24 ? 'kurang' : ($jp > 40 ? 'lebih' : 'cukup'),
                ];
            })
            ->sortByDesc('jp')
            ->values();

        // 3. Kebutuhan tenaga kependidikan & tenaga khusus lainnya.
        $rombel = DB::table('rombongan_belajar')->where('jenis_rombel', 1)->count();
        $siswa = DB::table('anggota_rombel')->distinct()->count('peserta_didik_id');
        $tendik = Gtk::where('jenis_ptk_id_str', 'Tenaga Kependidikan')
            ->get(['jabatan_ptk_id_str', 'bidang_studi_terakhir', 'jenis_ptk_id_str']);

        $cocok = fn (Collection $items, array $kata) => $items->filter(function ($g) use ($kata) {
            $text = strtolower(($g->jabatan_ptk_id_str ?? '') . ' ' . ($g->bidang_studi_terakhir ?? '') . ' ' . ($g->jenis_ptk_id_str ?? ''));
            foreach ($kata as $k) {
                if (str_contains($text, $k)) {
                    return true;
                }
            }

            return false;
        })->count();

        $semuaGtk = Gtk::get(['jabatan_ptk_id_str', 'bidang_studi_terakhir', 'jenis_ptk_id_str']);

        $lainnya = [
            [
                'kategori' => 'Kepala Sekolah',
                'dasar' => '1 kepala sekolah per satuan pendidikan',
                'kebutuhan' => 1,
                'tersedia' => Gtk::where('jenis_ptk_id_str', 'like', '%kepala sekolah%')->count(),
            ],
            [
                'kategori' => 'Tenaga Administrasi',
                'dasar' => 'Permendiknas 24/2008: minimal 1 orang per 6 rombel (rombel saat ini: ' . $rombel . ')',
                'kebutuhan' => max(1, (int) ceil($rombel / 6)),
                'tersedia' => $cocok($tendik, ['administrasi', 'tata usaha']),
            ],
            [
                'kategori' => 'Tenaga Perpustakaan',
                'dasar' => 'Permendiknas 25/2008: minimal 1 tenaga perpustakaan per sekolah',
                'kebutuhan' => 1,
                'tersedia' => $cocok($tendik, ['pustaka', 'perpustakaan']),
            ],
            [
                'kategori' => 'Tenaga Laboratorium',
                'dasar' => 'Permendiknas 26/2008: minimal 1 tenaga laboratorium per sekolah',
                'kebutuhan' => 1,
                'tersedia' => $cocok($tendik, ['laboran', 'laboratorium']),
            ],
            [
                'kategori' => 'Guru Bimbingan Konseling (BK)',
                'dasar' => 'Permendikbud 111/2014: rasio 1 : 150 peserta didik (peserta didik: ' . $siswa . ')',
                'kebutuhan' => (int) ceil($siswa / 150),
                'tersedia' => $cocok($semuaGtk, ['bimbingan', 'konseling']),
            ],
        ];

        $lainnya = collect($lainnya)->map(function ($item) {
            $item['selisih'] = $item['tersedia'] - $item['kebutuhan'];
            $item['status'] = $item['selisih'] < 0 ? 'kurang' : ($item['selisih'] > 0 ? 'lebih' : 'cukup');

            return $item;
        })->values();

        return [
            'mode' => $mode,
            'mode_label' => $mode === 'otomatis' ? 'Otomatis (Generate)' : ($mode === 'manual' ? 'Manual' : 'Belum ada jadwal diberlakukan'),
            'jadwal_aktif' => $jadwal->count(),
            'slot_tanpa_guru' => $jadwal->whereNull('ptk_id')->count(),
            'mapel' => $mapelRows->all(),
            'beban_guru' => $bebanGuru->all(),
            'lainnya' => $lainnya->all(),
            'ringkasan' => [
                'guru_kurang' => $bebanGuru->where('status', 'kurang')->count(),
                'guru_cukup' => $bebanGuru->where('status', 'cukup')->count(),
                'guru_lebih' => $bebanGuru->where('status', 'lebih')->count(),
                'mapel_kurang' => $mapelRows->where('status', 'kurang')->count(),
                'mapel_lebih' => $mapelRows->where('status', 'lebih')->count(),
                'mapel_cukup' => $mapelRows->where('status', 'cukup')->count(),
                'tenaga_kurang' => $lainnya->where('status', 'kurang')->count(),
                'tenaga_lebih' => $lainnya->where('status', 'lebih')->count(),
            ],
        ];
    }

    private function dukRow(Gtk $g): object
    {
        $riwayat = json_decode((string) $g->rwy_kepangkatan, true);
        $latest = null;

        if (is_array($riwayat)) {
            foreach ($riwayat as $item) {
                if (!is_array($item)) {
                    continue;
                }
                $tmt = $item['tmt_pangkat'] ?? null;
                $latestTmt = $latest['tmt_pangkat'] ?? null;
                if ($latest === null || ($tmt && (!$latestTmt || strtotime((string) $tmt) > strtotime((string) $latestTmt)))) {
                    $latest = $item;
                }
            }
        }

        $pangkat = trim((string) ($latest['pangkat_golongan_id_str'] ?? $g->pangkat_golongan_terakhir ?? ''));
        if ($pangkat === '') {
            $pangkat = '-';
        }

        $tmtPangkat = $latest['tmt_pangkat'] ?? null;
        $mkgTahun = (int) ($latest['masa_kerja_gol_tahun'] ?? 0);
        $mkgBulan = (int) ($latest['masa_kerja_gol_bulan'] ?? 0);
        $jabatan = trim((string) ($g->jabatan_ptk_id_str ?? '')) ?: $this->label($g->jenis_ptk_id_str);
        $tanggalLahir = $g->tanggal_lahir ? Carbon::parse($g->tanggal_lahir) : null;

        return (object) [
            'ptk_id' => $g->ptk_id,
            'nama' => $g->nama,
            'nip' => $g->nip,
            'nuptk' => $g->nuptk,
            'jenis_kelamin' => $g->jenis_kelamin,
            'status' => $this->label($g->status_kepegawaian_id_str),
            'status_group' => $this->statusGroup($g->status_kepegawaian_id_str),
            'is_kepsek' => str_contains(strtolower($jabatan . ' ' . (string) $g->jenis_ptk_id_str), 'kepala sekolah'),
            'jabatan' => $jabatan,
            'pangkat' => $pangkat,
            'tmt_pangkat' => $tmtPangkat,
            'masa_kerja' => $mkgTahun > 0 || $mkgBulan > 0 ? "{$mkgTahun} tahun {$mkgBulan} bulan" : '-',
            'pendidikan' => $this->label($g->pendidikan_terakhir),
            'tanggal_lahir' => $tanggalLahir?->format('Y-m-d'),
            'usia' => $tanggalLahir ? $tanggalLahir->age : null,
            'pangkat_key' => $this->pangkatKey($pangkat),
            'jabatan_key' => $this->jabatanKey($jabatan, (string) $g->jenis_ptk_id_str),
            'masa_kerja_key' => $mkgTahun * 12 + $mkgBulan,
            'pendidikan_key' => $this->pendidikanKey((string) $g->pendidikan_terakhir),
            'usia_key' => $tanggalLahir?->timestamp ?? PHP_INT_MAX,
            'tmt_key' => $tmtPangkat ? (int) strtotime((string) $tmtPangkat) : PHP_INT_MAX,
        ];
    }

    private function compareDuk(object $a, object $b): int
    {
        $criteria = [
            [$b->is_kepsek, $a->is_kepsek],           // Kepala Sekolah selalu nomor 1
            [$a->status_group, $b->status_group],     // PNS -> PPPK -> PPPK PW -> Non-ASN
            [$b->pendidikan_key, $a->pendidikan_key], // pendidikan lebih tinggi dulu
            [$b->pangkat_key, $a->pangkat_key],       // pangkat lebih tinggi dulu
            [$a->tmt_key, $b->tmt_key],               // TMT pangkat lebih awal (senior) dulu
            [$b->jabatan_key, $a->jabatan_key],       // jabatan lebih tinggi dulu
            [$b->masa_kerja_key, $a->masa_kerja_key], // masa kerja lebih lama dulu
            [$a->usia_key, $b->usia_key],             // usia lebih tua dulu
        ];

        foreach ($criteria as [$left, $right]) {
            if ($left !== $right) {
                return $left <=> $right;
            }
        }

        return strcasecmp((string) $a->nama, (string) $b->nama);
    }

    private function pangkatKey(string $pangkat): int
    {
        if (!preg_match('/\b(XII|XI|IX|VIII|VII|VI|IV|V|X|III|II|I)(?:\s*\/\s*([a-e]))?/i', $pangkat, $m)) {
            return 0;
        }

        $romans = ['I' => 1, 'II' => 2, 'III' => 3, 'IV' => 4, 'V' => 5, 'VI' => 6, 'VII' => 7, 'VIII' => 8, 'IX' => 9, 'X' => 10, 'XI' => 11, 'XII' => 12];
        $gol = strtoupper($m[1]);
        $level = $romans[$gol] ?? 0;
        $letter = isset($m[2]) && $m[2] !== '' ? (ord(strtolower($m[2])) - 96) : 0;

        return $level * 10 + $letter;
    }

    private function jabatanKey(string $jabatan, string $jenisPtk): int
    {
        $text = strtolower($jabatan . ' ' . $jenisPtk);

        return match (true) {
            str_contains($text, 'kepala sekolah') => 100,
            str_contains($text, 'guru') => 50,
            str_contains($text, 'administrasi') || str_contains($text, 'tata usaha') => 30,
            str_contains($text, 'kependidikan') => 20,
            default => 10,
        };
    }

    private function pendidikanKey(string $pendidikan): int
    {
        $text = strtoupper($pendidikan);

        return match (true) {
            str_contains($text, 'S3') => 8,
            str_contains($text, 'S2') => 7,
            str_contains($text, 'S1') || str_contains($text, 'D4') => 6,
            str_contains($text, 'D3') => 5,
            str_contains($text, 'D2') => 4,
            str_contains($text, 'D1') => 3,
            str_contains($text, 'SMA') || str_contains($text, 'SMK') || str_contains($text, 'SMU') || str_contains($text, 'MA') || str_contains($text, 'PAKET C') => 2,
            str_contains($text, 'SMP') => 1,
            default => 0,
        };
    }

    private function groupTable(Collection $rows, callable $labelFn, int $total): array
    {
        $grouped = [];
        foreach ($rows as $row) {
            $label = $labelFn($row);
            $grouped[$label] = ($grouped[$label] ?? 0) + 1;
        }

        return $this->finalizeTable(
            collect($grouped)->map(fn ($count, $label) => ['label' => (string) $label, 'jumlah' => $count])->values(),
            $total
        );
    }

    private function finalizeTable(Collection $rows, int $total, bool $gender = false): array
    {
        return $rows->map(function ($row) use ($total) {
            $row['jumlah'] = $row['jumlah'] ?? 0;
            $row['persen'] = $total > 0 ? round(($row['jumlah'] / $total) * 100, 1) : 0.0;

            return $row;
        })->sort(fn ($a, $b) => [$b['jumlah'], $a['label']] <=> [$a['jumlah'], $b['label']])->values()->all();
    }

    private function statusGroup(?string $status): int
    {
        $text = strtoupper(trim((string) $status));

        return match (true) {
            str_contains($text, 'PNS') => 1,
            str_contains($text, 'PPPK') && (str_contains($text, 'PARUH') || str_contains($text, 'PW')) => 3,
            str_contains($text, 'PPPK') => 2,
            default => 4,
        };
    }

    private function isAsn(?string $status): bool
    {
        $text = strtoupper((string) $status);

        return str_contains($text, 'PNS') || str_contains($text, 'PPPK');
    }

    private function label(?string $value): string
    {
        $value = trim((string) $value);

        return $value === '' ? 'Tidak Diketahui' : $value;
    }
}
