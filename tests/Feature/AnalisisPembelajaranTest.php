<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Support\SingkatanMapel;
use Tests\TestCase;

/**
 * Analisis Pembelajaran: rencana jam mengajar manual + sumber jadwal.
 */
class AnalisisPembelajaranTest extends TestCase
{
    private array $rombelIds = [];

    private array $ptkIds = [];

    private array $dutyIds = [];

    private array $batasIds = [];

    private array $kelompokRefIds = [];

    private array $mapelRefIds = [];

    protected function tearDown(): void
    {
        if ($this->mapelRefIds) {
            DB::table('referensi_mapel')->whereIn('id', $this->mapelRefIds)->delete();
        }

        if ($this->kelompokRefIds) {
            DB::table('referensi_kelompok_mapel')
                ->whereIn('id', $this->kelompokRefIds)
                ->whereNotIn('id', fn($q) => $q->select('kelompok_id')->from('referensi_mapel'))
                ->delete();
        }

        if ($this->batasIds) {
            DB::table('analisis_jam_maksimal')->whereIn('id', $this->batasIds)->delete();
        }

        if ($this->dutyIds) {
            DB::table('ptk_tugas_tambahan')->whereIn('id', $this->dutyIds)->delete();
        }

        if ($this->rombelIds) {
            DB::table('pembelajaran_analisis')->whereIn('rombongan_belajar_id', $this->rombelIds)->delete();
            DB::table('jadwal_kbm')->whereIn('rombongan_belajar_id', $this->rombelIds)->delete();
            DB::table('pembelajaran')->whereIn('rombongan_belajar_id', $this->rombelIds)->delete();
            DB::table('rombongan_belajar')->whereIn('rombongan_belajar_id', $this->rombelIds)->delete();
        }

        if ($this->ptkIds) {
            DB::table('gtk')->whereIn('ptk_id', $this->ptkIds)->delete();
        }

        parent::tearDown();
    }

    private function adminSession(): array
    {
        $admin = DB::table('pengguna')->where('peran_id_str', 'Administrator')->first();

        return ['user' => [
            'id'           => $admin->pengguna_id,
            'pengguna_id'  => $admin->pengguna_id,
            'name'         => $admin->nama,
            'nama'         => $admin->nama,
            'username'     => $admin->username,
            'role'         => 'admin',
            'peran_id_str' => $admin->peran_id_str,
        ]];
    }

    private function buatRombel(string $nama): string
    {
        $id = (string) Str::uuid();
        DB::table('rombongan_belajar')->insert([
            'rombongan_belajar_id'  => $id,
            'nama'                  => $nama,
            'tingkat_pendidikan_id' => '11',
            'jenis_rombel'          => 1,
            'jenis_rombel_str'      => 'Kelas',
        ]);
        $this->rombelIds[] = $id;

        return $id;
    }

    private function buatGuru(string $nama): string
    {
        $id = (string) Str::uuid();
        DB::table('gtk')->insert(['ptk_id' => $id, 'nama' => $nama, 'jenis_kelamin' => 'L']);
        $this->ptkIds[] = $id;

        return $id;
    }

    private function buatPembelajaran(string $rombelId, string $ptkId, string $mapelId, string $namaMapel, int $jam): string
    {
        $id = (string) Str::uuid();
        DB::table('pembelajaran')->insert([
            'pembelajaran_id'         => $id,
            'rombongan_belajar_id'    => $rombelId,
            'mata_pelajaran_id'       => $mapelId,
            'nama_mata_pelajaran'     => $namaMapel,
            'ptk_id'                  => $ptkId,
            'jam_mengajar_per_minggu'  => (string) $jam,
        ]);

        return $id;
    }

    public function test_halaman_analisis_dapat_dibuka_admin(): void
    {
        $response = $this->withSession($this->adminSession())
            ->get(route('dashboard.analisis-pembelajaran.index'));

        $response->assertOk();
        $response->assertSee('Analisis Pembelajaran');
        $response->assertSeeInOrder(['Ringkasan Analisis', 'Referensi', 'Struktur Kurikulum']);
        $response->assertSee('Referensi');
        $response->assertSee('Input Analisis');
        // Sidebar Master Data: Analisis Pembelajaran sejajar sebelum Pembelajaran.
        $response->assertSeeInOrder(['Master Data', 'Analisis Pembelajaran', 'Pembelajaran', 'Jadwal KBM']);

        $referensi = $this->withSession($this->adminSession())
            ->get(route('dashboard.analisis-pembelajaran.index', ['tab' => 'referensi']));
        $referensi->assertOk()
            ->assertDontSee('btnTambahAnalisis', false)
            ->assertSee('btnTambahKelompok', false)
            ->assertSee('btnTambahMapelRef', false);

        $input = $this->withSession($this->adminSession())
            ->get(route('dashboard.analisis-pembelajaran.index', ['tab' => 'input']));
        $input->assertOk()
            ->assertSee('btnTambahAnalisis', false)
            ->assertDontSee('btnTambahKelompok', false);
    }

    public function test_singkatan_kode_mapel_dari_nama(): void
    {
        $this->assertSame('PABP', SingkatanMapel::dari('Pendidikan Agama dan Budi Pekerti'));
        $this->assertSame('BI', SingkatanMapel::dari('Bahasa Indonesia'));
        $this->assertSame('MAT', SingkatanMapel::dari('Matematika'));
    }

    public function test_urutan_otomatis_dan_digeser_lewat_ubah(): void
    {
        $session = $this->withSession($this->adminSession());

        $k1 = $session->postJson(route('dashboard.analisis-pembelajaran.kelompok-simpan'), [
            'kode' => 'Q1',
            'nama' => 'Kelompok Q1',
        ])->assertOk()->json('data');
        $k2 = $session->postJson(route('dashboard.analisis-pembelajaran.kelompok-simpan'), [
            'kode' => 'Q2',
            'nama' => 'Kelompok Q2',
        ])->assertOk()->json('data');
        $this->kelompokRefIds[] = $k1['id'];
        $this->kelompokRefIds[] = $k2['id'];

        // Baru: nomor urut otomatis berurutan.
        $this->assertSame((int) $k1['urutan'] + 1, (int) $k2['urutan']);

        $m1 = $session->postJson(route('dashboard.analisis-pembelajaran.mapel-simpan'), [
            'kelompok_id' => $k1['id'],
            'nama'        => 'Alpha Mapel',
        ])->assertOk()->json('data');
        $m2 = $session->postJson(route('dashboard.analisis-pembelajaran.mapel-simpan'), [
            'kelompok_id' => $k2['id'],
            'nama'        => 'Beta Mapel',
        ])->assertOk()->json('data');
        $this->mapelRefIds[] = $m1['id'];
        $this->mapelRefIds[] = $m2['id'];

        $this->assertSame((int) $m1['urutan'] + 1, (int) $m2['urutan']);

        // Geser hanya lewat ubah: kirim urutan besar → jadi paling akhir.
        $session->postJson(route('dashboard.analisis-pembelajaran.mapel-simpan'), [
            'id'          => $m1['id'],
            'kelompok_id' => $k1['id'],
            'nama'        => 'Alpha Mapel',
            'urutan'      => 999,
        ])->assertOk();
        $this->assertSame(
            (int) DB::table('referensi_mapel')->max('urutan'),
            (int) DB::table('referensi_mapel')->where('id', $m1['id'])->value('urutan')
        );

        $session->postJson(route('dashboard.analisis-pembelajaran.mapel-simpan'), [
            'id'          => $m2['id'],
            'kelompok_id' => $k2['id'],
            'nama'        => 'Beta Mapel',
            'urutan'      => 1,
        ])->assertOk();
        $this->assertSame(1, (int) DB::table('referensi_mapel')->where('id', $m2['id'])->value('urutan'));
    }

    public function test_baris_analisis_manual_dipakai_sebagai_sumber_jadwal(): void
    {
        $rombelId = $this->buatRombel('QA ANL ' . substr(uniqid(), -4));
        $ptkId = $this->buatGuru('Guru QA Analisis');

        $session = $this->withSession($this->adminSession());

        $session->postJson(route('dashboard.analisis-pembelajaran.grid-simpan'), [
            'rombongan_belajar_id' => $rombelId,
            'mata_pelajaran_id'    => '300110000',
            'nama_mata_pelajaran'  => 'Bahasa Indonesia',
            'ptk_id'               => $ptkId,
            'jam'                  => 4,
        ])->assertOk()->assertJsonPath('total', 4);

        $list = $session->getJson(route('dashboard.jadwal-kbm.pembelajaran-by-rombel', [
            'rombel_id' => $rombelId,
            'sumber'    => 'analisis',
        ]));
        $list->assertOk();

        $items = $list->json('pembelajaran');
        $this->assertCount(1, $items);
        $this->assertStringStartsWith('ANL-', $items[0]['pembelajaran_id']);
        $this->assertSame('Bahasa Indonesia', $items[0]['nama_mata_pelajaran']);

        $store = $session->postJson(route('dashboard.jadwal-kbm.store'), [
            'rombongan_belajar_id' => $rombelId,
            'pembelajaran_id'      => $items[0]['pembelajaran_id'],
            'hari'                 => 'Sabtu',
            'jam_ke_mulai'         => 15,
            'jam_ke_selesai'       => 15,
            'jam_mulai'            => '20:00',
            'jam_selesai'          => '20:45',
        ]);
        $store->assertOk()->assertJsonPath('success', true);

        $jadwal = DB::table('jadwal_kbm')->where('pembelajaran_id', $items[0]['pembelajaran_id'])->first();
        $this->assertNotNull($jadwal);
        $this->assertSame($ptkId, $jadwal->ptk_id);
        $this->assertSame('300110000', $jadwal->mata_pelajaran_id);

        $setelah = $session->getJson(route('dashboard.jadwal-kbm.pembelajaran-by-rombel', [
            'rombel_id' => $rombelId,
            'sumber'    => 'analisis',
        ]));
        $this->assertSame(1, $setelah->json('pembelajaran.0.terjadwal_jp'));
        $this->assertSame(3, $setelah->json('pembelajaran.0.sisa_jp'));

        $rekap = $session->getJson(route('dashboard.analisis-pembelajaran.rekap', ['rombel' => $rombelId]));
        $rekap->assertOk()->assertJsonPath('rekap.0.nama_guru', 'Guru QA Analisis');
        $rekap->assertJsonPath('rekap.0.total_jp', '4');

        $manual = $session->get(route('dashboard.jadwal-kbm.manual.index', [
            'rombel_id' => $rombelId,
            'sumber'    => 'analisis',
        ]));
        $manual->assertOk();
        $manual->assertSee('Bahasa Indonesia');
        $manual->assertSee('sumber=analisis', false);
    }

    public function test_batas_jam_dan_matriks_menandai_kelebihan(): void
    {
        $rombelId = $this->buatRombel('QA MTX ' . substr(uniqid(), -4));
        $ptkId = $this->buatGuru('Guru QA Matriks');
        $this->buatPembelajaran($rombelId, $ptkId, '300110000', 'Bahasa Indonesia', 4);

        $session = $this->withSession($this->adminSession());

        $session->get(route('dashboard.analisis-pembelajaran.index', ['tab' => 'struktur']))
            ->assertOk()
            ->assertSee('Struktur Kurikulum')
            ->assertSee('struktur-grid-wrap', false);

        $batas = $session->postJson(route('dashboard.analisis-pembelajaran.batas-simpan'), [
            'tingkat_pendidikan_id' => '11',
            'jurusan_id'            => null,
            'mata_pelajaran_id'     => '300110000',
            'nama_mata_pelajaran'   => 'Bahasa Indonesia',
            'jam_maksimal'          => 3,
        ]);
        $batas->assertOk();
        $this->batasIds[] = $batas->json('data.id');

        $session->get(route('dashboard.analisis-pembelajaran.index', ['tab' => 'input', 'tingkat' => '11']))
            ->assertOk()
            ->assertSee('Matriks jam mengajar');

        $simpan = $session->postJson(route('dashboard.analisis-pembelajaran.grid-simpan'), [
            'rombongan_belajar_id' => $rombelId,
            'mata_pelajaran_id'    => '300110000',
            'nama_mata_pelajaran'  => 'Bahasa Indonesia',
            'ptk_id'               => $ptkId,
            'jam'                  => 5,
        ]);
        $simpan->assertOk()
            ->assertJsonPath('total', 5)
            ->assertJsonPath('max', 3)
            ->assertJsonPath('over', true);

        $session->get(route('dashboard.analisis-pembelajaran.index', ['tab' => 'input', 'tingkat' => '11']))
            ->assertOk()
            ->assertSee('ag-cell', false)
            ->assertSee('Bahasa Indonesia');

        $dashboard = $session->get(route('dashboard.analisis-pembelajaran.index', ['tab' => 'dashboard']));
        $dashboard->assertOk();
        $dashboard->assertSee('Pelanggaran Batas Jam Maksimal');
        $dashboard->assertSee('+2 JP');
        $dashboard->assertSee('Guru Kelebihan');

        $hapus = $session->postJson(route('dashboard.analisis-pembelajaran.batas-simpan'), [
            'tingkat_pendidikan_id' => '11',
            'jurusan_id'            => null,
            'mata_pelajaran_id'     => '300110000',
            'nama_mata_pelajaran'   => 'Bahasa Indonesia',
            'jam_maksimal'          => 0,
        ]);
        $hapus->assertOk()->assertJsonPath('jam', 0);

        $this->assertSame(0, DB::table('analisis_jam_maksimal')
            ->where('tingkat_pendidikan_id', '11')
            ->where('mata_pelajaran_id', '300110000')
            ->whereNull('jurusan_id')
            ->count());
    }

    public function test_referensi_dan_struktur_kurikulum(): void
    {
        $session = $this->withSession($this->adminSession());

        $kelompok = $session->postJson(route('dashboard.analisis-pembelajaran.kelompok-simpan'), [
            'kode'   => 'QA',
            'nama'   => 'Kelompok QA',
            'urutan' => 99,
        ]);
        $kelompok->assertOk();
        $kelompokId = $kelompok->json('data.id');
        $this->kelompokRefIds[] = $kelompokId;

        $mapel = $session->postJson(route('dashboard.analisis-pembelajaran.mapel-simpan'), [
            'kelompok_id' => $kelompokId,
            'nama'        => 'Mapel QA',
            'urutan'      => 1,
        ]);
        $mapel->assertOk()->assertJsonPath('data.mata_pelajaran_id', 'MQ');
        $mapelId = $mapel->json('data.id');
        $this->mapelRefIds[] = $mapelId;

        $simpan = $session->postJson(route('dashboard.analisis-pembelajaran.struktur-simpan'), [
            'mapel_id' => $mapelId,
            'field'    => 'jam_x1',
            'jam'      => 4,
        ]);
        $simpan->assertOk()->assertJsonPath('saved', true);

        $struktur = $session->get(route('dashboard.analisis-pembelajaran.index', ['tab' => 'struktur']));
        $struktur->assertOk()
            ->assertSee('Struktur Kurikulum')
            ->assertSee('QA. Kelompok QA')
            ->assertSee('Mapel QA')
            ->assertSee('sk-cell', false);

        $referensi = $session->get(route('dashboard.analisis-pembelajaran.index', ['tab' => 'referensi']));
        $referensi->assertOk()
            ->assertSee('Kelompok Mapel')
            ->assertSee('Kelompok QA')
            ->assertSee('Mapel QA');

        $this->assertSame(4, (int) DB::table('referensi_mapel')->where('id', $mapelId)->value('jam_x1'));

        // Jam maksimal dashboard ikut struktur kurikulum bila batas manual kosong.
        $session->postJson(route('dashboard.analisis-pembelajaran.struktur-simpan'), [
            'mapel_id' => $mapelId,
            'field'    => 'jam_xi1',
            'jam'      => 2,
        ])->assertOk();
        $session->postJson(route('dashboard.analisis-pembelajaran.struktur-simpan'), [
            'mapel_id' => $mapelId,
            'field'    => 'jam_xi2',
            'jam'      => 3,
        ])->assertOk();

        $rombelId = $this->buatRombel('QA STR ' . substr(uniqid(), -4));
        $ptkId = $this->buatGuru('Guru QA Struktur');
        $this->buatPembelajaran($rombelId, $ptkId, 'MQ', 'Mapel QA', 5);

        $grid = $session->postJson(route('dashboard.analisis-pembelajaran.grid-simpan'), [
            'rombongan_belajar_id' => $rombelId,
            'mata_pelajaran_id'    => 'MQ',
            'nama_mata_pelajaran'  => 'Mapel QA',
            'ptk_id'               => $ptkId,
            'jam'                  => 5,
        ]);
        $grid->assertOk()
            ->assertJsonPath('max', 3)
            ->assertJsonPath('over', true);

        $session->get(route('dashboard.analisis-pembelajaran.index', ['tab' => 'dashboard']))
            ->assertOk()
            ->assertSee('+2 JP');

        $ubah = $session->postJson(route('dashboard.analisis-pembelajaran.mapel-simpan'), [
            'id'          => $mapelId,
            'kelompok_id' => $kelompokId,
            'nama'        => 'Mapel QA Edit',
            'urutan'      => 2,
        ]);
        $ubah->assertOk();

        $session->deleteJson(route('dashboard.analisis-pembelajaran.mapel-hapus', ['id' => $mapelId]))->assertOk();
        $session->deleteJson(route('dashboard.analisis-pembelajaran.kelompok-hapus', ['id' => $kelompokId]))->assertOk();
    }

    public function test_struktur_jam_per_jurusan_menimpa_jam_global(): void
    {
        $session = $this->withSession($this->adminSession());

        $kelompokId = $session->postJson(route('dashboard.analisis-pembelajaran.kelompok-simpan'), [
            'kode' => 'QJ',
            'nama' => 'Kelompok QJ',
        ])->assertOk()->json('data.id');
        $this->kelompokRefIds[] = $kelompokId;

        $mapelId = $session->postJson(route('dashboard.analisis-pembelajaran.mapel-simpan'), [
            'kelompok_id' => $kelompokId,
            'nama'        => 'Mapel QJ',
        ])->assertOk()->json('data.id');
        $this->mapelRefIds[] = $mapelId;

        // Jam global dulu (tanpa jurusan).
        $session->postJson(route('dashboard.analisis-pembelajaran.struktur-simpan'), [
            'mapel_id' => $mapelId,
            'field'    => 'jam_x1',
            'jam'      => 2,
        ])->assertOk()->assertJsonPath('saved', true);

        // Rombel berjurusan supaya selector jurusan muncul di halaman.
        $rombelId = (string) Str::uuid();
        DB::table('rombongan_belajar')->insert([
            'rombongan_belajar_id'  => $rombelId,
            'nama'                  => 'QJ Rombel',
            'tingkat_pendidikan_id' => '11',
            'jenis_rombel'          => 1,
            'jenis_rombel_str'      => 'Kelas',
            'jurusan_id'            => 'QJ1',
            'jurusan_id_str'        => 'Jurusan QJ',
        ]);
        $this->rombelIds[] = $rombelId;

        $session->postJson(route('dashboard.analisis-pembelajaran.struktur-simpan'), [
            'mapel_id'   => $mapelId,
            'field'      => 'jam_x1',
            'jam'        => 5,
            'jurusan_id' => 'Jurusan QJ',
        ])->assertOk()->assertJsonPath('saved', true);

        // Global tetap, jam jurusan tersimpan terpisah (semester lain ikut disalin).
        $this->assertSame(2, (int) DB::table('referensi_mapel')->where('id', $mapelId)->value('jam_x1'));
        $this->assertSame(5, (int) DB::table('referensi_mapel_jurusan')
            ->where('mapel_id', $mapelId)->where('jurusan_id', 'Jurusan QJ')->value('jam_x1'));

        $session->get(route('dashboard.analisis-pembelajaran.index', [
            'tab'     => 'struktur',
            'jurusan' => 'Jurusan QJ',
        ]))->assertOk()
            ->assertSee('Jurusan QJ')
            ->assertSee('data-jurusan="Jurusan QJ"', false);
    }

    public function test_auto_generate_jadwal_memakai_sumber_analisis(): void
    {
        $session = $this->withSession($this->adminSession());

        $rombelId = $this->buatRombel('QA ANL AUTO ' . substr(uniqid(), -4));
        $ptkId = $this->buatGuru('Guru QA Auto Analisis ' . substr(uniqid(), -4));

        $session->postJson(route('dashboard.analisis-pembelajaran.grid-simpan'), [
            'rombongan_belajar_id' => $rombelId,
            'mata_pelajaran_id'    => 'QAANL',
            'nama_mata_pelajaran'  => 'Mapel QA Analisis',
            'ptk_id'               => $ptkId,
            'jam'                  => 2,
        ])->assertOk();

        $res = (new \App\Services\AutoSchedulerService())->generate([
            'clear_existing'        => true,
            'sumber'                => 'analisis',
            'rombongan_belajar_ids' => [$rombelId],
            'max_jp_per_sesi'       => 2,
        ]);

        $this->assertTrue($res['success'] ?? false);
        $this->assertSame(2, (int) ($res['total_jp'] ?? 0));
        $this->assertGreaterThan(0, DB::table('jadwal_kbm')
            ->where('rombongan_belajar_id', $rombelId)
            ->where('pembelajaran_id', 'like', 'ANL-%')
            ->count());
    }

    public function test_mapel_dapodik_tidak_otomatis_masuk_referensi(): void
    {
        $rombelId = $this->buatRombel('QA AUTO ' . substr(uniqid(), -4));
        $ptkId = $this->buatGuru('Guru QA Auto');
        $this->buatPembelajaran($rombelId, $ptkId, 'QA-NOAUTO-9', 'Mapel No Auto', 0);

        $session = $this->withSession($this->adminSession());
        $session->get(route('dashboard.analisis-pembelajaran.index', ['tab' => 'referensi']))->assertOk();

        $this->assertSame(0, DB::table('referensi_mapel')->where('mata_pelajaran_id', 'QA-NOAUTO-9')->count());
    }

    public function test_wakasek_kurikulum_dapat_membuka_analisis_pembelajaran(): void
    {
        $admin = DB::table('pengguna')->where('peran_id_str', 'Administrator')->first();

        $refId = (int) DB::table('ref_tugas_tambahan')->where('kode', 'WAKA_KURIKULUM')->value('id');
        $this->assertGreaterThan(0, $refId, 'Referensi tugas WAKA_KURIKULUM harus tersedia.');

        $this->dutyIds[] = DB::table('ptk_tugas_tambahan')->insertGetId([
            'user_id'           => $admin->pengguna_id,
            'tugas_tambahan_id' => $refId,
            'is_active'         => true,
            'created_at'        => now(),
            'updated_at'        => now(),
        ]);

        $session = $this->withSession(['user' => [
            'id'           => $admin->pengguna_id,
            'pengguna_id'  => $admin->pengguna_id,
            'name'         => 'Waka QA',
            'nama'         => 'Waka QA',
            'username'     => 'wakaqa',
            'role'         => 'guru',
            'peran_id_str' => 'Guru',
        ]]);

        $session->get(route('dashboard.analisis-pembelajaran.index'))
            ->assertOk()
            ->assertSee('Analisis Pembelajaran');

        $session->get(route('dashboard.guru'))
            ->assertOk()
            ->assertSee('Waka Kurikulum')
            ->assertSee('Analisis Pembelajaran');
    }
}
