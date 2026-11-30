<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tanda/keterangan berkas pada riwayat per siswa: nama file asli + ukuran.
     * Ditampilkan sebagai chip "file" pada timeline Upload/Verifikasi/Hapus,
     * sehingga jelas file mana yang diunggah untuk NISN tersebut.
     */
    public function up(): void
    {
        if (!Schema::hasTable('verval_pd_berkas_riwayat')) {
            return;
        }

        Schema::table('verval_pd_berkas_riwayat', function (Blueprint $table) {
            if (!Schema::hasColumn('verval_pd_berkas_riwayat', 'file_name')) {
                $table->string('file_name', 255)->nullable()->after('jenis_label');
            }
            if (!Schema::hasColumn('verval_pd_berkas_riwayat', 'file_size')) {
                $table->unsignedBigInteger('file_size')->nullable()->after('file_name');
            }
        });

        // Backfill dari dokumen yang masih tersimpan: lengkapi riwayat lama
        // (upload/verifikasi/hapus) dengan nama & ukuran file.
        if (!Schema::hasTable('peserta_didik_berkas')) {
            return;
        }

        $docs = DB::table('peserta_didik_berkas')
            ->whereNotNull('file_name')
            ->where('file_name', '<>', '')
            ->get(['peserta_didik_id', 'jenis_berkas', 'file_name', 'file_size']);

        foreach ($docs as $doc) {
            DB::table('verval_pd_berkas_riwayat')
                ->where('peserta_didik_id', $doc->peserta_didik_id)
                ->where('jenis_berkas', $doc->jenis_berkas)
                ->whereIn('aksi', ['upload', 'verifikasi', 'hapus'])
                ->whereNull('file_name')
                ->update([
                    'file_name' => $doc->file_name,
                    'file_size' => $doc->file_size,
                ]);
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('verval_pd_berkas_riwayat')) {
            return;
        }

        Schema::table('verval_pd_berkas_riwayat', function (Blueprint $table) {
            foreach (['file_name', 'file_size'] as $col) {
                if (Schema::hasColumn('verval_pd_berkas_riwayat', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
