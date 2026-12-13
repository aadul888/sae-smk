<?php

use App\Support\SingkatanMapel;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Isi kode singkatan untuk mapel Referensi yang masih kosong.
 * Kode nasional/Dapodik tidak dipakai lagi; kode kini singkatan dari nama.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('referensi_mapel')) {
            return;
        }

        DB::table('referensi_mapel')
            ->where(fn($q) => $q->whereNull('mata_pelajaran_id')->orWhere('mata_pelajaran_id', ''))
            ->orderBy('id')
            ->get(['id', 'nama'])
            ->each(function ($row) {
                DB::table('referensi_mapel')->where('id', $row->id)->update([
                    'mata_pelajaran_id' => SingkatanMapel::unik($row->nama, (int) $row->id),
                    'updated_at'        => now(),
                ]);
            });
    }

    public function down(): void
    {
        // Tidak dikembalikan: kode singkatan dibiarkan terisi.
    }
};
