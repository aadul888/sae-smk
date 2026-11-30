<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Perbaiki pelaku riwayat berkas:
     *  - Peristiwa "verifikasi" harus dicatat atas nama PETUGAS yang memvalidasi
     *    (kolom `verified_by`), bukan pengunggah berkas (`uploaded_by`). Sebelumnya
     *    backfill memakai `uploaded_by ?: verified_by`, sehingga verifikasi ikut
     *    tercatat "oleh siswa" (pengunggah).
     *  - Peristiwa "upload" tetap memakai `uploaded_by`.
     */
    public function up(): void
    {
        if (!Schema::hasTable('verval_pd_berkas_riwayat')) {
            return;
        }

        $rows = DB::table('verval_pd_berkas_riwayat')
            ->whereIn('aksi', ['upload', 'verifikasi'])
            ->get(['id', 'peserta_didik_id', 'jenis_berkas', 'aksi']);

        $roleCache = [];

        foreach ($rows as $row) {
            if (!$row->peserta_didik_id || !$row->jenis_berkas) {
                continue;
            }

            $doc = DB::table('peserta_didik_berkas')
                ->where('peserta_didik_id', $row->peserta_didik_id)
                ->where('jenis_berkas', $row->jenis_berkas)
                ->first(['verified_by', 'uploaded_by']);

            $raw = null;
            if ($row->aksi === 'verifikasi') {
                $raw = $doc->verified_by ?? null;
            } else {
                $raw = $doc->uploaded_by ?? null;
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
                $kunci = mb_strtolower($nama);
                if (!array_key_exists($kunci, $roleCache)) {
                    $roleCache[$kunci] = $this->peranDariPengguna($nama);
                }
                $peran = $roleCache[$kunci];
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
        // Tidak ada rollback data; kolom tetap ada.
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

        $users = DB::table('pengguna')
            ->whereRaw('LOWER(TRIM(nama)) = ?', [mb_strtolower($nama)])
            ->limit(2)
            ->get(['peran_id_str']);

        if ($users->count() !== 1) {
            return null;
        }

        $peran = (string) $users->first()->peran_id_str;

        return $peran !== '' ? $this->labelPeran($peran) : null;
    }
};
