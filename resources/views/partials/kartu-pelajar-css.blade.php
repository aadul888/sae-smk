{{--
    Stylesheet kartu pelajar SAE (dipecah dari public/css/kartu-pelajar.css
    agar tiap berkas <= 1.000 baris, lihat .agents/AGENTS.md).

    PENTING: urutan daftar ini adalah urutan cascade asli kartu-pelajar.css —
    jangan diubah/diurutkan ulang tanpa memeriksa ulang tampilan.
    Saat menambah berkas baru, tambahkan juga ke PRECACHE_ASSETS di public/sw.js.
--}}
@foreach ([
        'kartu-pelajar-card.css',
        'kartu-pelajar-viewer.css',
        'kartu-pelajar-verifikasi.css',
        'kartu-pelajar-dashboard.css',
    ] as $kpCssFile)
    @php
        $kpCssPath = public_path('css/' . $kpCssFile);
    @endphp
    <link rel="stylesheet"
        href="{{ asset('css/' . $kpCssFile) }}?v={{ file_exists($kpCssPath) ? filemtime($kpCssPath) : time() }}">
@endforeach
