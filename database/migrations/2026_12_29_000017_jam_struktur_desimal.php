<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Permendikdasmen 13/2025 memakai alokasi JP per tahun (mis. 90 JP / 36 minggu
 * = 2,5 JP per minggu), jadi jam struktur kurikulum perlu pecahan 0,5.
 */
return new class extends Migration
{
    private array $tables = ['referensi_mapel', 'referensi_mapel_jurusan'];
    private array $fields = ['jam_x1', 'jam_x2', 'jam_xi1', 'jam_xi2', 'jam_xii1', 'jam_xii2'];

    public function up(): void
    {
        foreach ($this->tables as $tableName) {
            if (!Schema::hasTable($tableName)) {
                continue;
            }
            Schema::table($tableName, function (Blueprint $table) {
                foreach ($this->fields as $field) {
                    $table->decimal($field, 4, 1)->default(0)->change();
                }
            });
        }
    }

    public function down(): void
    {
        foreach ($this->tables as $tableName) {
            if (!Schema::hasTable($tableName)) {
                continue;
            }
            Schema::table($tableName, function (Blueprint $table) {
                foreach ($this->fields as $field) {
                    $table->unsignedTinyInteger($field)->default(0)->change();
                }
            });
        }
    }
};
