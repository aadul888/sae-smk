<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Sumber daftar pembelajaran untuk penyusunan jadwal KBM.
 *
 * - `dapodik` : tabel `pembelajaran` hasil tarik data Dapodik.
 * - `analisis`: tabel `pembelajaran_analisis` (rencana jam mengajar manual SAE).
 *
 * Baris analisis dipakai di jadwal lewat ID semu `ANL-{id}` sehingga tabel
 * `jadwal_kbm` tidak perlu berubah skema.
 */
final class PembelajaranSumber
{
    public const DAPODIK = 'dapodik';

    public const ANALISIS = 'analisis';

    public const PREFIX = 'ANL-';

    public static function normalisasi(?string $sumber): string
    {
        return $sumber === self::ANALISIS ? self::ANALISIS : self::DAPODIK;
    }

    public static function isAnalisis(?string $pembelajaranId): bool
    {
        return is_string($pembelajaranId) && str_starts_with($pembelajaranId, self::PREFIX);
    }

    public static function kodeAnalisis(int $id): string
    {
        return self::PREFIX . $id;
    }

    /**
     * Ambil satu baris pembelajaran dari sumber yang sesuai (dipakai saat simpan jadwal).
     */
    public static function resolve(?string $pembelajaranId): ?object
    {
        if (!$pembelajaranId) {
            return null;
        }

        if (!self::isAnalisis($pembelajaranId)) {
            return DB::table('pembelajaran')->where('pembelajaran_id', $pembelajaranId)->first();
        }

        $row = DB::table('pembelajaran_analisis')->where('id', (int) substr($pembelajaranId, strlen(self::PREFIX)))->first();
        if (!$row) {
            return null;
        }

        $row->pembelajaran_id = $pembelajaranId;
        $row->mata_pelajaran_id_str = $row->nama_mata_pelajaran;

        return $row;
    }

    /**
     * Daftar pembelajaran per rombel dari sumber terpilih.
     */
    public static function listByRombel(string $rombelId, string $sumber = self::DAPODIK): array
    {
        if (self::normalisasi($sumber) === self::ANALISIS) {
            return DB::table('pembelajaran_analisis as p')
                ->leftJoin('gtk as g', 'p.ptk_id', '=', 'g.ptk_id')
                ->where('p.rombongan_belajar_id', $rombelId)
                ->select(
                    'p.id',
                    'p.mata_pelajaran_id',
                    'p.rombongan_belajar_id',
                    'p.nama_mata_pelajaran',
                    'p.jam_mengajar_per_minggu',
                    'p.ptk_id',
                    'g.nama as nama_guru',
                    'g.nip as nip_guru',
                    DB::raw('1 as jenis_rombel')
                )
                ->orderBy('p.nama_mata_pelajaran')
                ->get()
                ->map(function ($row) {
                    $row->pembelajaran_id = self::kodeAnalisis((int) $row->id);
                    $row->is_pilihan = false;
                    return $row;
                })
                ->all();
        }

        return DB::table('pembelajaran as p')
            ->leftJoin('gtk as g', 'p.ptk_id', '=', 'g.ptk_id')
            ->leftJoin('rombongan_belajar as r', 'p.rombongan_belajar_id', '=', 'r.rombongan_belajar_id')
            ->where('p.rombongan_belajar_id', $rombelId)
            ->select(
                'p.pembelajaran_id',
                'p.mata_pelajaran_id',
                'p.rombongan_belajar_id',
                DB::raw('COALESCE(p.nama_mata_pelajaran, p.mata_pelajaran_id_str, "-") as nama_mata_pelajaran'),
                'p.jam_mengajar_per_minggu',
                'p.ptk_id',
                'g.nama as nama_guru',
                'g.nip as nip_guru',
                'r.jenis_rombel'
            )
            ->orderBy('p.nama_mata_pelajaran')
            ->get()
            ->all();
    }
}
