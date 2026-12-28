<?php

namespace Tests\Feature\Pengguna;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Validasi penugasan tugas tambahan:
 *  - Jabatan wakasek (jabatan tunggal) hanya boleh 1 orang aktif.
 *  - Staf per bidang wakasek & Guru BP/BK boleh dipegang lebih dari 1 orang.
 */
class TugasTambahanJabatanGandaTest extends TestCase
{
    use DatabaseTransactions;

    private array $adminSession = [
        'user' => [
            'id'           => 'test-admin',
            'pengguna_id'  => 'test-admin',
            'name'         => 'Admin Uji',
            'nama'         => 'Admin Uji',
            'username'     => 'admin_uji_tugas',
            'role'         => 'admin',
            'peran_id_str' => 'Administrator',
            'ptk_id'       => null,
        ],
    ];

    private function buatPenggunaManual(string $nama): string
    {
        $id = (string) Str::uuid();
        DB::table('pengguna')->insert([
            'pengguna_id'  => $id,
            'username'     => 'uji_duty_' . Str::random(8),
            'nama'         => $nama,
            'peran_id_str' => 'Tenaga Kependidikan',
            'password'     => bcrypt('secret'),
        ]);

        return $id;
    }

    private function storeTugas(string $userId, int $tugasId)
    {
        return $this->withSession($this->adminSession)
            ->postJson(route('dashboard.pengguna.tugas-tambahan.store'), [
                'ptk_id'            => $userId,
                'tugas_tambahan_id' => $tugasId,
            ]);
    }

    public function test_jabatan_tunggal_menolak_penugasan_orang_kedua(): void
    {
        $tugas = DB::table('ref_tugas_tambahan')->where('kode', 'OPERATOR_DAPODIK')->first();
        $this->assertNotNull($tugas, 'Referensi OPERATOR_DAPODIK harus tersedia.');

        DB::table('ptk_tugas_tambahan')
            ->where('tugas_tambahan_id', $tugas->id)
            ->update(['is_active' => false]);

        $pertama = $this->buatPenggunaManual('Operator Pertama');
        $kedua   = $this->buatPenggunaManual('Operator Kedua');

        $this->storeTugas($pertama, (int) $tugas->id)
            ->assertStatus(200)
            ->assertJson(['status' => 'success']);

        $this->storeTugas($kedua, (int) $tugas->id)
            ->assertStatus(422)
            ->assertJson(['status' => 'error']);
    }

    public function test_staf_waka_dan_guru_bk_boleh_dipegang_lebih_dari_satu_orang(): void
    {
        foreach (['STAF_WAKA_KURIKULUM', 'GURU_BK'] as $kode) {
            $tugas = DB::table('ref_tugas_tambahan')->where('kode', $kode)->first();
            $this->assertNotNull($tugas, "Referensi {$kode} harus tersedia.");

            $pertama = $this->buatPenggunaManual("{$kode} Pertama");
            $kedua   = $this->buatPenggunaManual("{$kode} Kedua");

            $this->storeTugas($pertama, (int) $tugas->id)
                ->assertStatus(200)
                ->assertJson(['status' => 'success']);

            $this->storeTugas($kedua, (int) $tugas->id)
                ->assertStatus(200)
                ->assertJson(['status' => 'success']);

            $this->assertSame(
                2,
                DB::table('ptk_tugas_tambahan')
                    ->where('tugas_tambahan_id', $tugas->id)
                    ->whereIn('user_id', [$pertama, $kedua])
                    ->where('is_active', true)
                    ->count(),
                "Dua orang harus dapat memegang tugas {$kode}."
            );
        }
    }
}
