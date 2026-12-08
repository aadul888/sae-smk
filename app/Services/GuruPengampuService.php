<?php

namespace App\Services;

use App\Models\JadwalPengaturan;
use App\Support\Table;
use Illuminate\Support\Facades\DB;

/**
 * Konteks kelas yang diajar seorang guru (jadwal KBM + pembelajaran).
 */
class GuruPengampuService
{
    /**
     * Rombel yang diajar guru: gabungan jadwal KBM (hari ini s.d. 30 hari ke depan) dan tabel pembelajaran.
     *
     * @return array{rombelIds: array<int, string>, rombelNames: array<int, string>, kelasIds: array<int, string>, mapelNames: array<int, string>}
     */
    public static function konteks(?string $ptkId): array
    {
        $kosong = ['rombelIds' => [], 'rombelNames' => [], 'kelasIds' => [], 'mapelNames' => []];
        if (!$ptkId) {
            return $kosong;
        }

        $rombelIds = [];

        if (Table::exists('jadwal_kbm')) {
            $jq = DB::table('jadwal_kbm')
                ->where('is_active', true)
                ->where('ptk_id', $ptkId)
                ->whereNotNull('rombongan_belajar_id');
            if ($mode = JadwalPengaturan::getModeAktif()) {
                $jq->where('sumber', $mode);
            }
            $rombelIds = array_merge($rombelIds, $jq->distinct()->pluck('rombongan_belajar_id')->all());
        }

        if (Table::exists('pembelajaran')) {
            $rombelIds = array_merge(
                $rombelIds,
                DB::table('pembelajaran')->where('ptk_id', $ptkId)->distinct()->pluck('rombongan_belajar_id')->all()
            );
        }

        $rombelIds = array_values(array_unique(array_filter($rombelIds)));
        if (empty($rombelIds) || !Table::exists('rombongan_belajar')) {
            return $kosong;
        }

        $rombels = DB::table('rombongan_belajar')
            ->whereIn('rombongan_belajar_id', $rombelIds)
            ->select('rombongan_belajar_id', 'nama')
            ->get();

        $kelasIds = [];
        foreach ($rombels as $r) {
            if (preg_match('/^([0-9]+)/', trim((string) $r->nama), $m)) {
                $kelasIds[] = $m[1];
            }
        }

        $mapelNames = [];
        if (Table::exists('pembelajaran')) {
            $mapelNames = DB::table('pembelajaran')
                ->where('ptk_id', $ptkId)
                ->whereNotNull('nama_mata_pelajaran')
                ->distinct()
                ->pluck('nama_mata_pelajaran')
                ->filter()
                ->values()
                ->all();
        }

        return [
            'rombelIds'   => $rombelIds,
            'rombelNames' => $rombels->pluck('nama')->filter()->values()->all(),
            'kelasIds'    => array_values(array_unique($kelasIds)),
            'mapelNames'  => $mapelNames,
        ];
    }
}
