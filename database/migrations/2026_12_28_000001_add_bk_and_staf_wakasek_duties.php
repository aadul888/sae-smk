<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Menambahkan referensi tugas tambahan:
 *  - GURU_BK: Guru Bimbingan Konseling (BP/BK)
 *  - STAF_WAKA_*: staf per bidang wakasek, dengan menu/fungsi yang sama
 *    seperti wakasek bidang terkait namun boleh dipegang lebih dari 1 orang.
 */
return new class extends Migration
{
    private function duties(): array
    {
        return [
            [
                'kode' => 'GURU_BK',
                'nama' => 'Guru Bimbingan Konseling (BP/BK)',
                'kelompok' => 'guru',
                'bidang' => 'Pendampingan & Khusus',
                'ekuivalensi_jam' => 2.0,
                'icon' => 'fa-hand-holding-heart',
                'granted_permissions' => [
                    'menu_kesiswaan',
                    'menu_kesiswaan_peserta_didik',
                    'menu_kesiswaan_kedisiplinan',
                    'menu_kesiswaan_kegiatan',
                    'menu_kesiswaan_prestasi',
                    'menu_poin',
                    'menu_e_izin',
                    'menu_peserta_didik_aktif',
                    'menu_peserta_didik_tidak_aktif',
                    'menu_presensi_peserta_didik',
                    'menu_berkas_peserta_didik',
                ],
            ],
            [
                'kode' => 'STAF_WAKA_KURIKULUM',
                'nama' => 'Staf Wakil Kepala Sekolah Bidang Kurikulum',
                'kelompok' => 'tendik',
                'bidang' => 'Manajemen Sekolah',
                'ekuivalensi_jam' => 0.0,
                'icon' => 'fa-book-open',
                'granted_permissions' => [
                    'menu_pembelajaran',
                    'menu_kompetensi_keahlian',
                    'menu_rombel',
                    'menu_jadwal_pelajaran',
                    'menu_waka_kurikulum',
                    'menu_jadwal_kbm',
                    'menu_kalender_pendidikan',
                    'menu_presensi_mengajar',
                    'menu_agenda_kbm',
                ],
            ],
            [
                'kode' => 'STAF_WAKA_KESISWAAN',
                'nama' => 'Staf Wakil Kepala Sekolah Bidang Kesiswaan',
                'kelompok' => 'tendik',
                'bidang' => 'Manajemen Sekolah',
                'ekuivalensi_jam' => 0.0,
                'icon' => 'fa-user-graduate',
                'granted_permissions' => [
                    'menu_peserta_didik_aktif',
                    'menu_poin',
                    'menu_e_izin',
                    'menu_riwayat_rfid',
                    'menu_kesiswaan',
                    'menu_kesiswaan_peserta_didik',
                    'menu_kesiswaan_administrasi',
                    'menu_kesiswaan_kedisiplinan',
                    'menu_kesiswaan_kegiatan',
                    'menu_kesiswaan_prestasi',
                    'menu_peserta_didik_tidak_aktif',
                    'menu_kelulusan',
                    'menu_buku_induk',
                    'menu_waka_kesiswaan',
                    'menu_presensi_peserta_didik',
                    'menu_kalender_pendidikan',
                ],
            ],
            [
                'kode' => 'STAF_WAKA_HUBIN',
                'nama' => 'Staf Wakil Kepala Sekolah Bidang Hubungan Masyarakat / Hubin',
                'kelompok' => 'tendik',
                'bidang' => 'Manajemen Sekolah',
                'ekuivalensi_jam' => 0.0,
                'icon' => 'fa-handshake',
                'granted_permissions' => [
                    'menu_pengumuman',
                    'menu_buku_tamu',
                    'menu_agenda',
                    'menu_waka_hubin',
                    'menu_kalender_pendidikan',
                ],
            ],
            [
                'kode' => 'STAF_WAKA_SARPRAS',
                'nama' => 'Staf Wakil Kepala Sekolah Bidang Sarana Prasarana',
                'kelompok' => 'tendik',
                'bidang' => 'Manajemen Sekolah',
                'ekuivalensi_jam' => 0.0,
                'icon' => 'fa-boxes-stacked',
                'granted_permissions' => [
                    'menu_inventaris',
                    'menu_sarpras',
                    'menu_sarpras_ruang',
                    'menu_sarpras_peminjaman',
                    'menu_rombel',
                    'menu_waka_sarpras',
                    'menu_kalender_pendidikan',
                ],
            ],
        ];
    }

    public function up(): void
    {
        if (!Schema::hasTable('ref_tugas_tambahan')) {
            return;
        }

        $now = now();
        foreach ($this->duties() as $duty) {
            if (DB::table('ref_tugas_tambahan')->where('kode', $duty['kode'])->exists()) {
                continue;
            }

            DB::table('ref_tugas_tambahan')->insert(array_merge($duty, [
                'granted_permissions' => json_encode($duty['granted_permissions']),
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]));
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('ref_tugas_tambahan')) {
            return;
        }

        $ids = DB::table('ref_tugas_tambahan')
            ->whereIn('kode', array_column($this->duties(), 'kode'))
            ->pluck('id');

        if ($ids->isEmpty()) {
            return;
        }

        $hasAssignments = Schema::hasTable('ptk_tugas_tambahan')
            && DB::table('ptk_tugas_tambahan')->whereIn('tugas_tambahan_id', $ids)->exists();

        if ($hasAssignments) {
            return;
        }

        DB::table('ref_tugas_tambahan')->whereIn('id', $ids)->delete();
    }
};
