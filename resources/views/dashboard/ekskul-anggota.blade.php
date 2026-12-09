@extends('layouts.dashboard')

@section('title', 'Anggota Ekstrakurikuler — SAE (Sistem Aplikasi Edukasi)')
@section('dash_title', 'Anggota Ekstrakurikuler')

@section('content')
    {{-- 1. Header Banner --}}
    <div class="dash-banner dash-banner--tight">
        <div class="dash-banner-head">
            <div class="dash-banner-icon dash-banner-icon--primary">
                <i class="fas fa-user-graduate"></i>
            </div>
            <div>
                <h2 class="dash-banner-title">Anggota Ekstrakurikuler</h2>
                <p class="dash-banner-desc">
                    Daftar peserta didik anggota ekstrakurikuler yang Anda bina.
                    Tambah atau hapus anggota melalui tombol <strong>Kelola Anggota</strong> pada tab Ekstrakurikuler.
                </p>
            </div>
        </div>
    </div>

    {{-- 2. Stat Grid --}}
    <div class="dash-stat-grid dash-stat-grid--dense mb-20">
        <div class="dash-stat-card">
            <div class="dash-stat-icon icon-accent"><i class="fas fa-user-graduate"></i></div>
            <div class="dash-stat-info">
                <div class="dash-stat-value">{{ number_format($stats['anggota']) }}</div>
                <div class="dash-stat-label">Total Anggota</div>
            </div>
        </div>
        <div class="dash-stat-card">
            <div class="dash-stat-icon icon-primary"><i class="fas fa-futbol"></i></div>
            <div class="dash-stat-info">
                <div class="dash-stat-value">{{ number_format($stats['ekskul']) }}</div>
                <div class="dash-stat-label">Ekstrakurikuler</div>
            </div>
        </div>
        <div class="dash-stat-card">
            <div class="dash-stat-icon icon-success"><i class="fas fa-users-rectangle"></i></div>
            <div class="dash-stat-info">
                <div class="dash-stat-value">{{ number_format($stats['kelas']) }}</div>
                <div class="dash-stat-label">Kelas Terwakili</div>
            </div>
        </div>
        <div class="dash-stat-card">
            <div class="dash-stat-icon icon-warning"><i class="fas fa-user-tie"></i></div>
            <div class="dash-stat-info">
                <div class="dash-stat-value">{{ number_format($stats['pembina']) }}</div>
                <div class="dash-stat-label">Pembina</div>
            </div>
        </div>
    </div>

    {{-- 3. Tab Navigasi Modul (Ekstrakurikuler & Anggota) --}}
    <div class="periode-nav-wrapper" style="margin-bottom: 20px;">
        <div class="periode-nav-desktop">
            <a href="{{ route('dashboard.ekskul.index') }}" class="periode-nav-tab">
                <i class="fas fa-futbol"></i> Ekstrakurikuler
            </a>
            <a href="{{ route('dashboard.ekskul.anggota.index') }}" class="periode-nav-tab active">
                <i class="fas fa-user-graduate"></i> Anggota
            </a>
        </div>
        <div class="periode-nav-mobile">
            <div class="periode-mobile-select-box" style="margin-bottom: 0;">
                <label><i class="fas fa-filter text-primary me-1"></i> Pilih Kategori:</label>
                <select class="periode-mobile-select form-select"
                    onchange="if(this.value) window.location.href=this.value;">
                    <option value="{{ route('dashboard.ekskul.index') }}">Ekstrakurikuler</option>
                    <option value="{{ route('dashboard.ekskul.anggota.index') }}" selected>Anggota</option>
                </select>
            </div>
        </div>
    </div>

    {{-- 4. Datatable Anggota --}}
    <div class="card datatable-card-wrapper">
        <div class="datatable-toolbar">
            <div class="table-toolbar-row">
                <div class="table-toolbar-col">
                    <div class="toolbar-entries">
                        <label for="perPageSelect" style="margin: 0;">Tampilkan</label>
                        <select id="perPageSelect" name="perPage" class="per-page-select" style="height: 38px;">
                            @foreach ([10, 15, 25, 50, 100] as $n)
                                <option value="{{ $n }}" {{ $perPage == $n ? 'selected' : '' }}>{{ $n }}</option>
                            @endforeach
                        </select>
                        <span>entri</span>
                    </div>

                    <select id="filterEkskul" name="ekskul_id" class="toolbar-filter-select"
                        style="height: 38px; min-width: 180px;">
                        <option value="">Semua Ekstrakurikuler</option>
                        @foreach ($ekskulList as $e)
                            <option value="{{ $e->id }}" {{ $ekskulId == $e->id ? 'selected' : '' }}>
                                {{ $e->nama_ekskul }}</option>
                        @endforeach
                    </select>

                    @if ($q || $ekskulId)
                        <a href="{{ route('dashboard.ekskul.anggota.index') }}" class="btn btn-outline btn-reset-filter"
                            style="width: 38px; height: 38px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: var(--radius-md, 8px);"
                            title="Reset filter" data-live-reset>
                            <i class="fas fa-undo"></i>
                        </a>
                    @endif
                </div>

                <div class="live-search-wrap" style="height: 38px;">
                    <i class="fas fa-search search-icon"></i>
                    <input type="text" id="liveSearch" name="q" placeholder="Cari nama / NISN / ekskul..."
                        value="{{ $q }}" autocomplete="off">
                    <button type="button" id="clearSearch" class="clear-search {{ $q ? 'visible' : '' }}"
                        title="Hapus pencarian"><i class="fas fa-times"></i></button>
                </div>
            </div>
        </div>

        <div class="table-responsive-stack" style="overflow-x: auto; width: 100%;">
            <table class="table table-pd" style="width: 100%; border-collapse: collapse; margin-bottom: 0;">
                <thead>
                    <tr style="border-bottom: 1px solid var(--border-color);">
                        <th
                            style="padding: 12px 14px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; width: 48px; text-align: center;">
                            No</th>
                        <th
                            style="padding: 12px 18px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; min-width: 200px;">
                            Nama Anggota</th>
                        <th
                            style="padding: 12px 16px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; width: 160px;">
                            NISN / NIPD</th>
                        <th
                            style="padding: 12px 16px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; min-width: 130px;">
                            Kelas</th>
                        <th
                            style="padding: 12px 16px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; min-width: 160px;">
                            Ekstrakurikuler</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($list as $index => $item)
                        @php $rowNum = ($list->currentPage() - 1) * $list->perPage() + $index + 1; @endphp
                        <tr style="border-bottom: 1px solid var(--border-color);">
                            <td style="padding: 12px 14px; text-align: center; color: var(--text-muted); font-weight: 700;"
                                data-label="No">{{ $rowNum }}</td>
                            <td style="padding: 12px 18px; font-weight: 700; color: var(--text-color);"
                                data-label="Nama Anggota">{{ $item->nama ?: '-' }}</td>
                            <td style="padding: 12px 16px; font-size: var(--text-sm, 0.8125rem); font-family: monospace; color: var(--text-color);"
                                data-label="NISN/NIPD">
                                {{ $item->nisn ?: '-' }}
                                @if ($item->nipd)
                                    <div style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted);">NIPD: {{ $item->nipd }}</div>
                                @endif
                            </td>
                            <td style="padding: 12px 16px; font-size: var(--text-sm, 0.8125rem);" data-label="Kelas">
                                {{ $item->nama_rombel ?: '-' }}
                            </td>
                            <td style="padding: 12px 16px; font-size: var(--text-sm, 0.8125rem);" data-label="Ekstrakurikuler">
                                <div style="font-weight: 600; color: var(--text-color);">{{ $item->nama_ekskul }}</div>
                                <span class="badge badge-outline"
                                    style="font-size: var(--text-xs, 0.75rem); padding: 2px 7px; margin-top: 2px;">{{ $item->jenis }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="table-empty-cell">
                                <div class="table-empty-icon"><i class="fas fa-folder-open"></i></div>
                                <div>Belum ada anggota ekstrakurikuler.</div>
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
@endsection
