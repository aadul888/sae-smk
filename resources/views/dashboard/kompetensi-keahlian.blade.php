@extends('layouts.dashboard')

@section('title', 'Kompetensi Keahlian — SAE')
@section('dash_title', 'Kompetensi Keahlian')

@section('content')
    <div class="dash-banner">
        <div>
            <h2 style="font-size: var(--text-2xl, 1.5rem); font-weight: 800; color: var(--text-color); margin-bottom: 4px;">
                {{ ($tab ?? 'dapodik') === 'referensi' ? 'Referensi Jurusan' : 'Kompetensi Keahlian' }}
            </h2>
            <p style="color: var(--text-muted); font-size: var(--text-base, 0.875rem);">
                @if (($tab ?? 'dapodik') === 'referensi')
                    Rujukan nasional <strong>Spektrum Keahlian SMK/MAK</strong> (Kurikulum Merdeka).
                @else
                    Data kompetensi keahlian dari <strong>Rombongan Belajar</strong> Dapodik.
                @endif
            </p>
        </div>
        <div class="dash-banner-actions">
            @if (($tab ?? 'dapodik') === 'referensi')
                <span class="badge badge-primary">Kurikulum Merdeka</span>
            @else
                <a href="{{ route('dashboard.dapodik') }}" class="btn btn-outline"
                        style="width: 38px; height: 38px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: var(--radius-md, 8px); font-size: var(--text-md, 1rem);"
                        title="Tarik Data Rombel" aria-label="Tarik Data Rombel">
                    <i class="fas fa-cloud-arrow-down"></i>
                </a>
            @endif
        </div>
    </div>

@if (($tab ?? 'dapodik') === 'referensi')
    <!-- Summary Stats Grid Referensi Nasional -->
    <div class="dash-stat-grid" style="grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); margin-bottom: 20px;">
        <div class="dash-stat-card">
            <div class="dash-stat-icon" style="background: rgba(99,102,241,0.15); color: var(--primary);">
                <i class="fas fa-graduation-cap"></i>
            </div>
            <div class="dash-stat-info">
                <div class="dash-stat-value" style="font-size: var(--text-2xl, 1.5rem);">
                    {{ $summaryRef['total_konsentrasi'] ?? 0 }}
                </div>
                <div class="dash-stat-label">Konsentrasi Keahlian</div>
            </div>
        </div>

        <div class="dash-stat-card">
            <div class="dash-stat-icon" style="background: rgba(6,182,212,0.15); color: var(--accent);">
                <i class="fas fa-diagram-project"></i>
            </div>
            <div class="dash-stat-info">
                <div class="dash-stat-value" style="font-size: var(--text-2xl, 1.5rem);">
                    {{ $summaryRef['total_program'] ?? 0 }}
                </div>
                <div class="dash-stat-label">Program Keahlian</div>
            </div>
        </div>

        <div class="dash-stat-card">
            <div class="dash-stat-icon" style="background: rgba(16,185,129,0.15); color: var(--success, #10b981);">
                <i class="fas fa-shapes"></i>
            </div>
            <div class="dash-stat-info">
                <div class="dash-stat-value" style="font-size: var(--text-2xl, 1.5rem);">
                    {{ $summaryRef['total_bidang'] ?? 0 }}
                </div>
                <div class="dash-stat-label">Bidang Keahlian</div>
            </div>
        </div>

        <div class="dash-stat-card">
            <div class="dash-stat-icon" style="background: rgba(245,158,11,0.15); color: var(--warning, #f59e0b);">
                <i class="fas fa-calendar-days"></i>
            </div>
            <div class="dash-stat-info">
                <div class="dash-stat-value" style="font-size: var(--text-2xl, 1.5rem);">
                    {{ $summaryRef['durasi_3'] ?? 0 }} <span style="font-size: var(--text-xs, 0.75rem); font-weight: 500; color: var(--text-muted);">(3 Th)</span> / {{ $summaryRef['durasi_4'] ?? 0 }} <span style="font-size: var(--text-xs, 0.75rem); font-weight: 500; color: var(--text-muted);">(4 Th)</span>
                </div>
                <div class="dash-stat-label">Distribusi Durasi Program</div>
            </div>
        </div>
    </div>
@else
    <!-- Summary Stats Grid Dapodik -->
    <div class="dash-stat-grid" style="grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); margin-bottom: 20px;">
        <div class="dash-stat-card">
            <div class="dash-stat-icon" style="background: rgba(99,102,241,0.15); color: var(--primary);">
                <i class="fas fa-laptop-code"></i>
            </div>
            <div class="dash-stat-info">
                <div class="dash-stat-value" style="font-size: var(--text-2xl, 1.5rem);">
                    {{ $summary['jurusan'] }}
                </div>
                <div class="dash-stat-label">Total Kompetensi Keahlian</div>
            </div>
        </div>

        <div class="dash-stat-card">
            <div class="dash-stat-icon" style="background: rgba(6,182,212,0.15); color: var(--accent);">
                <i class="fas fa-school"></i>
            </div>
            <div class="dash-stat-info">
                <div class="dash-stat-value" style="font-size: var(--text-2xl, 1.5rem);">
                    {{ $summary['rombel'] }}
                </div>
                <div class="dash-stat-label">Total Rombongan Belajar</div>
            </div>
        </div>

        <div class="dash-stat-card">
            <div class="dash-stat-icon" style="background: rgba(16,185,129,0.15); color: var(--success, #10b981);">
                <i class="fas fa-user-graduate"></i>
            </div>
            <div class="dash-stat-info">
                <div class="dash-stat-value" style="font-size: var(--text-2xl, 1.5rem);">
                    {{ number_format($summary['peserta_didik'] ?? 0, 0, ',', '.') }}
                </div>
                <div class="dash-stat-label">Total Peserta Didik</div>
            </div>
        </div>

        <div class="dash-stat-card">
            <div class="dash-stat-icon" style="background: rgba(245,158,11,0.15); color: var(--warning, #f59e0b);">
                <i class="fas fa-chart-pie"></i>
            </div>
            <div class="dash-stat-info">
                <div class="dash-stat-value" style="font-size: var(--text-2xl, 1.5rem);">
                    {{ $summary['rata_siswa'] ?? 0 }}
                </div>
                <div class="dash-stat-label">Rata-rata Siswa/Rombel</div>
            </div>
        </div>
    </div>
@endif

    <!-- Tab Navigasi Master Data Jurusan (Wajib DI BAWAH Card Statistik, DI ATAS Datatable) -->
    <div class="periode-nav-wrapper" style="margin-bottom: 20px;">
        <div class="periode-nav-desktop">
            <a href="{{ route('dashboard.kompetensi-keahlian.index', ['tab' => 'dapodik']) }}"
                class="periode-nav-tab {{ ($tab ?? 'dapodik') === 'dapodik' ? 'active' : '' }}">
                <i class="fas fa-school"></i> Jurusan Sekolah (Dapodik)
                <span class="badge {{ ($tab ?? 'dapodik') === 'dapodik' ? 'badge-primary' : 'badge-outline' }}" style="margin-left: 6px; font-size: var(--text-xs, 0.75rem);">
                    {{ $countDapodik ?? 0 }}
                </span>
            </a>
            <a href="{{ route('dashboard.kompetensi-keahlian.index', ['tab' => 'referensi']) }}"
                class="periode-nav-tab {{ ($tab ?? 'dapodik') === 'referensi' ? 'active' : '' }}">
                <i class="fas fa-book-bookmark"></i> Master Referensi Jurusan
                <span class="badge {{ ($tab ?? 'dapodik') === 'referensi' ? 'badge-primary' : 'badge-outline' }}" style="margin-left: 6px; font-size: var(--text-xs, 0.75rem);">
                    {{ $countReferensi ?? 0 }}
                </span>
            </a>
        </div>
        <div class="periode-nav-mobile">
            <div class="periode-mobile-select-box" style="margin-bottom: 0;">
                <label><i class="fas fa-filter text-primary me-1"></i> Pilih Kategori Data:</label>
                <select class="periode-mobile-select form-select" onchange="if(this.value) window.location.href=this.value;"
                    style="font-size: var(--text-base, 0.875rem); height: 42px; border-radius: var(--radius-lg, 12px); width: 100%; background: var(--bg-card, #131b2e); color: var(--text-color); border: 1px solid var(--border-color);">
                    <option value="{{ route('dashboard.kompetensi-keahlian.index', ['tab' => 'dapodik']) }}"
                        {{ ($tab ?? 'dapodik') === 'dapodik' ? 'selected' : '' }}>
                        Jurusan Sekolah (Dapodik) ({{ $countDapodik ?? 0 }})
                    </option>
                    <option value="{{ route('dashboard.kompetensi-keahlian.index', ['tab' => 'referensi']) }}"
                        {{ ($tab ?? 'dapodik') === 'referensi' ? 'selected' : '' }}>
                        Master Referensi Jurusan ({{ $countReferensi ?? 0 }})
                    </option>
                </select>
            </div>
        </div>
    </div>

@if (($tab ?? 'dapodik') === 'referensi')
    <!-- Unified Datatable Referensi Jurusan -->
    <div class="card datatable-card-wrapper" id="tableDataContainer">
        <!-- 1. Toolbar Header (Entries & Filters & Live Search) -->
        <div class="datatable-toolbar">
            <div style="display: flex; flex-wrap: wrap; gap: 12px; justify-content: space-between; align-items: center;">
                <div style="display: flex; flex-wrap: wrap; gap: 10px; align-items: center;">
                    <div class="toolbar-entries">
                        <label for="perPageSelect" style="margin: 0;">Tampilkan</label>
                        <select id="perPageSelect" name="perPage" class="per-page-select" style="height: 38px;">
                            @foreach ([10, 15, 25, 50, 100, 150] as $n)
                                <option value="{{ $n }}" {{ $perPage == $n ? 'selected' : '' }}>
                                    {{ $n }}</option>
                            @endforeach
                        </select>
                        <span>entri</span>
                    </div>

                    {{-- Filter Bidang Keahlian --}}
                    <div style="display: inline-block;">
                        <select id="filterBidang" name="bidang" class="toolbar-filter-select"
                            style="height: 38px; padding: 0 12px; font-size: var(--text-sm, 0.8125rem); border-radius: var(--radius-md, 8px); border: 1px solid var(--border-color); background: var(--bg-card); color: var(--text-color); max-width: 240px;">
                            <option value="">-- Semua Bidang --</option>
                            @foreach ($bidangList as $b)
                                <option value="{{ $b->kode_bidang }}" {{ ($bidang ?? '') == $b->kode_bidang ? 'selected' : '' }}>
                                    {{ $b->kode_bidang }}. {{ $b->nama_bidang }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Filter Durasi --}}
                    <div style="display: inline-block;">
                        <select id="filterDurasi" name="durasi" class="toolbar-filter-select"
                            style="height: 38px; padding: 0 12px; font-size: var(--text-sm, 0.8125rem); border-radius: var(--radius-md, 8px); border: 1px solid var(--border-color); background: var(--bg-card); color: var(--text-color);">
                            <option value="">-- Semua Durasi --</option>
                            <option value="3" {{ ($durasi ?? '') === '3' ? 'selected' : '' }}>3 Tahun</option>
                            <option value="4" {{ ($durasi ?? '') === '4' ? 'selected' : '' }}>4 Tahun</option>
                        </select>
                    </div>

                    @if ($q || $bidang || $durasi)
                        <a href="{{ route('dashboard.kompetensi-keahlian.index', ['tab' => 'referensi']) }}"
                            class="btn btn-outline btn-reset-filter"
                            style="width: 38px; height: 38px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: var(--radius-md, 8px);"
                            title="Reset filter" data-live-reset>
                            <i class="fas fa-undo"></i>
                        </a>
                    @endif
                </div>

                <div class="live-search-wrap" style="height: 38px;">
                    <i class="fas fa-search search-icon"></i>
                    <input type="text" id="liveSearch" name="q" placeholder="Cari kode, konsentrasi, program..."
                        value="{{ $q }}" autocomplete="off">
                    <button type="button" id="clearSearch" class="clear-search {{ $q ? 'visible' : '' }}"
                        title="Hapus pencarian">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </div>
        </div>

        <!-- 2. Konten Datatable Responsive Stack -->
        <div class="table-responsive-stack" style="overflow-x: auto; width: 100%;">
            <table class="table table-pd" style="width: 100%; border-collapse: collapse; margin-bottom: 0;">
                <thead>
                    <tr style="border-bottom: 1px solid var(--border-color);">
                        @php
                            $refCols = [
                                ['nama_bidang', 'Bidang Keahlian'],
                                ['nama_program', 'Program Keahlian'],
                                ['nama_konsentrasi', 'Konsentrasi Keahlian'],
                                ['durasi', 'Durasi'],
                            ];
                        @endphp
                        @foreach ($refCols as [$key, $label])
                            <th class="sortable-th {{ $sort === $key ? 'sorted' : '' }}"
                                style="padding: 12px 18px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; cursor: pointer; user-select: none; {{ $key === 'durasi' ? 'text-align: center;' : '' }}"
                                data-sort="{{ $key }}">
                                {{ $label }}
                                <span class="sort-icon">{!! $sort === $key ? ($sortDir === 'asc' ? '&#9650;' : '&#9660;') : '&#9650;&#9660;' !!}</span>
                            </th>
                        @endforeach
                        <th style="padding: 12px 18px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase;">
                            Kurikulum
                        </th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($refList as $item)
                        @php
                            $isAtSchool = in_array(mb_strtolower(trim($item->nama_konsentrasi)), $schoolJurusanNames ?? [], true);
                        @endphp
                        <tr style="border-bottom: 1px solid var(--border-color); transition: background 0.2s ease;">
                            <td style="padding: 14px 18px; color: var(--text-muted); font-size: var(--text-sm, 0.8125rem);" data-label="Bidang Keahlian">
                                <div>
                                    <span class="badge badge-outline" style="font-family: monospace; font-size: var(--text-xs, 0.75rem); margin-right: 4px;">{{ $item->kode_bidang }}</span>
                                    <span style="font-weight: 600; color: var(--text-color);">{{ $item->nama_bidang }}</span>
                                </div>
                                @if (!empty($item->bidang_k13))
                                    <div style="font-size: var(--text-2xs, 0.6875rem); color: var(--text-muted); margin-top: 3px;" title="Bidang Asal pada Kurikulum 2013 (Konversi)">
                                        <span style="opacity: 0.7;">K13:</span> {{ $item->bidang_k13 }}
                                    </div>
                                @endif
                            </td>
                            <td style="padding: 14px 18px; color: var(--text-color); font-size: var(--text-sm, 0.8125rem);" data-label="Program Keahlian">
                                <span class="badge badge-outline" style="font-family: monospace; font-size: var(--text-xs, 0.75rem); margin-right: 4px;">{{ $item->kode_program }}</span>
                                <span>{{ $item->nama_program }}</span>
                            </td>
                            <td style="padding: 14px 18px; font-weight: 600; color: var(--text-color);" data-label="Konsentrasi Keahlian">
                                <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                                    <span class="badge badge-primary copyable" data-copy="{{ $item->kode_konsentrasi }}"
                                        data-label="Kode Konsentrasi" title="Klik untuk salin kode"
                                        style="font-size: var(--text-xs, 0.75rem); padding: 3px 7px; font-family: monospace;">
                                        {{ $item->kode_konsentrasi }}
                                    </span>
                                    <span style="font-weight: 700; font-size: var(--text-base, 0.875rem);">{{ $item->nama_konsentrasi }}</span>
                                    @if ($isAtSchool)
                                        <span class="badge" style="background: rgba(16,185,129,0.12); color: var(--success, #10b981); font-size: var(--text-xs, 0.75rem); padding: 2px 7px;" title="Konsentrasi keahlian ini ada di sekolah">
                                            <i class="fas fa-check-circle me-1"></i>Di Sekolah
                                        </span>
                                    @endif
                                </div>
                            </td>
                            <td style="padding: 14px 18px; text-align: center;" data-label="Durasi">
                                @if ($item->durasi == 4)
                                    <span class="badge" style="background: rgba(245,158,11,0.15); color: var(--warning, #f59e0b); font-weight: 700; font-size: var(--text-xs, 0.75rem); padding: 4px 9px;">
                                        <i class="fas fa-calendar-check me-1"></i>4 Tahun
                                    </span>
                                @else
                                    <span class="badge" style="background: rgba(99,102,241,0.12); color: var(--primary); font-weight: 700; font-size: var(--text-xs, 0.75rem); padding: 4px 9px;">
                                        <i class="fas fa-calendar-days me-1"></i>3 Tahun
                                    </span>
                                @endif
                            </td>
                            <td style="padding: 14px 18px;" data-label="Kurikulum">
                                <span class="badge badge-outline" style="font-size: var(--text-xs, 0.75rem); padding: 3px 8px;">
                                    {{ $item->kurikulum }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="padding: 30px; text-align: center; color: var(--text-muted); font-size: var(--text-base, 0.875rem);">
                                <i class="fas fa-folder-open mb-2" style="font-size: var(--text-3xl, 1.875rem); opacity: 0.5;"></i>
                                <div>Tidak ditemukan data referensi jurusan yang sesuai.</div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- 3. Footer Paginasi Terpadu Datatable -->
        @if ($refList->hasPages())
            <div class="datatable-footer">
                @include('partials.datatable-pagination', ['paginator' => $refList])
            </div>
        @endif
    </div>
@else
    <!-- Unified Datatable Keahlian (Toolbar + Table + Pagination dalam 1 Card Terpadu) -->
    <div class="card datatable-card-wrapper" id="tableDataContainer">
        <!-- 1. Toolbar Header (Entries & Live Search) -->
        <div class="datatable-toolbar">
            <div style="display: flex; flex-wrap: wrap; gap: 12px; justify-content: space-between; align-items: center;">
                <div style="display: flex; flex-wrap: wrap; gap: 10px; align-items: center;">
                    <div class="toolbar-entries">
                        <label for="perPageSelect" style="margin: 0;">Tampilkan</label>
                        <select id="perPageSelect" name="perPage" class="per-page-select" style="height: 38px;">
                            @foreach ([10, 15, 25, 50, 100] as $n)
                                <option value="{{ $n }}" {{ $perPage == $n ? 'selected' : '' }}>
                                    {{ $n }}</option>
                            @endforeach
                        </select>
                        <span>entri</span>
                    </div>

                    @if ($q)
                        <a href="{{ route('dashboard.kompetensi-keahlian.index') }}"
                            class="btn btn-outline btn-reset-filter"
                            style="width: 38px; height: 38px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: var(--radius-md, 8px);"
                            title="Reset filter" data-live-reset>
                            <i class="fas fa-undo"></i>
                        </a>
                    @endif
                </div>

                <div class="live-search-wrap" style="height: 38px;">
                    <i class="fas fa-search search-icon"></i>
                    <input type="text" id="liveSearch" name="q" placeholder="Cari kode / nama jurusan..."
                        value="{{ $q }}" autocomplete="off">
                    <button type="button" id="clearSearch" class="clear-search {{ $q ? 'visible' : '' }}"
                        title="Hapus pencarian">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </div>
        </div>

        <!-- 2. Konten Datatable Responsive Stack -->
        <div class="table-responsive-stack" style="overflow-x: auto; width: 100%;">
            <table class="table table-pd table-keahlian" style="width: 100%; border-collapse: collapse; margin-bottom: 0;">
                <thead>
                    <tr style="border-bottom: 1px solid var(--border-color);">
                        @php
                            $cols = [
                                ['kode', 'Kode Jurusan'],
                                ['nama', 'Program Keahlian'],
                                ['total_rombel', 'Jml Rombel'],
                                ['total_peserta_didik', 'Jml Peserta Didik'],
                            ];
                        @endphp
                        @foreach ($cols as [$key, $label])
                            <th class="sortable-th {{ $sort === $key ? 'sorted' : '' }}"
                                style="padding: 12px 18px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; cursor: pointer; user-select: none; {{ in_array($key, ['total_rombel', 'total_peserta_didik']) ? 'text-align: center;' : '' }}"
                                data-sort="{{ $key }}">
                                {{ $label }}
                                <span class="sort-icon">{!! $sort === $key ? ($sortDir === 'asc' ? '&#9650;' : '&#9660;') : '&#9650;&#9660;' !!}</span>
                            </th>
                        @endforeach
                        <th
                            style="padding: 12px 18px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase;">
                            Tingkat Kelas</th>
                        <th
                            style="padding: 12px 18px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase;">
                            Kurikulum</th>
                        <th
                            style="padding: 12px 18px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; text-align: right;">
                            Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($list as $item)
                        <tr style="border-bottom: 1px solid var(--border-color); transition: background 0.2s ease;">
                            <td class="cell-kode"
                                style="padding: 14px 18px; font-weight: 700; color: var(--primary); font-size: var(--text-base, 0.875rem); font-family: monospace;"
                                data-label="Kode">
                                <span class="badge badge-primary copyable" data-copy="{{ $item->kode }}"
                                    data-label="Kode Jurusan" title="Klik untuk salin kode"
                                    style="font-size: var(--text-sm, 0.8125rem); padding: 4px 8px; font-family: monospace;">
                                    {{ $item->kode }}
                                </span>
                            </td>
                            <td class="cell-jurusan-main"
                                style="padding: 14px 18px; font-weight: 600; color: var(--text-color); font-size: var(--text-base, 0.875rem);"
                                data-label="Jurusan">
                                <div class="jurusan-main-wrapper" style="display: flex; align-items: center; gap: 12px;">
                                    @if (!empty($item->logo_url))
                                        <div class="jurusan-logo-thumb" id="logoThumb_{{ $item->kode }}"
                                            onclick="openUploadLogoModal('{{ $item->kode }}', '{{ addslashes($item->nama) }}', '{{ $item->logo_url }}', '{{ $item->logo_size ?? '' }}')"
                                            title="Klik untuk melihat / mengubah logo jurusan"
                                            style="width: 44px; height: 44px; border-radius: var(--radius-lg, 12px); background: repeating-conic-gradient(#2a3447 0% 25%, #182030 0% 50%) 50% / 8px 8px; border: 1.5px solid var(--border-color); display: flex; align-items: center; justify-content: center; overflow: hidden; cursor: pointer; flex-shrink: 0; box-shadow: 0 2px 8px rgba(0,0,0,0.25); transition: transform 0.2s ease, border-color 0.2s ease;">
                                            <img src="{{ $item->logo_url }}" alt="Logo {{ $item->nama }}"
                                                style="width: 100%; height: 100%; object-fit: contain; padding: 2px;">
                                        </div>
                                    @else
                                        <div class="jurusan-logo-thumb empty" id="logoThumb_{{ $item->kode }}"
                                            onclick="openUploadLogoModal('{{ $item->kode }}', '{{ addslashes($item->nama) }}', '', '')"
                                            title="Klik untuk mengunggah logo jurusan"
                                            style="width: 44px; height: 44px; border-radius: var(--radius-lg, 12px); background: rgba(99,102,241,0.08); border: 1.5px dashed rgba(99,102,241,0.4); display: flex; flex-direction: column; align-items: center; justify-content: center; color: var(--primary); font-size: var(--text-sm, 0.8125rem); flex-shrink: 0; cursor: pointer; transition: all 0.2s ease;">
                                            <i class="fas fa-arrow-up-from-bracket" style="font-size: var(--text-sm, 0.8125rem);"></i>
                                            <span
                                                style="font-size: var(--text-2xs, 0.6875rem); font-weight: 800; letter-spacing: 0.5px; margin-top: 2px;">PNG</span>
                                        </div>
                                    @endif
                                    <div class="jurusan-info">
                                        <div class="jurusan-title-row"
                                            style="font-weight: 700; display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                                            <span class="jurusan-nama">{{ $item->nama }}</span>
                                            <span id="singkatanBadge_{{ $item->kode }}">
                                                @if (!empty($item->singkatan))
                                                    <span class="badge badge-primary"
                                                        style="font-size: var(--text-xs, 0.75rem); padding: 2px 7px; font-weight: 800; letter-spacing: 0.5px;">
                                                        {{ $item->singkatan }}
                                                    </span>
                                                @endif
                                            </span>
                                        </div>
                                        @php
                                            // Konsentrasi kelas XI/XII yang tergabung di bawah program ini
                                            $konsTergabung = array_diff($item->konsentrasi_list ?? [], [$item->nama]);
                                        @endphp
                                        @if (!empty($konsTergabung))
                                            <div style="font-size: var(--text-2xs, 0.6875rem); color: var(--text-muted); margin-top: 3px;"
                                                title="Konsentrasi keahlian yang tergabung pada program ini">
                                                <i class="fas fa-diagram-project me-1" style="opacity: 0.6;"></i>{{ implode(' · ', $konsTergabung) }}
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="cell-rombel"
                                style="padding: 14px 18px; text-align: center; font-weight: 700; font-size: var(--text-base, 0.875rem);"
                                data-label="Rombel">
                                <span class="badge badge-outline" style="font-size: var(--text-sm, 0.8125rem); padding: 3px 10px;">
                                    <i class="fas fa-users-rectangle me-1" style="opacity: 0.7;"></i>
                                    {{ $item->total_rombel }}
                                </span>
                            </td>
                            <td class="cell-peserta-didik cell-siswa"
                                style="padding: 14px 18px; text-align: center; font-weight: 700; font-size: var(--text-base, 0.875rem); color: var(--success, #10b981);"
                                data-label="Peserta Didik">
                                <span class="badge"
                                    style="background: rgba(16,185,129,0.12); color: var(--success, #10b981); font-size: var(--text-sm, 0.8125rem); padding: 3px 10px;">
                                    <i class="fas fa-user-graduate me-1"></i>
                                    {{ number_format($item->total_peserta_didik, 0, ',', '.') }}
                                </span>
                            </td>
                            <td class="cell-tingkat"
                                style="padding: 14px 18px; font-size: var(--text-sm, 0.8125rem); color: var(--text-muted);"
                                data-label="Tingkat">
                                <div class="tingkat-wrap">
                                    @if (!empty($item->tingkat_list))
                                        @foreach ($item->tingkat_list as $tk)
                                            <span class="badge badge-outline"
                                                style="font-size: var(--text-xs, 0.75rem); padding: 2px 6px; margin-right: 3px;">{{ $tk }}</span>
                                        @endforeach
                                    @else
                                        -
                                    @endif
                                </div>
                            </td>
                            <td class="cell-kurikulum"
                                style="padding: 14px 18px; font-size: var(--text-sm, 0.8125rem); color: var(--text-muted); max-width: 220px;"
                                data-label="Kurikulum">
                                <div class="kurikulum-text">
                                    @if (!empty($item->kurikulum_list))
                                        {{ implode(', ', $item->kurikulum_list) }}
                                    @else
                                        -
                                    @endif
                                </div>
                            </td>
                            <td class="cell-aksi" style="padding: 14px 18px; text-align: right;" data-label="Aksi">
                                <div class="table-actions">
                                    @if ($canUpdate || $canCreate)
                                        <button type="button" class="btn-icon" id="btnSingkatan_{{ $item->kode }}"
                                            title="Atur Singkatan Jurusan"
                                            onclick="openSingkatanModal('{{ $item->kode }}', '{{ addslashes($item->nama) }}', '{{ addslashes($item->singkatan ?? '') }}')">
                                            <i class="fas fa-tag" id="singkatanIcon_{{ $item->kode }}"
                                                style="{{ !empty($item->singkatan) ? 'color: var(--primary);' : '' }}"></i>
                                        </button>
                                        <button type="button" class="btn-icon"
                                            title="{{ !empty($item->logo_url) ? 'Ganti / Lihat Logo Jurusan' : 'Unggah Logo Jurusan' }}"
                                            onclick="openUploadLogoModal('{{ $item->kode }}', '{{ addslashes($item->nama) }}', '{{ $item->logo_url ?? '' }}', '{{ $item->logo_size ?? '' }}')">
                                            <i class="fas fa-image"
                                                style="{{ !empty($item->logo_url) ? 'color: var(--success, #10b981);' : '' }}"></i>
                                        </button>
                                    @endif
                                    <button type="button" class="btn-icon" title="Lihat Daftar Rombel & Peserta Didik"
                                        onclick="openRombelModal('{{ $item->kode }}', '{{ addslashes($item->nama) }}')">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7"
                                style="padding: 30px; text-align: center; color: var(--text-muted); font-size: var(--text-base, 0.875rem);">
                                <i class="fas fa-folder-open mb-2" style="font-size: var(--text-3xl, 1.875rem); opacity: 0.5;"></i>
                                <div>Belum ada data kompetensi keahlian di tabel rombongan_belajar.</div>
                                <div style="font-size: var(--text-sm, 0.8125rem); margin-top: 6px;">
                                    Silakan sinkronisasi data Dapodik terlebih dahulu melalui menu <strong>Tarik Data
                                        Dapodik</strong>.
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- 3. Footer Paginasi Terpadu Datatable -->
        @if ($list->hasPages())
            <div class="datatable-footer">
                @include('partials.datatable-pagination', ['paginator' => $list])
            </div>
        @endif
    </div>
@endif

    {{-- Detail Rombel Modal --}}
    <div id="rombelModal" class="modal-backdrop"
        style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.65); z-index: 99999 !important; align-items: center; justify-content: center; backdrop-filter: blur(4px);">
        <div class="card"
            style="max-width: 720px; width: 92%; max-height: 85vh; display: flex; flex-direction: column; margin: 0; border-radius: var(--radius-xl, 16px); padding: 22px;">
            <div
                style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px; padding-bottom: 12px; border-bottom: 1px solid var(--border-color);">
                <div>
                    <h3 id="rombelModalTitle"
                        style="font-size: var(--text-lg, 1.125rem); font-weight: 700; color: var(--text-color); margin: 0;">
                        Daftar Rombongan Belajar
                    </h3>
                    <div id="rombelModalSubtitle" style="font-size: var(--text-sm, 0.8125rem); color: var(--text-muted); margin-top: 2px;">
                        -
                    </div>
                </div>
                <button type="button" onclick="closeRombelModal()"
                    style="background: none; border: none; color: var(--text-muted); cursor: pointer; font-size: var(--text-lg, 1.125rem);" aria-label="Tutup">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <div id="rombelLoading" style="text-align: center; padding: 40px; color: var(--text-muted);">
                <i class="fas fa-spinner fa-spin me-2" style="font-size: var(--text-2xl, 1.5rem);"></i>
                <div>Memuat data rombel...</div>
            </div>

            <div id="rombelTableWrapper"
                style="overflow-x: auto; overflow-y: auto; flex: 1; display: none; width: 100%; -webkit-overflow-scrolling: touch; border-radius: var(--radius-md, 8px); border: 1px solid var(--border-color);">
                <table class="table"
                    style="min-width: 620px; width: 100%; border-collapse: collapse; margin-bottom: 0; font-size: var(--text-sm, 0.8125rem);">
                    <thead>
                        <tr style="border-bottom: 1px solid var(--border-color);">
                            <th style="padding: 10px 14px; font-weight: 700; color: var(--text-muted);">Nama Rombel</th>
                            <th style="padding: 10px 14px; font-weight: 700; color: var(--text-muted);">Tingkat</th>
                            <th style="padding: 10px 14px; font-weight: 700; color: var(--text-muted);">Wali Kelas</th>
                            <th style="padding: 10px 14px; font-weight: 700; color: var(--text-muted);">Ruang</th>
                            <th style="padding: 10px 14px; font-weight: 700; color: var(--text-muted);">Kurikulum</th>
                            <th style="padding: 10px 14px; font-weight: 700; color: var(--text-muted); text-align: right;">
                                Jml Peserta Didik</th>
                        </tr>
                    </thead>
                    <tbody id="rombelTableBody">
                    </tbody>
                </table>
            </div>

            <div
                style="display: flex; justify-content: flex-end; margin-top: 14px; padding-top: 12px; border-top: 1px solid var(--border-color);">
                <button type="button" class="btn btn-outline" onclick="closeRombelModal()"
                    style="padding: 8px 18px; font-size: var(--text-sm, 0.8125rem);">Tutup</button>
            </div>
        </div>
    </div>

    {{-- Modal Unggah & Kelola Logo Jurusan --}}
    <div id="logoUploadModal" class="modal-backdrop"
        style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.65); z-index: 99999 !important; align-items: center; justify-content: center; backdrop-filter: blur(5px);">
        <div class="card"
            style="max-width: 520px; width: 92%; max-height: 90vh; display: flex; flex-direction: column; margin: 0; border-radius: var(--radius-xl, 16px); padding: 22px;">
            <div
                style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px; padding-bottom: 12px; border-bottom: 1px solid var(--border-color);">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <div
                        style="width: 36px; height: 36px; border-radius: var(--radius-md, 8px); background: rgba(99,102,241,0.15); display: flex; align-items: center; justify-content: center; color: var(--primary);">
                        <i class="fas fa-image"></i>
                    </div>
                    <div>
                        <h3 id="logoModalTitle"
                            style="font-size: var(--text-lg, 1.125rem); font-weight: 700; color: var(--text-color); margin: 0;">
                            Unggah Logo Jurusan
                        </h3>
                        <div id="logoModalSubtitle"
                            style="font-size: var(--text-sm, 0.8125rem); color: var(--text-muted); margin-top: 2px;">
                            -
                        </div>
                    </div>
                </div>
                <button type="button" onclick="closeLogoUploadModal()"
                    style="background: none; border: none; color: var(--text-muted); cursor: pointer; font-size: var(--text-lg, 1.125rem);" aria-label="Tutup">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <div style="overflow-y: auto; flex: 1; padding-right: 4px;">
                {{-- Info Box Persistensi & Kartu Pelajar --}}
                <div
                    style="background: rgba(99,102,241,0.06); border: 1px solid rgba(99,102,241,0.2); border-radius: var(--radius-lg, 12px); padding: 12px; margin-bottom: 16px; font-size: var(--text-sm, 0.8125rem); line-height: 1.5; color: var(--text-color);">
                    <div style="font-weight: 700; color: var(--primary); margin-bottom: 4px;">
                        <i class="fas fa-shield-halved me-1"></i> Perlindungan Dapodik & Standar Gambar:
                    </div>
                    <ul style="margin: 0; padding-left: 18px; color: var(--text-muted);">
                        <li>Logo disimpan secara <strong>persisten</strong> dan <strong>tidak akan terhapus</strong> ketika
                            melakukan tarik data Dapodik.</li>
                        <li>Wajib format <strong>PNG transparan</strong> (akan digunakan untuk watermark / latar belakang
                            kartu pelajar).</li>
                        <li>Sistem melakukan <strong>kompresi otomatis lossless</strong> sehingga file ringan tanpa merusak
                            warna & ketajaman.</li>
                    </ul>
                </div>

                {{-- Area Preview Logo --}}
                <div style="text-align: center; margin-bottom: 16px;">
                    <div style="font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); margin-bottom: 8px;">
                        Pratinjau Transparansi Logo
                    </div>
                    <div id="logoPreviewContainer"
                        style="width: 140px; height: 140px; margin: 0 auto; border-radius: var(--radius-xl, 16px); background: repeating-conic-gradient(#2a3447 0% 25%, #182030 0% 50%) 50% / 12px 12px; border: 2px solid var(--border-color); display: flex; align-items: center; justify-content: center; overflow: hidden; position: relative; box-shadow: 0 4px 16px rgba(0,0,0,0.3); cursor: pointer;"
                        onclick="if (event.target !== document.getElementById('logoFileInput')) document.getElementById('logoFileInput').click()"
                        title="Klik atau seret berkas PNG logo ke sini">
                        <img id="logoPreviewImg" src="" alt="Pratinjau Logo"
                            style="display: none; max-width: 90%; max-height: 90%; object-fit: contain; filter: drop-shadow(0 2px 4px rgba(0,0,0,0.35));">
                        <div id="logoPreviewPlaceholder"
                            style="color: var(--text-muted); font-size: var(--text-sm, 0.8125rem); padding: 10px;">
                            <i class="fas fa-cloud-arrow-up mb-2" style="font-size: var(--text-3xl, 1.875rem); opacity: 0.4;"></i>
                            <div style="font-size: var(--text-xs, 0.75rem);">Belum ada file dipilih</div>
                        </div>
                    </div>
                    <div id="logoFileSpecs"
                        style="display: none; font-size: var(--text-xs, 0.75rem); color: var(--success, #10b981); margin-top: 8px; font-weight: 600;">
                        -
                    </div>
                </div>

                {{-- Form Unggah Drag & Drop --}}
                <form id="logoUploadForm" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" id="logoUploadKode" name="kode" value="">

                    <div id="logoDropZone"
                        style="border: 2px dashed rgba(99,102,241,0.4); border-radius: var(--radius-lg, 12px); padding: 20px 14px; text-align: center; cursor: pointer; transition: all 0.2s ease; background: rgba(255,255,255,0.01);"
                        onclick="if (event.target !== document.getElementById('logoFileInput')) document.getElementById('logoFileInput').click()">
                        <i class="fas fa-file-image"
                            style="font-size: var(--text-3xl, 1.875rem); color: var(--primary); margin-bottom: 8px;"></i>
                        <div style="font-size: var(--text-base, 0.875rem); font-weight: 700; color: var(--text-color);">
                            Pilih file atau seret file PNG ke sini
                        </div>
                        <div style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted); margin-top: 4px;">
                            Hanya file <strong>.PNG</strong> (Maks. 5 MB)
                        </div>
                        <input type="file" id="logoFileInput" name="logo" accept=".png,image/png"
                            style="display: none;" onclick="event.stopPropagation()">
                    </div>
                </form>
            </div>

            <div
                style="display: flex; justify-content: space-between; align-items: center; margin-top: 16px; padding-top: 14px; border-top: 1px solid var(--border-color);">
                @if ($canDelete)
                    <button type="button" id="btnDeleteLogo" class="btn"
                        style="display: none; background: rgba(239,68,68,0.12); color: var(--danger, #ef4444); border: 1px solid rgba(239,68,68,0.3); font-size: var(--text-sm, 0.8125rem); padding: 8px 14px;"
                        onclick="handleDeleteLogo()">
                        <i class="fas fa-trash-can me-1"></i> Hapus Logo
                    </button>
                @endif
                <div style="display: flex; gap: 8px; margin-left: auto;">
                    <button type="button" class="btn btn-outline" onclick="closeLogoUploadModal()"
                        style="padding: 8px 16px; font-size: var(--text-sm, 0.8125rem);">Batal</button>
                    <button type="button" id="btnSubmitLogo" class="btn btn-primary"
                        style="padding: 8px 18px; font-size: var(--text-sm, 0.8125rem);" onclick="handleSubmitLogo()">
                        <i class="fas fa-cloud-arrow-up me-1"></i> Simpan Logo
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal Edit Singkatan Jurusan --}}
    <div id="singkatanModal" class="modal-backdrop"
        style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.65); z-index: 99999 !important; align-items: center; justify-content: center; backdrop-filter: blur(5px);">
        <div class="card" style="max-width: 480px; width: 92%; margin: 0; border-radius: var(--radius-xl, 16px); padding: 22px;">
            <div
                style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px; padding-bottom: 12px; border-bottom: 1px solid var(--border-color);">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <div
                        style="width: 36px; height: 36px; border-radius: var(--radius-md, 8px); background: rgba(99,102,241,0.15); display: flex; align-items: center; justify-content: center; color: var(--primary);">
                        <i class="fas fa-tag"></i>
                    </div>
                    <div>
                        <h3 style="font-size: var(--text-lg, 1.125rem); font-weight: 700; color: var(--text-color); margin: 0;">
                            Singkatan Kompetensi Keahlian
                        </h3>
                        <div id="singkatanModalSubtitle"
                            style="font-size: var(--text-sm, 0.8125rem); color: var(--text-muted); margin-top: 2px;">
                            -
                        </div>
                    </div>
                </div>
                <button type="button" onclick="closeSingkatanModal()"
                    style="background: none; border: none; color: var(--text-muted); cursor: pointer; font-size: var(--text-lg, 1.125rem);" aria-label="Tutup">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <form id="formSingkatanJurusan" onsubmit="event.preventDefault(); handleSaveSingkatan();">
                <input type="hidden" id="singkatanModalKode" value="">

                <div style="margin-bottom: 14px;">
                    <label
                        style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-color); margin-bottom: 6px;">
                        Nama Lengkap:
                    </label>
                    <input type="text" id="singkatanModalNama" class="form-control" readonly
                        style="width: 100%; padding: 9px 12px; background: rgba(255,255,255,0.03); color: var(--text-muted); font-size: var(--text-base, 0.875rem); border: 1px solid var(--border-color); border-radius: var(--radius-md, 8px);">
                </div>

                <div style="margin-bottom: 18px;">
                    <label for="inputSingkatanJurusan"
                        style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-color); margin-bottom: 6px;">
                        Singkatan Nama Jurusan: <span style="color: var(--danger);">*</span>
                    </label>
                    <input type="text" id="inputSingkatanJurusan" class="form-control" maxlength="30"
                        placeholder="Contoh: TKJ, DKV, TKR, ATPH, KHT..."
                        style="width: 100%; padding: 10px 14px; font-size: var(--text-base, 0.875rem); font-weight: 700; letter-spacing: 0.5px; border: 1px solid var(--border-color); border-radius: var(--radius-md, 8px);"
                        autocomplete="off">
                    <div style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted); margin-top: 5px;">
                        Singkatan ini akan digunakan pada grafik batang konsentrasi keahlian di dashboard agar ringkas dan
                        rapi. Kosongkan jika ingin menggunakan nama bawaan Dapodik.
                    </div>
                </div>

                <div
                    style="display: flex; justify-content: flex-end; gap: 8px; padding-top: 14px; border-top: 1px solid var(--border-color);">
                    <button type="button" class="btn btn-outline" onclick="closeSingkatanModal()"
                        style="padding: 8px 16px; font-size: var(--text-sm, 0.8125rem);">Batal</button>
                    <button type="submit" id="btnSaveSingkatan" class="btn btn-primary"
                        style="padding: 8px 18px; font-size: var(--text-sm, 0.8125rem);">
                        <i class="fas fa-check me-1"></i> Simpan Singkatan
                    </button>
                </div>
            </form>
        </div>
    </div>

    @push('scripts')
        <script src="{{ asset('js/kompetensi-keahlian.js') }}?v={{ filemtime(public_path('js/kompetensi-keahlian.js')) }}">
        </script>
    @endpush
@endsection
