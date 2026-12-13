<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Singkatan kode mata pelajaran dari namanya (tanpa kode nasional/Dapodik).
 * Contoh: "Pendidikan Agama dan Budi Pekerti" → "PABP".
 */
final class SingkatanMapel
{
    /** Kata penghubung yang tidak dijadikan huruf singkatan. */
    private const ABAI = [
        'dan', 'atau', 'serta', 'di', 'ke', 'dari', 'untuk', 'pada', 'yang',
        'dalam', 'the', 'of', 'and',
    ];

    public static function dari(string $nama): string
    {
        $kata = preg_split('/[^\p{L}\p{N}]+/u', $nama, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        if (count($kata) === 1) {
            $kode = mb_substr(mb_strtoupper($kata[0]), 0, 3);
        } else {
            $kode = '';
            foreach ($kata as $k) {
                if (in_array(mb_strtolower($k), self::ABAI, true)) {
                    continue;
                }
                $kode .= mb_strtoupper(mb_substr($k, 0, 1));
            }
        }

        if ($kode === '') {
            $kode = mb_strtoupper(mb_substr(trim($nama), 0, 3));
        }

        return mb_substr($kode, 0, 10);
    }

    /**
     * Singkatan unik terhadap baris lain (`kecualiId` dipakai saat mengubah).
     */
    public static function unik(string $nama, ?int $kecualiId = null): string
    {
        $dasar = self::dari($nama);
        $kode = $dasar;
        $i = 1;

        while (DB::table('referensi_mapel')
            ->where('mata_pelajaran_id', $kode)
            ->when($kecualiId, fn($q) => $q->where('id', '!=', $kecualiId))
            ->exists()) {
            $kode = mb_substr($dasar, 0, 8) . ++$i;
        }

        return $kode;
    }
}
