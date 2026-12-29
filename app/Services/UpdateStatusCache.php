<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;

/**
 * Cache hasil cek pembaruan sistem agar dashboard tidak menjalankan
 * git fetch + request GitHub API pada setiap request.
 */
class UpdateStatusCache
{
    public const KEY = 'sae:update-status';
    public const CHECKED_KEY = 'sae:update-status-checked-at';

    /** Cache 6 jam; tombol "Cek Update" / badge sidebar memaksa cek baru (fresh=1). */
    public const TTL_MINUTES = 360;

    /**
     * Jeda minimum antar-cek jaringan paksa. Beberapa admin / tab yang memanggil
     * fresh=1 bersamaan tidak boleh memicu git fetch + GitHub API berulang kali;
     * hasil yang masih segar (<= 5 menit) dipakai ulang.
     */
    public const FRESH_MIN_MINUTES = 5;

    /**
     * Ambil status update dari cache; bila kosong/kedaluwarsa, atau $fresh dan
     * hasil terakhir sudah lebih dari FRESH_MIN_MINUTES, jalankan pengecekan
     * penuh lalu simpan hasilnya.
     */
    public static function get(bool $fresh = false): array
    {
        $cached = self::peek();

        if ($cached !== null) {
            if (!$fresh || self::recentlyChecked()) {
                return $cached;
            }
        }

        try {
            $status = (new UpdateService())->checkUpdate();
        } catch (\Throwable $e) {
            $status = [
                'updates_available' => false,
                'has_git_updates' => false,
                'behind_count' => 0,
                'current_version' => UpdateService::CURRENT_VERSION,
                'remote_version' => UpdateService::CURRENT_VERSION,
                'last_update_at' => null,
                'has_git' => false,
                'git_branch' => 'main',
                'git_commit' => '-',
                'remote_commit' => '-',
                'pending_migrations' => [],
                'changes' => [],
            ];
        }
        self::put($status);

        return $status;
    }

    /** True bila pengecekan jaringan terakhir masih dalam jeda minimum. */
    protected static function recentlyChecked(): bool
    {
        try {
            $at = Cache::get(self::CHECKED_KEY);
            if (!is_numeric($at)) {
                return false;
            }

            return (time() - (int) $at) < (self::FRESH_MIN_MINUTES * 60);
        } catch (\Throwable $e) {
            return false;
        }
    }

    /** Baca cache tanpa memicu pengecekan jaringan. */
    public static function peek(): ?array
    {
        try {
            $cached = Cache::get(self::KEY);
            if (is_array($cached) && array_key_exists('updates_available', $cached)) {
                return $cached;
            }
        } catch (\Throwable $e) {
            // Cache tidak tersedia: biarkan pemanggil memakai pengecekan langsung.
        }

        return null;
    }

    public static function put(array $status): void
    {
        try {
            Cache::put(self::KEY, $status, now()->addMinutes(self::TTL_MINUTES));
            Cache::put(self::CHECKED_KEY, time(), now()->addMinutes(self::TTL_MINUTES));
        } catch (\Throwable $e) {
            // Abaikan kegagalan cache agar halaman tetap tampil.
        }
    }

    public static function forget(): void
    {
        try {
            Cache::forget(self::KEY);
            Cache::forget(self::CHECKED_KEY);
        } catch (\Throwable $e) {
            // Abaikan.
        }
    }
}
