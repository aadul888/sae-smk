<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sertifikat Akreditasi Sekolah.
 *
 * Arsip digital berkas sertifikat akreditasi (BAN-S/M) yang diunggah
 * administrator, lalu dipublikasikan pada halaman publik agar alumni
 * dapat mengunduhnya kembali.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('sertifikat_akreditasi')) {
            return;
        }

        Schema::create('sertifikat_akreditasi', function (Blueprint $table) {
            $table->id();
            $table->string('judul', 200);
            $table->string('nomor_sertifikat', 120)->nullable();
            $table->string('lembaga', 150)->default('BAN-S/M');
            $table->string('peringkat', 60)->nullable();
            $table->unsignedSmallInteger('tahun_akreditasi')->nullable()->index();
            $table->date('tanggal_berakhir')->nullable();
            $table->text('keterangan')->nullable();
            $table->string('file_path', 255);
            $table->string('file_name_original', 255);
            $table->unsignedBigInteger('file_size')->nullable();
            $table->string('file_mime', 120)->nullable();
            $table->unsignedInteger('diunduh')->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->string('uploaded_by', 150)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sertifikat_akreditasi');
    }
};
