<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Peminjaman mandiri GTK: catat pengguna yang mengajukan peminjaman.
 *
 * Guru/tendik (tanpa menu laboran/sarpras/teknisi) dapat mengajukan
 * peminjaman atas namanya sendiri. `pengaju_id` menyimpan `pengguna_id`
 * pembuat pengajuan agar daftar "peminjaman saya" akurat, terpisah dari
 * kolom `peminjam_*` yang tetap mencatat identitas peminjam.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('laboran_peminjaman')
            || Schema::hasColumn('laboran_peminjaman', 'pengaju_id')) {
            return;
        }

        Schema::table('laboran_peminjaman', function (Blueprint $table) {
            $table->string('pengaju_id', 50)->nullable()->index()->after('jurusan_id');
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('laboran_peminjaman')
            || !Schema::hasColumn('laboran_peminjaman', 'pengaju_id')) {
            return;
        }

        Schema::table('laboran_peminjaman', function (Blueprint $table) {
            $table->dropIndex(['pengaju_id']);
            $table->dropColumn('pengaju_id');
        });
    }
};
