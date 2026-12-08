<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Cetak per halaman modul perpustakaan: katalog, sirkulasi,
 * kunjungan, dan anggota memakai filter halaman aktif.
 */
class PerpusCetakDaftarTest extends TestCase
{
    private function adminSession(): array
    {
        $admin = DB::table('pengguna')->where('peran_id_str', 'Administrator')->first();

        return ['user' => [
            'id' => $admin->pengguna_id,
            'pengguna_id' => $admin->pengguna_id,
            'name' => $admin->nama,
            'nama' => $admin->nama,
            'username' => $admin->username,
            'role' => 'admin',
            'peran_id_str' => $admin->peran_id_str,
        ]];
    }

    public function test_setiap_halaman_perpustakaan_punya_cetak_daftar(): void
    {
        DB::beginTransaction();

        try {
            $bukuId = DB::table('perpus_koleksi_buku')->insertGetId([
                'kode_buku' => 'BK-CETAK-01',
                'judul' => 'Buku Cetak Uji',
                'jumlah_eksemplar' => 2,
                'eksemplar_tersedia' => 2,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('perpus_sirkulasi')->insert([
                'kode_transaksi' => 'TRX-CETAK-01',
                'buku_id' => $bukuId,
                'peminjam_tipe' => 'siswa',
                'peminjam_id' => 1,
                'peminjam_nama' => 'Peminjam Cetak Uji',
                'tgl_pinjam' => now()->toDateString(),
                'tgl_jatuh_tempo' => now()->addDays(7)->toDateString(),
                'status' => 'dipinjam',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('perpus_kunjungan')->insert([
                'tanggal' => now()->toDateString(),
                'jam_kunjung' => '08:30:00',
                'pengunjung_tipe' => 'siswa',
                'nama' => 'Pengunjung Cetak Uji',
                'keperluan' => 'Membaca',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('perpus_anggota')->insert([
                'nomor_anggota' => 'ANG-CETAK-01',
                'token_kartu' => bin2hex(random_bytes(16)),
                'nama' => 'Anggota Cetak Uji',
                'tipe' => 'siswa',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $halaman = [
                '/dashboard/perpustakaan/koleksi?cetak=1' => ['Katalog Koleksi Buku', 'Buku Cetak Uji'],
                '/dashboard/perpustakaan/sirkulasi?cetak=1' => ['Sirkulasi Peminjaman', 'TRX-CETAK-01'],
                '/dashboard/perpustakaan/kunjungan?cetak=1' => ['Buku Kunjungan Perpustakaan', 'Pengunjung Cetak Uji'],
                '/dashboard/perpustakaan/anggota?cetak=1' => ['Daftar Anggota Perpustakaan', 'ANG-CETAK-01'],
            ];

            foreach ($halaman as $url => [$judul, $baris]) {
                $res = $this->withSession($this->adminSession())->get($url);
                $res->assertOk();
                $res->assertSee($judul);
                $res->assertSee($baris);
            }
        } finally {
            DB::rollBack();
        }
    }

    public function test_cetak_menampilkan_gelar_kepala_sekolah_dan_pustakawan(): void
    {
        DB::beginTransaction();

        try {
            $kepala = DB::table('gtk')->where(function ($w) {
                $w->where('jenis_ptk_id_str', 'like', '%Kepala Sekolah%')
                  ->orWhere('jabatan_ptk_id_str', 'like', '%Kepala Sekolah%');
            })->first();

            $pustakawan = DB::table('ptk_tugas_tambahan as ptt')
                ->join('ref_tugas_tambahan as rtt', 'ptt.tugas_tambahan_id', '=', 'rtt.id')
                ->join('gtk', 'ptt.ptk_id', '=', 'gtk.ptk_id')
                ->where('rtt.kode', 'PUSTAKAWAN')
                ->where('ptt.is_active', true)
                ->select('gtk.ptk_id', 'gtk.nama')
                ->first();

            $this->assertNotNull($kepala, 'Data kepala sekolah tidak tersedia.');
            $this->assertNotNull($pustakawan, 'Data pustakawan tidak tersedia.');

            DB::table('gtk_meta')->updateOrInsert(
                ['ptk_id' => $kepala->ptk_id],
                ['gelar_depan' => 'Prof.', 'gelar_belakang' => 'M.Pd.', 'created_at' => now(), 'updated_at' => now()]
            );
            DB::table('gtk_meta')->updateOrInsert(
                ['ptk_id' => $pustakawan->ptk_id],
                ['gelar_depan' => 'Dra.', 'gelar_belakang' => 'S.IP.', 'created_at' => now(), 'updated_at' => now()]
            );

            $res = $this->withSession($this->adminSession())
                ->get('/dashboard/perpustakaan/koleksi?cetak=1');

            $res->assertOk();
            $res->assertSee('Prof. ' . $kepala->nama . ', M.Pd.', false);
            $res->assertSee('Dra. ' . $pustakawan->nama . ', S.IP.', false);
        } finally {
            DB::rollBack();
        }
    }

    public function test_cetak_laporan_tahunan_a3_tampil(): void
    {
        $res = $this->withSession($this->adminSession())
            ->get('/dashboard/perpustakaan/laporan/tahun-ajaran/cetak?ta=2025/2026');

        $res->assertOk();
        $res->assertSee('Laporan Tahunan Perpustakaan');
        $res->assertSee('size: A3 landscape');
    }
}
