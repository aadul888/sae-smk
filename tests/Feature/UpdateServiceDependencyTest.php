<?php

namespace Tests\Feature;

use App\Services\UpdateService;
use Tests\TestCase;

/**
 * Guard untuk proses update sistem lewat panel admin.
 *
 * Regresi yang dicegah: proses update sebelumnya hanya melakukan git pull lalu
 * langsung `migrate`. Ketika kode naik ke Laravel 13 tetapi folder vendor/
 * masih Laravel 12, migrasi gagal dengan:
 *
 *   Method Illuminate\Database\MySqlConnection::hasDirectConnection does not exist.
 */
class UpdateServiceDependencyTest extends TestCase
{
    private function service(): UpdateService
    {
        return app(UpdateService::class);
    }

    private function callSyncDeps(): array
    {
        $logs = [];
        $method = new \ReflectionMethod(UpdateService::class, 'syncComposerDependencies');
        $method->setAccessible(true);
        $ok = $method->invokeArgs($this->service(), [&$logs]);

        return ['ok' => $ok, 'logs' => $logs];
    }

    public function test_sync_dependencies_method_exists(): void
    {
        $this->assertTrue(
            method_exists(UpdateService::class, 'syncComposerDependencies'),
            'UpdateService harus punya syncComposerDependencies() agar vendor ikut diperbarui.'
        );
    }

    public function test_run_update_calls_composer_before_migrate(): void
    {
        $src = file_get_contents(app_path('Services/UpdateService.php'));

        $posDeps = strpos($src, 'syncComposerDependencies');
        $this->assertNotFalse($posDeps, 'Pemanggilan syncComposerDependencies tidak ditemukan.');

        // Posisi pemanggilan harus SEBELUM blok migrasi di dalam runUpdate.
        $posMigrate = strpos($src, "Artisan::call('migrate'");
        $this->assertNotFalse($posMigrate, 'Pemanggilan migrate tidak ditemukan.');

        $this->assertLessThan(
            $posMigrate,
            $posDeps,
            'Sinkronisasi dependensi harus dijalankan SEBELUM migrasi.'
        );
    }

    public function test_migrate_is_skipped_when_dependencies_fail(): void
    {
        $src = file_get_contents(app_path('Services/UpdateService.php'));

        $this->assertStringContainsString(
            '$codeSynced && $depsOk',
            $src,
            'Migrasi harus dijaga kondisi $depsOk agar tidak berjalan dengan vendor tidak sesuai.'
        );
    }

    public function test_dependency_check_reports_current_state(): void
    {
        $result = $this->callSyncDeps();

        $this->assertTrue($result['ok'], 'Dependensi lokal seharusnya sudah sesuai composer.lock.');
        $this->assertNotEmpty($result['logs'], 'Sinkronisasi dependensi harus mencatat log.');

        $joined = implode(' | ', $result['logs']);
        $this->assertStringContainsString(
            '[DEPS]',
            $joined,
            'Log harus memakai prefiks [DEPS] agar mudah ditelusuri di panel update.'
        );
    }

    public function test_framework_version_matches_lock(): void
    {
        $lock = json_decode(file_get_contents(base_path('composer.lock')), true);
        $installed = json_decode(file_get_contents(base_path('vendor/composer/installed.json')), true);

        $lockedFramework = null;
        foreach (($lock['packages'] ?? []) as $pkg) {
            if (($pkg['name'] ?? '') === 'laravel/framework') {
                $lockedFramework = $pkg['version'] ?? null;
                break;
            }
        }

        $installedFramework = null;
        foreach (($installed['packages'] ?? []) as $pkg) {
            if (($pkg['name'] ?? '') === 'laravel/framework') {
                $installedFramework = $pkg['version'] ?? null;
                break;
            }
        }

        $this->assertNotNull($lockedFramework, 'laravel/framework tidak ada di composer.lock.');
        $this->assertSame(
            $lockedFramework,
            $installedFramework,
            'Versi framework terpasang berbeda dengan composer.lock — jalankan composer install.'
        );
    }

    public function test_required_laravel_method_exists(): void
    {
        // Metode yang memicu error di server harus ada pada vendor saat ini.
        $this->assertTrue(
            method_exists(\Illuminate\Database\Connection::class, 'hasDirectConnection'),
            'Connection::hasDirectConnection() tidak ada — vendor Laravel terlalu lama untuk framework ini.'
        );
    }

    /**
     * Regresi: di PHP web server Windows (Laragon), output "git is not recognized"
     * dulu TIDAK dianggap kegagalan (karena tak memuat 'fatal:'), sehingga pull
     * diklaim sukses, ZIP fallback tak jalan, dan string error ditulis ke kolom
     * settings.last_commit_hash (memicu "Data too long").
     */
    public function test_git_command_error_is_detected(): void
    {
        $method = new \ReflectionMethod(UpdateService::class, 'isGitCommandError');
        $method->setAccessible(true);
        $svc = $this->service();

        $this->assertTrue($method->invoke($svc, "'git' is not recognized as an internal or external command"));
        $this->assertTrue($method->invoke($svc, 'sh: git: command not found'));
        $this->assertTrue($method->invoke($svc, 'fatal: not a git repository'));
        $this->assertFalse($method->invoke($svc, 'Already up to date.'));
        $this->assertFalse($method->invoke($svc, 'git version 2.55.0.windows.4'));
    }

    public function test_invalid_commit_is_rejected(): void
    {
        $method = new \ReflectionMethod(UpdateService::class, 'validatedCommit');
        $method->setAccessible(true);
        $svc = $this->service();

        $this->assertSame(
            '4b7e1416bd6fe7a3a4d40ff025c126b115391d39',
            $method->invoke($svc, '4b7e1416bd6fe7a3a4d40ff025c126b115391d39')
        );
        $this->assertNull($method->invoke($svc, "'git' is not recognized as an internal or external command"));
        $this->assertNull($method->invoke($svc, 'fatal: not a git repository'));
        $this->assertNull($method->invoke($svc, ''));
    }

    /**
     * Regresi: keluaran "'composer' is not recognized..." memuat kata "composer"
     * sehingga findComposer() dulu salah menganggap Composer tersedia.
     */
    public function test_shell_command_error_is_detected(): void
    {
        $method = new \ReflectionMethod(UpdateService::class, 'isShellCommandError');
        $method->setAccessible(true);
        $svc = $this->service();

        $this->assertTrue($method->invoke($svc, "'composer' is not recognized as an internal or external command"));
        $this->assertTrue($method->invoke($svc, 'sh: composer: command not found'));
        $this->assertTrue($method->invoke($svc, ''));
        $this->assertFalse($method->invoke($svc, 'Composer version 2.11-dev 2026-09-03'));
        $this->assertFalse($method->invoke($svc, 'git version 2.55.0.windows.4'));
    }

    /**
     * Regresi (server smkn1cgn): fetch gagal "Host key verification failed"
     * -> kode tetap di-reset ke origin/main LAMA dan dianggap sukses,
     * lalu composer men-downgrade vendor ke lock lama. Fetch gagal harus
     * melewati pull/reset dan langsung fallback ZIP.
     */
    public function test_failed_fetch_skips_pull_and_stale_hard_reset(): void
    {
        $src = file_get_contents(app_path('Services/UpdateService.php'));

        $posFetchFlag = strpos($src, '$fetchFailed =');
        $posGuard = strpos($src, 'if ($fetchFailed)');
        $posPull = strpos($src, "pull --no-rebase origin");
        $posReset = strpos($src, 'reset --hard origin/');

        $this->assertNotFalse($posFetchFlag, 'Deteksi fetch gagal tidak ditemukan.');
        $this->assertNotFalse($posGuard, 'Cabang if ($fetchFailed) tidak ditemukan.');
        $this->assertNotFalse($posPull);
        $this->assertNotFalse($posReset);

        $this->assertLessThan($posPull, $posGuard, 'Fetch gagal harus dicek SEBELUM pull.');
        $this->assertLessThan($posReset, $posGuard, 'Fetch gagal harus dicek SEBELUM reset --hard origin.');
        $this->assertStringContainsString('normalizeOriginToHttps', $src, 'Remote SSH harus dialihkan ke HTTPS.');
    }

    /**
     * Regresi (server smkn1cgn): composer --no-dev menghapus laravel/sail,
     * tetapi bootstrap/cache/services.php lama masih menyebut SailServiceProvider
     * sehingga artisan migrate gagal boot. Cache harus dibersihkan SEBELUM migrate.
     */
    public function test_bootstrap_cache_cleared_before_migrate(): void
    {
        $src = file_get_contents(app_path('Services/UpdateService.php'));

        $posClear = strpos($src, '$this->clearBootstrapCache($logs)');
        $posMigrate = strpos($src, "Artisan::call('migrate'");

        $this->assertNotFalse($posClear, 'Pemanggilan clearBootstrapCache() tidak ditemukan.');
        $this->assertNotFalse($posMigrate);
        $this->assertLessThan($posMigrate, $posClear, 'Cache bootstrap harus dibersihkan SEBELUM migrate.');
        $this->assertStringContainsString("'services.php'", $src);
    }
}
