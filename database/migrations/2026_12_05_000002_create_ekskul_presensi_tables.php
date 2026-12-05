<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Presensi & Jurnal Ekstrakurikuler.
 *
 * - `ekskul_pertemuan`: satu sesi/pertemuan ekskul (tanggal, jam, jurnal materi).
 * - `ekskul_presensi` : kehadiran tiap anggota pada satu pertemuan.
 *
 * Alur: pembina mencatat presensi anggota lalu mengisi jurnal pertemuan.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('ekskul_pertemuan')) {
            Schema::create('ekskul_pertemuan', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('ekskul_id')->index();
                $table->unsignedSmallInteger('pertemuan_ke')->nullable();
                $table->date('tanggal');
                $table->time('jam_mulai')->nullable();
                $table->time('jam_selesai')->nullable();
                $table->text('materi');            // Jurnal: materi/kegiatan pertemuan
                $table->text('uraian')->nullable();  // Jurnal: uraian aktivitas
                $table->text('catatan')->nullable();
                $table->string('created_by', 50)->nullable();
                $table->timestamps();

                $table->foreign('ekskul_id')->references('id')->on('ekskul')->onDelete('cascade');
                $table->index(['ekskul_id', 'tanggal']);
            });
        }

        if (!Schema::hasTable('ekskul_presensi')) {
            Schema::create('ekskul_presensi', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('pertemuan_id')->index();
                $table->unsignedBigInteger('ekskul_id')->index();
                $table->string('peserta_didik_id')->index();
                $table->string('status', 5)->default('H'); // H=Hadir, I=Izin, S=Sakit, A=Alpa
                $table->string('keterangan')->nullable();
                $table->timestamps();

                $table->foreign('pertemuan_id')->references('id')->on('ekskul_pertemuan')->onDelete('cascade');
                $table->unique(['pertemuan_id', 'peserta_didik_id'], 'ekskul_presensi_unique');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ekskul_presensi');
        Schema::dropIfExists('ekskul_pertemuan');
    }
};
