<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use App\Models\PresensiMengajar;
use App\Models\PresensiPengaturan;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PresensiMengajarDanKelasPiketTest extends TestCase
{
    private function getAdminUser()
    {
        return [
            'id' => '1',
            'pengguna_id' => '1',
            'nama' => 'Admin SAE',
            'username' => 'opsmakpal@gmail.com',
            'role' => 'admin',
            'peran_id_str' => 'Administrator',
            'ptk_id' => null,
        ];
    }

    public function test_presensi_mengajar_renders_tabs_and_table_container()
    {
        $admin = $this->getAdminUser();

        $response = $this->withSession(['user' => $admin])
            ->get(route('dashboard.presensi-mengajar.index'));

        $response->assertStatus(200);
        $response->assertSee('pm-tab-btn');
        $response->assertSee('tabPaneJadwal');
        $response->assertSee('tabPaneRiwayat');
        $response->assertSee('id="tableDataContainer"', false);
        $response->assertSee('name="rombongan_belajar_id"', false);
        $response->assertSee('name="filter_ptk_id"', false);
    }

    public function test_presensi_kelas_renders_monitoring_and_detail_tabs()
    {
        $admin = $this->getAdminUser();

        $response = $this->withSession(['user' => $admin])
            ->get(route('dashboard.presensi.kelas'));

        $response->assertStatus(200);
        $response->assertSee('pk-tab-btn');
        $response->assertSee('tabPaneMonitoring');
        $response->assertSee('tabPaneDetail');
        $response->assertSee('Monitoring Presensi Seluruh Kelas');
        $response->assertSee('tableMonitoringKelas');
        $response->assertSee('Otomatis (RFID/QR)');
        $response->assertSee('Manual (Wali/Guru)');
    }

    public function test_guru_piket_can_access_presensi_mengajar_and_kelas()
    {
        $guru = [
            'id' => 'guru-piket-test',
            'pengguna_id' => 'guru-piket-test',
            'nama' => 'Guru Piket Test',
            'username' => 'gurupiket@test.sch.id',
            'role' => 'guru',
            'peran_id_str' => 'Guru',
            'ptk_id' => 'ptk-piket-test',
        ];

        // Access presensi mengajar
        $responseMengajar = $this->withSession(['user' => $guru])
            ->get(route('dashboard.presensi-mengajar.index'));
        $responseMengajar->assertStatus(200);
        $responseMengajar->assertSee('tabPaneJadwal');
        $responseMengajar->assertSee('tabPaneRiwayat');

        // Access presensi kelas
        $responseKelas = $this->withSession(['user' => $guru])
            ->get(route('dashboard.presensi.kelas'));
        $responseKelas->assertStatus(200);
        $responseKelas->assertDontSee('tabPaneMonitoring');
        $responseKelas->assertSee('tabPaneDetail');
    }

    public function test_monitoring_filter_by_status_and_tingkat()
    {
        $admin = $this->getAdminUser();

        $response = $this->withSession(['user' => $admin])
            ->get(route('dashboard.presensi.kelas', [
                'tab' => 'monitoring',
                'monitor_tingkat' => '10',
                'monitor_status' => 'belum',
            ]));

        $response->assertStatus(200);
        $response->assertSee('tableMonitoringKelas');
    }

    private ?array $originalPresensiPengaturan = null;

    protected function tearDown(): void
    {
        if ($this->originalPresensiPengaturan !== null) {
            PresensiPengaturan::whereKey(1)->update($this->originalPresensiPengaturan);
            $this->originalPresensiPengaturan = null;
        }
        PresensiMengajar::where('ptk_id', 'like', 'ptk-guru-gps-test%')->delete();
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function getGuruUser(string $ptkId = 'ptk-guru-gps-test'): array
    {
        return [
            'id' => 'guru-gps-test',
            'pengguna_id' => 'guru-gps-test',
            'nama' => 'Guru GPS Test',
            'username' => 'gurugps@test.sch.id',
            'role' => 'guru',
            'peran_id_str' => 'Guru',
            'ptk_id' => $ptkId,
        ];
    }

    private function preparePresensiMengajarToday(): array
    {
        Carbon::setTestNow(Carbon::parse('2026-12-28 08:00:00'));
        $today = Carbon::today()->toDateString();

        PresensiMengajar::where('ptk_id', 'like', 'ptk-guru-gps-test%')->delete();

        $pengaturan = PresensiPengaturan::getPengaturan();
        $this->originalPresensiPengaturan = $pengaturan->only(['latitude', 'longitude', 'radius_meter', 'require_location']);
        $pengaturan->update([
            'latitude' => -6.2,
            'longitude' => 106.8,
            'radius_meter' => 100,
            'require_location' => true,
        ]);

        return [$today, (int) round(microtime(true) * 1000)];
    }

    private function geoPayload(string $today, int $nowMs, array $overrides = []): array
    {
        return array_merge([
            'rombongan_belajar_id' => 'rombel-guru-gps-test',
            'nama_mata_pelajaran' => 'Matematika',
            'tanggal' => $today,
            'jam_ke_mulai' => 1,
            'jam_ke_selesai' => 2,
            'status' => 'H',
            'geo_samples' => [
                ['lat' => -6.200010, 'lon' => 106.800010, 'accuracy' => 8, 'ts' => $nowMs - 2200],
                ['lat' => -6.200004, 'lon' => 106.800004, 'accuracy' => 7, 'ts' => $nowMs - 1100],
                ['lat' => -6.199998, 'lon' => 106.799999, 'accuracy' => 6, 'ts' => $nowMs - 200],
            ],
            'accuracy' => 6,
        ], $overrides);
    }

    public function test_guru_hadir_mengajar_tanpa_selfie_terverifikasi_gps()
    {
        [$today, $nowMs] = $this->preparePresensiMengajarToday();

        $response = $this->withSession(['user' => $this->getGuruUser()])
            ->postJson(route('dashboard.presensi-mengajar.store'), $this->geoPayload($today, $nowMs));

        $response->assertStatus(200);
        $response->assertJson(['status' => 'success']);

        $row = PresensiMengajar::where('ptk_id', 'ptk-guru-gps-test')
            ->where('tanggal', $today)
            ->first();
        $this->assertNotNull($row);
        $this->assertEqualsWithDelta(-6.199998, $row->latitude, 0.0000001);
        $this->assertEqualsWithDelta(106.799999, $row->longitude, 0.0000001);
        $this->assertSame(6.0, $row->akurasi_meter);
        $this->assertLessThanOrEqual(100, $row->jarak_meter);
    }

    public function test_guru_hadir_mengajar_tanpa_jejak_gps_ditolak()
    {
        [$today, $nowMs] = $this->preparePresensiMengajarToday();

        $payload = $this->geoPayload($today, $nowMs, ['rombongan_belajar_id' => 'rombel-guru-gps-test-2']);
        unset($payload['geo_samples'], $payload['accuracy']);

        $response = $this->withSession(['user' => $this->getGuruUser()])
            ->postJson(route('dashboard.presensi-mengajar.store'), $payload);

        $response->assertStatus(422);
        $response->assertJson(['status' => 'error']);
        $this->assertStringContainsString('Data lokasi GPS tidak ditemukan', $response->json('message'));
    }

    public function test_hadir_semua_rombel_and_reset_endpoints()
    {
        $admin = $this->getAdminUser();

        $rombel = DB::table('rombongan_belajar')->first();
        if (!$rombel) {
            $this->markTestSkipped('Tidak ada rombel untuk pengujian hadir semua.');
        }

        $responseHadir = $this->withSession(['user' => $admin])
            ->postJson(route('dashboard.presensi.kelas.hadir-semua'), [
                'rombongan_belajar_id' => $rombel->rombongan_belajar_id,
                'tanggal' => now()->toDateString(),
                'jam_ke' => '1',
            ]);

        $responseHadir->assertStatus(200);
        $responseHadir->assertJson(['status' => 'success']);

        $responseReset = $this->withSession(['user' => $admin])
            ->postJson(route('dashboard.presensi.kelas.reset'), [
                'rombongan_belajar_id' => $rombel->rombongan_belajar_id,
                'tanggal' => now()->toDateString(),
            ]);

        $responseReset->assertStatus(200);
        $responseReset->assertJson(['status' => 'success']);
    }
}
