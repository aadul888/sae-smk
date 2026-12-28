<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Peserta Didik Kelas {{ $rombel->nama }} — {{ $sekolah->nama ?? 'Sekolah' }}</title>
    <link rel="icon" type="image/png"
        href="{{ asset('img/logo-icon.png') }}?v={{ @filemtime(public_path('img/logo-icon.png')) ?: '1' }}">
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/all.min.css') }}">
    @include('partials.cetak-css')
</head>

<body>

    {{-- Floating Action Bar --}}
    <div class="no-print-bar">
        <a href="javascript:window.close()" class="btn-back">
            <i class="fas fa-arrow-left"></i> Tutup
        </a>

        @include('dashboard.laboran.partials.pilih-orientasi')

        <button onclick="window.SAE_Print ? window.SAE_Print() : window.print()" class="btn-action btn-print">
            <i class="fas fa-print"></i> Cetak / Simpan PDF
        </button>
    </div>

    {{-- Lembar Cetak Dokumen Resmi --}}
    <div class="cetak-page">
        <!-- Watermark Logo SAE -->
        <div class="watermark-sae">
            <img src="{{ asset('img/logo-icon.png') }}" alt="Watermark SAE">
        </div>

        <!-- 1. KOP SURAT RESMI SEKOLAH -->
        @include('partials.kop-surat')

        <!-- 2. JUDUL DOKUMEN -->
        <div class="doc-title-block">
            <h2 class="doc-title">DAFTAR DATA PESERTA DIDIK</h2>
            <div class="doc-subtitle">KELAS {{ strtoupper($rombel->nama) }} &bull; TAHUN PELAJARAN
                {{ strtoupper($semesterLabel) }}</div>
        </div>

        <!-- 3. INFO GRID KELAS -->
        <div class="info-grid">
            <div class="info-row">
                <span class="info-lbl">Kelas / Rombel:</span>
                <span class="info-val">{{ $rombel->nama }}</span>
            </div>
            <div class="info-row">
                <span class="info-lbl">Program Keahlian:</span>
                <span class="info-val">{{ $jurusanNama }}</span>
            </div>
            <div class="info-row">
                <span class="info-lbl">Wali Kelas:</span>
                <span class="info-val">{{ $waliNama }}</span>
            </div>
            <div class="info-row">
                <span class="info-lbl">Total Siswa:</span>
                <span class="info-val">{{ $totalSiswa }} Orang (L: {{ $totalL }}, P:
                    {{ $totalP }})</span>
            </div>
        </div>

        <!-- 4. TABEL DATA PESERTA DIDIK -->
        <table class="table-data">
            <thead>
                <tr>
                    <th style="width: 32px;">No</th>
                    <th style="width: 85px;">NISN</th>
                    <th style="width: 85px;">NIPD / NIS</th>
                    <th>Nama Lengkap Peserta Didik</th>
                    <th style="width: 36px;">L/P</th>
                    <th style="width: 145px;">Tempat, Tgl Lahir</th>
                    <th style="width: 70px;">Agama</th>
                    <th style="width: 140px;">Nama Orang Tua / Wali</th>
                    <th>Alamat Tinggal</th>
                    <th style="width: 95px;">No. HP</th>
                    <th style="width: 50px;">Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($students as $idx => $s)
                    @php
                        $tglLahir = !empty($s->tanggal_lahir)
                            ? \Carbon\Carbon::parse($s->tanggal_lahir)->translatedFormat('d/m/Y')
                            : '';
                        $ttl = trim(($s->tempat_lahir ? $s->tempat_lahir . ($tglLahir ? ', ' : '') : '') . $tglLahir);
                        $ortu = $s->nama_ayah ?: ($s->nama_ibu ?: ($s->nama_wali ?: '—'));
                    @endphp
                    <tr>
                        <td class="col-center">{{ $idx + 1 }}</td>
                        <td class="col-center col-mono">{{ $s->nisn ?: '—' }}</td>
                        <td class="col-center col-mono">{{ $s->nipd ?: '—' }}</td>
                        <td style="font-weight: 600;">{{ $s->nama }}</td>
                        <td class="col-center"
                            style="font-weight: 700; color: {{ $s->jenis_kelamin === 'L' ? 'var(--accent, #0284c7)' : '#db2777' }};">
                            {{ $s->jenis_kelamin ?: '—' }}
                        </td>
                        <td>{{ $ttl ?: '—' }}</td>
                        <td class="col-center">{{ $s->agama ?: '—' }}</td>
                        <td>{{ $ortu }}</td>
                        <td style="font-size: var(--text-xs, 0.75rem);">{{ $s->alamat_jalan ?: '—' }}</td>
                        <td class="col-center col-mono">{{ $s->no_hp ?: '—' }}</td>
                        <td class="col-center" style="color: var(--success, #059669); font-weight: 700;">Aktif</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="11" class="col-center" style="padding: 24px; color: var(--text-muted, #64748b);">
                            Tidak ada data peserta didik di rombongan belajar ini.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <!-- 5. TANDA TANGAN / PENGESAHAN DOKUMEN RESMI -->
        <div class="ttd-container">
            <div class="ttd-box">
                <div>Mengetahui,</div>
                <div>Kepala Sekolah</div>
                <div class="ttd-space"></div>
                <div style="font-weight: 700; text-decoration: underline;">
                    {{ $kepalaSekolah?->nama ?: $sekolah?->nama_kepala_sekolah ?? 'Kepala Sekolah' }}
                </div>
                <div style="font-size: var(--text-sm, 0.8125rem); color: #4b5563;">
                    NIP. {{ $kepalaSekolah?->nip ?: $sekolah?->nip_kepala_sekolah ?? '—' }}
                </div>
            </div>

            <div class="ttd-box">
                <div>{{ $titimangsa }}</div>
                <div>Wali Kelas {{ $rombel->nama }}</div>
                <div class="ttd-space"></div>
                <div style="font-weight: 700; text-decoration: underline;">
                    {{ $waliNama }}
                </div>
                <div style="font-size: var(--text-sm, 0.8125rem); color: #4b5563;">
                    NIP. {{ $waliNip ?: '—' }}
                </div>
            </div>
        </div>
    </div>

    <script
        src="{{ asset('js/cetak.js') }}?v={{ file_exists(public_path('js/cetak.js')) ? filemtime(public_path('js/cetak.js')) : time() }}">
    </script>
</body>

</html>
