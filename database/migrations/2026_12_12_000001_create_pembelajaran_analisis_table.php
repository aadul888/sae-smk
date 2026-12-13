<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('pembelajaran_analisis')) {
            Schema::create('pembelajaran_analisis', function (Blueprint $table) {
                $table->id();
                $table->string('rombongan_belajar_id', 50)->index()
                    ->comment('Relasi ke rombongan_belajar Dapodik');
                $table->string('mata_pelajaran_id', 50)->nullable();
                $table->string('nama_mata_pelajaran', 200);
                $table->string('ptk_id', 50)->nullable()->index()
                    ->comment('Guru pengampu (gtk.ptk_id)');
                $table->unsignedTinyInteger('jam_mengajar_per_minggu')->default(0);
                $table->string('status_di_kurikulum_str', 100)->nullable();
                $table->string('catatan', 255)->nullable();
                $table->timestamps();

                $table->unique(
                    ['rombongan_belajar_id', 'mata_pelajaran_id', 'ptk_id'],
                    'uniq_anl_rombel_mapel_ptk'
                );
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('pembelajaran_analisis');
    }
};
