<?php

namespace App\Services;

use App\Support\Table;
use Illuminate\Support\Facades\DB;

/**
 * Logika nilai & daftar mata pelajaran Buku Induk.
 *
 * Satu sumber kebenaran untuk pemetaan mapel (per semester, dengan daftar global
 * sebagai cadangan) dan matriks nilai 6 semester (Kelas X: 1-2, XI: 3-4, XII: 5-6).
 * Dipakai oleh tab buku induk, maping mapel, impor nilai, dan lembar cetak A3.
 */
class BukuIndukNilaiService
{
    /**
     * Ambil data peserta didik untuk keperluan buku induk/nilai, baik dari
     * tabel aktif (`peserta_didik`) maupun arsip alumni (`peserta_didik_tidak_aktif`).
     * Alumni dicocokkan lewat `peserta_didik_id` yang sama.
     */
    public static function findPesertaDidik($id)
    {
        $pd = DB::table('peserta_didik')->where('peserta_didik_id', $id)->first();
        if ($pd) {
            return $pd;
        }
        if (Table::exists('peserta_didik_tidak_aktif')) {
            return DB::table('peserta_didik_tidak_aktif')->where('peserta_didik_id', $id)->first();
        }

        return null;
    }

    /**
     * Semua `peserta_didik_id` yang berbagi NISN yang sama (aktif + arsip).
     *
     * Nilai buku induk bisa tersimpan di salah satu id saat siswa pindah dari
     * tabel aktif ke arsip alumni; NISN dipakai sebagai kunci penghubung agar
     * nilai ikut terbawa. Bila NISN kosong, kembalikan hanya id aslinya.
     *
     * @return array<int,string>
     */
    public static function pesertaDidikIdsByNisn(?string $pesertaDidikId): array
    {
        $pesertaDidikId = (string) $pesertaDidikId;
        if ($pesertaDidikId === '') {
            return [];
        }

        $pd = self::findPesertaDidik($pesertaDidikId);
        $nisn = trim((string) ($pd->nisn ?? ''));
        if ($nisn === '') {
            return [$pesertaDidikId];
        }

        $ids = [$pesertaDidikId];
        foreach (['peserta_didik', 'peserta_didik_tidak_aktif'] as $t) {
            if (!Table::exists($t)) {
                continue;
            }
            foreach (DB::table($t)->where('nisn', $nisn)->pluck('peserta_didik_id') as $id) {
                $id = (string) $id;
                if ($id !== '' && !in_array($id, $ids, true)) {
                    $ids[] = $id;
                }
            }
        }

        return $ids;
    }

    /** Daftar mapel bawaan bila pengaturan belum diisi (ikuti format Kemdikbud). */
    public const MAPEL_UMUM = [
        'Pendidikan Agama Islam dan Budi Pekerti',
        'Pendidikan Pancasila',
        'Bahasa Indonesia',
        'Pendidikan Jasmani olahraga dan kesehatan',
        'Sejarah',
        'Seni Budaya (Seni Rupa)',
        'Muatan Lokal (Bahasa Sunda)',
    ];

    public const MAPEL_KEJURUAN = [
        'Matematika',
        'Bahasa Inggris',
        'Informatika',
        'Projek IPAS',
        'Dasar Dasar Keahlian',
        'Konsentrasi Keahlian',
        'Projek Kreatif dan Kewirausahaan',
        'Praktik Kerja Lapangan',
        'Mata Pelajaran Pilihan',
    ];

    /** Mapel khusus Pelaksanaan PKL — hanya butuh satu nilai per tingkat. */
    public const MAPEL_PKL = 'Praktik Kerja Lapangan';

    /** Rentang semester sah per tingkat: X 1–2, XI 3–4, XII 5–6. */
    private const TINGKAT_SEMESTER = ['10' => [1, 2], '11' => [3, 4], '12' => [5, 6]];

    /**
     * Referensi mata pelajaran default yang diambil dari tabel `pembelajaran`
     * (data pembelajaran Dapodik). Mapel berstatus "Wajib" masuk kelompok umum,
     * sisanya (pilihan/praktik/ekstensi) masuk kelompok kejuruan.
     * Bila tabel kosong, jatuh ke daftar bawaan Kemdikbud.
     *
     * @return array{umum: array<int,string>, kejuruan: array<int,string>}
     */
    public static function referensiMapel(?array $rombonganBelajarIds = null): array
    {
        if (!Table::exists('pembelajaran')) {
            return ['umum' => self::MAPEL_UMUM, 'kejuruan' => self::MAPEL_KEJURUAN];
        }
        if ($rombonganBelajarIds !== null && !$rombonganBelajarIds) {
            return ['umum' => [], 'kejuruan' => []];
        }

        $q = DB::table('pembelajaran')
            ->whereNotNull('nama_mata_pelajaran')
            ->where('nama_mata_pelajaran', '!=', '');
        if ($rombonganBelajarIds !== null) {
            $q->whereIn('rombongan_belajar_id', $rombonganBelajarIds);
        }
        $rows = $q->select('mata_pelajaran_id', 'nama_mata_pelajaran', 'status_di_kurikulum_str')->get();

        // Kelompokkan per KODE mapel: satu kode = satu entri referensi (cegah ganda).
        // Beberapa baris pembelajaran bisa memakai nama berbeda untuk kode yang sama
        // (mis. "PKL MTK", "PKL KK", ... untuk kode PKL).
        $perKode = [];
        foreach ($rows as $r) {
            $nama = trim((string) $r->nama_mata_pelajaran);
            if ($nama === '') {
                continue;
            }
            $kode = trim((string) ($r->mata_pelajaran_id ?? ''));
            if ($kode === '') {
                $kode = 'nama:' . mb_strtolower($nama);
            }
            $wajib = stripos((string) ($r->status_di_kurikulum_str ?? ''), 'Wajib') !== false;

            if (!isset($perKode[$kode])) {
                $perKode[$kode] = ['nama' => [], 'wajib' => false];
            }
            $perKode[$kode]['nama'][$nama] = ($perKode[$kode]['nama'][$nama] ?? 0) + 1;
            $perKode[$kode]['wajib'] = $perKode[$kode]['wajib'] || $wajib;
        }

        $umum = [];
        $kejuruan = [];
        foreach ($perKode as $data) {
            $nama = self::namaKanoniMapel($data['nama']);
            if ($nama === '') {
                continue;
            }
            if ($data['wajib']) {
                $umum[] = $nama;
            } else {
                $kejuruan[] = $nama;
            }
        }

        $umum = array_values(array_unique($umum));
        $kejuruan = array_values(array_unique($kejuruan));
        sort($umum, SORT_NATURAL | SORT_FLAG_CASE);
        sort($kejuruan, SORT_NATURAL | SORT_FLAG_CASE);

        return [
            'umum' => $umum ?: self::MAPEL_UMUM,
            'kejuruan' => $kejuruan ?: self::MAPEL_KEJURUAN,
        ];
    }

    /**
     * Nama kanonis satu kode mapel dari beberapa varian nama pembelajaran.
     *
     * Prioritas: nama yang ada di daftar bawaan (Kemdikbud), lalu nama
     * terpopuler, lalu nama terpanjang bila jumlah kemunculannya sama.
     *
     * @param  array<string,int>  $hitung  {nama: jumlah kemunculan}
     */
    private static function namaKanoniMapel(array $hitung): string
    {
        $baku = array_merge(self::MAPEL_UMUM, self::MAPEL_KEJURUAN);
        foreach ($hitung as $nama => $n) {
            if (in_array($nama, $baku, true)) {
                return $nama;
            }
        }

        arsort($hitung);
        $teratas = (int) reset($hitung);
        $nama = (string) array_key_first($hitung);
        foreach ($hitung as $kandidat => $n) {
            if ($n === $teratas && mb_strlen((string) $kandidat) > mb_strlen($nama)) {
                $nama = (string) $kandidat;
            }
        }

        return $nama;
    }

    /** Tahun ajaran aktif (pergantian tahun ajaran setiap Juli). */
    public static function tahunAjaranAktif(): string
    {
        $now = now();
        $y = (int) $now->format('Y');

        return $now->month >= 7 ? "{$y}/" . ($y + 1) : ($y - 1) . "/{$y}";
    }

    /**
     * Daftar pilihan tahun ajaran untuk dropdown (beberapa tahun ke belakang + 1 ke depan).
     *
     * @return array<int,string>
     */
    public static function tahunAjaranList(int $back = 5, int $forward = 1): array
    {
        $now = now();
        $y = (int) $now->format('Y');
        $start = $now->month >= 7 ? $y : $y - 1; // tahun awal tahun ajaran aktif

        $out = [];
        for ($i = $start + $forward; $i >= $start - $back; $i--) {
            $out[] = "{$i}/" . ($i + 1);
        }

        return $out;
    }

    /**
     * Kepala sekolah dari data GTK.
     *
     * @return array{nama: ?string, nip: ?string}
     */
    public static function kepalaSekolah(): array
    {
        if (!Table::exists('gtk')) {
            return ['nama' => null, 'nip' => null];
        }

        $row = DB::table('gtk')
            ->where(function ($q) {
                $q->where('jenis_ptk_id_str', 'like', '%Kepala Sekolah%')
                  ->orWhere('jabatan_ptk_id_str', 'like', '%Kepala Sekolah%');
            })
            ->select('nama', 'nip')
            ->first();

        return ['nama' => $row->nama ?? null, 'nip' => $row->nip ?? null];
    }

    /**
     * Petugas buku induk dari tugas tambahan (Kesiswaan / Kepala TAS).
     *
     * @return array{nama: ?string, nip: ?string}
     */
    public static function petugasBukuInduk(): array
    {
        if (!Table::exists('ptk_tugas_tambahan') || !Table::exists('ref_tugas_tambahan') || !Table::exists('gtk')) {
            return ['nama' => null, 'nip' => null];
        }

        $row = DB::table('ptk_tugas_tambahan as ptt')
            ->join('ref_tugas_tambahan as rtt', 'ptt.tugas_tambahan_id', '=', 'rtt.id')
            ->join('gtk', 'ptt.ptk_id', '=', 'gtk.ptk_id')
            ->whereIn('rtt.kode', ['STAF_KESISWAAN', 'WAKA_KESISWAAN', 'KEPALA_TAS'])
            ->where('ptt.is_active', true)
            ->select('gtk.nama', 'gtk.nip')
            ->first();

        return ['nama' => $row->nama ?? null, 'nip' => $row->nip ?? null];
    }

    /** Pengaturan singleton; dibuat otomatis bila belum ada (terisi data sekolah/GTK). */
    public static function pengaturan(): object
    {
        $ref = self::referensiMapel();
        $defUmum = json_encode($ref['umum']);
        $defKejuruan = json_encode($ref['kejuruan']);
        $kepsek = self::kepalaSekolah();
        $petugas = self::petugasBukuInduk();
        $ta = self::tahunAjaranAktif();

        if (!Table::exists('buku_induk_pengaturan')) {
            return (object) [
                'tahun_ajaran' => $ta,
                'nama_kepala_sekolah' => $kepsek['nama'],
                'nip_kepala_sekolah' => $kepsek['nip'],
                'nama_petugas' => $petugas['nama'],
                'nip_petugas' => $petugas['nip'],
                'mapel_umum' => $defUmum,
                'mapel_kejuruan' => $defKejuruan,
                'mapel_semester' => null,
                'pkl_tingkat' => null,
                'pkl_semester' => null,
                'mapel_jurusan' => null,
                'mapel_singkatan' => null,
            ];
        }

        $row = DB::table('buku_induk_pengaturan')->orderBy('id')->first();
        if (!$row) {
            DB::table('buku_induk_pengaturan')->insert([
                'tahun_ajaran' => $ta,
                'nama_kepala_sekolah' => $kepsek['nama'],
                'nip_kepala_sekolah' => $kepsek['nip'],
                'nama_petugas' => $petugas['nama'],
                'nip_petugas' => $petugas['nip'],
                'mapel_umum' => $defUmum,
                'mapel_kejuruan' => $defKejuruan,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $row = DB::table('buku_induk_pengaturan')->orderBy('id')->first();
        }

        return $row;
    }

    /**
     * Nilai pengaturan untuk form: pakai nilai tersimpan bila ada; bila kosong
     * ambil default dari data sekolah/GTK/tugas tambahan (tahun ajaran, kepsek, petugas).
     *
     * @return array<string, ?string>
     */
    public static function pengaturanForm(): array
    {
        $p = self::pengaturan();
        $kepsek = self::kepalaSekolah();
        $petugas = self::petugasBukuInduk();

        $pick = fn ($stored, $fallback) => ($stored !== null && trim((string) $stored) !== '') ? $stored : $fallback;

        return [
            'tahun_ajaran' => $pick($p->tahun_ajaran ?? null, self::tahunAjaranAktif()),
            'nama_kepala_sekolah' => $pick($p->nama_kepala_sekolah ?? null, $kepsek['nama']),
            'nip_kepala_sekolah' => $pick($p->nip_kepala_sekolah ?? null, $kepsek['nip']),
            'nama_petugas' => $pick($p->nama_petugas ?? null, $petugas['nama']),
            'nip_petugas' => $pick($p->nip_petugas ?? null, $petugas['nip']),
        ];
    }

    /**
     * Daftar mapel DASAR (fallback) sebelum semester/jurusan dipetakan di Maping Mapel.
     *
     * ponytail: sumber mapel tunggal = Maping Mapel (`mapel_semester` / `mapel_jurusan`).
     * Kolom global lama `mapel_umum`/`mapel_kejuruan` tidak dipakai lagi karena sering
     * berisi dump mentah Dapodik lintas-jurusan (mis. "PKL Bind", "Matematika (Umum)",
     * mapel jurusan lain) yang membuat modal Atur Nilai & cetak A3 beda dari pemetaan.
     */
    public static function mapelList(): array
    {
        return [
            'umum' => self::MAPEL_UMUM,
            'kejuruan' => self::MAPEL_KEJURUAN,
        ];
    }

    /** JSON pemetaan mapel per semester yang tersimpan (mentah). */
    private static function mapelSemesterJson(): array
    {
        $raw = self::pengaturan()->mapel_semester ?? null;
        $arr = is_string($raw) ? json_decode($raw, true) : (is_array($raw) ? $raw : []);

        return is_array($arr) ? $arr : [];
    }

    /** Bersihkan daftar nama mapel dari input form/import. */
    private static function bersihMapel($v): array
    {
        $arr = is_array($v) ? $v : [];
        return array_values(array_filter(array_map(fn ($x) => trim((string) $x), $arr), fn ($x) => $x !== ''));
    }

    /**
     * Pemetaan mapel PER SEMESTER.
     *
     * Semester yang belum pernah dipetakan memakai daftar mapel global; semester
     * yang sudah dipetakan tetapi daftarnya kosong berarti tidak ada mapel diajarkan
     * (mis. semester ganjil tanpa mapel tertentu).
     *
     * @return array<int, array{umum: array<int,string>, kejuruan: array<int,string>}>
     */
    public static function mapelPerSemester(): array
    {
        $global = self::mapelList();
        $stored = self::mapelSemesterJson();

        $out = [];
        foreach (range(1, 6) as $sem) {
            $key = (string) $sem;
            $out[$sem] = array_key_exists($key, $stored)
                ? ['umum' => self::bersihMapel($stored[$key]['umum'] ?? []), 'kejuruan' => self::bersihMapel($stored[$key]['kejuruan'] ?? [])]
                : ['umum' => $global['umum'], 'kejuruan' => $global['kejuruan']];
        }

        return $out;
    }

    /** Daftar mapel BERSIH bawaan kurikulum untuk tiap semester (tanpa dump global). */
    public static function mapelDasarPerSemester(): array
    {
        $out = [];
        foreach (range(1, 6) as $sem) {
            $out[$sem] = ['umum' => self::MAPEL_UMUM, 'kejuruan' => self::MAPEL_KEJURUAN];
        }

        return $out;
    }

    /** Semester yang sudah dipetakan eksplisit (mempunyai kunci di JSON). */
    public static function mapelSemesterTerpetakan(): array
    {
        $stored = self::mapelSemesterJson();
        $out = [];
        foreach (range(1, 6) as $sem) {
            $out[$sem] = array_key_exists((string) $sem, $stored);
        }

        return $out;
    }

    /** Cache singkatan mapel per request. */
    private static ?array $cacheSingkatan = null;

    /** Peta singkatan mapel {nama_mapel: singkatan}. */
    public static function singkatanMap(): array
    {
        if (self::$cacheSingkatan !== null) {
            return self::$cacheSingkatan;
        }

        $raw = self::pengaturan()->mapel_singkatan ?? null;
        $arr = is_string($raw) ? json_decode($raw, true) : (is_array($raw) ? $raw : []);
        $out = [];
        if (is_array($arr)) {
            foreach ($arr as $nama => $sing) {
                $nama = trim((string) $nama);
                $sing = trim((string) $sing);
                if ($nama !== '' && $sing !== '') {
                    $out[$nama] = $sing;
                }
            }
        }

        return self::$cacheSingkatan = $out;
    }

    /** Singkatan satu mapel; kosong bila belum diatur (pakai nama lengkap). */
    public static function singkatan(string $nama): string
    {
        return self::singkatanMap()[$nama] ?? '';
    }

    /** Simpan peta singkatan mapel (entri kosong dihapus). */
    public static function saveSingkatan(array $map): bool
    {
        if (!Table::exists('buku_induk_pengaturan')) {
            return false;
        }

        $clean = [];
        foreach ($map as $nama => $sing) {
            $nama = trim((string) $nama);
            $sing = trim((string) $sing);
            if ($nama !== '' && $sing !== '') {
                $clean[$nama] = $sing;
            }
        }

        $p = self::pengaturan();
        DB::table('buku_induk_pengaturan')->where('id', $p->id)->update([
            'mapel_singkatan' => json_encode($clean),
            'updated_at' => now(),
        ]);
        self::$cacheSingkatan = $clean;

        return true;
    }

    /** Kata sambung yang tidak dijadikan inisial singkatan. */
    private const KATA_ABAI = ['dan', 'atau', 'serta', 'di', 'ke', 'dari', 'yang', 'untuk', 'pada', 'dengan', 'the', 'of', 'and'];

    /**
     * Singkatan otomatis dari nama mapel.
     *
     * Multi-kata → inisial tiap kata (kata sambung dibuang); satu kata → huruf
     * konsonan unik. Contoh: "Matematika" → "MTK",
     * "Pendidikan Agama Islam dan Budi Pekerti" → "PAIBP".
     */
    public static function singkatanOtomatis(string $nama): string
    {
        $bersih = preg_replace('/[^A-Za-z0-9]+/', ' ', $nama) ?? '';
        $kata = array_values(array_filter(preg_split('/\s+/', trim($bersih)) ?: [], fn ($k) => $k !== ''));
        $kata = array_values(array_filter($kata, fn ($k) => !in_array(strtolower($k), self::KATA_ABAI, true)));

        if (!$kata) {
            return '';
        }

        if (count($kata) > 1) {
            $sing = '';
            foreach ($kata as $k) {
                $sing .= strtoupper(substr($k, 0, 1));
            }

            return substr($sing, 0, 12);
        }

        $satu = $kata[0];
        if (strlen($satu) <= 4) {
            return strtoupper($satu);
        }

        $sing = '';
        foreach (str_split(strtolower($satu)) as $h) {
            if (preg_match('/[a-z]/', $h) && preg_match('/[aeiou]/', $h)) {
                continue;
            }
            $up = strtoupper($h);
            if (strpos($sing, $up) === false) {
                $sing .= $up;
            }
            if (strlen($sing) >= 6) {
                break;
            }
        }

        return $sing !== '' ? $sing : strtoupper(substr($satu, 0, 3));
    }

    /**
     * Peta singkatan efektif (tersimpan bila ada, jika tidak dihitung otomatis).
     *
     * @param  array<int,string>  $namaList
     * @return array<string,string>
     */
    public static function singkatanEfektif(array $namaList): array
    {
        $stored = self::singkatanMap();
        $out = [];
        foreach ($namaList as $nama) {
            $nama = trim((string) $nama);
            if ($nama === '') {
                continue;
            }
            $out[$nama] = $stored[$nama] ?? self::singkatanOtomatis($nama);
        }

        return $out;
    }

    /** JSON pelaksanaan PKL per semester (daftar semester, urut). */
    private static function pklJson(): array
    {
        $out = [];
        $baca = function ($raw) {
            $arr = is_string($raw) ? json_decode($raw, true) : (is_array($raw) ? $raw : []);
            return is_array($arr) ? $arr : [];
        };

        foreach ($baca(self::pengaturan()->pkl_semester ?? null) as $s) {
            $s = (int) $s;
            if ($s >= 1 && $s <= 6) {
                $out[$s] = $s;
            }
        }
        // Cadangan data lama ({tingkat: semester}).
        if (!$out) {
            foreach ($baca(self::pengaturan()->pkl_tingkat ?? null) as $s) {
                $s = (int) $s;
                if ($s >= 1 && $s <= 6) {
                    $out[$s] = $s;
                }
            }
        }

        ksort($out);

        return array_values($out);
    }

    /** Cache pilihan PKL per request. */
    private static ?array $cachePklSemester = null;

    /**
     * Semester yang melaksanakan PKL.
     *
     * @return array<int,int> daftar semester 1..6 (urut)
     */
    public static function pklSemester(): array
    {
        if (self::$cachePklSemester !== null) {
            return self::$cachePklSemester;
        }

        return self::$cachePklSemester = self::pklJson();
    }

    /** Apakah semester ini melaksanakan PKL (semester terkunci: hanya mapel PKL). */
    public static function semesterPkl(int $semester): bool
    {
        return in_array($semester, self::pklSemester(), true);
    }

    /** Simpan pilihan Pelaksanaan PKL (daftar semester). */
    public static function savePklSemester(array $semesters): bool
    {
        if (!Table::exists('buku_induk_pengaturan')) {
            return false;
        }

        $clean = [];
        foreach ($semesters as $s) {
            $s = (int) $s;
            if ($s >= 1 && $s <= 6) {
                $clean[$s] = $s;
            }
        }
        ksort($clean);
        $clean = array_values($clean);

        $p = self::pengaturan();
        DB::table('buku_induk_pengaturan')->where('id', $p->id)->update([
            'pkl_semester' => json_encode($clean),
            'updated_at' => now(),
        ]);
        self::$cachePklSemester = $clean;

        return true;
    }

    /**
     * Ringkasan PKL per tingkat (turunan dari pilihan per semester).
     *
     * @return array<string,int|null> kunci '10'/'11'/'12', nilai semester 1..6 atau null.
     */
    public static function pklTingkat(): array
    {
        $sem = self::pklSemester();
        $out = [];
        foreach (self::TINGKAT_SEMESTER as $tingkat => $range) {
            $found = null;
            foreach ($range as $s) {
                if (in_array($s, $sem, true)) {
                    $found = $s;
                    break;
                }
            }
            $out[$tingkat] = $found;
        }

        return $out;
    }

    /** Simpan pemetaan mapel satu semester (menandai semester sebagai sudah dipetakan). */
    public static function saveMapelSemester(int $semester, array $umum, array $kejuruan): bool
    {
        if ($semester < 1 || $semester > 6 || !Table::exists('buku_induk_pengaturan')) {
            return false;
        }

        $stored = self::mapelSemesterJson();
        $stored[(string) $semester] = [
            'umum' => self::bersihMapel($umum),
            'kejuruan' => self::bersihMapel($kejuruan),
        ];

        $p = self::pengaturan();
        DB::table('buku_induk_pengaturan')->where('id', $p->id)->update([
            'mapel_semester' => json_encode($stored),
            'updated_at' => now(),
        ]);

        return true;
    }

    /**
     * Matriks nilai satu siswa untuk lembar cetak / modal atur nilai.
     *
     * @param  string  $akademik  'aktif' (tampilkan semua 6 semester) atau
     *                            'alumni' (hanya semester kelas akhir 5–6).
     *                            Nilai tidak tersimpan dikembalikan null (kosong).
     * @return array<int, array{nama:string, kelompok:string, nilai:array<int,float|null>, akhir:float|null, editable?:array<int,int>}>
     */
    public static function matriks($pesertaDidikId, string $akademik = 'aktif'): array
    {
        $pd = self::findPesertaDidik($pesertaDidikId);
        $kunciJurusan = BukuIndukJurusanService::kunciJurusan($pd);
        // Bila jurusan tidak terbaca dari baris ini (mis. alumni tanpa rombel),
        // coba baris lain dengan NISN sama (aktif/arsip) yang punya jejak rombel.
        if ($kunciJurusan === null) {
            foreach (self::pesertaDidikIdsByNisn($pesertaDidikId) as $altId) {
                if ((string) $altId === (string) $pesertaDidikId) {
                    continue;
                }
                $alt = self::findPesertaDidik($altId);
                $k = $alt ? BukuIndukJurusanService::kunciJurusan($alt) : null;
                if ($k !== null) {
                    $kunciJurusan = $k;
                    break;
                }
            }
        }
        $perSemester = BukuIndukJurusanService::mapelPerSemesterJurusan($kunciJurusan);
        $isAlumni = ($akademik === 'alumni');
        // Baris mapel SELALU disusun dari semester 1–6 agar susunan cetak sama
        // dengan hasil pemetaan (tab Maping). Batas alumni (kelas XII: semester
        // 5–6) hanya membatasi nilai yang boleh diisi/ditampilkan, bukan barisnya.
        $semesters = [1, 2, 3, 4, 5, 6];

        // Pelaksanaan PKL tingkat siswa ini: mapel PKL dipindah ke semester
        // pelaksanaannya, dan semester itu DIKUNCI — hanya nilai PKL yang bisa diisi.
        $tingkat = (string) ($pd->tingkat_pendidikan_id ?? $pd->tingkat_pendidikan_terakhir ?? '');
        $pklSem = $tingkat !== '' ? (self::pklTingkat()[$tingkat] ?? null) : null;
        $terkunci = [];
        $editableKhusus = [];
        if ($pklSem !== null) {
            $terkunci[$pklSem] = true;
            foreach (range(1, 6) as $s) {
                foreach (['umum', 'kejuruan'] as $grup) {
                    $perSemester[$s][$grup] = array_values(array_filter(
                        $perSemester[$s][$grup],
                        fn ($n) => $n !== self::MAPEL_PKL
                    ));
                }
            }
            $lst = $perSemester[$pklSem]['kejuruan'];
            if (!in_array(self::MAPEL_PKL, $lst, true)) {
                $lst[] = self::MAPEL_PKL;
            }
            $perSemester[$pklSem]['kejuruan'] = $lst;
            $editableKhusus[self::MAPEL_PKL] = [$pklSem];
        }

        // nilai tersimpan: [nama_mapel][semester] => nilai.
        // Dikumpulkan dari SEMUA id dengan NISN sama (aktif + arsip) agar nilai
        // tetap ikut walau siswa berpindah tabel / id berbeda.
        $tersimpan = [];
        if (Table::exists('buku_induk_nilai')) {
            $idsNilai = self::pesertaDidikIdsByNisn($pesertaDidikId);
            $rows = DB::table('buku_induk_nilai')
                ->whereIn('peserta_didik_id', $idsNilai ?: [$pesertaDidikId])
                ->get();
            foreach ($rows as $r) {
                $tersimpan[$r->nama_mata_pelajaran][(int) $r->semester] = (float) $r->nilai;
            }
        }

        // Urutan & kelompok baris mengikuti pemetaan mapel: dipindai semester 1 -> 6
        // (urutan baca tab Maping Mapel). Kelompok akhir diambil dari semester
        // TERTINGGI tempat mapel dipetakan (mis. Matematika/Bahasa Inggris dipetakan
        // umum di semester 1 tetapi kejuruan pada kelas XI-XII), sedangkan urutan
        // baris memakai kemunculan pertama agar stabil.
        $urutan = [];      // nama => kelompok (semester tertinggi yang memetakan)
        $urutanKe = [];    // nama => nomor urut kemunculan pertama
        $lastSem = [];
        $seq = 0;
        foreach ($semesters as $sem) {
            foreach (['umum', 'kejuruan'] as $kelompok) {
                foreach ($perSemester[$sem][$kelompok] as $nama) {
                    if (!isset($urutanKe[$nama])) {
                        $urutanKe[$nama] = $seq++;
                    }
                    if ($sem >= ($lastSem[$nama] ?? 0)) {
                        $lastSem[$nama] = $sem;
                        $urutan[$nama] = $kelompok;
                    }
                }
            }
        }
        // Kelompok umum dulu lalu kejuruan, masing-masing urut kemunculan pertama.
        $namaUmum = $namaKejuruan = [];
        foreach ($urutan as $nama => $kelompok) {
            if ($kelompok === 'umum') {
                $namaUmum[] = $nama;
            } else {
                $namaKejuruan[] = $nama;
            }
        }
        usort($namaUmum, fn ($a, $b) => $urutanKe[$a] <=> $urutanKe[$b]);
        usort($namaKejuruan, fn ($a, $b) => $urutanKe[$a] <=> $urutanKe[$b]);
        $urutan = [];
        foreach ($namaUmum as $nama) $urutan[$nama] = 'umum';
        foreach ($namaKejuruan as $nama) $urutan[$nama] = 'kejuruan';

        $hasil = [];
        foreach ($urutan as $nama => $kelompok) {
            $editableSem = [];
            $nilai = [];
            foreach ($semesters as $sem) {
                // Tampil bila mapel diajarkan pada semester ini di kelompok mana pun
                // (mapel seperti Matematika/Bahasa Inggris bisa pindah umum<->kejuruan
                // antar semester) dan semester itu tidak dikunci PKL.
                $diajarkan = in_array($nama, $perSemester[$sem]['umum'] ?? [], true)
                    || in_array($nama, $perSemester[$sem]['kejuruan'] ?? [], true);
                // Alumni hanya punya nilai kelas XII (semester 5–6); barisnya tetap tampil.
                $boleh = $diajarkan && !isset($terkunci[$sem]) && (!$isAlumni || $sem >= 5);
                if ($boleh) {
                    $editableSem[] = $sem;
                }
                $nilai[$sem] = $boleh ? ($tersimpan[$nama][$sem] ?? null) : null;
            }

            // Mapel PKL: hanya semester pelaksanaan tingkat siswa yang diisi, tetapi
            // nilai tersimpannya tetap ditampilkan walau semester itu dikunci PKL.
            if (isset($editableKhusus[$nama])) {
                $editableSem = array_values(array_intersect($editableKhusus[$nama], $semesters));
                foreach ($semesters as $sem) {
                    $nilai[$sem] = in_array($sem, $editableSem, true) ? ($tersimpan[$nama][$sem] ?? null) : null;
                }
            }

            $baris = [
                'nama' => $nama,
                'kelompok' => $kelompok,
                'nilai' => $nilai,
                'editable' => $editableSem,
                'akhir' => null,
            ];

            $terisi = array_filter($nilai, fn ($v) => $v !== null);
            $baris['akhir'] = $terisi ? round(array_sum($terisi) / count($terisi), 2) : null;
            $hasil[] = $baris;
        }

        // Nilai yang SUDAH tersimpan untuk mapel yang tidak ada di pemetaan saat ini
        // tetap ditampilkan (jangan hilang saat pemetaan diubah / nama mapel bergeser).
        foreach ($tersimpan as $nama => $perSem) {
            if (isset($urutan[$nama]) || !array_filter($perSem, fn ($v) => $v !== null)) {
                continue;
            }
            $editableSem = [];
            $nilai = [];
            foreach ($semesters as $sem) {
                $ada = ($perSem[$sem] ?? null) !== null;
                $boleh = $ada && !isset($terkunci[$sem]) && (!$isAlumni || $sem >= 5);
                if ($boleh) {
                    $editableSem[] = $sem;
                }
                $nilai[$sem] = $boleh ? $perSem[$sem] : null;
            }
            if (!$nilai[5] && !$nilai[6] && $isAlumni) {
                continue; // alumni: nilai di luar kelas XII tak ditampilkan
            }
            $terisi = array_filter($nilai, fn ($v) => $v !== null);
            $hasil[] = [
                'nama' => $nama,
                'kelompok' => in_array($nama, self::MAPEL_UMUM, true) ? 'umum' : 'kejuruan',
                'nilai' => $nilai,
                'editable' => $editableSem,
                'akhir' => $terisi ? round(array_sum($terisi) / count($terisi), 2) : null,
            ];
        }

        return $hasil;
    }

    /** Rentang nilai sah (e-Rapor): 10–100. */
    public const NILAI_MIN = 10.0;
    public const NILAI_MAX = 100.0;

    /** Keterangan rentang nilai untuk pesan validasi. */
    public static function rentangNilai(): string
    {
        return number_format(self::NILAI_MIN, 2, '.', '') . ' s.d ' . number_format(self::NILAI_MAX, 2, '.', '');
    }

    /**
     * Normalisasi & validasi input nilai.
     *
     * @return array{ok:bool, nilai:float|null, pesan:string|null} `nilai` null = hapus.
     *         `ok` false bila bukan angka atau di luar rentang 10–100.
     */
    public static function nilaiSah($val): array
    {
        $val = is_string($val) ? str_replace(',', '.', trim($val)) : $val;
        if ($val === '' || $val === null) {
            return ['ok' => true, 'nilai' => null, 'pesan' => null];
        }
        if (!is_numeric($val)) {
            return ['ok' => false, 'nilai' => null, 'pesan' => 'bukan angka'];
        }
        $f = (float) $val;
        if ($f < self::NILAI_MIN || $f > self::NILAI_MAX) {
            return ['ok' => false, 'nilai' => null, 'pesan' => 'di luar rentang ' . self::rentangNilai()];
        }

        return ['ok' => true, 'nilai' => $f, 'pesan' => null];
    }

    /**
     * Impor nilai dari baris Excel.
     *
     * Mendukung dua format:
     *  1. Lebar (template baru): NISN, Nama Mata Pelajaran, Semester 1..6 (satu baris per mapel).
     *  2. Panjang (format lama): NISN, Nama Mata Pelajaran, Semester, Nilai.
     *
     * @return array{imported:int, skipped:int, errors:array<int,string>}
     */
    public static function importRows(array $rows): array
    {
        $imported = 0;
        $skipped = 0;
        $errors = [];

        if (!Table::exists('buku_induk_nilai') || !Table::exists('peserta_didik')) {
            return ['imported' => 0, 'skipped' => 0, 'errors' => ['Tabel nilai/peserta didik belum tersedia.']];
        }

        $nisnMap = DB::table('peserta_didik')
            ->whereNotNull('nisn')
            ->pluck('peserta_didik_id', 'nisn');

        $extract = function (array $row, array $keys, int $fallback) {
            foreach ($keys as $k) {
                if (isset($row[$k]) && trim((string) $row[$k]) !== '') {
                    return trim((string) $row[$k]);
                }
            }
            $vals = array_values($row);
            return isset($vals[$fallback]) ? trim((string) $vals[$fallback]) : '';
        };

        // Resolusi nama mapel: utamakan kolom header "Nama Mata Pelajaran"; jika tidak ada,
        // cari kolom yang mengandung kata 'pelajaran'/'mapel'/'mata' (tahan terhadap kolom
        // tambahan Nama & Kelas), baru terakhir fallback posisi.
        $mapelValue = function (array $row) use ($extract) {
            $val = $extract($row, ['nama_mata_pelajaran', 'mata_pelajaran', 'mapel'], -1);
            if ($val !== '') {
                return $val;
            }
            foreach ($row as $k => $v) {
                if (strpos($k, '__col_') === 0) {
                    continue;
                }
                if (preg_match('/(pelajaran|mapel|mata)/i', $k) && trim((string) $v) !== '') {
                    return trim((string) $v);
                }
            }
            return '';
        };

        // Ambil nilai sel berdasarkan nama kolom semester (mis. "semester 1" / "semester_1" / "s1").
        // Bila kolom bernama ada, nilainya dipercaya (kosong = belum diisi). Format lama
        // (Semester + Nilai tanpa kolom semester 1..6) ditangani pada cabang khusus di bawah.
        $semesterValue = function (array $row, int $sem) {
            $keys = [
                'semester_' . $sem, 'semester ' . $sem, 'semester' . $sem,
                'sem_' . $sem, 'sem ' . $sem, 'sem' . $sem, 's' . $sem,
            ];
            foreach ($keys as $k) {
                if (array_key_exists($k, $row)) {
                    return trim((string) $row[$k]);
                }
            }
            return '';
        };

        DB::transaction(function () use ($rows, $nisnMap, $extract, $mapelValue, $semesterValue, &$imported, &$skipped, &$errors) {
            foreach ($rows as $idx => $row) {
                $rowNum = $idx + 2;
                $nisn = preg_replace('/[^0-9]/', '', $extract($row, ['nisn'], 0));
                $mapel = $mapelValue($row);

                if ($nisn === '' || $mapel === '') {
                    $skipped++;
                    $errors[] = "Baris {$rowNum}: data tidak lengkap (NISN/Mapel).";
                    continue;
                }

                $pdId = $nisnMap[$nisn] ?? null;
                if (!$pdId) {
                    $skipped++;
                    $errors[] = "Baris {$rowNum}: NISN {$nisn} tidak ditemukan.";
                    continue;
                }

                // Kumpulkan nilai per semester. Format lebar (6 kolom) & panjang (kolom tunggal) sama-sama tertangani:
                // format panjang akan mengisi hanya satu semester (kolom semester + nilai).
                $values = [];
                foreach ([1, 2, 3, 4, 5, 6] as $sem) {
                    $raw = $semesterValue($row, $sem);
                    if ($raw !== '') {
                        $values[$sem] = $raw;
                    }
                }

                // Format panjang: "Semester" + "Nilai"
                if (empty($values)) {
                    $semester = (int) $extract($row, ['semester', 'smt'], 2);
                    $nilaiRaw = $extract($row, ['nilai', 'score'], 3);
                    if ($semester >= 1 && $semester <= 6 && $nilaiRaw !== '') {
                        $values[$semester] = $nilaiRaw;
                    }
                }

                if (empty($values)) {
                    $skipped++;
                    $errors[] = "Baris {$rowNum}: tidak ada nilai semester yang terisi.";
                    continue;
                }

                foreach ($values as $semester => $nilai) {
                    $cek = self::nilaiSah($nilai);
                    if (!$cek['ok']) {
                        $errors[] = "Baris {$rowNum}: semester {$semester} {$cek['pesan']} (wajib " . self::rentangNilai() . ').';
                        continue;
                    }
                    DB::table('buku_induk_nilai')->updateOrInsert(
                        ['peserta_didik_id' => $pdId, 'nama_mata_pelajaran' => $mapel, 'semester' => $semester],
                        ['nilai' => $cek['nilai'], 'kelompok' => 'umum', 'tingkat' => (string) (($semester + 1) >> 1), 'updated_at' => now(), 'created_at' => now()]
                    );
                    $imported++;
                }
            }
        });

        return ['imported' => $imported, 'skipped' => $skipped, 'errors' => array_slice($errors, 0, 10)];
    }
}
