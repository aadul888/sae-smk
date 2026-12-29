<?php

namespace Tests\Feature;

use App\Models\PresensiPengaturan;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PresensiMandiriPemberlakuanTest extends TestCase
{
    use DatabaseTransactions;

    private function firstPesertaDidik(): ?object
    {
        return DB::table('peserta_didik')->select('peserta_didik_id', 'nama', 'nisn')->first();
    }

    private function dashboardResponse(object $pd)
    {
        return $this->withSession(['user' => [
            'id' => $pd->peserta_didik_id,
            'pengguna_id' => $pd->peserta_didik_id,
            'nama' => $pd->nama,
            'username' => $pd->nisn,
            'role' => 'peserta_didik',
            'peserta_didik_id' => $pd->peserta_didik_id,
        ]])->get(route('dashboard.peserta-didik'));
    }

    public function test_card_presensi_mandiri_hilang_saat_tidak_diberlakukan_dan_muncul_saat_diberlakukan(): void
    {
        $pd = $this->firstPesertaDidik();
        if (!$pd) {
            $this->markTestSkipped('Tidak ada data peserta didik.');
        }

        $pengaturan = PresensiPengaturan::getPengaturan();

        $pengaturan->update(['allow_mandiri' => false]);
        $res = $this->dashboardResponse($pd);
        $res->assertOk();
        $res->assertDontSee('id="pdPresensi"', false);
        $res->assertDontSee('id="pdPresensiModal"', false);
        $this->assertFalse($res->viewData('presensiWidget')['berlakukanMandiri']);

        $pengaturan->update(['allow_mandiri' => true]);
        $res = $this->dashboardResponse($pd);
        $res->assertOk();
        $res->assertSee('id="pdPresensi"', false);
        $res->assertSee('id="pdPresensiModal"', false);
        $this->assertTrue($res->viewData('presensiWidget')['berlakukanMandiri']);
    }

    public function test_endpoint_presensi_mandiri_ditolak_saat_tidak_diberlakukan(): void
    {
        $pd = $this->firstPesertaDidik();
        if (!$pd) {
            $this->markTestSkipped('Tidak ada data peserta didik.');
        }

        PresensiPengaturan::getPengaturan()->update(['allow_mandiri' => false]);

        $res = $this->withSession(['user' => [
            'id' => $pd->peserta_didik_id,
            'pengguna_id' => $pd->peserta_didik_id,
            'nama' => $pd->nama,
            'username' => $pd->nisn,
            'role' => 'peserta_didik',
            'peserta_didik_id' => $pd->peserta_didik_id,
        ]])->postJson(route('dashboard.presensi.saya.absen.store'), []);

        $res->assertStatus(403);
        $res->assertJson([
            'status' => 'error',
            'message' => 'Presensi mandiri sedang tidak diberlakukan oleh sekolah.',
        ]);
    }
}
