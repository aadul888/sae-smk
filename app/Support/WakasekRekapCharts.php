<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Chart rekap sekolah (GTK & Peserta Didik) untuk dashboard Wakasek.
 *
 * Dipisah dari `WakasekMetricsService` (batas ukuran file) — murni agregasi
 * turunan, tanpa tabel baru. Skala sekolah (tidak dibatasi jurusan).
 *
 * Kontrak tiap chart: array{id,type,title,labels,datasets[]}.
 */
class WakasekRekapCharts
{
    /** Rekap GTK (status kepegawaian, kelompok, jenis kelamin) + rekap Peserta Didik. */
    public static function all(): array
    {
        return array_merge(self::gtk(), self::pesertaDidik());
    }

    /** Rekap GTK: status kepegawaian (PNS/PPPK/PPPK PW), Guru vs Tendik, jenis kelamin. */
    public static function gtk(): array
    {
        $charts = [];

        if (! Table::exists('gtk') || DB::table('gtk')->count() === 0) {
            return $charts;
        }

        $status = DB::table('gtk')
            ->selectRaw("COALESCE(NULLIF(TRIM(status_kepegawaian_id_str),''),'Belum Diisi') as k, COUNT(*) as jml")
            ->groupBy('k')->orderByDesc('jml')->get();
        $charts[] = [
            'id' => 'chartGtkStatus',
            'type' => 'doughnut',
            'title' => 'Rekap GTK: Status Kepegawaian',
            'labels' => $status->pluck('k')->all(),
            'datasets' => [[
                'label' => 'Pegawai',
                'data' => $status->pluck('jml')->map(fn ($v) => (int) $v)->all(),
                'colors' => ['#6366f1', '#10b981', '#f59e0b', '#ef4444', '#06b6d4', '#8b5cf6', '#ec4899'],
            ]],
        ];

        $kelompok = DB::table('gtk')
            ->selectRaw("CASE WHEN jenis_ptk_id_str LIKE '%Guru%' OR jenis_ptk_id_str LIKE '%Kepala Sekolah%' OR jenis_ptk_id_str IS NULL OR jenis_ptk_id_str='' THEN 'Guru' ELSE 'Tendik' END as k, COUNT(*) as jml")
            ->groupBy('k')->orderBy('k')->get();
        $charts[] = [
            'id' => 'chartGtkKelompok',
            'type' => 'doughnut',
            'title' => 'Rekap GTK: Guru vs Tendik',
            'labels' => $kelompok->pluck('k')->all(),
            'datasets' => [[
                'label' => 'Pegawai',
                'data' => $kelompok->pluck('jml')->map(fn ($v) => (int) $v)->all(),
                'colors' => ['#6366f1', '#f59e0b'],
            ]],
        ];

        $charts[] = self::gender('gtk', 'chartGtkGender', 'Rekap GTK: Jenis Kelamin');

        return $charts;
    }

    /** Rekap Peserta Didik: jenis kelamin, agama, per tingkat, per jurusan. */
    public static function pesertaDidik(): array
    {
        $charts = [];

        if (! Table::exists('peserta_didik') || DB::table('peserta_didik')->count() === 0) {
            return $charts;
        }

        $charts[] = self::gender('peserta_didik', 'chartPdGender', 'Rekap Peserta Didik: Jenis Kelamin');

        $agama = DB::table('peserta_didik')
            ->selectRaw("COALESCE(NULLIF(TRIM(agama_id_str),''),'Belum Diisi') as k, COUNT(*) as jml")
            ->groupBy('k')->orderByDesc('jml')->get();
        $charts[] = [
            'id' => 'chartPdAgama',
            'type' => 'doughnut',
            'title' => 'Rekap Peserta Didik: Agama',
            'labels' => $agama->pluck('k')->all(),
            'datasets' => [[
                'label' => 'Siswa',
                'data' => $agama->pluck('jml')->map(fn ($v) => (int) $v)->all(),
                'colors' => ['#6366f1', '#10b981', '#f59e0b', '#ef4444', '#06b6d4', '#8b5cf6', '#ec4899'],
            ]],
        ];

        $tingkat = DB::table('peserta_didik')
            ->selectRaw("COALESCE(NULLIF(TRIM(tingkat_pendidikan_id),''),'0') as k, COUNT(*) as jml")
            ->groupBy('k')->orderBy('k')->get();
        $charts[] = [
            'id' => 'chartPdTingkat',
            'type' => 'bar',
            'title' => 'Rekap Peserta Didik: Per Tingkat',
            'labels' => $tingkat->pluck('k')->map(fn ($v) => ((int) $v === 0) ? 'Tanpa Kelas' : (string) (int) $v)->all(),
            'datasets' => [[
                'label' => 'Siswa',
                'data' => $tingkat->pluck('jml')->map(fn ($v) => (int) $v)->all(),
                'color' => '#10b981',
            ]],
        ];

        // Per jurusan (program keahlian), digabung agar kelas X/XI/XII satu jurusan menyatu.
        if (Table::exists('rombongan_belajar')) {
            $raw = DB::table('rombongan_belajar as rb')
                ->join('peserta_didik as pd', 'rb.rombongan_belajar_id', '=', 'pd.rombongan_belajar_id')
                ->selectRaw("rb.jurusan_id as kode, COALESCE(rb.jurusan_id_str,'Umum') as nama, COUNT(pd.peserta_didik_id) as total")
                ->groupBy('rb.jurusan_id', 'rb.jurusan_id_str')
                ->get();
            $merged = collect(ProgramKeahlian::mergeRows($raw))->sortByDesc('total')->values();

            if ($merged->isNotEmpty()) {
                $singkatanMap = Table::exists('jurusan_meta')
                    ? DB::table('jurusan_meta')->whereNotNull('singkatan')->where('singkatan', '<>', '')->pluck('singkatan', 'jurusan_id')
                    : collect();

                $charts[] = [
                    'id' => 'chartPdJurusan',
                    'type' => 'bar',
                    'title' => 'Sebaran Peserta Didik per Jurusan',
                    'labels' => $merged->map(function ($item) use ($singkatanMap) {
                        $singkatan = $singkatanMap->get($item['kode']);
                        foreach ($item['ids'] as $id) {
                            if (empty($singkatan)) $singkatan = $singkatanMap->get($id);
                        }
                        return $singkatan ?: $item['nama'];
                    })->all(),
                    'datasets' => [[
                        'label' => 'Siswa',
                        'data' => $merged->pluck('total')->map(fn ($v) => (int) $v)->all(),
                        'color' => '#6366f1',
                    ]],
                ];
            }
        }

        return $charts;
    }

    /** Chart doughnut jenis kelamin L/P dari tabel apa pun yang punya kolom jenis_kelamin. */
    public static function gender(string $table, string $id, string $title): array
    {
        $rows = DB::table($table)
            ->selectRaw("CASE WHEN UPPER(jenis_kelamin)='P' THEN 'Perempuan' ELSE 'Laki-laki' END as k, COUNT(*) as jml")
            ->groupBy('k')->orderBy('k')->get();

        return [
            'id' => $id,
            'type' => 'doughnut',
            'title' => $title,
            'labels' => $rows->pluck('k')->all(),
            'datasets' => [[
                'label' => 'Jumlah',
                'data' => $rows->pluck('jml')->map(fn ($v) => (int) $v)->all(),
                'colors' => ['#6366f1', '#ec4899'],
            ]],
        ];
    }
}
