<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

/**
 * Modul Ekstrakurikuler (kebutuhan Dapodik).
 *
 * Tabel `ekskul` menyimpan data pokok ekskul (nama, jenis, pembina, prasarana,
 * SK, jam/minggu). Tabel `ekskul_anggota` menyimpan peserta didik anggota.
 * Pembina ditunjuk dari pengguna yang memiliki tugas tambahan PEMBINA_EKSKUL;
 * pembina luar sekolah diinput admin dengan nama manual (pembina_nama).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('ekskul')) {
            Schema::create('ekskul', function (Blueprint $table) {
                $table->id();
                $table->string('nama_ekskul');
                $table->string('jenis', 100)->index();
                $table->string('pembina_user_id', 50)->nullable()->index();
                $table->string('pembina_ptk_id', 50)->nullable()->index();
                $table->string('pembina_nama')->nullable();
                $table->unsignedBigInteger('prasarana_ruang_id')->nullable()->index();
                $table->string('nomor_sk', 100)->nullable();
                $table->date('tanggal_sk')->nullable();
                $table->unsignedSmallInteger('jam_per_minggu')->nullable();
                $table->text('keterangan')->nullable();
                $table->string('created_by', 50)->nullable();
                $table->boolean('is_active')->default(true)->index();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('ekskul_anggota')) {
            Schema::create('ekskul_anggota', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('ekskul_id')->index();
                $table->string('peserta_didik_id')->index();
                $table->string('nomor_anggota', 50)->nullable();
                $table->string('status', 50)->default('aktif')->index();
                $table->timestamps();

                $table->foreign('ekskul_id')->references('id')->on('ekskul')->onDelete('cascade');
                $table->unique(['ekskul_id', 'peserta_didik_id'], 'ekskul_anggota_unique');
            });
        }

        // Buka akses menu_ekskul untuk tugas tambahan PEMBINA_EKSKUL.
        if (Schema::hasTable('ref_tugas_tambahan')) {
            $ref = DB::table('ref_tugas_tambahan')->where('kode', 'PEMBINA_EKSKUL')->first();
            if ($ref) {
                $perms = is_string($ref->granted_permissions)
                    ? (json_decode($ref->granted_permissions, true) ?: [])
                    : ($ref->granted_permissions ?: []);
                if (!in_array('menu_ekskul', $perms, true)) {
                    $perms[] = 'menu_ekskul';
                    DB::table('ref_tugas_tambahan')->where('id', $ref->id)->update([
                        'granted_permissions' => json_encode(array_values(array_unique($perms))),
                        'updated_at' => now(),
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ekskul_anggota');
        Schema::dropIfExists('ekskul');
    }
};
