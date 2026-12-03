<?php

namespace App\Support;

/**
 * Pemetaan golongan Kartu Inventaris Barang (KIB) A–F.
 *
 * KIB memakai sumber data yang sama dengan KIR (`sarpras_aset`), hanya beda
 * sudut pandang: KIR = per ruangan, KIB = per golongan barang lintas ruangan.
 * Karena itu golongan diturunkan dari `kategori` (tidak ada kolom baru DB).
 */
final class KibGolongan
{
    /** Label resmi golongan barang (Permendagri/BMN). */
    public const LABELS = [
        'A' => 'Tanah',
        'B' => 'Peralatan dan Mesin',
        'C' => 'Gedung dan Bangunan',
        'D' => 'Jalan, Irigasi, dan Jaringan',
        'E' => 'Aset Tetap Lainnya',
        'F' => 'Konstruksi Dalam Pengerjaan',
    ];

    /** Kategori `sarpras_aset` -> golongan KIB. Kategori tak dikenal -> E. */
    private const KATEGORI_MAP = [
        'Elektronik' => 'B',
        'Mebel/Furnitur' => 'B',
        'Kendaraan' => 'B',
        'Alat Peraga' => 'B',
        'Mesin' => 'B',
        'Lainnya' => 'E',
    ];

    public static function dariKategori(?string $kategori): string
    {
        return self::KATEGORI_MAP[$kategori] ?? 'E';
    }

    public static function label(string $golongan): string
    {
        return self::LABELS[$golongan] ?? 'Lainnya';
    }

    public static function valid(string $golongan): bool
    {
        return array_key_exists(strtoupper($golongan), self::LABELS);
    }
}
