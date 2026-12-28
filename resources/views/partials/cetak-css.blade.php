{{--
    Stylesheet cetak SAE (dipecah dari public/css/cetak.css agar tiap berkas
    <= 1.000 baris, lihat .agents/AGENTS.md).

    PENTING: urutan daftar ini adalah urutan cascade asli cetak.css —
    jangan diubah/diurutkan ulang tanpa memeriksa ulang tampilan.
--}}
@foreach ([
        'cetak-base.css',
        'cetak-jadwal.css',
        'cetak-kepegawaian-kesiswaan.css',
        'cetak-persuratan.css',
        'cetak-peserta-didik.css',
        'cetak-presensi-laporan.css',
        'cetak-rekap-universal.css',
    ] as $cetakCssFile)
    @php
        $cetakCssPath = public_path('css/' . $cetakCssFile);
    @endphp
    <link rel="stylesheet"
        href="{{ asset('css/' . $cetakCssFile) }}?v={{ file_exists($cetakCssPath) ? filemtime($cetakCssPath) : time() }}">
@endforeach
