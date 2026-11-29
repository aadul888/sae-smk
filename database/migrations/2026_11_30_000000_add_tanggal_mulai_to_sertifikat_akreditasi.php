<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('sertifikat_akreditasi')) {
            return;
        }
        if (Schema::hasColumn('sertifikat_akreditasi', 'tanggal_mulai')) {
            return;
        }

        Schema::table('sertifikat_akreditasi', function (Blueprint $table) {
            $table->date('tanggal_mulai')->nullable()->after('tahun_akreditasi');
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('sertifikat_akreditasi') && Schema::hasColumn('sertifikat_akreditasi', 'tanggal_mulai')) {
            Schema::table('sertifikat_akreditasi', function (Blueprint $table) {
                $table->dropColumn('tanggal_mulai');
            });
        }
    }
};
