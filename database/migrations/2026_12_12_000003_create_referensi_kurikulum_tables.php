<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('referensi_kelompok_mapel')) {
            Schema::create('referensi_kelompok_mapel', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('parent_id')->nullable()->index()
                    ->comment('Induk kelompok, mis. C untuk C1/C2/C3');
                $table->string('kode', 20)->comment('A, B, C, C1, C2, C3');
                $table->string('nama', 150);
                $table->unsignedSmallInteger('urutan')->default(0);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('referensi_mapel')) {
            Schema::create('referensi_mapel', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('kelompok_id')->index();
                $table->string('mata_pelajaran_id', 50)->nullable()
                    ->comment('Opsional: tautan ke mata_pelajaran_id Dapodik');
                $table->string('nama', 200);
                $table->unsignedSmallInteger('urutan')->default(0);

                foreach (['x1', 'x2', 'xi1', 'xi2', 'xii1', 'xii2'] as $sem) {
                    $table->unsignedTinyInteger('jam_' . $sem)->default(0);
                }

                $table->timestamps();

                $table->foreign('kelompok_id')->references('id')->on('referensi_kelompok_mapel')
                    ->cascadeOnDelete();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('referensi_mapel');
        Schema::dropIfExists('referensi_kelompok_mapel');
    }
};
