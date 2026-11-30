<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Perbaikan lanjutan: bila ada beberapa akun dengan nama yang sama,
     * pilih kandidat koordinator (meta.is_koordinator) daripada peserta didik biasa.
     */
    public function up(): void
    {
        if (!Schema::hasTable('verval_pd_berkas_riwayat')) {
            return;
        }

        $rows = DB::table('verval_pd_berkas_riwayat')
            ->where('oleh_role', 'Peserta Didik')
            ->get(['id', 'admin_name', 'peserta_didik_id', 'jenis_berkas', 'aksi']);

        foreach ($rows as $row) {
            $nama = trim((string) $row->admin_name);
            if ($nama === '') {
                continue;
            }

            $label = $this->peranDariPengguna($nama);
            if ($label !== null && $label !== 'Peserta Didik') {
                DB::table('verval_pd_berkas_riwayat')
                    ->where('id', $row->id)
                    ->update(['oleh_role' => $label]);
            }
        }
    }

    public function down(): void
    {
    }

    private function peranDariPengguna(string $nama): ?string
    {
        if (!Schema::hasTable('pengguna')) {
            return null;
        }

        $candidates = DB::table('pengguna')
            ->whereRaw('LOWER(TRIM(nama)) = ?', [mb_strtolower($nama)])
            ->get(['pengguna_id', 'peran_id_str', 'ptk_id', 'peserta_didik_id']);

        if ($candidates->isEmpty()) {
            return null;
        }

        $best = null;
        $bestScore = -1.0;

        foreach ($candidates as $c) {
            $peran = mb_strtolower((string) $c->peran_id_str);

            // Peran dasar
            if (str_contains($peran, 'admin') || str_contains($peran, 'operator') || str_contains($peran, 'dinas') || str_contains($peran, 'yayasan')) {
                $label = 'Administrator';
                $score = 4.0;
            } elseif (str_contains($peran, 'tendik') || str_contains($peran, 'tenaga kependidikan') || str_contains($peran, 'tata usaha') || str_contains($peran, 'laboran') || str_contains($peran, 'pustakawan')) {
                $label = 'Administrasi Kesiswaan';
                $score = 3.0;
            } elseif (!empty($c->ptk_id)) {
                // PTK: cek jenis & tugas tambahan
                $gtk = DB::table('gtk')->where('ptk_id', $c->ptk_id)->first(['jenis_ptk_id_str']);
                $jPtk = mb_strtolower((string) ($gtk->jenis_ptk_id_str ?? ''));
                $isTendik = false;

                if (Schema::hasTable('ptk_tugas_tambahan') && Schema::hasTable('ref_tugas_tambahan')) {
                    $isTendik = DB::table('ptk_tugas_tambahan as ptt')
                        ->join('ref_tugas_tambahan as rtt', 'ptt.tugas_tambahan_id', '=', 'rtt.id')
                        ->where('ptt.is_active', true)
                        ->where('rtt.is_active', true)
                        ->where(function ($q) use ($c) {
                            $q->where('ptt.user_id', $c->pengguna_id);
                            if ($c->ptk_id) {
                                $q->orWhere('ptt.ptk_id', $c->ptk_id);
                            }
                        })
                        ->whereIn('rtt.kode', [
                            'KEPALA_TAS', 'STAF_PERSURATAN', 'STAF_KESISWAAN', 'STAF_KEPEGAWAIAN',
                            'STAF_SARPRAS', 'LABORAN', 'PUSTAKAWAN', 'TEKNISI_IT', 'SATPAM', 'PENJAGA_SEKOLAH',
                        ])
                        ->exists();
                }

                if ($isTendik || str_contains($jPtk, 'tenaga kependidikan')) {
                    $label = 'Administrasi Kesiswaan';
                    $score = 3.0;
                } else {
                    $label = 'Wali Kelas';
                    $score = 2.0;
                }
            } elseif (!empty($c->peserta_didik_id)) {
                $meta = Schema::hasTable('peserta_didik_meta')
                    ? DB::table('peserta_didik_meta')->where('peserta_didik_id', $c->peserta_didik_id)->first(['is_koordinator', 'jabatan_koordinator'])
                    : null;

                if ($meta && (bool) $meta->is_koordinator) {
                    $jabatan = trim((string) ($meta->jabatan_koordinator ?? ''));

                    $label = $jabatan !== '' ? $jabatan : 'Koordinator Kelas';
                    $score = 1.5;
                } else {
                    $label = 'Peserta Didik';
                    $score = 1.0;
                }
            } else {
                $label = 'Pengguna';
                $score = 0.0;
            }

            if ($score > $bestScore) {
                $bestScore = $score;
                $best = $label;
            }
        }

        return $best;
    }
};
