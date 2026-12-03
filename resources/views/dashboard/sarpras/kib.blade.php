@extends('layouts.dashboard')

@section('title', 'Kartu Inventaris Barang (KIB) — Sarpras SAE')
@section('dash_title', 'Kartu Inventaris Barang')

@section('content')
    <div class="dash-content-inner">
        {{-- 1. Header Banner & Action Button --}}
        <div class="dash-banner dash-banner--tight">
            <div class="dash-banner-head">
                <div class="dash-banner-icon dash-banner-icon--success">
                    <i class="fas fa-box-archive"></i>
                </div>
                <div>
                    <h2 class="dash-banner-title">Kartu Inventaris Barang (KIB)</h2>
                    <div class="dash-banner-desc">
                        Rekapitulasi aset per golongan barang (A–F) lintas ruangan, lengkap cetak lembar KIB resmi.
                    </div>
                </div>
            </div>
            <div class="dash-banner-actions">
                <a href="{{ route('dashboard.sarpras.kir.index') }}" class="btn btn-outline btn-icon-square"
                    title="Kartu Inventaris Ruangan (KIR)" aria-label="Kartu Inventaris Ruangan (KIR)">
                    <i class="fas fa-clipboard-check text-primary"></i>
                </a>
                <a href="{{ route('dashboard.sarpras.aset.index') }}" class="btn btn-primary btn-icon-square"
                    title="Kelola Aset &amp; Inventaris" aria-label="Kelola Aset &amp; Inventaris">
                    <i class="fas fa-boxes-stacked"></i>
                </a>
            </div>
        </div>

        {{-- 2. Stat Grid --}}
        <div class="dash-stat-grid mb-20">
            <div class="dash-stat-card">
                <div class="dash-stat-icon icon-primary"><i class="fas fa-cubes"></i></div>
                <div class="dash-stat-info">
                    <div class="dash-stat-value">{{ number_format($statTotalJenis, 0, ',', '.') }}</div>
                    <div class="dash-stat-label">Jenis Barang</div>
                </div>
            </div>
            <div class="dash-stat-card">
                <div class="dash-stat-icon icon-accent"><i class="fas fa-boxes-stacked"></i></div>
                <div class="dash-stat-info">
                    <div class="dash-stat-value">{{ number_format($statTotalUnit, 0, ',', '.') }}</div>
                    <div class="dash-stat-label">Total Unit Fisik</div>
                </div>
            </div>
            <div class="dash-stat-card">
                <div class="dash-stat-icon icon-success"><i class="fas fa-money-bill-wave"></i></div>
                <div class="dash-stat-info">
                    <div class="dash-stat-value" style="font-size: var(--text-lg, 1.125rem);">
                        Rp {{ number_format($statTotalNilai, 0, ',', '.') }}
                    </div>
                    <div class="dash-stat-label">Nilai Perolehan</div>
                </div>
            </div>
            <div class="dash-stat-card">
                <div class="dash-stat-icon icon-danger"><i class="fas fa-triangle-exclamation"></i></div>
                <div class="dash-stat-info">
                    <div class="dash-stat-value">{{ number_format($statTotalRb, 0, ',', '.') }}</div>
                    <div class="dash-stat-label">Unit Rusak Berat</div>
                </div>
            </div>
        </div>

        {{-- 3. Rekap Kartu Golongan A–F --}}
        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 14px; margin-bottom: 24px;">
            @foreach (\App\Support\KibGolongan::LABELS as $kode => $label)
                @php $r = $rekap[$kode] ?? ['jenis' => 0, 'unit' => 0, 'nilai' => 0, 'baik' => 0, 'rr' => 0, 'rb' => 0]; @endphp
                <div class="card" style="padding: 16px 18px; border-radius: var(--radius-xl, 16px); border: 1px solid var(--border-color); background: var(--card-bg);">
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 8px; margin-bottom: 10px;">
                        <div>
                            <span class="badge badge-primary" style="font-family: monospace; font-weight: 800;">Gol. {{ $kode }}</span>
                            <h3 style="margin: 8px 0 0 0; font-size: var(--text-md, 1rem); font-weight: 800; color: var(--text-color);">
                                {{ $label }}
                            </h3>
                        </div>
                        <a href="{{ route('dashboard.sarpras.kib.cetak', ['golongan' => $kode]) }}" target="_blank"
                            class="btn btn-outline btn-icon-square" title="Cetak Lembar KIB Golongan {{ $kode }}">
                            <i class="fas fa-print"></i>
                        </a>
                    </div>
                    <div style="display: flex; flex-wrap: wrap; gap: 8px; font-size: var(--text-xs, 0.75rem); margin-bottom: 10px;">
                        <span style="color: var(--text-muted);"><i class="fas fa-cubes me-1"></i> {{ number_format($r['jenis'], 0, ',', '.') }} jenis</span>
                        <span style="color: var(--text-muted);"><i class="fas fa-boxes-stacked me-1"></i> {{ number_format($r['unit'], 0, ',', '.') }} unit</span>
                    </div>
                    <div style="font-weight: 700; color: var(--success, #10b981); font-size: var(--text-sm, 0.8125rem); margin-bottom: 10px;">
                        Rp {{ number_format($r['nilai'], 0, ',', '.') }}
                    </div>
                    <div style="display: flex; gap: 4px; flex-wrap: wrap;">
                        <span class="badge badge-success badge--xs">{{ $r['baik'] }} Baik</span>
                        <span class="badge badge-warning badge--xs">{{ $r['rr'] }} RR</span>
                        <span class="badge badge-danger badge--xs">{{ $r['rb'] }} RB</span>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- 4. Toolbar Filter --}}
        <div class="card" style="padding: 16px 20px; margin-bottom: 20px; border-radius: var(--radius-xl, 16px); border: 1px solid var(--border-color); background: var(--card-bg);">
            <form method="GET" action="{{ route('dashboard.sarpras.kib.index') }}" id="filterKibForm" style="margin: 0;">
                <div class="table-toolbar-row">
                    <div class="table-toolbar-col">
                        <select name="golongan" class="toolbar-filter-select" onchange="this.form.submit()">
                            <option value="">Semua Golongan</option>
                            @foreach (\App\Support\KibGolongan::LABELS as $kode => $label)
                                <option value="{{ $kode }}" {{ $golonganFilter === $kode ? 'selected' : '' }}>Gol. {{ $kode }} — {{ $label }}</option>
                            @endforeach
                        </select>
                        <select name="gedung" class="toolbar-filter-select">
                            <option value="">Semua Gedung</option>
                            @foreach ($gedungList as $g)
                                <option value="{{ $g }}" {{ $gedungFilter === $g ? 'selected' : '' }}>{{ $g }}</option>
                            @endforeach
                        </select>
                        <select name="kondisi" class="toolbar-filter-select">
                            <option value="">Semua Kondisi</option>
                            <option value="baik" {{ $kondisiFilter === 'baik' ? 'selected' : '' }}>Baik</option>
                            <option value="rusak_ringan" {{ $kondisiFilter === 'rusak_ringan' ? 'selected' : '' }}>Rusak Ringan</option>
                            <option value="rusak_berat" {{ $kondisiFilter === 'rusak_berat' ? 'selected' : '' }}>Rusak Berat</option>
                        </select>
                        <select name="sumber_dana" class="toolbar-filter-select">
                            <option value="">Semua Sumber Dana</option>
                            @foreach ($sumberList as $s)
                                <option value="{{ $s }}" {{ $sumberFilter === $s ? 'selected' : '' }}>{{ $s }}</option>
                            @endforeach
                        </select>
                        <select name="tahun" class="toolbar-filter-select">
                            <option value="">Semua Tahun</option>
                            @foreach ($tahunList as $t)
                                <option value="{{ $t }}" {{ (string) $tahunFilter === (string) $t ? 'selected' : '' }}>{{ $t }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="btn btn-outline btn-icon-square" title="Terapkan filter">
                            <i class="fas fa-filter"></i>
                        </button>
                        @if ($search || $golonganFilter || $gedungFilter || $kondisiFilter || $sumberFilter || $tahunFilter)
                            <a href="{{ route('dashboard.sarpras.kib.index') }}" class="btn btn-outline btn-icon-square" title="Reset filter">
                                <i class="fas fa-undo"></i>
                            </a>
                        @endif
                    </div>
                    <div class="live-search-wrap">
                        <i class="fas fa-search search-icon"></i>
                        <input type="text" name="q" value="{{ $search }}"
                            placeholder="Cari barang, kode, merk, atau ruang..." autocomplete="off">
                    </div>
                </div>
            </form>
        </div>

        {{-- 5. Tabel Inventaris Barang --}}
        <div class="card datatable-card-wrapper" id="tableDataContainer">
            <div class="table-responsive-stack">
                <table class="table table-pd">
                    <thead>
                        <tr class="table-head-row">
                            <th class="text-center w-50px">No</th>
                            <th class="text-center w-100px">Gol.</th>
                            <th>Kode &amp; Nama Barang</th>
                            <th>Merk / Tipe</th>
                            <th class="text-center">Tahun</th>
                            <th class="text-center">Jumlah</th>
                            <th class="text-center">Kondisi</th>
                            <th>Ruang</th>
                            <th class="text-end">Nilai (Rp)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($list as $idx => $it)
                            @php
                                $gol = \App\Support\KibGolongan::dariKategori($it->kategori);
                                $no = $list->firstItem() + $idx;
                            @endphp
                            <tr>
                                <td class="text-center" data-label="No">{{ $no }}</td>
                                <td class="text-center" data-label="Gol.">
                                    <span class="badge badge-primary" style="font-family: monospace; font-weight: 800;">{{ $gol }}</span>
                                </td>
                                <td data-label="Kode & Nama Barang">
                                    <div style="font-weight: 700; color: var(--text-color);">{{ $it->nama_barang }}</div>
                                    <div style="font-size: var(--text-2xs, 0.6875rem); color: var(--primary); font-family: monospace;">{{ $it->kode_aset }}</div>
                                </td>
                                <td data-label="Merk / Tipe" style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted);">
                                    {{ $it->merk_tipe ?: '—' }}
                                    @if ($it->no_seri_pabrik)
                                        <br><small>SN: {{ $it->no_seri_pabrik }}</small>
                                    @endif
                                </td>
                                <td class="text-center" data-label="Tahun">{{ $it->tahun_perolehan ?: '—' }}</td>
                                <td class="text-center" data-label="Jumlah">{{ $it->jumlah }} {{ $it->satuan }}</td>
                                <td class="text-center" data-label="Kondisi">
                                    <span class="badge {{ $it->kondisi === 'baik' ? 'badge-success' : ($it->kondisi === 'rusak_ringan' ? 'badge-warning' : 'badge-danger') }}">
                                        {{ ucfirst(str_replace('_', ' ', $it->kondisi)) }}
                                    </span>
                                </td>
                                <td data-label="Ruang">
                                    <div style="font-size: var(--text-sm, 0.8125rem); color: var(--text-color);">{{ $it->nama_ruang ?: 'Belum ditempatkan' }}</div>
                                    @if ($it->gedung)
                                        <div style="font-size: var(--text-2xs, 0.6875rem); color: var(--text-muted);">{{ $it->gedung }}</div>
                                    @endif
                                </td>
                                <td class="text-end" data-label="Nilai (Rp)" style="font-weight: 700;">
                                    {{ number_format((float) ($it->harga_perolehan ?? 0) * (int) $it->jumlah, 0, ',', '.') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="table-empty-cell">
                                    <i class="fas fa-folder-open table-empty-icon d-block"></i>
                                    <div>Belum ada data barang untuk golongan/filter ini.</div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($list->hasPages())
                <div class="datatable-footer">
                    @include('partials.datatable-pagination', ['paginator' => $list])
                </div>
            @endif
        </div>
    </div>
@endsection
