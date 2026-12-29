<?php

namespace Tests\Feature;

use App\Models\PresensiPengaturan;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Cek widget presensi mandiri + ring statistik + brand sekolah
 * pada dashboard utama peserta didik.
 */
class DashboardPesertaDidikWidgetTest extends TestCase
{
    use DatabaseTransactions;

    public function test_dashboard_peserta_didik_menampilkan_widget_presensi_ring_dan_brand(): void
    {
        $pd = DB::table('peserta_didik')->select('peserta_didik_id', 'nama', 'nisn')->first();
        if (!$pd) {
            $this->markTestSkipped('Tidak ada data peserta didik.');
        }

        PresensiPengaturan::getPengaturan()->update(['allow_mandiri' => true]);

        $res = $this->withSession(['user' => [
            'id' => $pd->peserta_didik_id,
            'pengguna_id' => $pd->peserta_didik_id,
            'nama' => $pd->nama,
            'username' => $pd->nisn,
            'role' => 'peserta_didik',
            'peserta_didik_id' => $pd->peserta_didik_id,
        ]])->get(route('dashboard.peserta-didik'));

        $res->assertOk();
        $res->assertViewHas('presensiWidget');
        $res->assertViewHas('statRings');

        $res->assertSee('id="pdPresensi"', false);
        $res->assertSee('id="pdPresensiModal"', false);
        $res->assertSee('id="pdPresensiBtn"', false);
        $res->assertSee('class="dash-brand"', false);
        $res->assertSee('Sistem Aplikasi Edukasi');

        $res->assertSee('Tingkat Kehadiran Bulan Ini');
        $res->assertDontSee('Total Hadir (Izin:');
        $res->assertSee('Pelanggaran / Disiplin');
        $res->assertSee('pd-ring-card', false);

        $widget = $res->viewData('presensiWidget');
        $this->assertSame('06:00', $widget['jamMasukMulai']);
        $this->assertSame('14:30', $widget['jamPulangMulai']);
        $this->assertTrue($widget['canSubmit']);
        $this->assertTrue($widget['requireCamera']);

        $rings = $res->viewData('statRings');
        $this->assertCount(2, $rings);
        $this->assertSame(['kehadiran', 'pelanggaran'], array_keys($rings));
        foreach ($rings as $ring) {
            $this->assertGreaterThanOrEqual(0, $ring['pct']);
            $this->assertLessThanOrEqual(100, $ring['pct']);
        }
    }
}
