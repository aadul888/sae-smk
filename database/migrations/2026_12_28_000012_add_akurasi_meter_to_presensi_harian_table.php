<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Simpan akurasi GPS (meter) untuk audit kualitas/keaslian presensi mandiri.
     */
    public function up(): void
    {
        Schema::table('presensi_harian', function (Blueprint $table) {
            if (!Schema::hasColumn('presensi_harian', 'akurasi_meter')) {
                $table->decimal('akurasi_meter', 8, 2)->nullable()->after('jarak_meter');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('presensi_harian', function (Blueprint $table) {
            if (Schema::hasColumn('presensi_harian', 'akurasi_meter')) {
                $table->dropColumn('akurasi_meter');
            }
        });
    }
};
