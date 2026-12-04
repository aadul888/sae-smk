<?php

use Illuminate\Database\Migrations\Migration;
use App\Support\AutoIncrementRepair;

/**
 * Perbaikan menyeluruh: pastikan SETIAP kolom `id` (integer, PRIMARY KEY tunggal)
 * kembali AUTO_INCREMENT.
 *
 * Menggantikan pendekatan daftar-tabel manual pada migrasi sebelumnya: daftar
 * itu tidak menangkap tabel lain (mis. `formulir`) yang juga kehilangan
 * AUTO_INCREMENT ketika impor dump SQL berhenti di tengah. Dampaknya sama:
 *
 *   SQLSTATE[HY000]: General error: 1364 Field 'id' doesn't have a default value
 */
return new class extends Migration
{
    public function up(): void
    {
        AutoIncrementRepair::ensureAll();
    }

    public function down(): void
    {
        // Tidak ada yang dibalik: AUTO_INCREMENT adalah keadaan skema yang benar.
    }
};
