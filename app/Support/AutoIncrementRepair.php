<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Pastikan setiap kolom `id` yang semestinya AUTO_INCREMENT kembali memiliki
 * properti itu.
 *
 * Latar belakang: impor dump SQL manual (phpMyAdmin/mysqldump) yang berhenti di
 * tengah — mis. karena `DEFAULT curdate()` tanpa kurung yang ditolak MySQL 8.x —
 * membuat perintah `ALTER TABLE ... MODIFY id ... AUTO_INCREMENT` di bagian akhir
 * dump tidak ikut berjalan. Akibatnya kolom `id` tetap ada sebagai PRIMARY KEY
 * tetapi tanpa AUTO_INCREMENT, dan setiap INSERT dari aplikasi gagal dengan:
 *
 *   SQLSTATE[HY000]: General error: 1364 Field 'id' doesn't have a default value
 *
 * Kelas ini memindai seluruh tabel dan menambahkan kembali AUTO_INCREMENT pada
 * kolom `id` yang memenuhi syarat: bertipe integer, merupakan PRIMARY KEY
 * tunggal, dan belum AUTO_INCREMENT.
 */
final class AutoIncrementRepair
{
    /**
     * Tabel konfigurasi baris-tunggal yang memang dirancang tanpa AUTO_INCREMENT
     * (id selalu 1). Sengaja tidak disentuh.
     *
     * @var string[]
     */
    private const EXCLUDED = [
        'settings',
        'presensi_pengaturan',
    ];

    /**
     * Perbaiki semua tabel yang kolom `id`-nya kehilangan AUTO_INCREMENT.
     *
     * @return string[] Nama tabel yang diperbaiki.
     */
    public static function ensureAll(): array
    {
        $database = DB::getDatabaseName();
        $repaired = [];

        // Kandidat: kolom `id` bertipe integer, belum AUTO_INCREMENT, dan
        // merupakan bagian dari PRIMARY KEY.
        $rows = DB::select(
            "SELECT c.TABLE_NAME AS tbl, c.COLUMN_TYPE AS coltype
               FROM information_schema.COLUMNS c
               JOIN information_schema.TABLE_CONSTRAINTS tc
                 ON tc.TABLE_SCHEMA = c.TABLE_SCHEMA
                AND tc.TABLE_NAME = c.TABLE_NAME
                AND tc.CONSTRAINT_TYPE = 'PRIMARY KEY'
               JOIN information_schema.KEY_COLUMN_USAGE k
                 ON k.TABLE_SCHEMA = c.TABLE_SCHEMA
                AND k.TABLE_NAME = c.TABLE_NAME
                AND k.CONSTRAINT_NAME = tc.CONSTRAINT_NAME
               WHERE c.TABLE_SCHEMA = ?
                 AND c.TABLE_NAME NOT IN ('migrations')
                 AND c.COLUMN_NAME = 'id'
                 AND c.COLUMN_TYPE LIKE '%int%'
                 AND (c.EXTRA IS NULL OR c.EXTRA NOT LIKE '%auto_increment%')
               GROUP BY c.TABLE_NAME, c.COLUMN_TYPE
              HAVING COUNT(*) = 1",
            [$database]
        );

        foreach ($rows as $row) {
            $table = $row->tbl;
            if (in_array($table, self::EXCLUDED, true)) {
                continue;
            }
            if (!Schema::hasTable($table)) {
                continue;
            }

            // Pastikan `id` memang satu-satunya kolom PRIMARY KEY.
            $pk = DB::selectOne(
                "SELECT COUNT(*) AS c
                   FROM information_schema.KEY_COLUMN_USAGE
                  WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?
                    AND CONSTRAINT_NAME = 'PRIMARY'",
                [$database, $table]
            );
            if (!$pk || (int) $pk->c !== 1) {
                continue;
            }

            // Jika ada baris dengan id = 0, geser ke NULL-safe: MySQL menolak dua
            // baris auto_increment bernilai 0, jadi biarkan apa adanya (jarang).
            DB::statement(
                "ALTER TABLE `{$table}` MODIFY `id` {$row->coltype} NOT NULL AUTO_INCREMENT"
            );
            $repaired[] = $table;
        }

        return $repaired;
    }
}
