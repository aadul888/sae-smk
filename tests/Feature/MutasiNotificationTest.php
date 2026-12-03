<?php

namespace Tests\Feature;

use App\Models\KesiswaanMutasi;
use App\Models\NotifikasiTransaksi;
use App\Models\RolePermission;
use App\Services\MutasiNotificationService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Notifikasi alur mutasi harus sampai ke pengguna yang tepat:
 *  - Surat 1 oleh Administrasi Kesiswaan → Administrator.
 *  - Surat 2 oleh Administrator → Administrasi Kesiswaan.
 *
 * Satu notifikasi yang sama menjadi sumber badge menu, badge tab, dan
 * lonceng notifikasi sistem (tabel notifikasi_transaksi).
 */
class MutasiNotificationTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        RolePermission::clearRuntimeCache();
    }

    private function buatPengguna(string $peran, string $nama, ?string $ptkId = null): string
    {
        $id = (string) Str::uuid();
        DB::table('pengguna')->insert([
            'pengguna_id'      => $id,
            'username'         => 'mutasi.' . Str::random(10),
            'nama'             => $nama,
            'peran_id_str'     => $peran,
            'password'         => bcrypt('x'),
            'ptk_id'           => $ptkId,
            'peserta_didik_id' => null,
            'created_at'       => now(),
            'updated_at'       => now(),
        ]);

        return $id;
    }

    private function tempelDutyKesiswaan(string $userId): void
    {
        $dutyId = DB::table('ref_tugas_tambahan')->where('kode', 'STAF_KESISWAAN')->value('id');
        if (!$dutyId) {
            $dutyId = DB::table('ref_tugas_tambahan')->insertGetId([
                'kode'                => 'STAF_KESISWAAN',
                'nama'                => 'Staf Administrasi Kesiswaan (Urusan Kesiswaan)',
                'kelompok'            => 'tendik',
                'bidang'              => 'Kesiswaan',
                'ekuivalensi_jam'     => 12,
                'icon'                => 'fa-user-graduate',
                'granted_permissions' => json_encode(['menu_kesiswaan_administrasi']),
                'is_active'           => true,
                'created_at'          => now(),
                'updated_at'          => now(),
            ]);
        }

        DB::table('ptk_tugas_tambahan')->insert([
            'user_id'           => $userId,
            'ptk_id'            => null,
            'tugas_tambahan_id' => $dutyId,
            'is_active'         => true,
            'created_at'        => now(),
            'updated_at'        => now(),
        ]);
    }

    private function buatMutasi(): KesiswaanMutasi
    {
        return KesiswaanMutasi::create([
            'peserta_didik_id'       => 'pd-mutasi-notif-' . Str::random(8),
            'nama_siswa'             => 'Siswa Mutasi Notifikasi',
            'nisn_siswa'             => '9977' . random_int(100000, 999999),
            'jenis_mutasi'           => 'Mutasi',
            'tanggal_mutasi'         => now()->toDateString(),
            'alasan'                 => 'Uji notifikasi mutasi.',
            'nomor_surat_penerimaan' => 'MUT/NOTIF/' . random_int(1000, 9999),
            'status_proses'          => 'menunggu_dapodik',
        ]);
    }

    public function test_surat_1_dari_kesiswaan_mengirim_notifikasi_ke_administrator(): void
    {
        $adminId = $this->buatPengguna('Administrator', 'Administrator Uji');
        $tendikId = $this->buatPengguna('Tenaga Kependidikan', 'Staf Kesiswaan Uji');
        $this->tempelDutyKesiswaan($tendikId);

        $mutasi = $this->buatMutasi();

        MutasiNotificationService::notifySuratPenerimaan($mutasi, [
            'pengguna_id' => $tendikId,
            'role'        => 'tendik',
            'nama'        => 'Staf Kesiswaan Uji',
        ]);

        $this->assertDatabaseHas('notifikasi_transaksi', [
            'pengguna_id' => $adminId,
            'kategori'    => 'mutasi',
            'is_read'     => false,
        ]);

        $this->assertDatabaseMissing('notifikasi_transaksi', [
            'pengguna_id' => $tendikId,
            'kategori'    => 'mutasi',
        ]);

        $notif = NotifikasiTransaksi::where('pengguna_id', $adminId)
            ->where('kategori', 'mutasi')
            ->latest('id')
            ->first();

        $this->assertNotNull($notif);
        $this->assertStringContainsString('Surat 1', $notif->pesan);
        $this->assertStringContainsString('tab=mutasi', $notif->url);
        $this->assertStringContainsString('tahap=1', $notif->url);
    }

    public function test_surat_2_dari_administrator_mengirim_notifikasi_ke_kesiswaan(): void
    {
        $adminId = $this->buatPengguna('Administrator', 'Administrator Uji');
        $tendikId = $this->buatPengguna('Tenaga Kependidikan', 'Staf Kesiswaan Uji');
        $this->tempelDutyKesiswaan($tendikId);

        $mutasi = $this->buatMutasi();

        MutasiNotificationService::notifySuratDapodik($mutasi, [
            'pengguna_id' => $adminId,
            'role'        => 'admin',
            'nama'        => 'Administrator Uji',
        ]);

        $this->assertDatabaseHas('notifikasi_transaksi', [
            'pengguna_id' => $tendikId,
            'kategori'    => 'mutasi',
            'is_read'     => false,
        ]);

        $this->assertDatabaseMissing('notifikasi_transaksi', [
            'pengguna_id' => $adminId,
            'kategori'    => 'mutasi',
        ]);

        $notif = NotifikasiTransaksi::where('pengguna_id', $tendikId)
            ->where('kategori', 'mutasi')
            ->latest('id')
            ->first();

        $this->assertNotNull($notif);
        $this->assertStringContainsString('Surat 2', $notif->pesan);
        $this->assertStringContainsString('tahap=2', $notif->url);
    }

    public function test_notifikasi_tahap_sama_tidak_digandakan_selama_belum_dibaca(): void
    {
        $adminId = $this->buatPengguna('Administrator', 'Administrator Uji');
        $tendikId = $this->buatPengguna('Tenaga Kependidikan', 'Staf Kesiswaan Uji');
        $this->tempelDutyKesiswaan($tendikId);

        $mutasi = $this->buatMutasi();
        $actor = ['pengguna_id' => $tendikId, 'role' => 'tendik', 'nama' => 'Staf Kesiswaan Uji'];

        MutasiNotificationService::notifySuratPenerimaan($mutasi, $actor);
        MutasiNotificationService::notifySuratPenerimaan($mutasi, $actor);

        $jumlah = NotifikasiTransaksi::where('pengguna_id', $adminId)
            ->where('kategori', 'mutasi')
            ->count();

        $this->assertSame(1, $jumlah, 'Notifikasi tahap yang sama tidak boleh digandakan.');
    }

    public function test_notifikasi_mutasi_hilang_otomatis_saat_status_selesai(): void
    {
        $adminId = $this->buatPengguna('Administrator', 'Administrator Uji');
        $mutasi = $this->buatMutasi();

        MutasiNotificationService::notifySuratPenerimaan($mutasi, [
            'pengguna_id' => 'aktor-lain',
            'role'        => 'tendik',
            'nama'        => 'Staf Kesiswaan Uji',
        ]);

        $this->assertSame(1, NotifikasiTransaksi::where('pengguna_id', $adminId)
            ->where('kategori', 'mutasi')->where('is_read', false)->count());

        // Berkas selesai → notifikasi terkait hilang dari badge/lonceng.
        $mutasi->status_proses = 'selesai';
        $mutasi->save();
        MutasiNotificationService::resolveSelesai();

        $this->assertSame(0, NotifikasiTransaksi::where('pengguna_id', $adminId)
            ->where('kategori', 'mutasi')->where('is_read', false)->count());
        $this->assertSame(0, MutasiNotificationService::unreadCount(['pengguna_id' => $adminId, 'role' => 'admin']));
    }

    public function test_unread_count_dipakai_badge_tab_mutasi(): void
    {
        $adminId = $this->buatPengguna('Administrator', 'Administrator Uji');
        $mutasi = $this->buatMutasi();

        MutasiNotificationService::notifySuratPenerimaan($mutasi, [
            'pengguna_id' => 'aktor-lain',
            'role'        => 'tendik',
            'nama'        => 'Staf Kesiswaan Uji',
        ]);

        $this->assertGreaterThanOrEqual(
            1,
            MutasiNotificationService::unreadCount(['pengguna_id' => $adminId, 'role' => 'admin'])
        );

        NotifikasiTransaksi::where('pengguna_id', $adminId)->update(['is_read' => true]);

        $this->assertSame(
            0,
            MutasiNotificationService::unreadCount(['pengguna_id' => $adminId, 'role' => 'admin'])
        );
    }

    public function test_badge_menu_tab_dan_lonceng_sistem_menampilkan_notifikasi_mutasi(): void
    {
        $adminId = $this->buatPengguna('Administrator', 'Administrator Uji');
        $mutasi = $this->buatMutasi();

        NotifikasiTransaksi::create([
            'pengguna_id' => $adminId,
            'kategori'    => MutasiNotificationService::KATEGORI,
            'judul'       => 'Surat Penerimaan Mutasi Diunggah',
            'pesan'       => 'Surat Penerimaan/Permohonan (Surat 1) untuk ' . $mutasi->nama_siswa . ' telah diunggah.',
            'tipe'        => 'info',
            'icon'        => 'fas fa-file-arrow-up',
            'url'         => route('dashboard.kesiswaan.administrasi.index', [
                'tab'    => 'mutasi',
                'mutasi' => $mutasi->id,
                'tahap'  => 1,
            ]),
            'is_read'     => false,
        ]);

        $res = $this->withSession(['user' => [
            'pengguna_id' => $adminId,
            'role'        => 'admin',
            'nama'        => 'Administrator Uji',
        ]])->get(route('dashboard.kesiswaan.administrasi.index', ['tab' => 'mutasi']));

        $res->assertStatus(200);

        $html = $res->getContent();
        $this->assertStringContainsString('Surat Penerimaan Mutasi Diunggah', $html, 'Notifikasi harus muncul di lonceng sistem.');
        $this->assertStringContainsString('dash-nav-count">1<', $html, 'Badge menu sidebar harus menampilkan jumlah belum dibaca.');
        $this->assertStringContainsString('Mutasi Siswa', $html);
    }

    public function test_staf_kesiswaan_melihat_badge_di_menu_tab_dan_lonceng_sistem(): void
    {
        $tendikId = $this->buatPengguna('Tenaga Kependidikan', 'Staf Kesiswaan Uji');
        $this->tempelDutyKesiswaan($tendikId);
        $mutasi = $this->buatMutasi();

        NotifikasiTransaksi::create([
            'pengguna_id' => $tendikId,
            'kategori'    => MutasiNotificationService::KATEGORI,
            'judul'       => 'Surat Mutasi Dapodik Diunggah',
            'pesan'       => 'Surat Mutasi resmi Dapodik (Surat 2) untuk ' . $mutasi->nama_siswa . ' telah diunggah.',
            'tipe'        => 'success',
            'icon'        => 'fas fa-file-circle-check',
            'url'         => route('dashboard.kesiswaan.administrasi.index', [
                'tab'    => 'mutasi',
                'mutasi' => $mutasi->id,
                'tahap'  => 2,
            ]),
            'is_read'     => false,
        ]);

        $res = $this->withSession(['user' => [
            'pengguna_id' => $tendikId,
            'role'        => 'tendik',
            'nama'        => 'Staf Kesiswaan Uji',
        ]])->get(route('dashboard.kesiswaan.administrasi.index', ['tab' => 'mutasi']));

        $res->assertStatus(200);

        $html = $res->getContent();
        $this->assertStringContainsString('Surat Mutasi Dapodik Diunggah', $html, 'Notifikasi harus muncul di lonceng sistem.');
        $this->assertMatchesRegularExpression('/dash-nav-count">[1-9]\d*</', $html, 'Badge menu sidebar harus menampilkan jumlah belum dibaca.');
        $this->assertStringContainsString('Mutasi Siswa', $html);

        // Badge hanya boleh muncul di link yang mengarah langsung ke halaman
        // (submenu Administrasi), bukan di grup induk Kesiswaan.
        $this->assertMatchesRegularExpression(
            '/<span class="nav-label">Administrasi<\/span>\s*<span class="dash-nav-count">\d+<\/span>/',
            $html,
            'Badge harus tampil di submenu Administrasi.'
        );
        $this->assertDoesNotMatchRegularExpression(
            '/<span class="nav-label">Kesiswaan<\/span>\s*<span class="dash-nav-count"/',
            $html,
            'Grup induk Kesiswaan tidak boleh memiliki badge; badge hanya di submenu.'
        );
    }

    public function test_badge_sidebar_ditempel_pada_submenu_tujuan_bukan_grup_induk(): void
    {
        $tendikId = $this->buatPengguna('Tenaga Kependidikan', 'Staf Kesiswaan Uji');
        $this->tempelDutyKesiswaan($tendikId);

        NotifikasiTransaksi::create([
            'pengguna_id' => $tendikId,
            'kategori'    => 'usulan_identitas',
            'judul'       => 'Usulan Baru: Siswa Uji',
            'pesan'       => 'Ada usulan perubahan identitas siswa yang menunggu verifikasi.',
            'tipe'        => 'info',
            'icon'        => 'fas fa-user-pen',
            'url'         => route('dashboard.kesiswaan.peserta-didik.index', ['tab' => 'usulan']),
            'is_read'     => false,
        ]);

        $res = $this->withSession(['user' => [
            'pengguna_id' => $tendikId,
            'role'        => 'tendik',
            'nama'        => 'Staf Kesiswaan Uji',
        ]])->get(route('dashboard.kesiswaan.peserta-didik.index', ['tab' => 'usulan']));

        $res->assertStatus(200);
        $html = $res->getContent();

        // Notifikasi bertab "usulan" harus menempel di submenu Peserta Didik
        // yang mengarah ke halaman tersebut, bukan di grup induk Kesiswaan.
        $this->assertMatchesRegularExpression(
            '/<span class="nav-label">Peserta Didik<\/span>\s*<span class="dash-nav-count">\d+<\/span>/',
            $html,
            'Badge harus tampil di submenu Peserta Didik.'
        );
        $this->assertDoesNotMatchRegularExpression(
            '/<span class="nav-label">Kesiswaan<\/span>\s*<span class="dash-nav-count"/',
            $html,
            'Grup induk Kesiswaan tidak boleh memiliki badge.'
        );
    }

    public function test_badge_berkas_menampilkan_jumlah_data_bukan_jumlah_baris(): void
    {
        $tendikId = $this->buatPengguna('Tenaga Kependidikan', 'Staf Kesiswaan Uji');
        $this->tempelDutyKesiswaan($tendikId);

        // 3 siswa dengan berkas berstatus 'menunggu' → harus dihitung 3 data,
        // bukan 1 baris notifikasi agregat.
        foreach (range(1, 3) as $i) {
            DB::table('peserta_didik_berkas')->insert([
                'peserta_didik_id' => 'pd-badge-' . $i . '-' . Str::random(6),
                'jenis_berkas'     => 'kartu_keluarga',
                'nama_berkas'      => 'Kartu Keluarga',
                'file_path'        => '',
                'file_name'        => 'uji.pdf',
                'mime_type'        => 'application/pdf',
                'status'           => 'menunggu',
                'created_at'       => now(),
                'updated_at'       => now(),
            ]);
        }

        $expected = (int) DB::table('peserta_didik_berkas')
            ->where('status', 'menunggu')
            ->distinct()
            ->count('peserta_didik_id');

        $res = $this->withSession(['user' => [
            'pengguna_id' => $tendikId,
            'role'        => 'tendik',
            'nama'        => 'Staf Kesiswaan Uji',
        ]])->get(route('dashboard.kesiswaan.peserta-didik.index', ['tab' => 'berkas']));

        $res->assertStatus(200);
        $html = $res->getContent();

        // Badge submenu Peserta Didik = jumlah data menunggu validasi.
        $this->assertMatchesRegularExpression(
            '/<span class="nav-label">Peserta Didik<\/span>\s*<span class="dash-nav-count">' . $expected . '<\/span>/',
            $html,
            'Badge harus menampilkan jumlah data menunggu validasi (' . $expected . ').'
        );
    }

    public function test_badge_tab_halaman_menempel_pada_tab_tujuan(): void
    {
        $tendikId = $this->buatPengguna('Tenaga Kependidikan', 'Staf Kesiswaan Uji');
        $this->tempelDutyKesiswaan($tendikId);

        NotifikasiTransaksi::create([
            'pengguna_id' => $tendikId,
            'kategori'    => 'kesiswaan',
            'judul'       => 'Verifikasi Berkas Siswa',
            'pesan'       => 'Terdapat berkas siswa yang belum lengkap terverifikasi.',
            'tipe'        => 'warning',
            'icon'        => 'fas fa-folder-open',
            'url'         => route('dashboard.kesiswaan.peserta-didik.index', ['tab' => 'berkas']),
            'is_read'     => false,
        ]);

        $res = $this->withSession(['user' => [
            'pengguna_id' => $tendikId,
            'role'        => 'tendik',
            'nama'        => 'Staf Kesiswaan Uji',
        ]])->get(route('dashboard.kesiswaan.peserta-didik.index', ['tab' => 'berkas']));

        $res->assertStatus(200);
        $html = $res->getContent();

        // Tab Berkas harus menampilkan badge; tab lain tidak ikut kebagian.
        $this->assertMatchesRegularExpression(
            '/Berkas\s*<span class="badge badge-danger"/',
            $html,
            'Badge notifikasi berkas harus menempel di tab Berkas.'
        );
        $this->assertDoesNotMatchRegularExpression(
            '/Alumni\s*<span class="badge badge-danger"/',
            $html,
            'Tab Alumni tidak boleh mendapat badge dari notifikasi berkas.'
        );
    }
}
