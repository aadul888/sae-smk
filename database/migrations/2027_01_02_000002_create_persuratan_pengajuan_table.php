<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('persuratan_pengajuan')) {
            Schema::create('persuratan_pengajuan', function (Blueprint $table) {
                $table->id();
                $table->string('nomor_pengajuan', 50)->nullable()->index();
                $table->string('pengaju_id', 50)->nullable()->index();
                $table->string('pengaju_nama', 200)->nullable();
                $table->string('pengaju_role', 30)->nullable();
                $table->string('jenis_surat', 100);
                $table->string('perihal', 200);
                $table->text('keterangan');
                $table->date('tanggal_dibutuhkan')->nullable();
                $table->string('status', 20)->default('diajukan')->index();
                $table->text('catatan_persuratan')->nullable();
                $table->string('diproses_oleh', 50)->nullable();
                $table->timestamp('diproses_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('persuratan_pengajuan');
    }
};
