<?php

namespace App\Support;

/**
 * Normalisasi dump SQL (mis. hasil ekspor phpMyAdmin / mysqldump lama) sebelum
 * diimpor, agar tetap valid di MySQL 8.0.13+ / MariaDB 10.2+.
 *
 * Masalah yang ditangani: ekspresi DEFAULT berupa fungsi TANPA tanda kurung,
 * seperti `DEFAULT curdate()` atau `DEFAULT CURRENT_DATE`, ditolak oleh
 * MySQL 8.x dengan galat 1064:
 *
 *   You have an error in your SQL syntax ... near 'curdate()'
 *
 * Bila impor berhenti pada statement tersebut, perintah `ALTER TABLE ... MODIFY
 * id ... AUTO_INCREMENT` di bagian akhir dump ikut tidak jalan sehingga kolom
 * `id` kehilangan AUTO_INCREMENT — yang kemudian muncul sebagai error 1364
 * ("Field 'id' doesn't have a default value") saat aplikasi menyisipkan baris.
 *
 * Perbaikan: bungkus ekspresi default fungsi dengan tanda kurung, mis.
 * `DEFAULT (curdate())`, sesuai syarat MySQL untuk default berbentuk ekspresi.
 */
final class SqlDumpNormalizer
{
    /**
     * Fungsi/waktu sistem yang bila dipakai sebagai DEFAULT wajib ber-kurung.
     * Literal (angka, string) dan `NULL` sengaja tidak disentuh.
     *
     * Urutan penting: alternatif terpanjang HARUS lebih dulu agar
     * `CURRENT_TIMESTAMP` tidak dicocokkan sebagai `CURRENT_TIME` + "STAMP".
     */
    private const FUNCTIONS = 'CURRENT_TIMESTAMP|CURRENT_DATE|CURRENT_TIME|LOCALTIMESTAMP|LOCALTIME|UTC_TIMESTAMP|UTC_DATE|UTC_TIME|CURDATE|CURTIME|NOW';

    /**
     * Bungkus DEFAULT fungsi tanpa kurung menjadi ber-kurung.
     */
    public static function normalize(string $sql): string
    {
        // (?!\()  : lewati yang sudah ber-kurung, mis. `DEFAULT (CURRENT_DATE)`.
        // (?![A-Z_]) : pastikan nama fungsi berakhir utuh (bukan prefix fungsi lain).
        // (\([^()]*\))? : opsional menangkap presisi, mis. `CURRENT_TIMESTAMP(6)`.
        $pattern = '/\bDEFAULT\s+(?!\()(' . self::FUNCTIONS . ')(?![A-Z_])(\s*\([^()]*\))?/i';

        return (string) preg_replace($pattern, 'DEFAULT ($1$2)', $sql);
    }
}
