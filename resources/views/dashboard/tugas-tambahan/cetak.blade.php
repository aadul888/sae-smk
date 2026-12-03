@extends('layouts.cetak')

@section('title', 'Laporan Pemantauan ' . $duty->nama . ' — SAE')

@section('content')
    @php
        $toneMap = [
            'primary' => '#6366f1',
            'success' => '#10b981',
            'warning' => '#f59e0b',
            'danger'  => '#ef4444',
            'info'    => '#06b6d4',
        ];
    @endphp
    <div class="sheet" style="padding: 15mm 12mm; font-family: var(--font-family-base, Arial, sans-serif); color: #000;">
        @include('partials.kop-surat')

        <div style="text-align: center; margin: 14px 0 16px 0;">
            <h2 style="margin: 0; font-size: 13pt; font-weight: 800; text-transform: uppercase; letter-spacing: 0.5px; text-decoration: underline;">
                Laporan Pemantauan Bidang {{ $duty->nama }}
            </h2>
            <div style="font-size: 9pt; margin-top: 3px; font-weight: 600; color: #334155;">
                Bidang: {{ $duty->bidang }} &bull; Kode Tugas: {{ $duty->kode }}
                @if (!empty($scopeBadge['label']))
                    &bull; {{ $scopeBadge['label'] }}
                @endif
            </div>
            <div style="font-size: 8.5pt; margin-top: 2px; color: #64748b;">
                Dicetak: {{ now()->translatedFormat('d F Y, H:i') }} WIB
            </div>
        </div>

        {{-- A. RINGKASAN STATISTIK --}}
        @if (!empty($statCards))
            <div style="display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 10px;">
                @foreach ($statCards as $card)
                    @php $c = $toneMap[$card['tone'] ?? 'primary'] ?? $toneMap['primary']; @endphp
                    <div style="flex: 1 1 150px; border: 1px solid #cbd5e1; border-radius: var(--radius-sm, 6px); padding: 6px 10px; background: #f8fafc; border-left: 3px solid {{ $c }};">
                        <div style="font-size: 7.5pt; color: #64748b; text-transform: uppercase; letter-spacing: .3px;">{{ $card['label'] }}</div>
                        <div style="font-size: 14pt; font-weight: 800; color: {{ $c }};">{{ $card['value'] }}</div>
                    </div>
                @endforeach
            </div>
        @endif

        {{-- B. INDIKATOR PEMANTAUAN TAMBAHAN --}}
        @if (!empty($highlights))
            <div style="font-size: 9pt; font-weight: 700; color: #334155; margin: 12px 0 6px 0;">INDIKATOR PEMANTAUAN</div>
            <table style="width: 100%; border-collapse: collapse; font-size: 8.5pt;" border="1">
                <thead>
                    <tr style="background-color: #f1f5f9; text-align: left; font-weight: 700;">
                        <th style="padding: 4px; width: 30px; text-align: center;">No</th>
                        <th style="padding: 4px;">Indikator</th>
                        <th style="padding: 4px; width: 110px; text-align: right;">Nilai</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($highlights as $i => $h)
                        <tr>
                            <td style="padding: 4px; text-align: center;">{{ $i + 1 }}</td>
                            <td style="padding: 4px;">{{ $h['label'] }}</td>
                            <td style="padding: 4px; text-align: right; font-weight: 700;">{{ $h['value'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        {{-- C. RINCIAN DATA --}}
        @if ($metricTable && !empty($metricTable['rows']))
            <div style="font-size: 9pt; font-weight: 700; color: #334155; margin: 14px 0 6px 0;">
                {{ strtoupper($metricTable['title']) }} ({{ number_format(count($metricTable['rows']), 0, ',', '.') }} baris)
            </div>
            <table style="width: 100%; border-collapse: collapse; font-size: 8pt;" border="1">
                <thead>
                    <tr style="background-color: #f1f5f9; text-align: center; font-weight: 700;">
                        <th style="padding: 4px; width: 28px;">No</th>
                        @foreach ($metricTable['columns'] as $col)
                            <th style="padding: 4px; text-align: {{ ($col['align'] ?? 'left') === 'right' ? 'right' : (($col['align'] ?? 'left') === 'center' ? 'center' : 'left') }};">{{ $col['label'] }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse ($metricTable['rows'] as $i => $row)
                        <tr>
                            <td style="padding: 3px; text-align: center;">{{ $i + 1 }}</td>
                            @foreach ($metricTable['columns'] as $col)
                                <td style="padding: 3px; text-align: {{ ($col['align'] ?? 'left') === 'right' ? 'right' : (($col['align'] ?? 'left') === 'center' ? 'center' : 'left') }};">{{ $row[$col['key']] ?? '-' }}</td>
                            @endforeach
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ count($metricTable['columns']) + 1 }}" style="padding: 14px; text-align: center; color: #64748b;">Tidak ada data.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        @endif

        {{-- D. TANDA TANGAN --}}
        <table style="width: 100%; border: none; font-size: 9pt; text-align: center; margin-top: 18px;">
            <tr>
                <td style="width: 33%; vertical-align: top;">
                    Mengetahui,<br>
                    <strong>Kepala Sekolah</strong>
                    <div style="height: 55px;"></div>
                    <strong><u>{{ $kepalaSekolah->nama ?? '( .............................................. )' }}</u></strong><br>
                    <span>NIP. {{ $kepalaSekolah->nip ?? '—' }}</span>
                </td>
                <td style="width: 34%; vertical-align: top;">&nbsp;</td>
                <td style="width: 33%; vertical-align: top;">
                    {{ $sekolah->kabupaten_kota ?? 'Kota' }}, {{ now()->translatedFormat('d F Y') }}<br>
                    <strong>{{ $duty->nama }}</strong>
                    <div style="height: 55px;"></div>
                    <strong><u>( .............................................. )</u></strong><br>
                    <span>NIP. —</span>
                </td>
            </tr>
        </table>
    </div>
@endsection
