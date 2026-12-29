<?php

namespace Tests\Feature;

use App\Services\UpdateStatusCache;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/**
 * Regresi: setelah commit & push, halaman/badge Update Sistem di server
 * bisa tetap menampilkan "Versi Terkini" karena UpdateStatusCache (TTL 6 jam)
 * belum basi dan update-badge.js memanggil endpoint tanpa fresh=1.
 */
class UpdateFreshnessTest extends TestCase
{
    protected function tearDown(): void
    {
        Cache::forget(UpdateStatusCache::KEY);
        Cache::forget(UpdateStatusCache::CHECKED_KEY);
        parent::tearDown();
    }

    public function test_fresh_check_is_throttled_server_side(): void
    {
        Cache::forget(UpdateStatusCache::KEY);
        Cache::forget(UpdateStatusCache::CHECKED_KEY);

        $stub = [
            'updates_available' => true,
            'behind_count' => 2,
            'current_version' => '1.0.6',
            'pending_migrations' => [],
            'changes' => ['abc1234 commit baru'],
        ];

        Cache::put(UpdateStatusCache::KEY, $stub, now()->addHour());
        Cache::put(UpdateStatusCache::CHECKED_KEY, time(), now()->addHour());

        // Baru saja dicek: fresh=1 harus memakai cache, bukan memicu git fetch lagi.
        $this->assertSame($stub, UpdateStatusCache::get(true));
    }

    public function test_after_forget_fresh_check_runs_again(): void
    {
        Cache::forget(UpdateStatusCache::KEY);
        Cache::forget(UpdateStatusCache::CHECKED_KEY);

        $stub = ['updates_available' => true, 'pending_migrations' => [], 'changes' => []];
        Cache::put(UpdateStatusCache::KEY, $stub, now()->addHour());
        Cache::put(UpdateStatusCache::CHECKED_KEY, time() - 600, now()->addHour());

        // Penanda sudah lewat jeda 5 menit: tidak lagi memakai cache segar.
        $method = new \ReflectionMethod(UpdateStatusCache::class, 'recentlyChecked');
        $this->assertFalse($method->invoke(null));

        UpdateStatusCache::forget();
        $this->assertNull(UpdateStatusCache::peek());
    }

    public function test_badge_requests_fresh_and_update_page_autochecks(): void
    {
        $badge = file_get_contents(public_path('js/update-badge.js'));
        $this->assertStringContainsString("u.searchParams.set('fresh', '1')", $badge);
        $this->assertStringContainsString("url + (url.includes('?') ? '&' : '?') + 'fresh=1'", $badge);

        $update = file_get_contents(public_path('js/update.js'));
        $this->assertStringContainsString('runUpdateCheck(false)', $update);
        $this->assertStringContainsString('runUpdateCheck(true)', $update);
    }
}
