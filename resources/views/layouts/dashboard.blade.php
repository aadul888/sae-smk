<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @php
        $authUser = session('user');
        $authUserId = is_array($authUser)
            ? $authUser['id'] ?? ($authUser['pengguna_id'] ?? '')
            : $authUser->id ?? ($authUser->pengguna_id ?? '');
        $authPdId = is_array($authUser) ? $authUser['peserta_didik_id'] ?? '' : $authUser->peserta_didik_id ?? '';
        $authPtkId = is_array($authUser) ? $authUser['ptk_id'] ?? '' : $authUser->ptk_id ?? '';
        $authRole = is_array($authUser) ? $authUser['role'] ?? '' : $authUser->role ?? '';
    @endphp
    <meta name="user-id" content="{{ $authUserId }}">
    <meta name="user-pd-id" content="{{ $authPdId }}">
    <meta name="user-ptk-id" content="{{ $authPtkId }}">
    <meta name="user-role" content="{{ $authRole }}">
    <title>@yield('title', 'Dashboard — SAE (Sistem Aplikasi Edukasi)')</title>

    <!-- Standard SEO & Description -->
    <meta name="description" content="@yield('meta_description', 'SAE (Sistem Aplikasi Edukasi) — Platform digital terpadu untuk absensi pintar, administrasi sekolah, validasi berkas peserta didik, dan layanan akademik modern realtime.')">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:site_name" content="SAE (Sistem Aplikasi Edukasi)">
    <meta property="og:title" content="@yield('title', 'Dashboard — SAE (Sistem Aplikasi Edukasi)')">
    <meta property="og:description" content="@yield('meta_description', 'SAE (Sistem Aplikasi Edukasi) — Platform digital terpadu untuk absensi pintar, administrasi sekolah, validasi berkas peserta didik, dan layanan akademik modern realtime.')">
    <meta property="og:image" content="{{ asset('img/logo-icon.png') }}">
    <meta property="og:image:secure_url" content="{{ asset('img/logo-icon.png') }}">
    <meta property="og:image:type" content="image/png">
    <meta property="og:image:width" content="881">
    <meta property="og:image:height" content="881">

    <!-- Prevent Theme Flicker (FOUC) -->
    <script src="{{ asset('js/theme-init.js') }}?v={{ @filemtime(public_path('js/theme-init.js')) ?: '1' }}"></script>

    @php
        $dashLogoIconVer = @filemtime(public_path('img/logo-icon.png')) ?: '1';
        $dashLogoJsVer = @filemtime(public_path('js/sae-logos.js')) ?: '1';
    @endphp
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="{{ asset('img/logo-icon.png') }}?v={{ $dashLogoIconVer }}">
    <link rel="shortcut icon" type="image/png" href="{{ asset('img/logo-icon.png') }}?v={{ $dashLogoIconVer }}">

    @include('partials.pwa-head')

    <!-- FontAwesome 6 Local -->
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/all.min.css') }}">
    <script src="{{ asset('js/sae-logos.js') }}?v={{ $dashLogoJsVer }}"></script>

    <!-- Global App & Dashboard Stylesheets with Cache Busting -->
    <link rel="stylesheet"
        href="{{ asset('css/tokens.css') }}?v={{ file_exists(public_path('css/tokens.css')) ? filemtime(public_path('css/tokens.css')) : time() }}">
    <link rel="stylesheet"
        href="{{ asset('css/components.css') }}?v={{ file_exists(public_path('css/components.css')) ? filemtime(public_path('css/components.css')) : time() }}">
    <link rel="stylesheet"
        href="{{ asset('css/sae.css') }}?v={{ file_exists(public_path('css/sae.css')) ? filemtime(public_path('css/sae.css')) : time() }}">
    @include('partials.dashboard-css')
    @include('partials.kartu-pelajar-css')
    @stack('styles')

    <!-- Local Chart.js -->
    <script src="{{ asset('vendor/chartjs/chart.umd.min.js') }}"></script>
</head>

<body>
    <a href="#main" class="sae-sr-only sae-skip-link"
        style="position:absolute; left:8px; top:8px; z-index:var(--z-toast,1100); background:var(--primary,#2563eb); color:#fff; padding:10px 16px; border-radius:var(--radius-md,8px); font-weight:600; text-decoration:none;"
        onfocus="this.style.position='fixed'; this.style.width='auto'; this.style.height='auto'; this.style.clip='auto';"
        onblur="this.style.position='absolute'; this.style.width='1px'; this.style.height='1px'; this.style.clip='rect(0,0,0,0)';">
        Lewati ke konten utama
    </a>
    <div class="dashboard-wrapper">
        <!-- Sidebar Khusus Dashboard -->
        @include('partials.dash-sidebar')

        <!-- Konten Utama Dashboard -->
        <div class="dash-main">
            @php
                $showDashBrand = request()->routeIs('dashboard.admin', 'dashboard.guru', 'dashboard.tendik', 'dashboard.peserta-didik', 'dashboard.orang-tua');
            @endphp
            <!-- Header Khusus Dashboard -->
            @include('partials.dash-header')

            @include('partials.donation-popup')

            @if (session()->has('impersonator'))
                <div class="dash-impersonate-banner"
                    style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin:12px 20px 0;padding:10px 16px;border-radius:var(--radius-lg,12px);background:rgba(245,158,11,0.12);border:1px solid rgba(245,158,11,0.4);color:var(--text-color);font-size:var(--text-sm,0.8125rem);">
                    <span style="display:flex;align-items:center;gap:8px;font-weight:600;">
                        <i class="fas fa-user-secret" style="color:var(--warning,#f59e0b);"></i>
                        Anda sedang masuk sebagai pengguna lain.
                    </span>
                    <form action="{{ route('dashboard.kembali-ke-admin') }}" method="POST" style="margin:0;">
                        @csrf
                        <button type="submit" class="btn btn-primary btn-sm"
                            style="display:inline-flex;align-items:center;gap:6px;padding:6px 14px;">
                            <i class="fas fa-arrow-left"></i> Kembali ke Admin
                        </button>
                    </form>
                </div>
            @endif

            <!-- Body View -->
            <main class="dash-body {{ $showDashBrand ? 'dash-body--brand' : '' }}" id="main" tabindex="-1">
                @include('partials.flash-messages')
                @include('partials.form-error-focus')

                @yield('content')
            </main>

            <!-- Footer Khusus Dashboard -->
            @include('partials.dash-footer')
        </div>

        <!-- Mobile Bottom Navigation (5 Menu Utama) -->
        @include('partials.mobile-bottom-nav')
    </div>

    <!-- SweetAlert2 Local -->
    <script src="{{ asset('vendor/sweetalert2/sweetalert2.all.min.js') }}"></script>

        <!-- Global & Dashboard JS Scripts with Cache Busting -->
        <script
            src="{{ asset('js/sae.js') }}?v={{ file_exists(public_path('js/sae.js')) ? filemtime(public_path('js/sae.js')) : time() }}">
        </script>
        <script
            src="{{ asset('js/people-autocomplete.js') }}?v={{ file_exists(public_path('js/people-autocomplete.js')) ? filemtime(public_path('js/people-autocomplete.js')) : time() }}">
        </script>
        <script
            src="{{ asset('js/dashboard.js') }}?v={{ file_exists(public_path('js/dashboard.js')) ? filemtime(public_path('js/dashboard.js')) : time() }}">
        </script>
        <script
            src="{{ asset('js/dashboard-live-search.js') }}?v={{ file_exists(public_path('js/dashboard-live-search.js')) ? filemtime(public_path('js/dashboard-live-search.js')) : time() }}">
        </script>
        <script
            src="{{ asset('js/datatable-sort-default.js') }}?v={{ file_exists(public_path('js/datatable-sort-default.js')) ? filemtime(public_path('js/datatable-sort-default.js')) : time() }}">
        </script>
        <script
            src="{{ asset('js/sae-realtime.js') }}?v={{ file_exists(public_path('js/sae-realtime.js')) ? filemtime(public_path('js/sae-realtime.js')) : time() }}">
        </script>
        <script>
            // URL sw.js diberi query ?v=<mtime> agar Cloudflare/CDN menganggapnya URL
            // baru tiap kali sw.js berubah → pembaruan service worker tidak tersangkut
            // cache tepi dan tak perlu purge manual.
            window.__SAE_PWA__ = { swUrl: '/sw.js?v={{ @filemtime(public_path('sw.js')) ?: '1' }}', scope: '/' };
        </script>
        <script
            src="{{ asset('js/pwa.js') }}?v={{ file_exists(public_path('js/pwa.js')) ? filemtime(public_path('js/pwa.js')) : time() }}">
        </script>
        <script
            src="{{ asset('js/modal-drag.js') }}?v={{ file_exists(public_path('js/modal-drag.js')) ? filemtime(public_path('js/modal-drag.js')) : time() }}">
        </script>

        <script
            src="{{ asset('js/header-actions.js') }}?v={{ file_exists(public_path('js/header-actions.js')) ? filemtime(public_path('js/header-actions.js')) : time() }}">
        </script>
        <script
            src="{{ asset('js/quick-menu.js') }}?v={{ file_exists(public_path('js/quick-menu.js')) ? filemtime(public_path('js/quick-menu.js')) : time() }}">
        </script>
        <script
            src="{{ asset('js/upload-dropzone.js') }}?v={{ file_exists(public_path('js/upload-dropzone.js')) ? filemtime(public_path('js/upload-dropzone.js')) : time() }}">
        </script>
        <script
            src="{{ asset('js/form-error-focus.js') }}?v={{ file_exists(public_path('js/form-error-focus.js')) ? filemtime(public_path('js/form-error-focus.js')) : time() }}">
        </script>
        <script
            src="{{ asset('js/field-mask.js') }}?v={{ file_exists(public_path('js/field-mask.js')) ? filemtime(public_path('js/field-mask.js')) : time() }}">
        </script>
        <script
            src="{{ asset('js/update-badge.js') }}?v={{ file_exists(public_path('js/update-badge.js')) ? filemtime(public_path('js/update-badge.js')) : time() }}">
        </script>
        <script
            src="{{ asset('js/table-scroll-hint.js') }}?v={{ file_exists(public_path('js/table-scroll-hint.js')) ? filemtime(public_path('js/table-scroll-hint.js')) : time() }}">
        </script>
        <script
            src="{{ asset('js/mobile-ui.js') }}?v={{ file_exists(public_path('js/mobile-ui.js')) ? filemtime(public_path('js/mobile-ui.js')) : time() }}">
        </script>
        @stack('scripts')
</body>

</html>
