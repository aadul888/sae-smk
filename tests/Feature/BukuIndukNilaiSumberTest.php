<?php

namespace Tests\Feature;

use App\Services\BukuIndukNilaiService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Regresi Buku Induk: sumber mapel tunggal (Maping Mapel) + jembatan nilai via NISN.
 *
 * Catatan: mengubah data uji di dalam transaksi lalu rollback agar tidak mengotori DB.
 */
class BukuIndukNilaiSumberTest extends TestCase
{
    public function test_daftar_mapel_dasar_tidak_memakai_dump_referensi_dapodik(): void
    {
        $list = BukuIndukNilaiService::mapelList();

        // Harus daftar bawaan kurikulum, bukan dump mentah tabel `pembelajaran`.
        $this->assertSame(BukuIndukNilaiService::MAPEL_UMUM, $list['umum']);
        $this->assertSame(BukuIndukNilaiService::MAPEL_KEJURUAN, $list['kejuruan']);

        foreach (array_merge($list['umum'], $list['kejuruan']) as $nama) {
            $this->assertStringNotContainsString('PKL ', $nama, "Mapel referensi mentah bocor: {$nama}");
        }
    }

    public function test_nilai_ikut_lewat_nisn_saat_id_aktif_dan_arsip_berbeda(): void
    {
        if (!Schema::hasTable('buku_induk_nilai') || !Schema::hasTable('peserta_didik_tidak_aktif')) {
            $this->markTestSkipped('Tabel buku induk tidak tersedia.');
        }

        $nisn = '0000000001';
        DB::beginTransaction();
        try {
            $aktifId = 'uji-aktif-' . substr(md5($nisn), 0, 8);
            $arsipId = 'uji-arsip-' . substr(md5($nisn), 0, 8);

            DB::table('peserta_didik')->insert([
                'peserta_didik_id' => $aktifId, 'nama' => 'Uji Aktif', 'nisn' => $nisn,
            ]);
            DB::table('peserta_didik_tidak_aktif')->insert([
                'peserta_didik_id' => $arsipId, 'nama' => 'Uji Arsip', 'nisn' => $nisn,
                'status_keluar' => 'Alumni',
            ]);
            DB::table('buku_induk_nilai')->insert([
                'peserta_didik_id' => $aktifId, 'nama_mata_pelajaran' => 'Matematika',
                'kelompok' => 'kejuruan', 'tingkat' => '3', 'semester' => 5, 'nilai' => 88,
                'created_at' => now(), 'updated_at' => now(),
            ]);

            $ids = BukuIndukNilaiService::pesertaDidikIdsByNisn($arsipId);
            $this->assertContains($aktifId, $ids);
            $this->assertContains($arsipId, $ids);

            $matriks = collect(BukuIndukNilaiService::matriks($arsipId, 'alumni'))
                ->firstWhere('nama', 'Matematika');
            $this->assertNotNull($matriks);
            $this->assertSame(88.0, $matriks['nilai'][5] ?? null);
        } finally {
            DB::rollBack();
        }
    }
}
