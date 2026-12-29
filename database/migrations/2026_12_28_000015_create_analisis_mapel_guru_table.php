<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('analisis_mapel_guru')) {
            Schema::create('analisis_mapel_guru', function (Blueprint $table) {
                $table->id();
                $table->string('ptk_id', 50)->index();
                $table->string('mata_pelajaran_id', 50)->nullable();
                $table->string('nama_mata_pelajaran', 200)->default('');
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('analisis_mapel_guru');
    }
};
