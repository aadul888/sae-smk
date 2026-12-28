<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Simpan bukti geolokasi presensi mengajar guru (anti fake GPS).
     */
    public function up(): void
    {
        Schema::table('presensi_mengajar', function (Blueprint $table) {
            if (!Schema::hasColumn('presensi_mengajar', 'latitude')) {
                $table->decimal('latitude', 11, 8)->nullable()->after('keterangan');
            }
            if (!Schema::hasColumn('presensi_mengajar', 'longitude')) {
                $table->decimal('longitude', 11, 8)->nullable()->after('latitude');
            }
            if (!Schema::hasColumn('presensi_mengajar', 'jarak_meter')) {
                $table->decimal('jarak_meter', 8, 2)->nullable()->after('longitude');
            }
            if (!Schema::hasColumn('presensi_mengajar', 'akurasi_meter')) {
                $table->decimal('akurasi_meter', 8, 2)->nullable()->after('jarak_meter');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('presensi_mengajar', function (Blueprint $table) {
            $table->dropColumn(['latitude', 'longitude', 'jarak_meter', 'akurasi_meter']);
        });
    }
};
