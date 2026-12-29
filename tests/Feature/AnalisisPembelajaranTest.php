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
    use \Illuminate\Foundation\Testing\DatabaseTransactions;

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
        DB::table('gtk')->insert([
            'ptk_id' => $id,
            'nama' => $nama,
            'jenis_kelamin' => 'L',
            'jenis_ptk_id_str' => 'Guru',
        ]);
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
        $response->assertSeeInOrder(['Ringkasan Analisis', 'Referensi', 'Input Analisis']);
        $response->assertDontSee('Struktur Kurikulum');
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

    public function test_referensi_mapel_dan_nama_lokal_dipakai_input_analisis(): void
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
            'nama_lokal'  => 'Mapel QA Lokal',
            'urutan'      => 1,
        ]);
        $mapel->assertOk()
            ->assertJsonPath('data.mata_pelajaran_id', 'MQ')
            ->assertJsonPath('data.nama_lokal', 'Mapel QA Lokal');
        $mapelId = $mapel->json('data.id');
        $this->mapelRefIds[] = $mapelId;

        // Input Analisis mengambil nama mapel dari Referensi (nama lokal bila diisi).
        $session->getJson(route('dashboard.analisis-pembelajaran.opsi'))
            ->assertOk()
            ->assertJsonFragment(['nama_mata_pelajaran' => 'Mapel QA Lokal']);

        $referensi = $session->get(route('dashboard.analisis-pembelajaran.index', ['tab' => 'referensi']));
        $referensi->assertOk()
            ->assertSee('Kelompok Mapel')
            ->assertSee('Kelompok QA')
            ->assertSee('Nama Mapel Lokal')
            ->assertSee('Mapel QA Lokal')
            ->assertSee('Mapel QA');

        // Kosongkan nama lokal ? kembali memakai nama mapel asli.
        $session->postJson(route('dashboard.analisis-pembelajaran.mapel-simpan'), [
            'id'          => $mapelId,
            'kelompok_id' => $kelompokId,
            'nama'        => 'Mapel QA Edit',
            'nama_lokal'  => '',
            'urutan'      => 2,
        ])->assertOk()->assertJsonPath('data.nama_lokal', null);

        $session->getJson(route('dashboard.analisis-pembelajaran.opsi'))
            ->assertOk()
            ->assertJsonFragment(['nama_mata_pelajaran' => 'Mapel QA Edit']);

        $session->deleteJson(route('dashboard.analisis-pembelajaran.mapel-hapus', ['id' => $mapelId]))->assertOk();
        $session->deleteJson(route('dashboard.analisis-pembelajaran.kelompok-hapus', ['id' => $kelompokId]))->assertOk();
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

    public function test_input_analisis_menampilkan_semua_guru_urut_duk_dan_mapel_bisa_dikosongkan(): void
    {
        $session = $this->withSession($this->adminSession());
        $rombelId = $this->buatRombel('QA DUK ' . substr(uniqid(), -4));
        $guruBaru = $this->buatGuru('Guru QA DUK Kosong ' . substr(uniqid(), -4));
        $guruLama = $this->buatGuru('Guru QA DUK Edit ' . substr(uniqid(), -4));
        DB::table('gtk_meta')->insert([
            'ptk_id' => $guruLama,
            'gelar_depan' => 'Dr.',
            'gelar_belakang' => 'M.Pd.',
        ]);

        // Semua guru tampil di tab Input Analisis walau belum punya baris analisis.
        $session->get(route('dashboard.analisis-pembelajaran.index', ['tab' => 'input']))
            ->assertOk()
            ->assertSee('ag-mapel-select', false)
            ->assertSee('data-no-live-search', false)
            ->assertSee('— Mapel belum diisi —')
            ->assertSee('NIP: -')
            ->assertSee('Kode Mapel')
            ->assertSee('Dr. Guru QA DUK Edit', false)
            ->assertSee(', M.Pd.', false)
            ->assertSee('Guru QA DUK Kosong', false)
            ->assertSee('Guru QA DUK Edit', false);

        // Urutan opsi guru mengikuti DUK yang sama dengan menu Kepegawaian.
        $ptkPendidik = DB::table('gtk')
            ->whereIn('jenis_ptk_id_str', ['Guru', 'Kepala Sekolah'])
            ->pluck('ptk_id')
            ->flip();
        $dukIds = app(\App\Services\KepegawaianLaporanService::class)
            ->duk('semua')
            ->filter(fn($g) => filled($g->nama ?? null) && $ptkPendidik->has($g->ptk_id))
            ->pluck('ptk_id')
            ->values()
            ->all();
        $opsiIds = collect($session->getJson(route('dashboard.analisis-pembelajaran.opsi'))->json('guru'))
            ->pluck('ptk_id')
            ->all();
        $this->assertSame($dukIds, $opsiIds);

        // Simpan jam dengan mapel masih kosong.
        $session->postJson(route('dashboard.analisis-pembelajaran.grid-simpan'), [
            'rombongan_belajar_id' => $rombelId,
            'mata_pelajaran_id'    => null,
            'nama_mata_pelajaran'  => '',
            'ptk_id'               => $guruBaru,
            'jam'                  => 2,
        ])->assertOk()->assertJsonPath('total', 2);

        $this->assertSame(1, DB::table('pembelajaran_analisis')
            ->where('rombongan_belajar_id', $rombelId)
            ->where('ptk_id', $guruBaru)
            ->whereNull('mata_pelajaran_id')
            ->count());

        // Baris guru lain dengan mapel lalu mapel diubah dan dikosongkan.
        $session->postJson(route('dashboard.analisis-pembelajaran.grid-simpan'), [
            'rombongan_belajar_id' => $rombelId,
            'mata_pelajaran_id'    => 'MAPEL-A',
            'nama_mata_pelajaran'  => 'Mapel Awal',
            'ptk_id'               => $guruLama,
            'jam'                  => 3,
        ])->assertOk();

        $session->postJson(route('dashboard.analisis-pembelajaran.grid-mapel-simpan'), [
            'ptk_id'              => $guruLama,
            'mapel_lama'          => 'MAPEL-A',
            'mapel_baru'          => 'MAPEL-B',
            'nama_mata_pelajaran' => 'Mapel Ganti',
        ])->assertOk();

        $row = DB::table('pembelajaran_analisis')
            ->where('rombongan_belajar_id', $rombelId)
            ->where('ptk_id', $guruLama)
            ->first();
        $this->assertSame('MAPEL-B', $row->mata_pelajaran_id);
        $this->assertSame('Mapel Ganti', $row->nama_mata_pelajaran);

        $session->postJson(route('dashboard.analisis-pembelajaran.grid-mapel-simpan'), [
            'ptk_id'              => $guruLama,
            'mapel_lama'          => 'MAPEL-B',
            'mapel_baru'          => null,
            'nama_mata_pelajaran' => '',
        ])->assertOk();

        $row = DB::table('pembelajaran_analisis')->where('id', $row->id)->first();
        $this->assertNull($row->mata_pelajaran_id);
        $this->assertSame('', $row->nama_mata_pelajaran);

        // Pilih mapel untuk guru yang belum punya baris jam tetap tersimpan (rencana mapel).
        $guruPlan = $this->buatGuru('Guru QA Rencana ' . substr(uniqid(), -4));
        $simpanPlan = $session->postJson(route('dashboard.analisis-pembelajaran.grid-mapel-simpan'), [
            'ptk_id'              => $guruPlan,
            'mapel_lama'          => null,
            'mapel_baru'          => 'MAPEL-PLAN',
            'nama_mata_pelajaran' => 'Mapel Rencana',
        ])->assertOk()->json();
        $this->assertNotEmpty($simpanPlan['plan_id'] ?? null);
        $this->assertSame(1, DB::table('analisis_mapel_guru')
            ->where('ptk_id', $guruPlan)
            ->where('mata_pelajaran_id', 'MAPEL-PLAN')
            ->count());

        // Halaman menampilkan baris rencana mapel guru tersebut.
        $session->get(route('dashboard.analisis-pembelajaran.index', ['tab' => 'input']))
            ->assertOk()
            ->assertSee('Guru QA Rencana', false)
            ->assertSee('data-plan-id="' . $simpanPlan['plan_id'] . '"', false);

        // Tambah baris mapel baru, ubah, lalu hapus.
        $tambah = $session->postJson(route('dashboard.analisis-pembelajaran.grid-mapel-tambah'), [
            'ptk_id' => $guruPlan,
        ])->assertOk()->json('plan_id');
        $this->assertNotEmpty($tambah);

        $session->postJson(route('dashboard.analisis-pembelajaran.grid-mapel-simpan'), [
            'ptk_id'              => $guruPlan,
            'mapel_lama'          => null,
            'mapel_baru'          => 'MAPEL-KEDUA',
            'nama_mata_pelajaran' => 'Mapel Kedua',
            'plan_id'             => $tambah,
        ])->assertOk();
        $this->assertSame('MAPEL-KEDUA', DB::table('analisis_mapel_guru')->where('id', $tambah)->value('mata_pelajaran_id'));

        $session->postJson(route('dashboard.analisis-pembelajaran.grid-mapel-hapus'), [
            'ptk_id'  => $guruPlan,
            'plan_id' => $tambah,
        ])->assertOk();
        $this->assertSame(0, DB::table('analisis_mapel_guru')->where('id', $tambah)->count());

        // Hapus mapel baris nyata ikut menghapus jam & jadwal analisisnya.
        $idJadwal = $session->postJson(route('dashboard.analisis-pembelajaran.grid-simpan'), [
            'rombongan_belajar_id' => $rombelId,
            'mata_pelajaran_id'    => 'MAPEL-HAPUS',
            'nama_mata_pelajaran'  => 'Mapel Hapus',
            'ptk_id'               => $guruBaru,
            'jam'                  => 2,
        ])->assertOk();
        $this->assertSame(2, (int) DB::table('pembelajaran_analisis')
            ->where('rombongan_belajar_id', $rombelId)
            ->where('ptk_id', $guruBaru)
            ->where('mata_pelajaran_id', 'MAPEL-HAPUS')
            ->sum('jam_mengajar_per_minggu'));

        $session->postJson(route('dashboard.analisis-pembelajaran.grid-mapel-hapus'), [
            'ptk_id'   => $guruBaru,
            'mapel_id' => 'MAPEL-HAPUS',
        ])->assertOk();
        $this->assertSame(0, DB::table('pembelajaran_analisis')
            ->where('ptk_id', $guruBaru)
            ->where('mata_pelajaran_id', 'MAPEL-HAPUS')
            ->count());
    }

    public function test_ringkasan_analisis_menampilkan_grafik_dari_input(): void
    {
        $session = $this->withSession($this->adminSession());
        $rombelId = $this->buatRombel('QA GRAFIK ' . substr(uniqid(), -4));
        $guruId = $this->buatGuru('Guru QA Grafik ' . substr(uniqid(), -4));

        $session->postJson(route('dashboard.analisis-pembelajaran.grid-simpan'), [
            'rombongan_belajar_id' => $rombelId,
            'mata_pelajaran_id'    => 'QA-GRF',
            'nama_mata_pelajaran'  => 'Mapel QA Grafik',
            'ptk_id'               => $guruId,
            'jam'                  => 4,
        ])->assertOk();

        $page = $session->get(route('dashboard.analisis-pembelajaran.index', ['tab' => 'dashboard']));
        $page->assertOk()
            ->assertSee('analisisChartPayload', false)
            ->assertSee('chartBebanGuru', false)
            ->assertSee('chartStatusGuru', false)
            ->assertSee('chartLinier', false)
            ->assertSee('chartJamTingkat', false)
            ->assertSee('chartTopMapel', false)
            ->assertSee('Guru QA Grafik')
            ->assertSee('Mapel QA Grafik');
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

    public function test_pembelajaran_punya_tab_dapodik_dan_input_manual(): void
    {
        $session = $this->withSession($this->adminSession());
        $rombelId = $this->buatRombel('QA SUMBER ' . substr(uniqid(), -4));
        $guruId = $this->buatGuru('Guru QA Sumber ' . substr(uniqid(), -4));

        $this->buatPembelajaran($rombelId, $guruId, 'QA-DAP', 'Mapel Dapodik QA', 3);

        $manualId = DB::table('pembelajaran_analisis')->insertGetId([
            'rombongan_belajar_id'    => $rombelId,
            'mata_pelajaran_id'       => 'QA-MAN',
            'nama_mata_pelajaran'     => 'Mapel Manual QA',
            'ptk_id'                  => $guruId,
            'jam_mengajar_per_minggu' => 5,
            'created_at'              => now(),
            'updated_at'              => now(),
        ]);

        // Tab Dapodik tetap menampilkan data Dapodik saja.
        $session->get(route('dashboard.pembelajaran.index', ['q' => 'QA']))
            ->assertOk()
            ->assertSee('Dapodik')
            ->assertSee('Input Manual')
            ->assertSee('Mapel Dapodik QA')
            ->assertDontSee('Mapel Manual QA');

        // Tab Input Manual menampilkan data dari pembelajaran_analisis.
        $session->get(route('dashboard.pembelajaran.index', ['sumber' => 'manual', 'q' => 'QA']))
            ->assertOk()
            ->assertSee('Mapel Manual QA')
            ->assertSee('Guru QA Sumber')
            ->assertSee('5 JP')
            ->assertDontSee('Mapel Dapodik QA');

        // Detail baris manual bisa dibuka via ID semu ANL-.
        $session->getJson(route('dashboard.pembelajaran.show', ['id' => 'ANL-' . $manualId]))
            ->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.nama_mata_pelajaran', 'Mapel Manual QA')
            ->assertJsonPath('data.jam_mengajar_per_minggu', 5);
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
