<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('sarpras_pengajuan')) {
            Schema::create('sarpras_pengajuan', function (Blueprint $table) {
                $table->id();
                $table->string('nomor_pengajuan', 50)->nullable()->index();
                $table->string('pengaju_id', 50)->nullable()->index();
                $table->string('pengaju_nama', 200)->nullable();
                $table->string('pengaju_role', 30)->nullable();
                $table->string('bagian_unit', 150)->nullable();
                $table->string('nama_barang', 200);
                $table->text('spesifikasi')->nullable();
                $table->decimal('jumlah', 12, 2)->default(1);
                $table->string('satuan', 50)->default('unit');
                $table->text('alasan');
                $table->date('tanggal_dibutuhkan')->nullable();
                $table->string('status', 20)->default('diajukan')->index();
                $table->text('catatan_sarpras')->nullable();
                $table->string('nomor_bast', 100)->nullable();
                $table->date('tanggal_bast')->nullable();
                $table->string('pejabat_penyerah_nama', 200)->nullable();
                $table->string('pejabat_penyerah_nip', 50)->nullable();
                $table->string('penerima_nama', 200)->nullable();
                $table->string('penerima_nip', 50)->nullable();
                $table->string('diproses_oleh', 50)->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('sarpras_pengajuan');
    }
};
