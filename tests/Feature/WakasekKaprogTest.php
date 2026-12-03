<?php

namespace Tests\Feature;

use App\Models\RolePermission;
use App\Services\WakasekMetricsService;
use App\Support\LaboranScope;
use App\Support\PermissionDictionary;
use App\Support\Table;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Tahap 1 fitur Wakasek & Kaprog:
 *  - Dashboard agregasi (K1,S1,R1,H1,P1) via WakasekMetricsService.
 *  - Scope jurusan (P2) memakai LaboranScope untuk KAPROG.
 *
 * Pengujian berjalan di DB yang juga memuat data nyata: fixture memulihkan
 * penugasan yang disentuh (snapshot), tidak pernah mengosongkan tabel.
 */
class WakasekKaprogTest extends TestCase
{
    /** @var array<int, array{id:int, jurusan_id:?string}> */
    private array $restoreKaprog = [];

    protected function setUp(): void
    {
        parent::setUp();
        RolePermission::syncAvailablePermissions();
        LaboranScope::flush();
    }

    protected function tearDown(): void
    {
        foreach ($this->restoreKaprog as $row) {
            DB::table('ptk_tugas_tambahan')->where('id', $row['id'])->update(['jurusan_id' => $row['jurusan_id']]);
        }
        LaboranScope::flush();
        parent::tearDown();
    }

    public function test_metrics_service_menghasilkan_empat_stat_per_tugas(): void
    {
        foreach (['kurikulum', 'kesiswaan', 'sarpras', 'hubin', 'kaprog'] as $method) {
            $result = WakasekMetricsService::$method();

            $this->assertArrayHasKey('stats', $result, "Metrik {$method} wajib punya 'stats'.");
            $this->assertCount(4, $result['stats'], "Metrik {$method} wajib 4 kartu statistik.");
            foreach ($result['stats'] as $stat) {
                $this->assertArrayHasKey('label', $stat);
                $this->assertArrayHasKey('value', $stat);
                $this->assertArrayHasKey('icon', $stat);
            }
        }
    }

    public function test_for_code_menambah_highlight_indikator_pemantauan(): void
    {
        foreach (['WAKA_KURIKULUM', 'WAKA_KESISWAAN', 'WAKA_SARPRAS', 'WAKA_HUBIN', 'KAPROG'] as $kode) {
            $result = WakasekMetricsService::forCode($kode);

            $this->assertCount(4, $result['stats'], "forCode({$kode}) wajib 4 kartu utama.");
            $this->assertNotEmpty($result['highlights'], "forCode({$kode}) wajib punya indikator pemantauan tambahan.");
            $this->assertArrayHasKey('charts', $result, "forCode({$kode}) wajib punya kunci 'charts' (boleh kosong).");
            foreach ($result['highlights'] as $h) {
                $this->assertArrayHasKey('label', $h);
                $this->assertArrayHasKey('value', $h);
                $this->assertArrayHasKey('icon', $h);
            }
        }
    }

    public function test_kaprog_menyediakan_presensi_harian_sebagai_chart(): void
    {
        $result = WakasekMetricsService::kaprog();

        $this->assertArrayNotHasKey('presensi_harian', $result, 'Presensi harian kini dirender sebagai chart, bukan blok tabel.');

        $chart = collect($result['charts'])->firstWhere('id', 'chartPresensiHarian');
        if ($chart === null) {
            $this->markTestSkipped('Tidak ada data presensi harian hari ini.');
        }

        $this->assertSame('doughnut', $chart['type']);
        $this->assertNotEmpty($chart['labels']);
        foreach ($chart['datasets'] as $ds) {
            $this->assertCount(count($chart['labels']), $ds['data']);
        }
        $this->assertSame('dashboard.presensi.index', $chart['action_route'] ?? null);
    }

    public function test_kaprog_mendapat_akses_modul_presensi_dan_kalender(): void
    {
        $row = $this->firstActiveKaprog();
        $this->assertNotNull($row, 'Butuh satu penugasan KAPROG aktif.');

        $session = ['user' => [
            'id' => $row->user_id,
            'pengguna_id' => $row->user_id,
            'nama' => 'Kaprog Uji',
            'role' => 'guru',
            'ptk_id' => $row->ptk_id,
        ]];

        RolePermission::clearRuntimeCache();

        foreach (['menu_kalender_pendidikan', 'menu_peserta_didik_tidak_aktif', 'menu_presensi_mengajar', 'menu_presensi_peserta_didik'] as $key) {
            $this->assertTrue(
                RolePermission::canAccess($session['user'], $key, 'read'),
                "Kaprog wajib punya akses '{$key}'."
            );
        }
    }

    public function test_kaprog_menyediakan_konfigurasi_chart_valid(): void
    {
        $result = WakasekMetricsService::kaprog();

        $this->assertArrayHasKey('charts', $result, 'Kaprog wajib menyediakan kunci charts.');

        foreach ($result['charts'] as $chart) {
            $this->assertArrayHasKey('id', $chart);
            $this->assertArrayHasKey('type', $chart);
            $this->assertArrayHasKey('title', $chart);
            $this->assertNotEmpty($chart['labels'], "Chart {$chart['id']} wajib punya label.");
            $this->assertNotEmpty($chart['datasets'], "Chart {$chart['id']} wajib punya dataset.");
            foreach ($chart['datasets'] as $ds) {
                $this->assertArrayHasKey('data', $ds);
                $this->assertCount(count($chart['labels']), $ds['data'], "Panjang data {$chart['id']} wajib sama dengan label.");
            }
        }
    }

    public function test_kaprog_chart_rombel_bulat_dan_tren_presensi_dua_garis(): void
    {
        $charts = collect(WakasekMetricsService::kaprog()['charts'])->keyBy('id');

        // Chart sebaran siswa per rombel wajib lingkaran (doughnut), bukan batang.
        if ($charts->has('chartKaprogRombel')) {
            $this->assertSame('doughnut', $charts['chartKaprogRombel']['type']);
        }

        // Chart tren presensi: garis memanjang, 2 dataset (peserta didik & guru).
        if ($charts->has('chartKaprogPresensiTrend')) {
            $trend = $charts['chartKaprogPresensiTrend'];
            $this->assertSame('line', $trend['type']);
            $this->assertCount(2, $trend['datasets'], 'Tren presensi wajib 2 garis (PD & Guru).');

            // Data tren wajib real (angka 0–100), bukan null/string.
            foreach ($trend['datasets'] as $ds) {
                foreach ($ds['data'] as $v) {
                    $this->assertIsNumeric($v, "Nilai tren {$ds['label']} wajib numerik.");
                    $this->assertGreaterThanOrEqual(0, $v);
                    $this->assertLessThanOrEqual(100, $v);
                }
            }
        }
    }

    public function test_kurikulum_pakai_chart_bukan_tabel_beban(): void
    {
        $result = WakasekMetricsService::kurikulum();

        // Tabel beban mengajar dihapus, digantikan chart.
        $this->assertNull($result['table'], 'Waka Kurikulum tidak boleh lagi memakai tabel beban mengajar.');
        $this->assertNotEmpty($result['charts'], 'Waka Kurikulum wajib punya chart.');
        $byId = collect($result['charts'])->keyBy('id');
        $this->assertTrue($byId->has('chartKurikulumPresensiTrend'), 'Wajib ada chart tren kehadiran PD & guru.');
        $this->assertTrue($byId->has('chartKurikulumKelompokJam'), 'Wajib ada chart distribusi beban jam.');
        $this->assertTrue($byId->has('chartGtkStatus'), 'Wajib ada rekap GTK status kepegawaian.');
        $this->assertTrue($byId->has('chartGtkKelompok'), 'Wajib ada rekap GTK guru vs tendik.');
        $this->assertTrue($byId->has('chartGtkGender'), 'Wajib ada rekap GTK jenis kelamin.');
        $this->assertTrue($byId->has('chartPdGender'), 'Wajib ada rekap PD jenis kelamin.');
        $this->assertTrue($byId->has('chartPdAgama'), 'Wajib ada rekap PD agama.');
        $this->assertTrue($byId->has('chartPdTingkat'), 'Wajib ada rekap PD per tingkat.');
        $this->assertTrue($byId->has('chartPdJurusan'), 'Wajib ada rekap PD per jurusan.');

        foreach ($result['charts'] as $chart) {
            $this->assertNotEmpty($chart['labels'], "Chart {$chart['id']} wajib punya label.");
            foreach ($chart['datasets'] as $ds) {
                $this->assertCount(count($chart['labels']), $ds['data'], "Panjang data {$chart['id']} wajib sama dengan label.");
            }
        }
    }

    public function test_modul_sistem_memiliki_landing_route(): void
    {
        $modules = RolePermission::getAllSystemModules();

        foreach (['menu_jadwal_kbm', 'menu_rombel', 'menu_buku_tamu', 'menu_pengumuman'] as $key) {
            $this->assertArrayHasKey($key, $modules);
            $this->assertNotEmpty($modules[$key]['route'] ?? null, "Modul {$key} wajib punya route pendarat.");
            $this->assertTrue(
                Route::has($modules[$key]['route']),
                "Route pendarat {$modules[$key]['route']} wajib terdaftar."
            );
        }
    }

    public function test_setiap_route_pendarat_modul_terdaftar(): void
    {
        $routes = PermissionDictionary::landingRoutes();
        $this->assertNotEmpty($routes);

        foreach ($routes as $key => $route) {
            $this->assertTrue(
                Route::has($route),
                "Route pendarat '{$route}' untuk {$key} wajib terdaftar di router."
            );
        }
    }

    public function test_halaman_cetak_pemantauan_dapat_diakses_admin(): void
    {
        $admin = $this->adminSession();

        foreach (['waka-kurikulum', 'waka-kesiswaan', 'waka-hubin', 'waka-sarpras', 'kaprog'] as $slug) {
            $response = $this->withSession(['user' => $admin])
                ->get(route('dashboard.tugas-tambahan.cetak', ['kode' => $slug]));

            $response->assertStatus(200, "Cetak pemantauan '{$slug}' harus tampil (200) untuk admin.");
            $response->assertSee('Laporan Pemantauan Bidang', false);
        }
    }

    public function test_portal_duty_waka_dan_kaprog_dapat_diakses_admin(): void
    {
        $admin = $this->adminSession();

        foreach (['waka-kurikulum', 'waka-kesiswaan', 'waka-hubin', 'waka-sarpras', 'kaprog'] as $slug) {
            $response = $this->withSession(['user' => $admin])
                ->get(route('dashboard.tugas-tambahan.show', ['kode' => $slug]));

            $response->assertStatus(200, "Portal tugas '{$slug}' harus tampil (200) untuk admin.");
            $response->assertSee('Ringkasan Kinerja Bidang', false);
        }
    }

    public function test_kaprog_scope_mengunci_ke_jurusan_sendiri(): void
    {
        $row = $this->firstActiveKaprog();
        $this->assertNotNull($row, 'Butuh satu baris penugasan KAPROG untuk pengujian scope.');

        $this->restoreKaprog[] = ['id' => $row->id, 'jurusan_id' => $row->jurusan_id];
        DB::table('ptk_tugas_tambahan')->where('id', $row->id)->update(['jurusan_id' => '16012425']);
        LaboranScope::flush();

        $session = ['user' => [
            'id' => $row->user_id,
            'pengguna_id' => $row->user_id,
            'nama' => 'Kaprog Uji',
            'role' => 'guru',
            'ptk_id' => $row->ptk_id,
        ]];

        $this->withSession($session);

        $ids = LaboranScope::scopedJurusanIds();

        $this->assertSame(['16012425'], $ids, 'Kaprog dengan penugasan jurusan harus terkunci ke jurusan itu.');
    }

    public function test_tanpa_penugasan_jurusan_scope_permisif(): void
    {
        $row = $this->firstActiveKaprog();
        if (! $row) {
            $this->markTestSkipped('Tidak ada penugasan KAPROG.');
        }

        $this->restoreKaprog[] = ['id' => $row->id, 'jurusan_id' => $row->jurusan_id];
        DB::table('ptk_tugas_tambahan')->where('id', $row->id)->update(['jurusan_id' => null]);
        LaboranScope::flush();

        $this->withSession(['user' => [
            'id' => $row->user_id,
            'pengguna_id' => $row->user_id,
            'nama' => 'Kaprog Uji',
            'role' => 'guru',
            'ptk_id' => $row->ptk_id,
        ]]);

        $this->assertNull(
            LaboranScope::scopedJurusanIds(),
            'Penugasan jurusan kosong harus permisif (tidak mengunci modul).'
        );
    }

    public function test_admin_tidak_terbatas_jurusan(): void
    {
        $this->withSession(['user' => $this->adminSession()]);

        $this->assertNull(LaboranScope::scopedJurusanIds(), 'Admin wajib lintas jurusan.');
    }

    public function test_kaprog_dapat_membuka_rombel_dan_pembelajaran(): void
    {
        $row = $this->firstActiveKaprog();
        $this->assertNotNull($row, 'Butuh satu penugasan KAPROG aktif.');

        $session = ['user' => [
            'id' => $row->user_id,
            'pengguna_id' => $row->user_id,
            'nama' => 'Kaprog Uji',
            'role' => 'guru',
            'ptk_id' => $row->ptk_id,
        ]];

        RolePermission::clearRuntimeCache();

        foreach (['menu_rombel', 'menu_pembelajaran'] as $key) {
            $this->assertTrue(
                RolePermission::canAccess($session['user'], $key, 'read'),
                "Kaprog wajib punya akses '{$key}' (regresi: canAccess memakai \$user, bukan string role)."
            );
        }
    }

    public function test_kaprog_dapat_membuka_halaman_rombel_pembelajaran_presensi(): void
    {
        $row = $this->firstActiveKaprog();
        $this->assertNotNull($row, 'Butuh satu penugasan KAPROG aktif.');

        $session = ['user' => [
            'id' => $row->user_id,
            'pengguna_id' => $row->user_id,
            'nama' => 'Kaprog Uji',
            'role' => 'guru',
            'ptk_id' => $row->ptk_id,
        ]];

        RolePermission::clearRuntimeCache();

        foreach ([
            'dashboard.rombel.index',
            'dashboard.pembelajaran.index',
            'dashboard.presensi-mengajar.index',
            'dashboard.presensi.index',
        ] as $route) {
            $response = $this->withSession($session)->get(route($route));
            $response->assertStatus(200, "Kaprog wajib dapat membuka '{$route}' (tidak dialihkan/ditolak).");
        }
    }

    public function test_waka_kurikulum_can_monitor_all_guru_presensi_dan_agenda(): void
    {
        $row = $this->firstActiveWakaKurikulum();
        if (! $row) {
            $this->markTestSkipped('Tidak ada penugasan WAKA_KURIKULUM aktif dengan ptk_id.');
        }

        $session = ['user' => [
            'id' => $row->user_id,
            'pengguna_id' => $row->user_id,
            'nama' => 'Waka Kurikulum Uji',
            'role' => 'guru',
            'ptk_id' => $row->ptk_id,
        ]];

        RolePermission::clearRuntimeCache();

        foreach (['menu_presensi_mengajar', 'menu_agenda_kbm'] as $key) {
            $this->assertTrue(
                RolePermission::canAccess($session['user'], $key, 'read'),
                "Waka Kurikulum wajib punya akses '{$key}'."
            );
        }

        foreach ([
            'dashboard.presensi-mengajar.index',
            'dashboard.agenda-kbm.index',
        ] as $route) {
            $this->withSession($session)->get(route($route))->assertStatus(200);
        }

        // Mode pemantauan: filter guru tampil (bukan tampilan guru-sendiri).
        $this->withSession($session)
            ->get(route('dashboard.presensi-mengajar.index'))
            ->assertSee('Semua Guru Mapel', false);
        $this->withSession($session)
            ->get(route('dashboard.agenda-kbm.index'))
            ->assertSee('Semua Guru', false);
    }

    private function firstActiveKaprog(): ?object
    {
        if (! Table::exists('ptk_tugas_tambahan') || ! Table::exists('ref_tugas_tambahan')) {
            return null;
        }

        return DB::table('ptk_tugas_tambahan as p')
            ->join('ref_tugas_tambahan as r', 'p.tugas_tambahan_id', '=', 'r.id')
            ->where('r.kode', 'KAPROG')
            ->where('p.is_active', true)
            ->select('p.id', 'p.user_id', 'p.ptk_id', 'p.jurusan_id')
            ->first();
    }

    public function test_kesiswaan_pakai_chart_peserta_didik_dan_presensi_harian(): void
    {
        $result = WakasekMetricsService::kesiswaan();

        $this->assertNotEmpty($result['charts'], 'Kesiswaan wajib punya chart peserta didik.');

        $byId = collect($result['charts'])->keyBy('id');
        foreach (['chartPdGender', 'chartPdAgama', 'chartPdTingkat', 'chartPdJurusan'] as $id) {
            $this->assertTrue($byId->has($id), "Kesiswaan wajib punya chart '{$id}'.");
        }
        // Tidak boleh ada chart GTK di dashboard kesiswaan.
        $this->assertFalse($byId->has('chartGtkStatus'), 'Kesiswaan tidak boleh memuat chart GTK.');

        foreach ($result['charts'] as $chart) {
            $this->assertNotEmpty($chart['labels'], "Chart {$chart['id']} wajib punya label.");
            foreach ($chart['datasets'] as $ds) {
                $this->assertCount(count($chart['labels']), $ds['data'], "Panjang data {$chart['id']} wajib sama dengan label.");
            }
        }

        $this->assertArrayNotHasKey('presensi_harian', $result, 'Kesiswaan kini memakai chart presensi harian, bukan blok tabel.');
        $presensi = $byId->get('chartPresensiHarian');
        if ($presensi === null) {
            $this->markTestSkipped('Tidak ada data presensi harian.');
        }
        $this->assertSame('doughnut', $presensi['type'], 'Presensi harian = rekap donat status kehadiran.');
        $this->assertSame('dashboard.presensi.index', $presensi['action_route'] ?? null);

        // Tren 7 hari: garis PD vs Guru (skala sekolah).
        $trend = $byId->get('chartKesiswaanPresensiTrend');
        $this->assertNotNull($trend, 'Kesiswaan wajib punya chart tren presensi 7 hari.');
        $this->assertSame('line', $trend['type']);
        $this->assertCount(2, $trend['datasets'], 'Tren wajib 2 garis (PD & Guru).');
    }

    public function test_waka_kesiswaan_dapat_akses_presensi_peserta_didik(): void
    {
        $row = $this->firstActiveWakaKesiswaan();
        if (! $row) {
            $this->markTestSkipped('Tidak ada penugasan WAKA_KESISWAAN aktif dengan ptk_id.');
        }

        $session = ['user' => [
            'id' => $row->user_id,
            'pengguna_id' => $row->user_id,
            'nama' => 'Waka Kesiswaan Uji',
            'role' => 'guru',
            'ptk_id' => $row->ptk_id,
        ]];

        RolePermission::clearRuntimeCache();

        $this->assertTrue(
            RolePermission::canAccess($session['user'], 'menu_presensi_peserta_didik', 'read'),
            'Waka Kesiswaan wajib punya akses menu_presensi_peserta_didik.'
        );

        $this->withSession($session)
            ->get(route('dashboard.presensi.index'))
            ->assertStatus(200);
    }

    private function firstActiveWakaKesiswaan(): ?object
    {
        if (! Table::exists('ptk_tugas_tambahan') || ! Table::exists('ref_tugas_tambahan')) {
            return null;
        }

        return DB::table('ptk_tugas_tambahan as p')
            ->join('ref_tugas_tambahan as r', 'p.tugas_tambahan_id', '=', 'r.id')
            ->where('r.kode', 'WAKA_KESISWAAN')
            ->where('p.is_active', true)
            ->whereNotNull('p.ptk_id')
            ->select('p.id', 'p.user_id', 'p.ptk_id')
            ->first();
    }

    private function firstActiveWakaKurikulum(): ?object
    {
        if (! Table::exists('ptk_tugas_tambahan') || ! Table::exists('ref_tugas_tambahan')) {
            return null;
        }

        return DB::table('ptk_tugas_tambahan as p')
            ->join('ref_tugas_tambahan as r', 'p.tugas_tambahan_id', '=', 'r.id')
            ->where('r.kode', 'WAKA_KURIKULUM')
            ->where('p.is_active', true)
            ->whereNotNull('p.ptk_id')
            ->select('p.id', 'p.user_id', 'p.ptk_id')
            ->first();
    }

    private function adminSession(): array
    {
        $admin = DB::table('pengguna')->where('peran_id_str', 'Administrator')->first();

        return [
            'id' => $admin->pengguna_id,
            'pengguna_id' => $admin->pengguna_id,
            'name' => $admin->nama,
            'nama' => $admin->nama,
            'username' => $admin->username,
            'role' => 'admin',
            'peran_id_str' => $admin->peran_id_str,
            'ptk_id' => $admin->ptk_id ?? null,
        ];
    }
}
