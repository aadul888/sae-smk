<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ulangi pelabelan peran pada riwayat berkas dengan resolver yang lebih akurat:
     *  - koordinator (meta.is_koordinator) → "Koordinator Kelas", bukan "Peserta Didik";
     *  - PTK dengan tugas tambahan kesiswaan → "Administrasi Kesiswaan";
     *  - nama ganda → pilih kandidat dengan peran tertinggi (admin > tendik > guru).
     */
    public function up(): void
    {
        if (!Schema::hasTable('verval_pd_berkas_riwayat')) {
            return;
        }

        $rows = DB::table('verval_pd_berkas_riwayat')
            ->whereIn('aksi', ['upload', 'verifikasi', 'hapus', 'konfirmasi'])
            ->get(['id', 'peserta_didik_id', 'jenis_berkas', 'aksi', 'admin_name', 'oleh_role']);

        foreach ($rows as $row) {
            // Hapus: dokumen sudah hilang → coba dari admin_name yang tersimpan.
            $raw = $row->admin_name;
            $pdId = $row->peserta_didik_id;
            $jenis = $row->jenis_berkas;

            if (in_array($row->aksi, ['upload', 'verifikasi'], true) && $pdId && $jenis) {
                $doc = DB::table('peserta_didik_berkas')
                    ->where('peserta_didik_id', $pdId)
                    ->where('jenis_berkas', $jenis)
                    ->first(['verified_by', 'uploaded_by']);

                if ($row->aksi === 'verifikasi' && !empty($doc->verified_by)) {
                    $raw = $doc->verified_by;
                } elseif ($row->aksi === 'upload' && !empty($doc->uploaded_by)) {
                    $raw = $doc->uploaded_by;
                }
            }

            if ($raw === null || trim((string) $raw) === '') {
                continue;
            }

            $raw = trim((string) $raw);
            $nama = $raw;
            $peran = null;

            if (preg_match('/^(.*?)\s*\(([^()]+)\)\s*$/', $raw, $m)) {
                $nama = trim($m[1]);
                $peran = $this->labelPeran($m[2]);
            }

            if ($peran === null) {
                $peran = $this->peranDariPengguna($nama);
            }

            DB::table('verval_pd_berkas_riwayat')
                ->where('id', $row->id)
                ->update([
                    'admin_name' => $nama !== '' ? $nama : null,
                    'oleh_role' => $peran,
                ]);
        }
    }

    public function down(): void
    {
    }

    private function labelPeran(string $peran): string
    {
        $p = mb_strtolower(trim($peran));

        if (str_contains($p, 'admin') || str_contains($p, 'operator') || str_contains($p, 'dinas') || str_contains($p, 'yayasan')) {
            return 'Administrator';
        }
        if (str_contains($p, 'koordinator')) {
            return 'Koordinator Kelas';
        }
        if (str_contains($p, 'kesiswaan') || str_contains($p, 'tendik') || str_contains($p, 'tenaga kependidikan') || str_contains($p, 'tata usaha')) {
            return 'Administrasi Kesiswaan';
        }
        if (str_contains($p, 'guru') || str_contains($p, 'wali kelas') || str_contains($p, 'ptk')) {
            return 'Wali Kelas';
        }
        if (str_contains($p, 'peserta') || str_contains($p, 'siswa')) {
            return 'Peserta Didik';
        }
        if (str_contains($p, 'orang')) {
            return 'Orang Tua';
        }

        return ucwords(str_replace(['_', '-'], ' ', trim($peran)));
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
        $bestScore = -1;
        $scoreMap = [
            'admin' => 4,
            'tendik' => 3,
            'guru' => 2,
            'peserta_didik' => 1,
            'orang_tua' => 1,
        ];

        foreach ($candidates as $c) {
            $role = $this->resolveRole($c);
            $label = $this->labelDariRole($role, $c);
            $score = $scoreMap[$role] ?? 0;

            if ($score > $bestScore) {
                $bestScore = $score;
                $best = $label;
            }
        }

        return $best;
    }

    private function resolveRole(object $c): string
    {
        // Replikasi ringkas User::getRoleAttribute() tanpa model.
        $peran = mb_strtolower((string) $c->peran_id_str);

        if (str_contains($peran, 'admin') || str_contains($peran, 'operator') || str_contains($peran, 'dinas') || str_contains($peran, 'yayasan')) {
            return 'admin';
        }
        if (str_contains($peran, 'orang tua') || str_contains($peran, 'orang_tua') || str_contains($peran, 'wali murid') || str_contains($peran, 'wali_murid')) {
            return 'orang_tua';
        }
        if (str_contains($peran, 'tendik') || str_contains($peran, 'tenaga kependidikan') || str_contains($peran, 'tata usaha') || str_contains($peran, 'laboran') || str_contains($peran, 'pustakawan')) {
            return 'tendik';
        }

        // PTK: cek jenis & tugas tambahan.
        if (!empty($c->ptk_id)) {
            $gtk = DB::table('gtk')->where('ptk_id', $c->ptk_id)->first(['jenis_ptk_id_str']);
            $jPtk = mb_strtolower((string) ($gtk->jenis_ptk_id_str ?? ''));
            if (str_contains($jPtk, 'guru') || str_contains($jPtk, 'kepala sekolah')) {
                return 'guru';
            }
            if (str_contains($jPtk, 'tenaga kependidikan')) {
                return 'tendik';
            }

            if (Schema::hasTable('ptk_tugas_tambahan') && Schema::hasTable('ref_tugas_tambahan')) {
                $hasTendik = DB::table('ptk_tugas_tambahan as ptt')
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

                if ($hasTendik) {
                    return 'tendik';
                }
            }

            if (str_contains($peran, 'guru') || str_contains($peran, 'ptk')) {
                return 'guru';
            }

            // Jika punya ptk_id tapi tidak terdeteksi tendik, anggap guru.
            return 'guru';
        }

        if (!empty($c->peserta_didik_id)) {
            return 'peserta_didik';
        }

        return 'peserta_didik';
    }

    private function labelDariRole(string $role, object $c): string
    {
        return match ($role) {
            'admin' => 'Administrator',
            'tendik' => 'Administrasi Kesiswaan',
            'guru' => 'Wali Kelas',
            'orang_tua' => 'Orang Tua',
            'peserta_didik' => $this->labelPesertaDidik($c),
            default => 'Pengguna',
        };
    }

    private function labelPesertaDidik(object $c): string
    {
        if (empty($c->peserta_didik_id) || !Schema::hasTable('peserta_didik_meta')) {
            return 'Peserta Didik';
        }

        $meta = DB::table('peserta_didik_meta')
            ->where('peserta_didik_id', $c->peserta_didik_id)
            ->first(['is_koordinator', 'jabatan_koordinator']);

        if ($meta && (bool) $meta->is_koordinator) {
            $jabatan = trim((string) ($meta->jabatan_koordinator ?? ''));

            return $jabatan !== '' ? $jabatan : 'Koordinator Kelas';
        }

        return 'Peserta Didik';
    }
};
