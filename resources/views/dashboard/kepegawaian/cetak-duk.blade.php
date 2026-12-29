<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Urut Kepangkatan (DUK)</title>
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

    <div class="page-container landscape">
        <div class="watermark">SAE RESMI</div>

        @include('partials.kop-surat')

        <div class="doc-title">
            <h3>DAFTAR URUT KEPANGKATAN (DUK)</h3>
            <p class="doc-num">
                Status: {{ $status === 'semua' ? 'Semua Status' : $status }} &middot;
                {{ $search !== '' ? 'Pencarian: ' . $search : 'Seluruh Data' }}
            </p>
        </div>

        <table class="table-laporan">
            <thead>
                <tr>
                    <th style="text-align: center; width: 40px;">No</th>
                    <th>Nama Pegawai</th>
                    <th>NIP</th>
                    <th>Pangkat / Golongan</th>
                    <th>TMT Pangkat</th>
                    <th>Masa Kerja</th>
                    <th>Jabatan</th>
                    <th>Pendidikan</th>
                    <th>Usia</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($rows as $idx => $row)
                    <tr>
                        <td style="text-align: center;">{{ $idx + 1 }}</td>
                        <td>{{ $row->nama }}</td>
                        <td>{{ $row->nip ?: '-' }}</td>
                        <td>{{ $row->pangkat }}</td>
                        <td>{{ $row->tmt_pangkat ? \Carbon\Carbon::parse($row->tmt_pangkat)->format('d/m/Y') : '-' }}</td>
                        <td>{{ $row->masa_kerja }}</td>
                        <td>{{ $row->jabatan }}</td>
                        <td>{{ $row->pendidikan }}</td>
                        <td>{{ $row->usia !== null ? $row->usia . ' th' : '-' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" style="text-align: center;">Belum ada data pegawai.</td>
                    </tr>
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
