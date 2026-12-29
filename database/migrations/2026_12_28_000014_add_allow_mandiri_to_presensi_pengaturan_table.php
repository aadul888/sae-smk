<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Pemberlakuan metode presensi mandiri peserta didik.
     */
    public function up(): void
    {
        Schema::table('presensi_pengaturan', function (Blueprint $table) {
            if (!Schema::hasColumn('presensi_pengaturan', 'allow_mandiri')) {
                $table->boolean('allow_mandiri')->default(false)->after('allow_qr');
            }
        });
    }

    public function down(): void
    {
        Schema::table('presensi_pengaturan', function (Blueprint $table) {
            if (Schema::hasColumn('presensi_pengaturan', 'allow_mandiri')) {
                $table->dropColumn('allow_mandiri');
            }
        });
    }
};
