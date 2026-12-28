<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>404 &mdash; Halaman Tidak Ditemukan | SAE</title>
    <meta name="description" content="Halaman yang Anda cari tidak ditemukan atau sudah dipindahkan.">
    <script src="{{ asset('js/error-page.js') }}"></script>
    @php $dashLogoIconVer = @filemtime(public_path('img/logo-icon.png')) ?: '1'; @endphp
    <link rel="icon" type="image/png" href="{{ asset('img/logo-icon.png') }}?v={{ $dashLogoIconVer }}">
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/all.min.css') }}">
    <link rel="stylesheet"
        href="{{ asset('css/sae.css') }}?v={{ file_exists(public_path('css/sae.css')) ? filemtime(public_path('css/sae.css')) : time() }}">
    @include('partials.dashboard-css')
    <link rel="stylesheet"
        href="{{ asset('css/error-page.css') }}?v={{ file_exists(public_path('css/error-page.css')) ? filemtime(public_path('css/error-page.css')) : time() }}">
</head>

<body class="error-page error-page--notfound">
    @php
        $userSession = session('user');
        $isLoggedIn = !empty($userSession);
        $userRole = $isLoggedIn
            ? (is_array($userSession)
                ? $userSession['role'] ?? 'guest'
                : $userSession->role ?? 'guest')
            : 'guest';

        $homeUrl = url('/');
        if ($isLoggedIn) {
            $roleRoute = 'dashboard.' . str_replace('-', '_', $userRole);
            $roleRouteHyphen = 'dashboard.' . str_replace('_', '-', $userRole);
            if (\Illuminate\Support\Facades\Route::has($roleRoute)) {
                $homeUrl = route($roleRoute);
            } elseif (\Illuminate\Support\Facades\Route::has($roleRouteHyphen)) {
                $homeUrl = route($roleRouteHyphen);
            } else {
                $homeUrl = url('/dashboard');
            }
        }
    @endphp

    <div class="error-container">
        <div class="error-logo">
            <img src="{{ asset('img/logo-icon.png') }}" alt="SAE" onerror="this.style.display='none'">
            <span>Sistem Aplikasi Edukasi</span>
        </div>

        <div class="error-card">
            <div class="error-icon-wrap">
                <i class="fas fa-compass"></i>
            </div>
            <div class="error-code">404</div>
            <h1 class="error-title">Halaman Tidak Ditemukan</h1>

            <p class="error-desc">
                Alamat yang Anda buka tidak tersedia, mungkin sudah dipindahkan atau tautannya keliru.
            </p>

            <div class="error-hint">
                <i class="fas fa-circle-info"></i>
                Periksa kembali tautan yang Anda tuju, atau gunakan tombol di bawah untuk kembali ke halaman utama.
            </div>

            <div class="error-actions">
                <button type="button" class="btn-err btn-back" data-err-action="back"
                    data-fallback="{{ $homeUrl }}">
                    <i class="fas fa-arrow-left"></i>
                    Kembali ke Halaman Sebelumnya
                </button>

                @if ($isLoggedIn)
                    <a href="{{ $homeUrl }}" class="btn-err btn-primary">
                        <i class="fas fa-house"></i> Ke Dashboard Saya
                    </a>
                @else
                    <a href="{{ route('login') }}" class="btn-err btn-primary">
                        <i class="fas fa-right-to-bracket"></i> Login
                    </a>
                @endif
                <a href="{{ url('/') }}" class="btn-err btn-outline">
                    <i class="fas fa-house"></i> Ke Beranda
                </a>
            </div>
        </div>

        <div class="error-footer">
            Kode referensi: <code>SAE-404-{{ date('YmdHis') }}</code>
            &nbsp;|&nbsp;
            <a href="{{ url('/') }}">Beranda</a>
            &nbsp;|&nbsp;
            <a href="{{ route('login') }}">Login</a>
        </div>
    </div>
</body>

</html>
