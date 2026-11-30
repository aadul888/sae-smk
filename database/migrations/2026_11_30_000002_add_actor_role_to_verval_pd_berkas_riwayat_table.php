<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Simpan peran pelaku pada riwayat berkas per siswa.
     *
     * Sebelumnya hanya tersimpan nama (mis. "Abdul Azis"), sehingga tidak jelas
     * apakah ia Administrator, Wali Kelas, Koordinator Kelas, atau Administrasi
     * Kesiswaan. Kolom `oleh_role` menyimpan label peran yang ringkas.
     */
    public function up(): void
    {
        if (!Schema::hasTable('verval_pd_berkas_riwayat')) {
            return;
        }

        if (!Schema::hasColumn('verval_pd_berkas_riwayat', 'oleh_role')) {
            Schema::table('verval_pd_berkas_riwayat', function (Blueprint $table) {
                $table->string('oleh_role', 100)->nullable()->after('admin_name');
            });
        }

        // Backfill: pisahkan "(Peran)" yang terlanjur menempel di nama lama,
        // lalu lengkapi nama polos dari data pengguna bila unik.
        $roleCache = [];

        $rows = DB::table('verval_pd_berkas_riwayat')
            ->whereNull('oleh_role')
            ->get(['id', 'admin_name']);

        foreach ($rows as $row) {
            $nama = trim((string) $row->admin_name);
            $peran = null;

            if ($nama !== '' && preg_match('/^(.*?)\s*\(([^()]+)\)\s*$/', $nama, $m)) {
                $nama = trim($m[1]);
                $peran = $this->labelPeran($m[2]);
            }

            if ($peran === null && $nama !== '') {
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
        if (!Schema::hasTable('verval_pd_berkas_riwayat')
            || !Schema::hasColumn('verval_pd_berkas_riwayat', 'oleh_role')) {
            return;
        }

        Schema::table('verval_pd_berkas_riwayat', function (Blueprint $table) {
            $table->dropColumn('oleh_role');
        });
    }

    /** Normalisasi teks peran lama → label tampilan. */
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

    /** Tebak peran dari nama pengguna (hanya bila unik). */
    private function peranDariPengguna(string $nama): ?string
    {
        if (!Schema::hasTable('pengguna')) {
            return null;
        }

        $users = DB::table('pengguna')
            ->whereRaw('LOWER(TRIM(nama)) = ?', [mb_strtolower($nama)])
            ->limit(2)
            ->get(['peran_id_str']);

        // Nama ganda → jangan menebak peran.
        if ($users->count() !== 1) {
            return null;
        }

        $peran = (string) $users->first()->peran_id_str;

        return $peran !== '' ? $this->labelPeran($peran) : null;
    }
};
