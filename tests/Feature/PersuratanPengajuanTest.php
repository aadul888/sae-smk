<?php

namespace Tests\Feature;

use App\Models\Persuratan;
use App\Models\RolePermission;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Pengajuan pembuatan surat Guru/Tendik -> verifikasi administrasi persuratan,
 * serta tampilan nomor surat terakhir di Portal Guru & Tendik.
 */
class PersuratanPengajuanTest extends TestCase
{
    use DatabaseTransactions;

    protected function tearDown(): void
    {
        RolePermission::clearRuntimeCache();
        parent::tearDown();
    }

    private function adminSession(): array
    {
        return ['user' => [
            'id' => 'admin-psr-uji',
            'pengguna_id' => 'admin-psr-uji',
            'username' => 'admin',
            'nama' => 'Administrator Uji',
            'role' => 'admin',
        ]];
    }

    private function guruSession(string $id = 'guru-psr-uji', string $nama = 'Guru Uji'): array
    {
        return ['user' => [
            'id' => $id,
            'pengguna_id' => $id,
            'username' => $id,
            'nama' => $nama,
            'role' => 'guru',
        ]];
    }

    private function tendikSession(string $id = 'tendik-psr-uji'): array
    {
        return ['user' => [
            'id' => $id,
            'pengguna_id' => $id,
            'username' => $id,
            'nama' => 'Tendik Uji',
            'role' => 'tendik',
        ]];
    }

    public function test_guest_redirected_from_pengajuan(): void
    {
        $this->get(route('dashboard.persuratan.pengajuan.index'))->assertRedirect(route('login'));
    }

    public function test_guru_submit_uses_session_identity_and_cannot_approve(): void
    {
        $res = $this->withSession($this->guruSession())->post(route('dashboard.persuratan.pengajuan.store'), [
            'jenis_surat' => 'Surat Keterangan',
            'perihal' => 'Surat Keterangan Aktif Uji',
            'keterangan' => 'Untuk keperluan tunjangan.',
            'tanggal_dibutuhkan' => now()->addDays(2)->toDateString(),
            // Coba spoof identitas & status
            'pengaju_id' => 'orang-lain',
            'pengaju_nama' => 'Nama Palsu',
            'status' => 'disetujui',
        ]);
        $res->assertRedirect(route('dashboard.persuratan.pengajuan.index'));

        $row = DB::table('persuratan_pengajuan')->where('perihal', 'Surat Keterangan Aktif Uji')->first();
        $this->assertNotNull($row);
        $this->assertSame('guru-psr-uji', $row->pengaju_id);
        $this->assertSame('Guru Uji', $row->pengaju_nama);
        $this->assertSame('guru', $row->pengaju_role);
        $this->assertSame('diajukan', $row->status);
        $this->assertStringStartsWith('PSR-', $row->nomor_pengajuan);

        $this->withSession($this->guruSession())->get(route('dashboard.persuratan.pengajuan.index'))
            ->assertStatus(200)
            ->assertSee('Surat Keterangan Aktif Uji', false);

        // Guru tidak boleh menyetujui pengajuan
        $this->withSession($this->guruSession())
            ->post(route('dashboard.persuratan.pengajuan.setujui', $row->id))
            ->assertStatus(403);
        $this->assertSame('diajukan', DB::table('persuratan_pengajuan')->where('id', $row->id)->value('status'));
    }

    public function test_gtk_only_sees_own_pengajuan_while_staff_sees_all(): void
    {
        foreach ([['guru-a-psr', 'Guru A', 'Perihal Milik A'], ['guru-b-psr', 'Guru B', 'Perihal Milik B']] as [$id, $nama, $perihal]) {
            $this->withSession($this->guruSession($id, $nama))->post(route('dashboard.persuratan.pengajuan.store'), [
                'jenis_surat' => 'Surat Undangan',
                'perihal' => $perihal,
                'keterangan' => 'Keterangan uji.',
            ])->assertRedirect(route('dashboard.persuratan.pengajuan.index'));
        }

        $this->withSession($this->guruSession('guru-a-psr', 'Guru A'))
            ->get(route('dashboard.persuratan.pengajuan.index'))
            ->assertStatus(200)
            ->assertSee('Perihal Milik A', false)
            ->assertDontSee('Perihal Milik B', false);

        $this->withSession($this->adminSession())
            ->get(route('dashboard.persuratan.pengajuan.index'))
            ->assertStatus(200)
            ->assertSee('Perihal Milik A', false)
            ->assertSee('Perihal Milik B', false);
    }

    public function test_staff_persuratan_can_approve_and_reject_but_plain_tendik_cannot(): void
    {
        $this->withSession($this->guruSession())->post(route('dashboard.persuratan.pengajuan.store'), [
            'jenis_surat' => 'Surat Tugas',
            'perihal' => 'Surat Tugas Uji',
            'keterangan' => 'Tugas dinas.',
        ]);
        $row = DB::table('persuratan_pengajuan')->where('perihal', 'Surat Tugas Uji')->first();
        $this->assertNotNull($row);

        // Tendik biasa (tanpa tugas STAF_PERSURATAN) tidak boleh menyetujui
        $this->withSession($this->tendikSession())->post(route('dashboard.persuratan.pengajuan.setujui', $row->id))
            ->assertStatus(403);

        // Tendik dengan tugas STAF_PERSURATAN + izin peran menu_persuratan boleh menyetujui
        $dutyId = DB::table('ref_tugas_tambahan')->where('kode', 'STAF_PERSURATAN')->value('id');
        if ($dutyId) {
            DB::table('ptk_tugas_tambahan')->insert([
                'user_id' => 'tendik-psr-uji',
                'tugas_tambahan_id' => $dutyId,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
        DB::table('role_permissions')->updateOrInsert(
            ['role' => 'tendik', 'permission_key' => 'menu_persuratan'],
            ['is_allowed' => true, 'can_read' => true, 'can_create' => true, 'can_update' => true, 'can_delete' => true, 'updated_at' => now(), 'created_at' => now()]
        );
        RolePermission::clearRuntimeCache();

        $this->withSession($this->tendikSession())
            ->post(route('dashboard.persuratan.pengajuan.setujui', $row->id), ['catatan_persuratan' => 'Siap dibuat.'])
            ->assertRedirect();
        $row = DB::table('persuratan_pengajuan')->where('id', $row->id)->first();
        $this->assertSame('disetujui', $row->status);
        $this->assertSame('tendik-psr-uji', $row->diproses_oleh);
        $this->assertSame('Siap dibuat.', $row->catatan_persuratan);

        // Admin menolak pengajuan lain
        $this->withSession($this->guruSession())->post(route('dashboard.persuratan.pengajuan.store'), [
            'jenis_surat' => 'Surat Rekomendasi',
            'perihal' => 'Rekomendasi Uji Tolak',
            'keterangan' => 'Data kurang.',
        ]);
        $row2 = DB::table('persuratan_pengajuan')->where('perihal', 'Rekomendasi Uji Tolak')->first();

        $this->withSession($this->adminSession())
            ->post(route('dashboard.persuratan.pengajuan.tolak', $row2->id), ['catatan_persuratan' => 'Lengkapi data siswa.'])
            ->assertRedirect();
        $row2 = DB::table('persuratan_pengajuan')->where('id', $row2->id)->first();
        $this->assertSame('ditolak', $row2->status);
        $this->assertSame('Lengkapi data siswa.', $row2->catatan_persuratan);
    }

    public function test_plain_tendik_cannot_create_surat_keluar_staff_route(): void
    {
        RolePermission::clearRuntimeCache();
        $nomor = 'UJI/TENDIK/NOACCESS/001';
        $res = $this->withSession($this->tendikSession())
            ->post(route('dashboard.persuratan.keluar.store'), [
                'nomor_surat' => $nomor,
                'jenis_surat' => 'keluar',
                'perihal' => 'Surat Keluar Tanpa Izin',
                'tanggal_surat' => now()->toDateString(),
                'status' => 'draf',
            ]);
        $res->assertStatus(302);
        $this->assertDatabaseMissing('persuratan', ['nomor_surat' => $nomor]);
    }

    public function test_latest_letter_numbers_visible_on_guru_and_tendik_areas(): void
    {
        $masuk = 'UJI/MASUK/' . uniqid();
        $keluar = 'UJI/KELUAR/' . uniqid();
        Persuratan::create([
            'nomor_surat' => $masuk,
            'jenis_surat' => 'masuk',
            'perihal' => 'Surat Masuk Uji',
            'tanggal_surat' => now()->toDateString(),
            'status' => 'diproses',
        ]);
        Persuratan::create([
            'nomor_surat' => $keluar,
            'jenis_surat' => 'keluar',
            'perihal' => 'Surat Keluar Uji',
            'tanggal_surat' => now()->toDateString(),
            'status' => 'selesai',
        ]);

        $this->withSession($this->guruSession())
            ->get(route('dashboard.guru'))
            ->assertStatus(200)
            ->assertSee('No. Surat Masuk Terakhir', false)
            ->assertSee($masuk, false)
            ->assertSee('No. Surat Keluar Terakhir', false)
            ->assertSee($keluar, false);

        $this->withSession($this->tendikSession())
            ->get(route('dashboard.tendik'))
            ->assertStatus(200)
            ->assertSee('No. Surat Masuk Terakhir', false)
            ->assertSee($masuk, false)
            ->assertSee('No. Surat Keluar Terakhir', false)
            ->assertSee($keluar, false);

        $this->withSession($this->guruSession())
            ->get(route('dashboard.persuratan.pengajuan.index'))
            ->assertStatus(200)
            ->assertSee($masuk, false)
            ->assertSee($keluar, false);
    }
}
