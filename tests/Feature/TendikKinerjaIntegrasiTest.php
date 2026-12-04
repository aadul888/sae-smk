<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\TendikAktivitas;
use App\Models\TendikIndikatorKinerja;
use App\Support\TendikBidangResolver;
use Illuminate\Support\Facades\DB;

class TendikKinerjaIntegrasiTest extends TestCase
{
    public function test_resolver_memetakan_kode_tugas_ke_bidang(): void
    {
        $this->assertSame('kepala_tas', TendikBidangResolver::bidangFromDuties(['KEPALA_TAS']));
        $this->assertSame('kesiswaan', TendikBidangResolver::bidangFromDuties(['STAF_KESISWAAN']));
        $this->assertNull(TendikBidangResolver::bidangFromDuties(['GURU_PIKET']));
        $this->assertSame('kepegawaian', TendikBidangResolver::bidangFromText('Staf Kepegawaian'));
    }

    public function test_scope_produktif_membuang_log_teknis(): void
    {
        // Query scope harus selalu mengecualikan judul log teknis.
        $sql = TendikAktivitas::produktif()->toSql();
        $this->assertStringContainsString('not like', $sql);

        // Query builder non-Eloquent (dipakai service dashboard) juga.
        $q = DB::table('tendik_aktivitas');
        TendikAktivitas::applyProduktif($q);
        $this->assertStringContainsString('not like', $q->toSql());
    }

    public function test_cetak_laporan_bidang_aktivitas_sama_dengan_matriks(): void
    {
        $ind = TendikIndikatorKinerja::where('bidang', 'persuratan')->where('is_active', true)->first();
        $refPersuratan = DB::table('ref_tugas_tambahan')
            ->where('kode', 'STAF_PERSURATAN')->first();
        if (!$ind || !$refPersuratan) {
            $this->markTestSkipped('Indikator/ref tugas persuratan tidak tersedia.');
        }

        $user = [
            'id' => 'uji-print-01',
            'pengguna_id' => 'uji-print-01',
            'username' => 'staf.arsip.uji',
            'nama' => 'Staf Arsip Uji',
            'role' => 'tendik',
            'ptk_id' => 'ptk-uji-print-01',
        ];

        // Bidang tendik ditentukan tugas tambahan (selaras Target & Input), bukan request param.
        DB::table('ptk_tugas_tambahan')->insert([
            'ptk_id' => $user['ptk_id'],
            'tugas_tambahan_id' => $refPersuratan->id,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Aktivitas produktif pada bidang persuratan, ditandai indikator persuratan.
        DB::table('tendik_aktivitas')->insert([
            'user_id' => $user['pengguna_id'],
            'ptk_id' => $user['ptk_id'],
            'nama_pegawai' => $user['nama'],
            'bidang' => 'persuratan',
            'indikator_id' => $ind->id,
            'tanggal' => now()->toDateString(),
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '09:00:00',
            'judul_aktivitas' => 'Penerbitan Surat Keluar Dinas',
            'uraian_pekerjaan' => 'Menyusun naskah dan menerbitkan nomor surat.',
            'output_hasil' => '1 Dokumen',
            'status' => 'selesai',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        try {
            $res = $this->withSession(['user' => $user])
                ->get(route('dashboard.tendik.laporan.cetak', ['periode' => 'bulan']));

            $res->assertStatus(200);
            $res->assertSee('MATRIKS SASARAN', false);
            $res->assertSee('Bidang Tugas', false);
            // Bidang cetak harus persuratan (sesuai tugas tambahan), bukan kepegawaian default lama.
            $res->assertSee('Persuratan', false);
        } finally {
            DB::table('tendik_aktivitas')->where('ptk_id', $user['ptk_id'])->delete();
            DB::table('ptk_tugas_tambahan')->where('ptk_id', $user['ptk_id'])->delete();
        }
    }

    public function test_laporan_tidak_menampilkan_sasaran_bidang_lain(): void
    {
        // User tendik tanpa tugas tambahan terdaftar -> resolver memetakan ke bidang 'umum'.
        // Regresi: dulu Laporan memakai mapProfileToBidang dan jatuh ke 'kepegawaian',
        // sehingga menampilkan sasaran/indikator milik pengguna lain.
        $user = [
            'id' => 'uji-lap-01',
            'pengguna_id' => 'uji-lap-01',
            'username' => 'staf.lap.uji',
            'nama' => 'Staf Laporan Uji',
            'role' => 'tendik',
            'ptk_id' => 'ptk-uji-lap-01',
        ];

        $umum = TendikIndikatorKinerja::where('bidang', 'umum')->where('is_active', true)->first();
        $kepeg = TendikIndikatorKinerja::where('bidang', 'kepegawaian')->where('is_active', true)->first();
        if (!$umum || !$kepeg) {
            $this->markTestSkipped('Indikator umum/kepegawaian tidak tersedia.');
        }

        $rekap = $this->withSession(['user' => $user])
            ->get(route('dashboard.tendik.laporan.index'));
        $rekap->assertStatus(200);
        $rekap->assertSee($umum->sasaran, false);
        $rekap->assertDontSee($kepeg->sasaran, false);

        // Halaman cetak harus konsisten dengan matriks pada Target & Rekap.
        $cetak = $this->withSession(['user' => $user])
            ->get(route('dashboard.tendik.laporan.cetak', ['periode' => 'bulan']));
        $cetak->assertStatus(200);
        $cetak->assertSee($umum->sasaran, false);
        $cetak->assertDontSee($kepeg->sasaran, false);
    }

    public function test_halaman_target_dan_aktivitas_terbuka(): void
    {
        $user = [
            'id' => 'uji-nav-01',
            'pengguna_id' => 'uji-nav-01',
            'username' => 'staf.uji.nav',
            'nama' => 'Staf Uji Navigasi',
            'role' => 'tendik',
            'ptk_id' => 'ptk-uji-nav-01',
        ];

        $this->withSession(['user' => $user])
            ->get(route('dashboard.tendik.target.index'))
            ->assertStatus(200);

        $this->withSession(['user' => $user])
            ->get(route('dashboard.tendik.aktivitas.index'))
            ->assertStatus(200);
    }
}
