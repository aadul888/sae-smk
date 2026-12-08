@extends('layouts.cetak')

@section('title', $judul . ' — Cetak')

@section('print_text', 'Cetak / Simpan PDF')

@section('back_url', $kembali ?? url()->previous())

@section('styles')
    <style>
        .paper.cetak-daftar { font-family: Arial, Helvetica, sans-serif; color: #000; }
        .tbl-cetak { width: 100%; border-collapse: collapse; table-layout: fixed; }
        .tbl-cetak th,
        .tbl-cetak td {
            border: 1px solid #334155;
            padding: 4px 6px;
            vertical-align: top;
            word-break: normal;
            overflow-wrap: break-word;
        }
        .tbl-cetak .cetak-no {
            white-space: nowrap;
            text-align: center;
            font-variant-numeric: tabular-nums;
        }
        .tbl-cetak thead th { background: #e2e8f0; font-size: 9pt; text-align: center; }
        .tbl-cetak tbody td { font-size: 9pt; }
        @media print {
            .tbl-cetak tr { page-break-inside: avoid; }
        }
    </style>
@endsection

@section('content')
    <div class="paper landscape cetak-daftar">
        @include('partials.kop-surat')

        <div style="text-align: center; margin: 8px 0 12px;">
            <h2 style="margin: 0; font-size: 13pt; font-weight: 800; text-transform: uppercase; text-decoration: underline;">
                {{ $judul }}
            </h2>
            @if (!empty($subjudul))
                <div style="font-size: 9.5pt; font-weight: 600; margin-top: 3px;">{{ $subjudul }}</div>
            @endif
        </div>

        @if (!empty($ringkasan))
            <table style="width: 100%; border-collapse: collapse; margin-bottom: 12px;">
                <tr>
                    @foreach ($ringkasan as $label => $nilai)
                        <td style="border: 1px solid #94a3b8; padding: 6px; text-align: center;">
                            <div style="font-size: 8pt; color: #475569;">{{ $label }}</div>
                            <div style="font-size: 11pt; font-weight: 800;">
                                {{ is_numeric($nilai) ? number_format($nilai, 0, ',', '.') : $nilai }}
                            </div>
                        </td>
                    @endforeach
                </tr>
            </table>
        @endif

        <table class="tbl-cetak">
            <thead>
                <tr>
                    <th class="cetak-no" style="width: 46px;">No</th>
                    @foreach ($kolom as $k)
                        <th style="width: {{ $k['width'] ?? 'auto' }}; text-align: {{ $k['align'] ?? 'left' }};">
                            {{ $k['label'] }}
                        </th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse ($baris as $i => $nilaiBaris)
                    <tr>
                        <td class="cetak-no">{{ $i + 1 }}</td>
                        @foreach ($kolom as $j => $k)
                            <td style="text-align: {{ $k['align'] ?? 'left' }};">{{ $nilaiBaris[$j] ?? '' }}</td>
                        @endforeach
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ count($kolom) + 1 }}" style="text-align: center; padding: 16px;">
                            Tidak ada data untuk dicetak.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <div style="font-size: 8pt; margin-top: 6px;">
            Total {{ number_format(count($baris), 0, ',', '.') }} baris &bull; Dicetak {{ now()->translatedFormat('d F Y H:i') }}
        </div>

        @include('dashboard.perpus.partials.ttd-cetak')
    </div>
@endsection
