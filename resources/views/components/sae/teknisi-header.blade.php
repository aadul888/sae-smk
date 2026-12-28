@props([
    'bannerTitle' => 'Modul Teknisi',
    'bannerDesc' => '',
    'bannerIcon' => 'fas fa-tools',
    'bannerColor' => 'var(--primary, #3b82f6)',
    'createRoute' => null,
    'cetakRoute' => null,
    'importModalId' => null,
    'filterRoute' => '#',
    'modalId' => 'modalCreate',
    'statCards' => [],
    'perPage' => 15,
    'search' => '',
    'showSearch' => true,
    'canCreate' => false,
    'canImport' => false,
    'canDelete' => false,
    'bulkModul' => null,
    'cetakPeriode' => false,
    'cetakParams' => [],
    'cetakTipe' => ['minggu', 'bulan', 'triwulan', 'semester', 'tahun'],
])

@php
    $perPage = $perPage ?: 15;

    // Tautan tindak lanjut antar menu Teknisi (bila halaman ini punya relasi),
    // otomatis dari TeknisiModuleRegistry::relationFor — tanpa menyunting view.
    $teknisiRelation = $teknisiRelation ?? null;
    if ($teknisiRelation === null && str_contains((string) request()->route()->getName(), 'teknisi')) {
        $teknisiRelation = \App\Support\TeknisiModuleRegistry::relationFor(
            request()->route()->getName(),
            request()->route('modul')
        );
    }
@endphp

@include('dashboard.laboran.partials.header-actions')

<div class="dash-content-inner">
    <!-- 1. Header Banner & Actions -->
    <div class="dash-banner">
        <div>
            <h2 style="font-size: var(--text-xl, 1.25rem); font-weight: 800; color: var(--text-color); margin: 0;">
                {{ $bannerTitle }}
            </h2>
            <p style="margin: 2px 0 0 0; font-size: var(--text-sm, 0.8125rem); color: var(--text-muted);">
                {{ $bannerDesc }}
            </p>
        </div>

        <div class="dash-banner-actions dash-banner-access">
            @if ($teknisiRelation)
                <a href="{{ route($teknisiRelation['route'], $teknisiRelation['params'] ?? []) }}"
                    class="btn btn-outline" title="{{ $teknisiRelation['label'] }}" aria-label="{{ $teknisiRelation['label'] }}">
                    <i class="fas fa-arrow-right-long"></i>
                </a>
            @endif
            @if ($cetakRoute)
                @if ($cetakPeriode)
                    <x-sae.cetak-periode :route="$cetakRoute" :params="$cetakParams" :tipe="$cetakTipe"
                        judul="Cetak Dokumen (pilih periode)" />
                @else
                    <a href="{{ $cetakRoute }}" target="_blank" class="btn btn-outline"
                        title="Cetak Dokumen" aria-label="Cetak Dokumen">
                        <i class="fas fa-print"></i>
                    </a>
                @endif
            @endif
            @if ($createRoute && $canCreate)
                <button type="button" class="btn btn-primary" data-modal-open="{{ $modalId }}"
                    title="Tambah Data Baru" aria-label="Tambah Data Baru">
                    <i class="fas fa-plus"></i>
                </button>
            @endif
            @if ($importModalId && $canImport)
                <button type="button" class="btn btn-outline" data-modal-open="{{ $importModalId }}"
                    title="Import Excel" aria-label="Import Excel">
                    <i class="fas fa-file-excel text-success"></i>
                </button>
            @endif
        </div>
    </div>

    <!-- 2. Stat Grid -->
    @if (!empty($statCards))
        <div class="dash-stat-grid" style="margin-bottom: 20px;">
            @foreach ($statCards as $card)
                <div class="dash-stat-card">
                    <div class="dash-stat-icon"
                        style="background: {{ $card['bg'] ?? 'rgba(59,130,246,0.12)' }}; color: {{ $card['color'] ?? 'var(--primary, #3b82f6)' }};">
                        <i class="{{ $card['icon'] ?? 'fas fa-chart-simple' }}"></i>
                    </div>
                    <div class="dash-stat-info">
                        <div class="dash-stat-value">{{ $card['value'] ?? 0 }}</div>
                        <div class="dash-stat-label">{{ $card['label'] ?? '' }}</div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    {{-- 2b. Navigasi tab halaman (opsional) — DI BAWAH stat grid / kartu,
         tepat sebelum blok konten. Dilarang menaruh tab di atas banner. --}}
    @isset($tabnav)
        {{ $tabnav }}
    @endisset

    <!-- 3. Datatable -->
    <div class="card datatable-card-wrapper" id="tableDataContainer">
        <div class="datatable-toolbar">
            <form method="GET" action="{{ $filterRoute }}" id="filterForm" style="margin: 0;">
                <div
                    style="display: flex; flex-wrap: wrap; gap: 12px; justify-content: space-between; align-items: center;">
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

                        {{ $filter ?? '' }}

                        @if (($search ?? '') !== '')
                            <a href="{{ $filterRoute }}" class="btn btn-outline btn-reset-filter"
                                style="width: 38px; height: 38px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: var(--radius-md, 8px);"
                                title="Reset filter" data-live-reset><i class="fas fa-undo"></i></a>
                        @endif

                        @if ($bulkModul && $canDelete)
                            <button type="button" class="btn btn-outline" data-teknisi-bulk-delete
                                data-modul="{{ $bulkModul }}" data-endpoint="{{ route('dashboard.teknisi.bulk-delete') }}"
                                style="width: 38px; height: 38px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: var(--radius-md, 8px);"
                                title="Hapus data terpilih" aria-label="Hapus data terpilih">
                                <i class="fas fa-trash-alt" style="color: var(--danger, #ef4444);"></i>
                            </button>
                        @endif
                    </div>

                    @if ($showSearch)
                        <div class="live-search-wrap" style="height: 38px;">
                            <i class="fas fa-search search-icon"></i>
                            <input type="text" name="q" id="liveSearch" value="{{ $search }}"
                                placeholder="Cari data..." autocomplete="off">
                            <button type="button" id="clearSearch"
                                class="clear-search {{ !empty($search) ? 'visible' : '' }}" title="Hapus pencarian">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                    @endif
                </div>
            </form>
        </div>

        <div class="table-responsive-stack" style="overflow-x: auto; width: 100%;">
            <table class="table table-pd" style="width: 100%; border-collapse: collapse; margin-bottom: 0;">
                {{ $slot }}
            </table>
        </div>

        @isset($pagination)
            <div class="datatable-footer">
                {{ $pagination }}
            </div>
        @endisset
    </div>
</div>

@if ($bulkModul)
    @once
        @push('scripts')
            <script
                src="{{ asset('js/teknisi-bulk.js') }}?v={{ file_exists(public_path('js/teknisi-bulk.js')) ? filemtime(public_path('js/teknisi-bulk.js')) : time() }}">
            </script>
        @endpush
    @endonce
@endif
