<?php

namespace Tests\Feature;

use App\Models\PesertaDidikBerkas;
use App\Services\KesiswaanBerkasService;
use App\Services\VervalPdBerkasRiwayatService;
use App\Support\ActorLabel;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Riwayat Berkas Verval PD dicatat PER SISWA (kunci NISN), bukan per pengguna.
 * Tab `dashboard/verval-pd/berkas?tab=riwayat` menampilkan kartu siswa + NISN.
 */
class VervalPdBerkasRiwayatTest extends TestCase
{
    use DatabaseTransactions;

    private function seedSiswa(string $nisn, string $nama = 'Siswa Riwayat Berkas'): string
    {
        $id = 'pd-rb-' . uniqid();
        DB::table('peserta_didik')->insert([
            'peserta_didik_id' => $id,
            'nisn' => $nisn,
            'nama' => $nama,
            'nama_rombel' => 'XII-RB',
        ]);

        return $id;
    }

    public function test_berkas_detail_tetap_berisi_semua_slot_saat_belum_ada_unggahan(): void
    {
        // Modal validasi harus tetap punya isi walau siswa belum pernah unggah
        // dokumen apa pun — agar admin/wali kelas bisa mengunggah dari modal.
        $pdId = $this->seedSiswa('9922' . random_int(100000, 999999));

        $res = app(KesiswaanBerkasService::class)->getBerkasDetail($pdId);

        $this->assertSame('success', $res['status']);
        $this->assertNotEmpty($res['items'], 'Slot dokumen harus tetap dikirim walau belum ada unggahan.');
        $this->assertSame(
            [],
            array_values(array_filter($res['items'], fn($it) => $it['is_uploaded'])),
            'Belum ada dokumen yang terunggah.'
        );
        foreach ($res['items'] as $it) {
            $this->assertSame('belum_unggah', $it['status']);
        }
    }

    public function test_verifikasi_berkas_tercatat_per_siswa_dengan_nisn(): void
    {
        $nisn = '9911' . random_int(100000, 999999);
        $pdId = $this->seedSiswa($nisn);

        PesertaDidikBerkas::create([
            'peserta_didik_id' => $pdId,
            'jenis_berkas' => 'kartu_keluarga',
            'nama_berkas' => 'Kartu Keluarga',
            'file_path' => 'berkas_siswa/' . $pdId . '/kk.pdf',
            'file_name' => 'kk.pdf',
            'mime_type' => 'application/pdf',
            'status' => 'menunggu',
        ]);

        $res = app(KesiswaanBerkasService::class)->verifikasiBerkasItem(
            new Request(['jenis_berkas' => 'kartu_keluarga', 'status' => 'valid']),
            $pdId,
            ['nama' => 'Bu Ani', 'role' => 'guru'],
            'Verval PD Berkas'
        );

        $this->assertSame('success', $res['status']);

        $row = DB::table('verval_pd_berkas_riwayat')
            ->where('nisn', $nisn)->where('aksi', 'verifikasi')->latest('id')->first();

        $this->assertNotNull($row, 'Riwayat verifikasi per siswa tidak tercatat.');
        $this->assertSame($pdId, $row->peserta_didik_id);
        $this->assertSame('kartu_keluarga', $row->jenis_berkas);
        $this->assertSame('menunggu', $row->status_lama);
        $this->assertSame('valid', $row->status_baru);
        $this->assertSame('Wali Kelas', $row->oleh_role, 'Peran pelaku harus tercatat agar jelas siapa yang memvalidasi.');
        $this->assertSame('kk.pdf', $row->file_name, 'Nama file harus ikut tercatat sebagai tanda berkas.');

        // Satu NISN = satu rangkaian riwayat.
        $riwayat = app(VervalPdBerkasRiwayatService::class)
            ->riwayatPerSiswa(new Request(['rq' => $nisn]));

        $this->assertSame(1, $riwayat->total());
        $this->assertSame($nisn, $riwayat->first()->nisn);
        $this->assertGreaterThanOrEqual(1, $riwayat->first()->total);
    }

    public function test_tab_riwayat_berkas_menampilkan_siswa_dengan_nisn(): void
    {
        $nisn = '9922' . random_int(100000, 999999);
        $pdId = $this->seedSiswa($nisn);

        app(VervalPdBerkasRiwayatService::class)->catatDokumen(
            (object) ['peserta_didik_id' => $pdId, 'nisn' => $nisn, 'nama' => 'Siswa Riwayat Berkas'],
            'kartu_keluarga',
            'upload',
            null,
            'menunggu',
            'Diunggah untuk uji riwayat.',
            'Admin Uji',
            'Verval PD Berkas',
            null,
            'kartu-keluarga.pdf',
            524288,
            'Administrasi Kesiswaan'
        );

        $res = $this->withSession(['user' => ['nama' => 'Administrator Uji', 'role' => 'admin']])
            ->get('/dashboard/verval-pd/berkas?tab=riwayat');

        $res->assertStatus(200);
        $res->assertSee('NISN:');
        $res->assertSee($nisn);
        $res->assertSee('Siswa Riwayat Berkas');
        $res->assertSee('peristiwa berkas');
        $res->assertSee('kartu-keluarga.pdf');
        $res->assertSee('512 KB');
        $res->assertSee('Administrasi Kesiswaan');
    }

    public function test_riwayat_berkas_bisa_difilter_per_aksi(): void
    {
        $nisn = '9933' . random_int(100000, 999999);
        $pdId = $this->seedSiswa($nisn);
        $service = app(VervalPdBerkasRiwayatService::class);
        $pd = (object) ['peserta_didik_id' => $pdId, 'nisn' => $nisn, 'nama' => 'Siswa Riwayat Berkas'];

        $service->catatDokumen($pd, 'kartu_keluarga', 'upload', null, 'menunggu', 'Upload uji.', 'Admin Uji');
        $service->catatDokumen($pd, 'kartu_keluarga', 'verifikasi', 'menunggu', 'valid', 'Valid uji.', 'Admin Uji');

        $upload = $service->riwayatPerSiswa(new Request(['rq' => $nisn, 'raksi' => 'upload']));
        $this->assertSame(1, $upload->first()->total);

        $verifikasi = $service->riwayatPerSiswa(new Request(['rq' => $nisn, 'raksi' => 'verifikasi']));
        $this->assertSame(1, $verifikasi->first()->total);
    }

    public function test_label_peran_pelaku_dikenali_dari_jenis_pengguna(): void
    {
        $this->assertSame('Administrator', ActorLabel::for(['role' => 'admin']));
        $this->assertSame('Wali Kelas', ActorLabel::for(['role' => 'guru']));
        $this->assertSame('Koordinator Kelas', ActorLabel::for([
            'role' => 'peserta_didik',
            'is_koordinator' => true,
            'jabatan_koordinator' => 'Koordinator Kelas',
        ]));
        $this->assertSame('Peserta Didik', ActorLabel::for(['role' => 'peserta_didik']));
        $this->assertSame('Administrasi Kesiswaan', ActorLabel::for([
            'role' => 'tendik',
            'mapel' => 'Staf Administrasi Kesiswaan (Urusan Kesiswaan)',
        ]));
        $this->assertSame('Administrasi Kesiswaan', ActorLabel::for(['role' => 'tendik']));
    }
}
