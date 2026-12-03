<?php

namespace App\Providers;

use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        \Carbon\Carbon::setLocale('id');
        \Illuminate\Support\Carbon::setLocale('id');
        setlocale(LC_TIME, 'id_ID.utf8', 'id_ID', 'id', 'Indonesian');

        // Paksa HTTPS hanya bila permintaan/proxy BENAR-BENAR https, atau bila
        // diaktifkan eksplisit lewat FORCE_HTTPS=true. Sebelumnya
        // `app()->environment('production')` ikut memaksa HTTPS sehingga aset
        // gagal dimuat saat aplikasi production dijalankan lewat HTTP
        // (mis. Laragon/Herd lokal atau reverse proxy yang tidak mengirim
        // X-Forwarded-Proto). Penyebab nyata: forceScheme('https') menulis ulang
        // URL aset menjadi https:// padahal server hanya melayani http://.
        // Catatan: APP_URL tidak lagi dipakai sebagai penentu scheme, karena
        // instalasi lokal ber-APP_URL https (mis. https://sae.test) tetap
        // diakses lewat http:// — aset jadi lintas-origin dan font (Font
        // Awesome / Plus Jakarta Sans) diblokir CORS sehingga ikon tampil
        // kotak-kotak. Setel FORCE_HTTPS=true bila proxy memang perlu dipaksa.
        $forceHttps = filter_var(env('FORCE_HTTPS', false), FILTER_VALIDATE_BOOLEAN);

        $isHttps = $forceHttps || (
            (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ||
            (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') ||
            (isset($_SERVER['HTTP_X_FORWARDED_SSL']) && $_SERVER['HTTP_X_FORWARDED_SSL'] === 'on') ||
            request()->isSecure() ||
            request()->header('x-forwarded-proto') === 'https'
        );

        if ($isHttps) {
            URL::forceScheme('https');
            try {
                request()->server->set('HTTPS', 'on');
                request()->server->set('SERVER_PORT', 443);
            } catch (\Throwable $e) {
                // Ignore if request immutable
            }
            \Illuminate\Pagination\Paginator::currentPathResolver(function () {
                $url = request()->url();
                if (str_starts_with($url, 'http://')) {
                    $url = 'https://' . substr($url, 7);
                }
                return $url;
            });
        }

        if (!class_exists(\App\Support\SystemSignature::class) || !\App\Support\SystemSignature::verify()) {
            throw new \RuntimeException('System integrity verification failed.');
        }

        // Catat setiap transaksi CRUD basis data ke Monitoring secara otomatis.
        \App\Support\DatabaseActivityLogger::register();

        View::composer('*', function ($view) {
            static $appVersion = null;
            if ($appVersion === null) {
                // Versi = konstanta kode (sumber kebenaran). Nilai settings.app_version
                // bisa tertinggal saat deploy via git pull manual tanpa updater.
                $appVersion = \App\Services\UpdateService::CURRENT_VERSION;
            }
            $view->with('appVersion', $appVersion);
            $view->with('sysSign', \App\Support\SystemSignature::badge());
        });
    }
}
