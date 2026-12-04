<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Perbaikan drift skema: kolom `id` pada tabel meta kehilangan properti
 * AUTO_INCREMENT (mis. akibat impor/restore dump lama atau tabel dibuat manual),
 * sehingga setiap INSERT baris baru gagal dengan:
 *   SQLSTATE[HY000]: General error: 1364 Field 'id' doesn't have a default value
 *
 * Migrasi pembuat tabel memakai guard `Schema::hasTable()`; pada instalasi yang
 * tabelnya sudah ada sejak awal, koreksi tidak pernah ikut dijalankan. Migrasi
 * ini memastikan `id` kembali AUTO_INCREMENT untuk instalasi tersebut.
 */
return new class extends Migration
{
    /** @var string[] */
    private array $tables = [
        'sekolah_meta',
        'peserta_didik_meta',
        'jurusan_meta',
        'gtk_meta',
    ];

    public function up(): void
    {
        foreach ($this->tables as $table) {
            $this->ensureAutoIncrement($table);
        }
    }

    public function down(): void
    {
        // Tidak ada yang dibalik: AUTO_INCREMENT adalah keadaan skema yang benar.
    }

    private function ensureAutoIncrement(string $table): void
    {
        if (!Schema::hasTable($table) || !Schema::hasColumn($table, 'id')) {
            return;
        }

        $column = DB::selectOne(
            'SELECT EXTRA, COLUMN_TYPE FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?',
            [$table, 'id']
        );

        if (!$column || str_contains(strtolower((string) $column->EXTRA), 'auto_increment')) {
            return;
        }

        // Hanya benar jika `id` masih menjadi PRIMARY KEY (sesuai skema migrasi awal).
        $primary = DB::selectOne(
            'SELECT COLUMN_NAME FROM information_schema.KEY_COLUMN_USAGE
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?
               AND CONSTRAINT_NAME = ? AND COLUMN_NAME = ?',
            [$table, 'PRIMARY', 'id']
        );

        if (!$primary) {
            return;
        }

        DB::statement("ALTER TABLE `{$table}` MODIFY `id` {$column->COLUMN_TYPE} NOT NULL AUTO_INCREMENT");
    }
};
