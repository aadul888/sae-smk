<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('analisis_jam_maksimal')) {
            Schema::create('analisis_jam_maksimal', function (Blueprint $table) {
                $table->id();
                $table->string('tingkat_pendidikan_id', 2);
                $table->string('jurusan_id', 50)->nullable()
                    ->comment('NULL = berlaku untuk semua jurusan pada tingkat tersebut');
                $table->string('mata_pelajaran_id', 50);
                $table->string('nama_mata_pelajaran', 200)->nullable();
                $table->unsignedTinyInteger('jam_maksimal')->default(0);
                $table->timestamps();

                $table->unique(
                    ['tingkat_pendidikan_id', 'jurusan_id', 'mata_pelajaran_id'],
                    'uniq_batas_tingkat_jurusan_mapel'
                );
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('analisis_jam_maksimal');
    }
};
