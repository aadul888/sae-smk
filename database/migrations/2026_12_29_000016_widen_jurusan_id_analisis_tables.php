<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Struktur kurikulum kini bisa disimpan per program maupun kompetensi
 * keahlian (nama konsentrasi bisa lebih dari 50 karakter).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('referensi_mapel_jurusan')) {
            Schema::table('referensi_mapel_jurusan', function (Blueprint $table) {
                $table->string('jurusan_id', 150)->change();
            });
        }

        if (Schema::hasTable('analisis_jam_maksimal')) {
            Schema::table('analisis_jam_maksimal', function (Blueprint $table) {
                $table->string('jurusan_id', 150)->nullable()->change();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('referensi_mapel_jurusan')) {
            Schema::table('referensi_mapel_jurusan', function (Blueprint $table) {
                $table->string('jurusan_id', 50)->change();
            });
        }

        if (Schema::hasTable('analisis_jam_maksimal')) {
            Schema::table('analisis_jam_maksimal', function (Blueprint $table) {
                $table->string('jurusan_id', 50)->nullable()->change();
            });
        }
    }
};
