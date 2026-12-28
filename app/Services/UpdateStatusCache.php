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
    /** Cache 6 jam; tombol "Cek Update" memaksa pengecekan baru (fresh=1). */
    public const TTL_MINUTES = 360;

    /**
     * Ambil status update dari cache; bila kosong/kedaluwarsa atau $fresh,
     * jalankan pengecekan penuh lalu simpan hasilnya.
     */
    public static function get(bool $fresh = false): array
    {
        if (!$fresh) {
            $cached = self::peek();
            if ($cached !== null) {
                return $cached;
            }
        }

        try {
            $status = (new UpdateService())->checkUpdate();
        } catch (\Throwable $e) {
            $status = [
                'updates_available' => false,
                'behind_count' => 0,
                'current_version' => UpdateService::CURRENT_VERSION,
                'changes' => [],
            ];
        }
        self::put($status);

        return $status;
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
        } catch (\Throwable $e) {
            // Abaikan kegagalan cache agar halaman tetap tampil.
        }
    }

    public static function forget(): void
    {
        try {
            Cache::forget(self::KEY);
        } catch (\Throwable $e) {
            // Abaikan.
        }
    }
}
