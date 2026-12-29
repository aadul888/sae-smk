<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('kesiswaan_aduan')) {
            Schema::create('kesiswaan_aduan', function (Blueprint $table) {
                $table->id();
                $table->string('kode', 50)->nullable()->index();
                $table->string('pelapor_pengguna_id', 50)->nullable()->index();
                $table->string('pelapor_role', 30)->nullable();
                $table->string('pelapor_nama', 200)->nullable();
                $table->boolean('anonim')->default(false);
                $table->string('jenis', 50)->default('bullying');
                $table->string('kategori', 100)->nullable();
                $table->string('lokasi', 200)->nullable();
                $table->date('tanggal_kejadian')->nullable();
                $table->string('korban_nama', 200)->nullable();
                $table->string('korban_kelas', 100)->nullable();
                $table->string('terlapor_nama', 200)->nullable();
                $table->string('terlapor_kelas', 100)->nullable();
                $table->text('kronologi');
                $table->string('bukti_path', 255)->nullable();
                $table->string('status', 20)->default('baru')->index();
                $table->text('penanganan_catatan')->nullable();
                $table->text('tindak_lanjut')->nullable();
                $table->string('ditangani_oleh', 200)->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('kesiswaan_aduan');
    }
};
