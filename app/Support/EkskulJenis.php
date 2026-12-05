<?php

namespace App\Support;

/**
 * Daftar Jenis Ekstrakurikuler standar Dapodik.
 * Sumber tunggal agar dropdown & validasi konsisten.
 */
class EkskulJenis
{
    /** @return array<int, string> */
    public static function list(): array
    {
        return [
            'Bahasa',
            'Karya Ilmiah Remaja/ Sains (KIR)',
            'Kerohanian',
            'Komputer dan Teknologi',
            'Olahraga/ Beladiri',
            'Otomotif/ Bengkel/ Bikers',
            'Palang Merah Remaja (PMR)',
            'Paskibra',
            'Patroli Keamanan Sekolah (PKS)',
            'Pencinta Alam',
            'Pramuka',
            'Seni Media, Jurnalistik, Fotografi',
            'Seni Musik',
            'Seni Tari dan Peran',
            'Tanggap Bencana',
            'Unit Kesehatan Sekolah (UKS)',
            'Wirausaha/ Koperasi/ keterampilan produktif',
        ];
    }

    public static function isValid(?string $jenis): bool
    {
        return in_array((string) $jenis, self::list(), true);
    }
}
