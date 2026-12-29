{{--
    Stylesheet dashboard SAE (dipecah dari public/css/dashboard.css agar tiap
    berkas <= 1.000 baris, lihat .agents/AGENTS.md).

    PENTING: urutan daftar ini adalah urutan cascade asli dashboard.css —
    jangan diubah/diurutkan ulang tanpa memeriksa ulang tampilan.
    Saat menambah berkas baru, tambahkan juga ke PRECACHE_ASSETS di public/sw.js.
--}}
@foreach ([
        'dashboard-shell.css',
        'dashboard-header.css',
        'dashboard-mobile-nav.css',
        'dashboard-datatable.css',
        'dashboard-mobile-responsive.css',
        'dashboard-responsive-profile.css',
        'dashboard-forms.css',
        'dashboard-tabs-modals.css',
        'dashboard-cards-actions.css',
        'dashboard-mobile-tables.css',
        'dashboard-mobile-hardening.css',
        'dashboard-minimal.css',
        'dashboard-peserta-didik.css',
    ] as $dashCssFile)
    @php
        $dashCssPath = public_path('css/' . $dashCssFile);
    @endphp
    <link rel="stylesheet"
        href="{{ asset('css/' . $dashCssFile) }}?v={{ file_exists($dashCssPath) ? filemtime($dashCssPath) : time() }}">
@endforeach
