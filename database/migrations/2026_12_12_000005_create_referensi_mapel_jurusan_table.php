<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Jam struktur kurikulum per jurusan. Baris `referensi_mapel` tetap menyimpan
 * jam global (lama); tabel ini menampung penyesuaian jam tiap jurusan.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('referensi_mapel_jurusan')) {
            return;
        }

        Schema::create('referensi_mapel_jurusan', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('mapel_id')->index();
            $table->string('jurusan_id', 50);
            $table->unsignedTinyInteger('jam_x1')->default(0);
            $table->unsignedTinyInteger('jam_x2')->default(0);
            $table->unsignedTinyInteger('jam_xi1')->default(0);
            $table->unsignedTinyInteger('jam_xi2')->default(0);
            $table->unsignedTinyInteger('jam_xii1')->default(0);
            $table->unsignedTinyInteger('jam_xii2')->default(0);
            $table->timestamps();

            $table->unique(['mapel_id', 'jurusan_id']);
            $table->foreign('mapel_id')->references('id')->on('referensi_mapel')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('referensi_mapel_jurusan');
    }
};
