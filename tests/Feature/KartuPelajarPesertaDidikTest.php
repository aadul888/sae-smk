<?php

namespace Tests\Feature;

use App\Models\KartuPelajarPembayaran;
use App\Models\KartuPelajarRequest;
use App\Models\PesertaDidikMeta;
use App\Models\RolePermission;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class KartuPelajarPesertaDidikTest extends TestCase
{
    private array $snapshotDirs = [];

    protected function setUp(): void
    {
        parent::setUp();

        if (!function_exists('imagecreatefromstring')) {
            $this->markTestSkipped('Ekstensi GD tidak tersedia.');
        }

        DB::beginTransaction();
        $this->snapshotFiles();
    }

    protected function tearDown(): void
    {
        foreach ($this->snapshotDirs as $dir => $before) {
            foreach (glob($dir . '/*') ?: [] as $file) {
                if (!in_array($file, $before, true) && is_file($file)) {
                    @unlink($file);
                }
            }
        }

        DB::rollBack();
        parent::tearDown();
    }

    private function snapshotFiles(): void
    {
        $dirs = [
            storage_path('app/public/kartu-pelajar/bukti'),
            storage_path('app/public/kartu-pelajar/foto-usulan'),
            storage_path('app/public/assets/peserta-didik/foto'),
        ];

        foreach ($dirs as $dir) {
            if (!is_dir($dir)) {
                @mkdir($dir, 0777, true);
            }
            $this->snapshotDirs[$dir] = glob($dir . '/*') ?: [];
        }
    }

    private function firstSiswa(): object
    {
        $pd = DB::table('peserta_didik')->first();
        if (!$pd) {
            $this->markTestSkipped('Data peserta didik kosong.');
        }

        return $pd;
    }

    private function sessionPesertaDidik(object $pd): array
    {
        return [
            'user' => [
                'id'                 => $pd->peserta_didik_id,
                'pengguna_id'        => $pd->peserta_didik_id,
                'peserta_didik_id'   => $pd->peserta_didik_id,
                'nisn'               => $pd->nisn,
                'nama'               => $pd->nama,
                'role'               => 'peserta_didik',
            ],
        ];
    }

    private function sessionAdmin(): array
    {
        return [
            'user' => [
                'id'       => 1,
                'nama'     => 'Administrator Test',
                'username' => 'admin',
                'role'     => 'admin',
            ],
        ];
    }

    private function resetStateForStudent(string $pdId): void
    {
        KartuPelajarRequest::where('peserta_didik_id', $pdId)->delete();
        KartuPelajarPembayaran::where('peserta_didik_id', $pdId)->delete();
        DB::table('kartu_pelajar_pengaturan')->update([
            'bank_nama'        => 'Bank BJB',
            'bank_rekening'    => '0123456789',
            'bank_atas_nama'   => 'SMK Uji',
            'qris_image_path'  => null,
        ]);
    }

    public function test_permission_dictionary_and_role_matrix_for_portal_card(): void
    {
        $allowed = RolePermission::isDefaultAllowed('peserta_didik', 'menu_kartu_pelajar_pd');
        $this->assertTrue($allowed);

        $this->assertContains('menu_kartu_pelajar_pd', \App\Support\RolePermissionRestrictions::FORBIDDEN_MODULES['admin']);
        foreach (['guru', 'tendik', 'orang_tua'] as $role) {
            $this->assertTrue(
                RolePermission::isForbiddenForRole($role, 'menu_kartu_pelajar_pd'),
                "Peran {$role} harus dilarang mengakses menu_kartu_pelajar_pd."
            );
        }

        $row = DB::table('role_permissions')
            ->where('role', 'peserta_didik')
            ->where('permission_key', 'menu_kartu_pelajar_pd')
            ->first();
        $this->assertNotNull($row, 'Migrasi registrasi permission portal kartu pelajar belum dijalankan.');
        $this->assertTrue((bool) $row->is_allowed);
        $this->assertTrue((bool) $row->can_read);
        $this->assertTrue((bool) $row->can_create);
    }

    public function test_portal_card_page_renders_for_peserta_didik(): void
    {
        $pd = $this->firstSiswa();
        $this->resetStateForStudent($pd->peserta_didik_id);

        $res = $this->withSession($this->sessionPesertaDidik($pd))
            ->get(route('dashboard.peserta-didik.kartu-pelajar.index'));

        $res->assertOk();
        $res->assertSee('Kartu Pelajar Digital');
        $res->assertSee('dash-stat-grid', false);
        $res->assertSee('periode-nav-wrapper', false);
        $res->assertSee('kartu-pelajar-peserta-didik.js', false);
        $res->assertSee('Transfer Bank / E-Wallet');
        $res->assertSee('js-copy-rekening', false);
        $res->assertDontSee('<option value="qris">QRIS</option>', false);

        // Bila QRIS tersedia, peserta didik dapat memilih QRIS atau Transfer Bank / E-Wallet
        DB::table('kartu_pelajar_pengaturan')->update(['qris_image_path' => 'qris_kartu/uji.png']);
        $resBoth = $this->withSession($this->sessionPesertaDidik($pd))
            ->get(route('dashboard.peserta-didik.kartu-pelajar.index'));
        $resBoth->assertOk();
        $resBoth->assertSee('<option value="qris">QRIS</option>', false);
        $resBoth->assertSee('<option value="transfer">Transfer Bank / E-Wallet</option>', false);
    }

    public function test_portal_rejects_unavailable_payment_method(): void
    {
        $pd = $this->firstSiswa();
        $this->resetStateForStudent($pd->peserta_didik_id);

        $res = $this->withSession($this->sessionPesertaDidik($pd))
            ->post(route('dashboard.peserta-didik.kartu-pelajar.store'), [
                'jenis_request'     => 'cetak_baru',
                'metode_pembayaran' => 'qris',
                'bukti_pembayaran'  => UploadedFile::fake()->image('bukti.jpg', 400, 300),
                'foto'              => UploadedFile::fake()->image('foto.jpg', 300, 400),
            ], ['Accept' => 'application/json']);

        $res->assertStatus(422);
        $this->assertStringContainsString('tidak tersedia', (string) $res->json('message'));
    }

    public function test_portal_rejects_cash_payment_method(): void
    {
        $pd = $this->firstSiswa();

        $res = $this->withSession($this->sessionPesertaDidik($pd))
            ->postJson(route('dashboard.peserta-didik.kartu-pelajar.store'), [
                'jenis_request'     => 'cetak_baru',
                'metode_pembayaran' => 'tunai',
            ]);

        $res->assertStatus(422);
        $res->assertJsonValidationErrors('metode_pembayaran');
    }

    public function test_portal_requires_photo_upload_when_official_photo_missing(): void
    {
        $pd = $this->firstSiswa();
        $this->resetStateForStudent($pd->peserta_didik_id);

        // Kosongkan foto resmi siswa pada transaksi uji.
        DB::table('peserta_didik_meta')->updateOrInsert(
            ['peserta_didik_id' => $pd->peserta_didik_id],
            ['foto_path' => null]
        );

        $res = $this->withSession($this->sessionPesertaDidik($pd))
            ->post(route('dashboard.peserta-didik.kartu-pelajar.store'), [
                'jenis_request'     => 'cetak_baru',
                'metode_pembayaran' => 'transfer',
                'bukti_pembayaran'  => UploadedFile::fake()->image('bukti.jpg', 400, 300),
            ], ['Accept' => 'application/json']);

        $res->assertStatus(422);
        $this->assertStringContainsString('Foto peserta didik belum tersedia', (string) $res->json('message'));
        $this->assertSame(0, KartuPelajarRequest::where('peserta_didik_id', $pd->peserta_didik_id)->count());
    }

    public function test_portal_request_upload_and_admin_verification_flow(): void
    {
        $pd = $this->firstSiswa();
        $this->resetStateForStudent($pd->peserta_didik_id);

        DB::table('peserta_didik_meta')->updateOrInsert(
            ['peserta_didik_id' => $pd->peserta_didik_id],
            ['foto_path' => null]
        );

        $res = $this->withSession($this->sessionPesertaDidik($pd))
            ->post(route('dashboard.peserta-didik.kartu-pelajar.store'), [
                'jenis_request'     => 'cetak_baru',
                'metode_pembayaran' => 'transfer',
                'metode_detail'     => 'BNI a.n. sekolah',
                'alasan'            => 'Kartu hilang',
                'bukti_pembayaran'  => UploadedFile::fake()->image('bukti.jpg', 400, 300),
                'foto'              => UploadedFile::fake()->image('foto.jpg', 300, 400),
            ], ['Accept' => 'application/json']);

        $res->assertOk();
        $res->assertJson(['success' => true]);
        $requestId = (int) $res->json('data.request_id');

        $req = KartuPelajarRequest::findOrFail($requestId);
        $this->assertSame('portal', $req->sumber_request);
        $this->assertSame('menunggu', $req->status);
        $this->assertSame('menunggu', $req->foto_usulan_status);
        $this->assertNotEmpty($req->foto_usulan_path);

        $pay = KartuPelajarPembayaran::where('peserta_didik_id', $pd->peserta_didik_id)->firstOrFail();
        $this->assertSame('belum_bayar', $pay->status_pembayaran);
        $this->assertSame('menunggu', $pay->status_verifikasi_pembayaran);
        $this->assertSame('transfer', $pay->metode_pembayaran);
        $this->assertSame('BNI a.n. sekolah', $pay->metode_detail);
        $this->assertNotEmpty($pay->bukti_pembayaran_path);

        // Request ganda saat masih aktif harus ditolak
        $dupe = $this->withSession($this->sessionPesertaDidik($pd))
            ->post(route('dashboard.peserta-didik.kartu-pelajar.store'), [
                'jenis_request'     => 'cetak_baru',
                'metode_pembayaran' => 'qris',
                'bukti_pembayaran'  => UploadedFile::fake()->image('bukti2.jpg', 400, 300),
            ], ['Accept' => 'application/json']);
        $dupe->assertStatus(422);

        // Halaman admin tab request harus tetap render dengan kolom verifikasi portal
        $adminPage = $this->withSession($this->sessionAdmin())
            ->get(route('dashboard.kartu-pelajar.index', ['tab' => 'request', 'q' => $pd->nisn]));
        $adminPage->assertOk();
        $adminPage->assertSee('Verifikasi Portal');
        $adminPage->assertSee('kp-req-table', false);
        $adminPage->assertSee('kp-req-id-val copyable', false);
        $adminPage->assertSee('data-copy="' . $pd->nisn . '" data-label="NISN"', false);
        $adminPage->assertSee('modalReviewBuktiPembayaran');
        $adminPage->assertSee('js-kp-open-bukti-review');
        $adminPage->assertSee('Review Bukti');
        $adminPage->assertSee('modalReviewFotoUsulan');
        $adminPage->assertSee('js-kp-open-foto-review');
        $adminPage->assertSee('Review Foto');

        // Admin menyetujui bukti pembayaran (1x klik, tanpa catatan) -> status pembayaran menjadi lunas
        $verifPay = $this->withSession($this->sessionAdmin())
            ->postJson(route('dashboard.kartu-pelajar.verifikasi-pembayaran', $pd->peserta_didik_id), [
                'keputusan' => 'disetujui',
            ]);
        $verifPay->assertOk();
        $verifPay->assertJson(['success' => true]);
        $pay->refresh();
        $this->assertSame('lunas', $pay->status_pembayaran);
        $this->assertSame('disetujui', $pay->status_verifikasi_pembayaran);
        $this->assertNotNull($pay->tanggal_bayar);
        $this->assertNull($pay->catatan_verifikasi);

        // Admin menyetujui foto usulan (1x klik, tanpa catatan) -> file dipromosikan ke foto resmi
        $verifFoto = $this->withSession($this->sessionAdmin())
            ->postJson(route('dashboard.kartu-pelajar.verifikasi-foto', $req->id), [
                'keputusan' => 'disetujui',
            ]);
        $verifFoto->assertOk();
        $verifFoto->assertJson(['success' => true]);
        $downloadUrl = (string) $verifFoto->json('data.download_url');
        $this->assertNotEmpty($downloadUrl);

        $req->refresh();
        $this->assertSame('disetujui', $req->foto_usulan_status);
        $this->assertNull($req->foto_usulan_catatan);
        $meta = PesertaDidikMeta::where('peserta_didik_id', $pd->peserta_didik_id)->firstOrFail();
        $this->assertNotEmpty($meta->foto_path);
        $this->assertFileExists(storage_path('app/public/' . $meta->foto_path));

        // Unduhan otomatis setelah approval memakai nama file berbasis NISN
        $ext = strtolower(pathinfo($meta->foto_path, PATHINFO_EXTENSION)) ?: 'jpg';
        $download = $this->withSession($this->sessionAdmin())->get($downloadUrl);
        $download->assertOk();
        $download->assertDownload('foto-kartu-pelajar-' . $req->nisn . '.' . $ext);
    }

    public function test_request_tab_default_order_prioritizes_status_and_first_come(): void
    {
        $pd = $this->firstSiswa();
        $marker = 'ZZORDER' . substr(uniqid('', true), -8);

        $rows = [
            ['status' => 'selesai',  'created_at' => '1999-12-27 08:00:00', 'date' => '1999-12-27', 'label' => 'SELESAI_LAMA'],
            ['status' => 'ditolak',  'created_at' => '1999-12-28 08:00:00', 'date' => '1999-12-28', 'label' => 'DITOLAK'],
            ['status' => 'menunggu', 'created_at' => '1999-12-30 08:00:00', 'date' => '1999-12-30', 'label' => 'MENUNGGU_BARU'],
            ['status' => 'menunggu', 'created_at' => '1999-12-29 08:00:00', 'date' => '1999-12-29', 'label' => 'MENUNGGU_LAMA'],
        ];

        foreach ($rows as $row) {
            DB::table('kartu_pelajar_request')->insert([
                'peserta_didik_id' => $pd->peserta_didik_id,
                'nisn'             => $pd->nisn,
                'jenis_request'    => 'cetak_baru',
                'alasan'           => $marker . ' ' . $row['label'],
                'status'           => $row['status'],
                'request_date'     => $row['date'],
                'diminta_oleh'     => 'Penguji',
                'sumber_request'   => 'portal',
                'created_at'       => $row['created_at'],
                'updated_at'       => $row['created_at'],
            ]);
        }

        $res = $this->withSession($this->sessionAdmin())
            ->get(route('dashboard.kartu-pelajar.index', ['tab' => 'request', 'q' => $marker]));

        $res->assertOk();
        // Default: Menunggu (FIFO) -> Ditolak -> status lainnya.
        $res->assertSeeInOrder([
            $marker . ' MENUNGGU_LAMA',
            $marker . ' MENUNGGU_BARU',
            $marker . ' DITOLAK',
            $marker . ' SELESAI_LAMA',
        ]);
    }
}
