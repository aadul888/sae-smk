<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Statistik Organisasi (DSO)</title>
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/all.min.css') }}">
    @include('partials.cetak-css')
</head>

<body>
    <div class="no-print-bar">
        <button type="button" class="btn-action btn-back"
            onclick="if(window.history.length>1){window.history.back();}else{window.close();}">
            <i class="fas fa-arrow-left"></i> Kembali
        </button>
        <button type="button" class="btn-action btn-print"
            onclick="window.SAE_Print ? window.SAE_Print() : window.print()">
            <i class="fas fa-print"></i> Cetak Dokumen
        </button>
    </div>

    <div class="page-container">
        <div class="watermark">SAE RESMI</div>

        @include('partials.kop-surat')

        <div class="doc-title">
            <h3>DAFTAR STATISTIK ORGANISASI (DSO)</h3>
            <p class="doc-num">Data Kepegawaian GTK &middot; {{ now()->translatedFormat('d F Y') }}</p>
        </div>

        <table class="table-laporan" style="margin-bottom: 6px;">
            <tbody>
                <tr>
                    <th style="width: 33%;">Total GTK</th>
                    <td style="text-align: center; font-weight: 700;">{{ number_format($dsoData['total'] ?? 0) }}</td>
                    <th style="width: 20%;">ASN (PNS / PPPK)</th>
                    <td style="text-align: center; font-weight: 700;">{{ number_format($dsoData['asn'] ?? 0) }}</td>
                </tr>
                <tr>
                    <th>Non-ASN</th>
                    <td style="text-align: center; font-weight: 700;">{{ number_format($dsoData['non_asn'] ?? 0) }}</td>
                    <th>Laki-laki / Perempuan</th>
                    <td style="text-align: center; font-weight: 700;">
                        {{ number_format($dsoData['laki'] ?? 0) }} / {{ number_format($dsoData['perempuan'] ?? 0) }}
                    </td>
                </tr>
            </tbody>
        </table>

        @foreach (($dsoData['tables'] ?? []) as $table)
            <div class="section-title">{{ $table['title'] }}</div>
            <table class="table-laporan">
                <thead>
                    <tr>
                        @foreach ($table['headers'] as $header)
                            <th style="text-align: {{ $loop->first ? 'left' : 'right' }};">{{ $header }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse ($table['rows'] as $row)
                        <tr>
                            <td>{{ $row['label'] }}</td>
                            @if (!empty($table['gender']))
                                <td style="text-align: right;">{{ number_format($row['l'] ?? 0) }}</td>
                                <td style="text-align: right;">{{ number_format($row['p'] ?? 0) }}</td>
                            @endif
                            <td style="text-align: right; font-weight: 700;">{{ number_format($row['jumlah'] ?? 0) }}</td>
                            <td style="text-align: right;">{{ number_format($row['persen'] ?? 0, 1) }}%</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ count($table['headers']) }}" style="text-align: center;">Belum ada data.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        @endforeach

        @php
            $analysis = $dsoData['analysis'] ?? [];
            $labelStatus = fn ($s) => $s === 'kurang' ? 'Kekurangan' : ($s === 'lebih' ? 'Kelebihan' : 'Cukup');
        @endphp

        <div class="section-title">Analisis Kekurangan &amp; Kelebihan Guru per Mata Pelajaran</div>
        <p style="margin: 0 0 8px 0;">Dasar: UU No. 14 Tahun 2005 Pasal 35 jo. Permendikbud No. 15 Tahun 2018
            (beban kerja guru 24&ndash;40 JP/minggu; kebutuhan guru = total JP mapel &divide; 24).
            Sumber data: jadwal KBM yang diberlakukan saat ini ({{ $analysis['mode_label'] ?? '-' }}).</p>
        <table class="table-laporan">
            <thead>
                <tr>
                    <th>Mata Pelajaran</th>
                    <th style="text-align: right;">Total JP</th>
                    <th style="text-align: right;">Kebutuhan Guru</th>
                    <th style="text-align: right;">Guru Tersedia</th>
                    <th style="text-align: right;">Selisih</th>
                    <th style="text-align: right;">Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse (($analysis['mapel'] ?? []) as $row)
                    <tr>
                        <td>{{ $row['mapel'] }}</td>
                        <td style="text-align: right;">{{ number_format($row['total_jp']) }}</td>
                        <td style="text-align: right;">{{ number_format($row['kebutuhan']) }}</td>
                        <td style="text-align: right;">{{ number_format($row['tersedia']) }}</td>
                        <td style="text-align: right;">{{ $row['selisih'] > 0 ? '+' : '' }}{{ number_format($row['selisih']) }}</td>
                        <td style="text-align: right;">{{ $labelStatus($row['status']) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" style="text-align: center;">Belum ada jadwal mengajar aktif.</td></tr>
                @endforelse
            </tbody>
        </table>

        <div class="section-title">Analisis Beban Kerja Guru (24&ndash;40 JP/Minggu)</div>
        <table class="table-laporan">
            <thead>
                <tr>
                    <th>Nama Guru</th>
                    <th>NIP</th>
                    <th style="text-align: right;">Total JP/Minggu</th>
                    <th style="text-align: right;">Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse (($analysis['beban_guru'] ?? []) as $guru)
                    <tr>
                        <td>{{ $guru['nama'] }}</td>
                        <td>{{ $guru['nip'] ?: '-' }}</td>
                        <td style="text-align: right;">{{ number_format($guru['jp']) }}</td>
                        <td style="text-align: right;">{{ $labelStatus($guru['status']) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" style="text-align: center;">Belum ada data guru.</td></tr>
                @endforelse
            </tbody>
        </table>

        <div class="section-title">Kebutuhan Tenaga Kependidikan &amp; Tenaga Khusus Lainnya</div>
        <table class="table-laporan">
            <thead>
                <tr>
                    <th>Kategori</th>
                    <th>Dasar Aturan / Perhitungan</th>
                    <th style="text-align: right;">Kebutuhan</th>
                    <th style="text-align: right;">Tersedia</th>
                    <th style="text-align: right;">Selisih</th>
                    <th style="text-align: right;">Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse (($analysis['lainnya'] ?? []) as $row)
                    <tr>
                        <td>{{ $row['kategori'] }}</td>
                        <td>{{ $row['dasar'] }}</td>
                        <td style="text-align: right;">{{ number_format($row['kebutuhan']) }}</td>
                        <td style="text-align: right;">{{ number_format($row['tersedia']) }}</td>
                        <td style="text-align: right;">{{ $row['selisih'] > 0 ? '+' : '' }}{{ number_format($row['selisih']) }}</td>
                        <td style="text-align: right;">{{ $labelStatus($row['status']) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" style="text-align: center;">Belum ada data.</td></tr>
                @endforelse
            </tbody>
        </table>

        <div class="signature-grid">
            <div class="sig-block">
                <p style="margin: 0;">Mengetahui,</p>
                <p style="margin: 4px 0 0 0; font-weight: 600;">Kepala Sekolah</p>
                <div class="sig-space"></div>
                <p style="margin: 0; font-weight: 700; text-decoration: underline;">
                    {{ $kepsek ? $kepsek->nama : 'Kepala Sekolah' }}</p>
                <p style="margin: 2px 0 0 0;">NIP. {{ $kepsek ? ($kepsek->nip ?: '-') : '-' }}</p>
            </div>
            <div class="sig-block">
                <p style="margin: 0;">{{ $sekolah ? $sekolah->kabupaten_kota : 'Ditetapkan' }},
                    {{ now()->translatedFormat('d F Y') }}</p>
                <p style="margin: 4px 0 0 0; font-weight: 600;">Pengelola Kepegawaian</p>
                <div class="sig-space"></div>
                <p style="margin: 0; font-weight: 700;">&nbsp;</p>
                <p style="margin: 2px 0 0 0;">NIP. ..................................</p>
            </div>
        </div>
    </div>

    <script
        src="{{ asset('js/cetak.js') }}?v={{ file_exists(public_path('js/cetak.js')) ? filemtime(public_path('js/cetak.js')) : time() }}">
    </script>
</body>

</html>
