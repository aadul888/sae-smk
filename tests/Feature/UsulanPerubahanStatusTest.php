<?php

namespace Tests\Feature;

use App\Models\PesertaDidik;
use App\Models\SiswaUsulanPerubahan;
use App\Services\KesiswaanUsulanService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Tests\TestCase;

/**
 * Status agregat + urutan butir usulan perubahan data (Verval PD).
 *
 * - 1 field ditolak menandai seluruh pengajuan 'ditolak' (walau ada yang disetujui).
 * - Setelah field disetujui diinput ke Dapodik, status jadi 'sudah_ke_dapodik'
 *   (selesai), bukan balik ke 'menunggu'.
 * - Butir usulan disusun mengikuti urutan bagian formulir identitas agar operator
 *   tidak bolak-balik antar-bagian saat input ke Dapodik.
 */
class UsulanPerubahanStatusTest extends TestCase
{
    use DatabaseTransactions;

    private string $pdId = '';

    protected function tearDown(): void
    {
        if ($this->pdId !== '') {
            SiswaUsulanPerubahan::where('peserta_didik_id', $this->pdId)->delete();
            PesertaDidik::where('peserta_didik_id', $this->pdId)->delete();
        }
        parent::tearDown();
    }

    private function buatSiswa(): string
    {
        $this->pdId = 'PD-STAT-' . random_int(100000, 999999);
        PesertaDidik::create([
            'peserta_didik_id' => $this->pdId,
            'nama' => 'Uji Status',
            'nisn' => '777' . random_int(1000000, 9999999),
            'jenis_kelamin' => 'L',
            'nama_rombel' => 'X-STAT',
        ]);

        return $this->pdId;
    }

    private function usulan(string $kolom, string $status): void
    {
        SiswaUsulanPerubahan::create([
            'peserta_didik_id' => $this->pdId,
            'kolom_perubahan' => $kolom,
            'nilai_lama' => '-',
            'nilai_baru' => 'baru',
            'status' => $status,
        ]);
    }

    public function test_agregat_status_aturan_prioritas(): void
    {
        $f = [SiswaUsulanPerubahan::class, 'agregatStatus'];

        $this->assertSame('menunggu', $f(['menunggu', 'disetujui']), 'Ada menunggu → menunggu.');
        $this->assertSame('ditolak', $f(['ditolak', 'disetujui']), '1 ditolak + disetujui mentah → ditolak.');
        $this->assertSame('disetujui', $f(['disetujui', 'disetujui']), 'Semua disetujui → siap Dapodik.');
        $this->assertSame('ditolak', $f(['ditolak']), 'Ditolak saja (pra-Dapodik) → ditolak.');
        $this->assertSame('sudah_ke_dapodik', $f(['sudah_ke_dapodik', 'sudah_ke_dapodik']), 'Semua ke Dapodik → selesai.');
        $this->assertSame(
            'sudah_ke_dapodik',
            $f(['sudah_ke_dapodik', 'sudah_ke_dapodik', 'ditolak']),
            '4 disetujui masuk Dapodik + 1 ditolak → selesai (bukan menunggu).'
        );
    }

    public function test_status_ditolak_lalu_selesai_setelah_masuk_dapodik(): void
    {
        $this->buatSiswa();
        $this->usulan('nama', 'disetujui');
        $this->usulan('tempat_lahir', 'disetujui');
        $this->usulan('nik', 'ditolak');

        $svc = app(KesiswaanUsulanService::class);

        $sebelum = $svc->getUsulanDetail($this->pdId);
        $this->assertSame('ditolak', $sebelum['data']['status'], '1 ditolak + disetujui → ditolak dulu.');

        $svc->markDapodikUpdated($this->pdId, ['nama' => 'Admin Uji']);

        $sesudah = $svc->getUsulanDetail($this->pdId);
        $this->assertSame(
            'sudah_ke_dapodik',
            $sesudah['data']['status'],
            'Setelah disetujui masuk Dapodik → selesai, bukan menunggu lagi.'
        );
    }

    public function test_butir_usulan_diurutkan_ikut_formulir(): void
    {
        $this->buatSiswa();
        // Sengaja dibuat tidak berurutan (Ibu sebelum Ayah, kontak sebelum pribadi).
        $this->usulan('penghasilan_ibu_id', 'menunggu');
        $this->usulan('nama_ayah', 'menunggu');
        $this->usulan('nomor_telepon_seluler', 'menunggu');
        $this->usulan('nama', 'menunggu');
        $this->usulan('tempat_lahir', 'menunggu');

        $res = app(KesiswaanUsulanService::class)->getUsulanDetail($this->pdId);
        $urutan = array_column($res['data']['items'], 'kolom_perubahan');

        $this->assertSame(
            ['nama', 'tempat_lahir', 'nama_ayah', 'penghasilan_ibu_id', 'nomor_telepon_seluler'],
            $urutan
        );
    }

    public function test_verifikasi_parsial_cicil_per_butir(): void
    {
        $this->buatSiswa();
        $this->usulan('nama', 'menunggu');
        $this->usulan('tempat_lahir', 'menunggu');
        $this->usulan('nik', 'menunggu');

        $svc = app(KesiswaanUsulanService::class);
        $items = $svc->getUsulanDetail($this->pdId)['data']['items'];
        $this->assertCount(3, $items, 'Awal: 3 butir menunggu.');

        // Cicil 1: setujui 1 butir saja (butir lain tetap menunggu).
        $target = $items[0];
        $svc->verifikasiUsulan(
            Request::create('/x', 'POST', ['items' => [['id' => $target['id'], 'status' => 'disetujui']]]),
            $this->pdId,
            ['nama' => 'Verifikator Uji']
        );

        $setelah1 = $svc->getUsulanDetail($this->pdId)['data'];
        $this->assertSame('menunggu', $setelah1['status'], 'Masih ada butir menunggu → status agregat menunggu.');
        $sisaMenunggu = array_values(array_filter($setelah1['items'], fn($i) => $i['status'] === 'menunggu'));
        $this->assertCount(2, $sisaMenunggu, 'Cicil 1: sisa 2 butir menunggu.');

        // Cicil 2: putuskan sisa 2 butir (1 setuju, 1 tolak + catatan).
        $svc->verifikasiUsulan(
            Request::create('/x', 'POST', [
                'catatan_verifikasi' => 'NIK tidak sesuai dokumen.',
                'items' => [
                    ['id' => $sisaMenunggu[0]['id'], 'status' => 'disetujui'],
                    ['id' => $sisaMenunggu[1]['id'], 'status' => 'ditolak'],
                ],
            ]),
            $this->pdId,
            ['nama' => 'Verifikator Uji']
        );

        $final = $svc->getUsulanDetail($this->pdId)['data'];
        $this->assertSame('ditolak', $final['status'], 'Semua butir diputuskan + ada tolak → agregat ditolak.');
        $masihMenunggu = array_filter($final['items'], fn($i) => $i['status'] === 'menunggu');
        $this->assertCount(0, $masihMenunggu, 'Cicil 2: tidak ada lagi butir menunggu.');
    }

    public function test_riwayat_perubahan_dikelompokkan_per_siswa(): void
    {
        $this->buatSiswa();
        $nisn = PesertaDidik::where('peserta_didik_id', $this->pdId)->value('nisn');
        $this->usulan('nama', 'disetujui');
        $this->usulan('nik', 'menunggu');

        $svc = app(KesiswaanUsulanService::class);
        $items = $svc->getUsulanDetail($this->pdId)['data']['items'];
        $svc->verifikasiUsulan(
            Request::create('/x', 'POST', ['items' => [['id' => $items[0]['id'], 'status' => 'disetujui']]]),
            $this->pdId,
            ['nama' => 'Verifikator Riwayat']
        );

        $riwayat = $svc->riwayatPerSiswa(Request::create('/x', 'GET', ['rq' => $nisn]));

        $this->assertSame(1, $riwayat->total(), 'Riwayat dikelompokkan per peserta didik (1 kartu).');
        $row = $riwayat->items()[0];
        $this->assertSame($this->pdId, $row->peserta_didik_id);
        $this->assertSame(2, $row->total, 'Kartu memuat seluruh butir usulan (2).');
        $this->assertSame('menunggu', $row->status_agregat, 'Ada butir menunggu → agregat menunggu.');
        $this->assertSame('Verifikator Riwayat', $row->verifikator_terakhir, 'Verifikator terakhir tercatat.');
    }

    public function test_riwayat_perubahan_filter_status(): void
    {
        $this->buatSiswa();
        $nisn = PesertaDidik::where('peserta_didik_id', $this->pdId)->value('nisn');
        $this->usulan('nama', 'disetujui');
        $this->usulan('nik', 'menunggu');

        $svc = app(KesiswaanUsulanService::class);
        $filtered = $svc->riwayatPerSiswa(Request::create('/x', 'GET', ['rq' => $nisn, 'rstatus' => 'disetujui']));

        $this->assertSame(1, $filtered->total());
        $this->assertSame(1, $filtered->items()[0]->total, 'Filter status mempersempit butir pada kartu.');
    }
}