@extends('layouts.cetak')

@section('title', 'BAST - ' . $row->nomor_bast)

@section('content')
    @php
        $tanggalBast = $row->tanggal_bast ? \Carbon\Carbon::parse($row->tanggal_bast)->translatedFormat('d F Y') : '-';
        $jumlah = rtrim(rtrim(number_format((float) $row->jumlah, 2, ',', '.'), '0'), ',');
    @endphp
    <div class="sheet a4" style="padding: 18mm 16mm; font-family: Arial, sans-serif; color: #000;">
        @include('partials.kop-surat')

        <div style="text-align: center; margin: 18px 0 16px 0;">
            <h2 style="margin: 0; font-size: 13pt; font-weight: 800; text-decoration: underline; text-transform: uppercase;">
                Berita Acara Serah Terima Barang (BAST)
            </h2>
            <div style="font-size: 10pt; margin-top: 4px;">Nomor: {{ $row->nomor_bast }}</div>
        </div>

        <p style="font-size: 10.5pt; line-height: 1.6; margin: 0 0 10px 0; text-align: justify;">
            Pada hari ini, tanggal <strong>{{ $tanggalBast }}</strong>, kami yang bertanda tangan di bawah ini:
        </p>

        <table style="width: 100%; border-collapse: collapse; font-size: 10pt; margin-bottom: 10px;">
            <tr>
                <td style="width: 220px; padding: 2px 0; vertical-align: top;">Nama</td>
                <td style="width: 10px; padding: 2px 0;">:</td>
                <td style="padding: 2px 0; font-weight: 700;">{{ $row->pejabat_penyerah_nama ?: '-' }}</td>
            </tr>
            <tr>
                <td style="padding: 2px 0; vertical-align: top;">NIP</td>
                <td style="padding: 2px 0;">:</td>
                <td style="padding: 2px 0;">{{ $row->pejabat_penyerah_nip ?: '-' }}</td>
            </tr>
            <tr>
                <td style="padding: 2px 0; vertical-align: top;">Jabatan</td>
                <td style="padding: 2px 0;">:</td>
                <td style="padding: 2px 0;">Petugas Sarana &amp; Prasarana (Pihak Pertama / Penyerah)</td>
            </tr>
        </table>

        <table style="width: 100%; border-collapse: collapse; font-size: 10pt; margin-bottom: 12px;">
            <tr>
                <td style="width: 220px; padding: 2px 0; vertical-align: top;">Nama</td>
                <td style="width: 10px; padding: 2px 0;">:</td>
                <td style="padding: 2px 0; font-weight: 700;">{{ $row->penerima_nama ?: $row->pengaju_nama }}</td>
            </tr>
            <tr>
                <td style="padding: 2px 0; vertical-align: top;">NIP</td>
                <td style="padding: 2px 0;">:</td>
                <td style="padding: 2px 0;">{{ $row->penerima_nip ?: '-' }}</td>
            </tr>
            <tr>
                <td style="padding: 2px 0; vertical-align: top;">Unit / Bagian</td>
                <td style="padding: 2px 0;">:</td>
                <td style="padding: 2px 0;">{{ $row->bagian_unit ?: '-' }} (Pihak Kedua / Penerima)</td>
            </tr>
        </table>

        <p style="font-size: 10.5pt; line-height: 1.6; margin: 0 0 10px 0; text-align: justify;">
            Pihak Pertama menyerahkan barang kepada Pihak Kedua, dan Pihak Kedua telah menerima barang dengan rincian sebagai berikut:
        </p>

        <table style="width: 100%; border-collapse: collapse; font-size: 10pt; margin-bottom: 12px;" border="1">
            <thead>
                <tr style="background: #f1f5f9; text-align: center; font-weight: 700;">
                    <th style="padding: 6px; width: 40px;">No</th>
                    <th style="padding: 6px;">Nama Barang</th>
                    <th style="padding: 6px;">Spesifikasi</th>
                    <th style="padding: 6px; width: 70px;">Jumlah</th>
                    <th style="padding: 6px; width: 70px;">Satuan</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td style="padding: 6px; text-align: center;">1</td>
                    <td style="padding: 6px; font-weight: 600;">{{ $row->nama_barang }}</td>
                    <td style="padding: 6px;">{{ $row->spesifikasi ?: '-' }}</td>
                    <td style="padding: 6px; text-align: center; font-weight: 700;">{{ $jumlah }}</td>
                    <td style="padding: 6px; text-align: center;">{{ $row->satuan }}</td>
                </tr>
            </tbody>
        </table>

        <p style="font-size: 10.5pt; line-height: 1.6; margin: 0 0 30px 0; text-align: justify;">
            Barang tersebut telah diterima dalam keadaan baik dan digunakan untuk keperluan: {{ $row->alasan }}.
            Demikian berita acara ini dibuat dengan sebenarnya untuk dapat dipergunakan sebagaimana mestinya.
        </p>

        <table style="width: 100%; border-collapse: collapse; font-size: 10.5pt; text-align: center;">
            <tr>
                <td style="width: 50%; vertical-align: top;">
                    <div>Pihak Kedua (Penerima)</div>
                    <div style="height: 70px;"></div>
                    <div style="font-weight: 700; text-decoration: underline;">{{ $row->penerima_nama ?: $row->pengaju_nama }}</div>
                    <div>NIP: {{ $row->penerima_nip ?: '-' }}</div>
                </td>
                <td style="width: 50%; vertical-align: top;">
                    <div>Pihak Pertama (Penyerah)</div>
                    <div style="height: 70px;"></div>
                    <div style="font-weight: 700; text-decoration: underline;">{{ $row->pejabat_penyerah_nama }}</div>
                    <div>NIP: {{ $row->pejabat_penyerah_nip ?: '-' }}</div>
                </td>
            </tr>
        </table>

        <div class="no-print" style="margin-top: 24px; text-align: center;">
            <button type="button" onclick="window.print()"
                style="padding: 8px 18px; border-radius: 8px; border: 1px solid #334155; background: #0f172a; color: #fff; cursor: pointer;">
                Cetak BAST
            </button>
        </div>
    </div>
@endsection
