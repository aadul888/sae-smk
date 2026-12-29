<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Nama mapel lokal (penyesuaian nama untuk Input Analisis, mis. Muatan Lokal
 * → Bahasa Sunda, Seni dan Budaya → Seni Tari). Kosong = ikut nama asli.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('referensi_mapel') || Schema::hasColumn('referensi_mapel', 'nama_lokal')) {
            return;
        }
        Schema::table('referensi_mapel', function (Blueprint $table) {
            $table->string('nama_lokal', 200)->nullable();
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('referensi_mapel') || !Schema::hasColumn('referensi_mapel', 'nama_lokal')) {
            return;
        }
        Schema::table('referensi_mapel', function (Blueprint $table) {
            $table->dropColumn('nama_lokal');
        });
    }
};
