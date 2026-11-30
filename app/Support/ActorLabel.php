<?php

namespace App\Support;

/**
 * Label peran pelaku untuk jejak audit yang ramah dibaca.
 *
 * Aplikasi ini punya beberapa "wajah" pada modul berkas:
 *  - Administrator (admin/operator/dinas/yayasan)
 *  - Wali Kelas (guru yang mengampu rombel)
 *  - Koordinator Kelas (peserta didik yang ditunjuk membantu wali kelas)
 *  - Administrasi Kesiswaan (tendik dengan tugas kesiswaan)
 *  - Peserta Didik / Orang Tua yang mengunggah berkas sendiri
 *
 * Dipakai riwayat berkas per siswa agar jelas siapa yang memvalidasi:
 * "oleh Budi (Wali Kelas)" bukan sekadar nama tanpa konteks.
 */
final class ActorLabel
{
    public static function for(mixed $user): string
    {
        $role = strtolower(trim((string) self::field($user, 'role')));
        if ($role === '') {
            $role = strtolower(trim((string) self::field($user, 'peran_id_str')));
        }

        // Sesi lama dapat menyimpan peran tidak kanonik → samakan dengan
        // ChecksAuthenticatedSession::normalizeRole().
        if (self::cocok($role, ['admin', 'operator', 'dinas', 'yayasan'])) {
            return 'Administrator';
        }

        if (self::cocok($role, ['tendik', 'tenaga kependidikan', 'tata usaha'])) {
            return self::tendik($user);
        }

        if (self::cocok($role, ['peserta_didik', 'peserta didik', 'siswa'])) {
            if ((bool) self::field($user, 'is_koordinator')) {
                $jabatan = trim((string) self::field($user, 'jabatan_koordinator'));

                return $jabatan !== '' ? $jabatan : 'Koordinator Kelas';
            }

            return 'Peserta Didik';
        }

        if (self::cocok($role, ['guru', 'pendidik', 'ptk'])) {
            return 'Wali Kelas';
        }

        if (self::cocok($role, ['orang_tua', 'orang tua', 'wali murid', 'wali_murid'])) {
            return 'Orang Tua';
        }

        return 'Pengguna';
    }

    /**
     * Tendik: pakai tugas tambahan bila ada (mis. "Staf Administrasi
     * Kesiswaan"), tetapi disederhanakan agar chip riwayat tetap ringkas.
     */
    private static function tendik(mixed $user): string
    {
        $tugas = trim((string) self::field($user, 'mapel'));

        if ($tugas !== '' && stripos($tugas, 'kesiswaan') !== false) {
            return 'Administrasi Kesiswaan';
        }

        $ringkas = trim((string) (preg_split('/[\(\/]/', $tugas)[0] ?? ''));

        return $ringkas !== '' ? $ringkas : 'Administrasi Kesiswaan';
    }

    private static function cocok(string $role, array $kata): bool
    {
        foreach ($kata as $k) {
            if (str_contains($role, $k)) {
                return true;
            }
        }

        return false;
    }

    private static function field(mixed $user, string $key): mixed
    {
        return is_array($user) ? ($user[$key] ?? null) : ($user->{$key} ?? null);
    }
}
