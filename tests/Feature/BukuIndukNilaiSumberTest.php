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

    public function test_matriks_jurusan_tidak_bocor_mapel_jurusan_lain(): void
    {
        $list = \App\Services\BukuIndukJurusanService::jurusanList();
        if (!$list) {
            $this->markTestSkipped('Tidak ada data rombel/jurusan.');
        }

        $kunci = array_key_first($list);
        $per = \App\Services\BukuIndukJurusanService::mapelPerSemesterJurusan($kunci);
        $sendiri = mb_strtolower($list[$kunci]['konsentrasi'] . ' ' . ($list[$kunci]['program'] ?? ''));
        $lain = \App\Services\BukuIndukJurusanService::mapelJurusanLain($kunci);

        foreach ($per as $sem => $grup) {
            foreach (array_merge($grup['umum'], $grup['kejuruan']) as $nama) {
                $low = mb_strtolower($nama);
                foreach ($lain as $namaLain) {
                    $this->assertStringNotContainsString(
                        $namaLain, $low,
                        "Mapel jurusan lain '{$namaLain}' bocor ke {$kunci} sem {$sem}: {$nama}"
                    );
                }
            }
        }
    }

    public function test_nilai_tersimpan_tetap_tampil_walau_tak_ada_di_pemetaan(): void
    {
        if (!Schema::hasTable('buku_induk_nilai')) {
            $this->markTestSkipped('Tabel buku_induk_nilai tidak tersedia.');
        }

        $pd = DB::table('peserta_didik')->whereNotNull('nisn')->where('nisn', '<>', '')->first();
        if (!$pd) {
            $this->markTestSkipped('Tidak ada peserta didik uji.');
        }

        DB::beginTransaction();
        try {
            DB::table('buku_induk_nilai')->insert([
                'peserta_didik_id' => $pd->peserta_didik_id,
                'nama_mata_pelajaran' => 'Mapel Lama Yang Hilang',
                'kelompok' => 'kejuruan', 'tingkat' => '3', 'semester' => 5, 'nilai' => 77,
                'created_at' => now(), 'updated_at' => now(),
            ]);

            $row = collect(BukuIndukNilaiService::matriks($pd->peserta_didik_id, 'aktif'))
                ->firstWhere('nama', 'Mapel Lama Yang Hilang');

            $this->assertNotNull($row, 'Nilai tersimpan harus tetap muncul walau mapel tak ada di pemetaan.');
            $this->assertSame(77.0, $row['nilai'][5] ?? null);
        } finally {
            DB::rollBack();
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
