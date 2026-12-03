<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Rekapitulasi Prestasi Siswa - {{ $sekolah->nama ?? 'Sekolah' }}</title>
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/all.min.css') }}">
    <link rel="stylesheet"
        href="{{ asset('css/cetak.css') }}?v={{ file_exists(public_path('css/cetak.css')) ? filemtime(public_path('css/cetak.css')) : time() }}">
</head>

<body>
    <div class="no-print-bar">
        <button type="button" class="btn-action btn-back"
            onclick="if(window.history.length>1){window.history.back();}else{window.close();}">
            <i class="fas fa-arrow-left"></i> Kembali
        </button>
        <button type="button" class="btn-action btn-print"
            onclick="window.SAE_Print ? window.SAE_Print() : window.print()">
            <i class="fas fa-print"></i> Cetak Laporan (Print / PDF)
        </button>
    </div>

    <div class="cetak-page">
        <!-- KOP SURAT RESMI SEKOLAH -->
        @include('partials.kop-surat')

    <!-- JUDUL LAPORAN -->
    <div class="judul-laporan">
        <h4>REKAPITULASI PRESTASI PESERTA DIDIK</h4>
        <p>
            Tahun: {{ $tahun ?: 'Semua' }} |
            Kategori: {{ $kategori ? ucfirst($kategori) : 'Semua Kategori' }} |
            Tingkat: {{ $tingkat ? ucwords(str_replace('_', ' ', $tingkat)) : 'Semua Tingkat' }}
        </p>
    </div>

    <!-- TABEL DATA PRESTASI -->
    <table class="tabel-data">
        <thead>
            <tr>
                <th style="width: 30px;">No</th>
                <th>Nama Peserta Didik</th>
                <th>NISN</th>
                <th>Kategori</th>
                <th>Bidang Lomba / Event</th>
                <th>Peringkat</th>
                <th>Tingkat</th>
                <th>Tanggal</th>
                <th>Guru Pembimbing</th>
                <th>Nomor Piagam</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($list as $idx => $item)
                <tr>
                    <td style="text-align: center;">{{ $idx + 1 }}</td>
                    <td><strong>{{ $item->siswa?->nama ?: '-' }}</strong></td>
                    <td style="text-align: center;">{{ $item->siswa?->nisn ?: '-' }}</td>
                    <td style="text-align: center;">{{ ucfirst($item->kategori) }}</td>
                    <td>
                        <strong>{{ $item->bidang_lomba }}</strong>
                        <div style="font-size: 8pt; color: #444;">{{ $item->nama_event }}</div>
                    </td>
                    <td style="text-align: center; font-weight: bold;">
                        {{ strtoupper(str_replace('_', ' ', $item->peringkat)) }}
                    </td>
                    <td style="text-align: center;">
                        {{ ucwords(str_replace('_', ' ', $item->tingkat)) }}
                    </td>
                    <td style="text-align: center;">
                        {{ date('d/m/Y', strtotime($item->tanggal_prestasi)) }}
                    </td>
                    <td>
                        {{ $item->pembimbing?->nama ?: ($item->pembimbing_nama ?: '-') }}
                    </td>
                    <td style="text-align: center; font-size: 8.5pt;">
                        {{ $item->nomor_piagam ?: '-' }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="10" style="text-align: center; padding: 20px; font-style: italic;">
                        Tidak ada data prestasi peserta didik yang sesuai dengan kriteria filter.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <!-- TANDA TANGAN -->
    <div class="ttd-box">
        <div class="ttd-kolom">
            <p>Mengetahui,<br>Wakasek Bidang Kesiswaan</p>
            <div style="height: 60px;"></div>
            <p><strong>(......................................................)</strong><br>NIP. -</p>
        </div>
        <div class="ttd-kolom" style="text-align: right;">
            <p>
                {{ $sekolah->kabupaten_kota ?? 'Kota' }}, {{ \Carbon\Carbon::now()->translatedFormat('d F Y') }}<br>
                Kepala Sekolah,
            </p>
            <div style="height: 60px;"></div>
            <p>
                <strong><u>{{ $kepsek->nama ?? 'Nama Kepala Sekolah' }}</u></strong><br>
                NIP. {{ $kepsek->nip ?? '-' }}
            </p>
        </div>
        </div>
    </div>
    <script
        src="{{ asset('js/cetak.js') }}?v={{ file_exists(public_path('js/cetak.js')) ? filemtime(public_path('js/cetak.js')) : time() }}">
    </script>
</body>

</html>
