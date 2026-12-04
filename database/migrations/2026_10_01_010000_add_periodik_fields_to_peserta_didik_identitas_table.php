<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('peserta_didik_identitas')) {
            return;
        }

        Schema::table('peserta_didik_identitas', function (Blueprint $table) {
            // Guard per kolom: pada instalasi yang skemanya sudah terisi (mis.
            // setelah impor dump yang tak menyertakan catatan migrasi),
            // penambahan kolom yang sudah ada akan gagal 1060 dan memblokir
            // seluruh proses migrasi.
            $columns = [
                'lingkar_kepala' => fn ($t) => $t->unsignedSmallInteger('lingkar_kepala')->nullable(),
                'jarak_rumah_sekolah' => fn ($t) => $t->string('jarak_rumah_sekolah', 30)->nullable(),
                'jarak_rumah_sekolah_km' => fn ($t) => $t->decimal('jarak_rumah_sekolah_km', 5, 2)->nullable(),
                'waktu_tempuh_jam' => fn ($t) => $t->unsignedTinyInteger('waktu_tempuh_jam')->nullable(),
                'waktu_tempuh_menit' => fn ($t) => $t->unsignedTinyInteger('waktu_tempuh_menit')->nullable(),
                'jumlah_saudara_kandung' => fn ($t) => $t->unsignedTinyInteger('jumlah_saudara_kandung')->nullable(),
                'program_keahlian' => fn ($t) => $t->string('program_keahlian', 150)->nullable(),
            ];
            foreach ($columns as $name => $define) {
                if (!Schema::hasColumn('peserta_didik_identitas', $name)) {
                    $define($table);
                }
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('peserta_didik_identitas')) {
            return;
        }

        Schema::table('peserta_didik_identitas', function (Blueprint $table) {
            $table->dropColumn([
                'lingkar_kepala',
                'jarak_rumah_sekolah',
                'jarak_rumah_sekolah_km',
                'waktu_tempuh_jam',
                'waktu_tempuh_menit',
                'jumlah_saudara_kandung',
                'program_keahlian',
            ]);
        });
    }
};