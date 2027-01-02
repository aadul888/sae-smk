<?php

namespace Tests\Feature;

use Tests\TestCase;

class PwaComplianceTest extends TestCase
{
    /**
     * Test that manifest.webmanifest exists and is valid W3C JSON.
     */
    public function test_manifest_webmanifest_is_valid(): void
    {
        $manifestPath = public_path('manifest.webmanifest');
        $this->assertFileExists($manifestPath);

        $content = file_get_contents($manifestPath);
        $data = json_decode($content, true);

        $this->assertIsArray($data);
        $this->assertEquals('SAE - Sistem Aplikasi Edukasi', $data['name']);
        $this->assertEquals('SAE', $data['short_name']);
        $this->assertEquals('standalone', $data['display']);
        $this->assertContains($data['scope'], ['/', './']);
        $this->assertNotEmpty($data['icons']);

        // Test dynamic manifest route via HTTP
        $res = $this->get('/manifest.webmanifest');
        $res->assertStatus(200);
        $this->assertStringContainsString('application/manifest+json', $res->headers->get('Content-Type'));

        // Check required sizes for PWA compliance (192, 512, maskable)
        $sizes = array_column($data['icons'], 'sizes');
        $this->assertContains('192x192', $sizes);
        $this->assertContains('512x512', $sizes);

        $purposes = array_column($data['icons'], 'purpose');
        $this->assertContains('maskable', $purposes);
    }

    /**
     * Test that core PWA files and icon assets exist.
     */
    public function test_pwa_assets_and_service_worker_exist(): void
    {
        $this->assertFileExists(public_path('sw.js'));
        $this->assertFileExists(public_path('js/pwa.js'));
        $this->assertFileExists(public_path('img/icons/icon-192x192.png'));
        $this->assertFileExists(public_path('img/icons/icon-512x512.png'));
        $this->assertFileExists(public_path('img/icons/icon-maskable-512x512.png'));
        $this->assertFileExists(public_path('img/icons/apple-touch-icon.png'));

        $swContent = file_get_contents(public_path('sw.js'));
        $this->assertStringContainsString('/offline', $swContent);
        $this->assertStringContainsString('sae-pwa-', $swContent);
        $this->assertStringContainsString('\/api\/', $swContent);

        // Webfont FontAwesome wajib ada & ter-precache; bila hilang, ikon tampil
        // sebagai kotak (tofu) — persis gejala yang pernah terjadi di produksi.
        foreach (['fa-solid-900.woff2', 'fa-regular-400.woff2', 'fa-brands-400.woff2'] as $font) {
            $this->assertFileExists(public_path("vendor/fontawesome/webfonts/{$font}"));
            $this->assertStringContainsString("vendor/fontawesome/webfonts/{$font}", $swContent);
        }
    }

    /**
     * Test that the offline route returns 200 and proper content.
     */
    public function test_offline_page_renders(): void
    {
        $response = $this->get('/offline');
        $response->assertStatus(200);
        $response->assertSee('Koneksi Terputus');
        $response->assertSee('Coba Muat Ulang');
    }

    /**
     * Tombol sidebar header wajib tersedia agar mode tablet/PWA (769–1024px)
     * tidak terjebak tanpa cara membuka sidebar.
     */
    public function test_dashboard_header_has_sidebar_toggle_for_tablet_and_pwa(): void
    {
        $header = file_get_contents(resource_path('views/partials/dash-header.blade.php'));
        $this->assertStringContainsString('id="dashToggleBtn"', $header);
        $this->assertStringContainsString('dash-toggle-btn', $header);

        // Rentang tablet (769–1024) memakai sidebar off-canvas: margin konten
        // 248px hanya boleh berlaku di desktop (>=1025px).
        $minimalCss = file_get_contents(public_path('css/dashboard-minimal.css'));
        $this->assertMatchesRegularExpression(
            '/@media\s*\(min-width:\s*1025px\)\s*\{[^}]*\.dash-main\s*\{[^}]*margin-left:\s*248px/s',
            $minimalCss
        );
        $this->assertDoesNotMatchRegularExpression(
            '/@media\s*\(min-width:\s*769px\)\s*\{(?:(?!@media).)*\.dash-main\s*\{[^}]*margin-left/s',
            $minimalCss
        );

        // Tombol drawer tablet tampil, tetapi disembunyikan di ponsel karena
        // pill nav bawah sudah memiliki tombol Menu.
        $mobileNavCss = file_get_contents(public_path('css/dashboard-mobile-nav.css'));
        $this->assertStringContainsString('.dash-toggle-btn', $mobileNavCss);
        $this->assertStringContainsString('display: none !important;', $mobileNavCss);
    }

    /**
     * Test that layouts contain the PWA manifest link.
     */
    public function test_home_page_contains_manifest_link(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);
        $response->assertSee('manifest.webmanifest');
        $response->assertSee('apple-touch-icon');
        $response->assertSee('pwa.js');
    }
}
