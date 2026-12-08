<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Perpustakaan TA {{ $ta }} — A3</title>
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/all.min.css') }}">
    <style>
        @page { size: A3 landscape; margin: 10mm; }
        * { box-sizing: border-box; }
        body {
            font-family: Arial, Helvetica, sans-serif;
            color: #000;
            margin: 0;
            background: #e5e7eb;
            font-size: 9pt;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .sheet {
            background: #fff;
            width: 400mm;
            max-width: 400mm;
            min-height: 277mm;
            margin: 0 auto 14px;
            padding: 8mm 10mm;
        }
        .no-print { position: sticky; top: 0; z-index: 10; background: #0f172a; color: #fff; padding: 10px 16px; display: flex; gap: 10px; justify-content: flex-end; }
        .no-print a, .no-print button { padding: 8px 16px; border-radius: 6px; border: none; font-weight: 700; cursor: pointer; text-decoration: none; font-size: 12px; }
        .btn-print { background: #3b82f6; color: #fff; }
        .btn-back { background: #334155; color: #fff; }

        .kop-container { width: 100%; text-align: center; border-bottom: 2px solid #000; padding-bottom: 10px; margin-bottom: 12px; }
        .kop-image, .kop-container img { width: 100%; max-width: 100%; height: auto; display: block; object-fit: contain; margin: 0 auto; }
        .kop-fallback { display: flex; align-items: center; gap: 14px; text-align: center; width: 100%; }
        .kop-logo { width: 64px; height: 64px; object-fit: contain; flex-shrink: 0; }
        .kop-text-wrap { flex: 1; text-align: center; }
        .kop-title { font-size: 13pt; font-weight: 800; text-transform: uppercase; letter-spacing: 0.4px; line-height: 1.25; margin: 0; }
        .kop-subtitle { font-size: 8.5pt; color: #374151; margin-top: 3px; line-height: 1.3; }

        table.data { width: 100%; border-collapse: collapse; table-layout: fixed; font-size: 8.5pt; }
        table.data th, table.data td { border: 1px solid #475569; padding: 3px 5px; vertical-align: middle; }
        table.data thead th { background: #e2e8f0; font-size: 8pt; }
        table.data tfoot td { background: #f1f5f9; font-weight: 800; }
        .title { text-align: center; margin: 6px 0 10px; }
        .title h2 { margin: 0; font-size: 14pt; text-transform: uppercase; letter-spacing: 0.3px; }
        .chart-wrap { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin: 8px 0 10px; }
        .chart-box { border: 1px solid #cbd5e1; border-radius: 6px; padding: 6px; height: 70mm; page-break-inside: avoid; }
        .chart-box canvas { width: 100% !important; height: 100% !important; }
        .ttd { display: flex; justify-content: space-between; margin-top: 14px; font-size: 9.5pt; text-align: center; }
        .ttd div { width: 32%; }
        @media print {
            body { background: #fff; }
            .no-print { display: none !important; }
            .sheet { width: auto; max-width: none; min-height: 0; margin: 0; padding: 0; }
            table.data tr { page-break-inside: avoid; }
        }
    </style>
</head>

<body>
    @php
        $metaGtk = app(\App\Services\GtkMetaService::class);
        $namaKepala = $metaGtk->namaLengkapPtk($kepalaSekolah->nama ?? null, $kepalaSekolah->ptk_id ?? null);
        $namaPustakawan = $metaGtk->namaLengkapPtk($pustakawan->nama ?? null, $pustakawan->ptk_id ?? null);
    @endphp

    <div class="no-print">
        <a href="{{ route('dashboard.perpustakaan.laporan.tahunan', ['ta' => $ta]) }}" class="btn-back"><i class="fas fa-arrow-left"></i> Kembali</a>
        <button class="btn-print" onclick="window.print()"><i class="fas fa-print"></i> Cetak A3 (Print / PDF)</button>
    </div>

    <div class="sheet">
        @include('partials.kop-surat')

        <div class="title">
            <h2>Laporan Tahunan Perpustakaan</h2>
            <div style="font-size:11pt;font-weight:700;">Tahun Ajaran {{ $ta }} &bull; {{ $periodeLabel }}</div>
        </div>

        <div class="chart-wrap">
            <div class="chart-box"><canvas id="c1"></canvas></div>
            <div class="chart-box"><canvas id="c2"></canvas></div>
        </div>

        <table class="data">
            <thead>
                <tr>
                    <th style="width:13%;">Bulan</th>
                    <th>Peminjaman</th>
                    <th>Dikembalikan</th>
                    <th>Kunjungan</th>
                    <th>Anggota Baru</th>
                    <th>Buku Baru</th>
                    <th>Denda (Rp)</th>
                    <th>Nilai Aset Buku Baru (Rp)</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($bulan as $b)
                    <tr>
                        <td style="font-weight:600;">{{ $b['label'] }}</td>
                        <td style="text-align:right;">{{ number_format($b['pinjam'], 0, ',', '.') }}</td>
                        <td style="text-align:right;">{{ number_format($b['kembali'], 0, ',', '.') }}</td>
                        <td style="text-align:right;">{{ number_format($b['kunjungan'], 0, ',', '.') }}</td>
                        <td style="text-align:right;">{{ number_format($b['anggota_baru'], 0, ',', '.') }}</td>
                        <td style="text-align:right;">{{ number_format($b['buku_baru'], 0, ',', '.') }}</td>
                        <td style="text-align:right;">{{ number_format($b['denda'], 0, ',', '.') }}</td>
                        <td style="text-align:right;">{{ number_format($b['biaya_aset'], 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr style="font-weight:800;background:#f8fafc;">
                    <td>TOTAL</td>
                    <td style="text-align:right;">{{ number_format($totals['pinjam'], 0, ',', '.') }}</td>
                    <td style="text-align:right;">{{ number_format($totals['kembali'], 0, ',', '.') }}</td>
                    <td style="text-align:right;">{{ number_format($totals['kunjungan'], 0, ',', '.') }}</td>
                    <td style="text-align:right;">{{ number_format($totals['anggota_baru'], 0, ',', '.') }}</td>
                    <td style="text-align:right;">{{ number_format($totals['buku_baru'], 0, ',', '.') }}</td>
                    <td style="text-align:right;">{{ number_format($totals['denda'], 0, ',', '.') }}</td>
                    <td style="text-align:right;">{{ number_format($totals['biaya_aset'], 0, ',', '.') }}</td>
                </tr>
            </tfoot>
        </table>

        <div class="ttd">
            <div>Mengetahui,<br><strong>Kepala Sekolah</strong><div style="height:42px;"></div>
                <strong><u>{{ $namaKepala ?: '( .............................................. )' }}</u></strong><br>
                NIP. {{ $kepalaSekolah->nip ?? '......................' }}</div>
            <div>&nbsp;</div>
            <div>{{ config('app.kota_sekolah', 'Sekolah') }}, {{ now()->translatedFormat('d F Y') }}<br>
                <strong>Pustakawan / Pengelola Perpustakaan</strong><div style="height:42px;"></div>
                <strong><u>{{ $namaPustakawan ?: '( .............................................. )' }}</u></strong><br>
                NIP. {{ $pustakawan->nip ?? '......................' }}</div>
        </div>
    </div>

    <script src="{{ asset('vendor/chartjs/chart.umd.js') }}"></script>
    <script>
        const data = @json($bulan);
        const labels = data.map(d => d.label);
        const baseOpts = { responsive: true, maintainAspectRatio: false, animation: false, plugins: { legend: { position: 'bottom' } }, scales: { y: { beginAtZero: true } } };

        if (typeof Chart !== 'undefined') {
            new Chart(document.getElementById('c1').getContext('2d'), {
                type: 'bar',
                data: { labels, datasets: [
                    { label: 'Peminjaman', data: data.map(d => d.pinjam), backgroundColor: '#3b82f6' },
                    { label: 'Kunjungan', data: data.map(d => d.kunjungan), backgroundColor: '#8b5cf6' },
                    { label: 'Dikembalikan', data: data.map(d => d.kembali), backgroundColor: '#10b981' }
                ] },
                options: baseOpts
            });
            new Chart(document.getElementById('c2').getContext('2d'), {
                type: 'line',
                data: { labels, datasets: [
                    { label: 'Anggota Baru', data: data.map(d => d.anggota_baru), borderColor: '#ec4899', backgroundColor: 'rgba(236,72,153,0.15)', fill: true, tension: 0.35 },
                    { label: 'Buku Baru', data: data.map(d => d.buku_baru), borderColor: '#f59e0b', backgroundColor: 'rgba(245,158,11,0.15)', fill: true, tension: 0.35 }
                ] },
                options: baseOpts
            });
        }

        // Render chart selesai sebelum print otomatis
        window.addEventListener('load', () => { setTimeout(() => { /* siap cetak */ }, 400); });
    </script>
</body>

</html>
