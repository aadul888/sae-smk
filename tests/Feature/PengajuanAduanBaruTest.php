<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Cek alur inti fitur baru: presensi mandiri siswa, pengajuan barang Sarpras + BAST,
 * dan aduan bullying Kesiswaan/BK. Semua tulis di-rollback lewat DatabaseTransactions.
 */
class PengajuanAduanBaruTest extends TestCase
{
    use DatabaseTransactions;

    private function adminSession(): array
    {
        $admin = DB::table('pengguna')->where('peran_id_str', 'Administrator')->first();
        if (!$admin) {
            $admin = DB::table('pengguna')->first();
        }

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

    public function test_presensi_mandiri_tampil_di_dashboard_siswa(): void
    {
        $pd = DB::table('peserta_didik')->select('peserta_didik_id', 'nama', 'nisn')->first();
        if (!$pd) {
            $this->markTestSkipped('Tidak ada data peserta didik.');
        }

        \App\Models\PresensiPengaturan::getPengaturan()->update(['allow_mandiri' => true]);

        $res = $this->withSession(['user' => [
            'id' => 'pd-' . $pd->peserta_didik_id,
            'pengguna_id' => 'pd-' . $pd->peserta_didik_id,
            'nama' => $pd->nama,
            'username' => $pd->nisn,
            'role' => 'peserta_didik',
            'peserta_didik_id' => $pd->peserta_didik_id,
        ]])->get(route('dashboard.peserta-didik'));

        $res->assertStatus(200);
        $res->assertSee('id="pdPresensi"', false);
        $res->assertSee('id="pdPresensiModal"', false);
    }

    public function test_pengajuan_barang_guru_sampai_bast(): void
    {
        $guru = ['user' => [
            'id' => 'guru-uji-sarpras',
            'pengguna_id' => 'guru-uji-sarpras',
            'nama' => 'Guru Uji Sarpras',
            'role' => 'guru',
        ]];

        $this->withSession($guru)->post(route('dashboard.sarpras.pengajuan.store'), [
            'nama_barang' => 'Kertas HVS Uji',
            'jumlah' => 5,
            'satuan' => 'rim',
            'bagian_unit' => 'Guru TKJ',
            'alasan' => 'Untuk ulangan harian.',
            'tanggal_dibutuhkan' => now()->addDays(3)->toDateString(),
        ])->assertRedirect(route('dashboard.sarpras.pengajuan.index'));

        $row = DB::table('sarpras_pengajuan')->where('nama_barang', 'Kertas HVS Uji')->first();
        $this->assertNotNull($row);
        $this->assertSame('diajukan', $row->status);
        $this->assertStringStartsWith('PGJ-', $row->nomor_pengajuan);

        $admin = $this->adminSession();
        $this->withSession($admin)->post(route('dashboard.sarpras.pengajuan.setujui', $row->id), [
            'catatan_sarpras' => 'Disetujui untuk dibeli.',
        ])->assertRedirect();
        $this->assertSame('disetujui', DB::table('sarpras_pengajuan')->where('id', $row->id)->value('status'));

        $this->withSession($admin)->post(route('dashboard.sarpras.pengajuan.serahkan', $row->id), [
            'nomor_bast' => 'BAST/UJI/001/2026',
            'tanggal_bast' => now()->toDateString(),
            'pejabat_penyerah_nama' => 'Petugas Sarpras',
            'penerima_nama' => 'Guru Uji Sarpras',
        ])->assertRedirect();

        $row = DB::table('sarpras_pengajuan')->where('id', $row->id)->first();
        $this->assertSame('diserahkan', $row->status);
        $this->assertSame('BAST/UJI/001/2026', $row->nomor_bast);

        $this->withSession($admin)->get(route('dashboard.sarpras.pengajuan.bast', $row->id))
            ->assertStatus(200)
            ->assertSee('BAST/UJI/001/2026', false)
            ->assertSee('Kertas HVS Uji', false);
    }

    public function test_aduan_bullying_siswa_dan_tindak_lanjut_pengelola(): void
    {
        $siswa = ['user' => [
            'id' => 'pd-uji-aduan',
            'pengguna_id' => 'pd-uji-aduan',
            'nama' => 'Siswa Pelapor',
            'role' => 'peserta_didik',
        ]];

        $this->withSession($siswa)->post(route('dashboard.aduan-bullying.store'), [
            'jenis' => 'bullying',
            'lokasi' => 'Kantin',
            'tanggal_kejadian' => now()->toDateString(),
            'korban_nama' => 'Siswa Korban',
            'korban_kelas' => 'X TKJ',
            'terlapor_nama' => 'Siswa Lain',
            'kronologi' => 'Diejek berulang di depan teman-teman.',
            'anonim' => 1,
        ])->assertRedirect(route('dashboard.aduan-bullying.index'));

        $row = DB::table('kesiswaan_aduan')->where('pelapor_pengguna_id', 'pd-uji-aduan')->first();
        $this->assertNotNull($row);
        $this->assertSame('baru', $row->status);
        $this->assertTrue((bool) $row->anonim);

        $admin = $this->adminSession();
        $this->withSession($admin)->get(route('dashboard.kesiswaan.aduan.index'))->assertStatus(200);

        $this->withSession($admin)->post(route('dashboard.kesiswaan.aduan.update', $row->id), [
            'status' => 'ditangani',
            'penanganan_catatan' => 'Sudah dimediasi.',
            'tindak_lanjut' => 'Pemantauan 1 minggu.',
        ])->assertRedirect();

        $row = DB::table('kesiswaan_aduan')->where('id', $row->id)->first();
        $this->assertSame('ditangani', $row->status);
        $this->assertSame('Sudah dimediasi.', $row->penanganan_catatan);
    }
}
