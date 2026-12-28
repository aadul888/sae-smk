    <!-- 1. Header Banner & Actions -->
    <div class="dash-banner">
        <div>
                <div>
                <h2 style="font-size: var(--text-xl, 1.25rem); font-weight: 800; color: var(--text-color); margin: 0;">
                        Kedisiplinan Siswa
                    </h2>
                <p style="margin: 2px 0 0 0; font-size: var(--text-sm, 0.8125rem); color: var(--text-muted);">
                        Tata tertib, poin pelanggaran, dan pembinaan.
                    </p>
            </div>
        </div>

        <div class="dash-banner-actions" style="display: flex; gap: 8px; align-items: center; flex-wrap: wrap;">
            @if ($canCreate)
                @if ($activeTab === 'tata_tertib')
                    <button type="button" class="btn btn-outline" id="btnOpenImportTatibModal" title="Import Aturan Tata Tertib (Excel/CSV)"
                        style="width: 38px; height: 38px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: var(--radius-md, 8px);">
                        <i class="fas fa-file-excel text-success"></i>
                    </button>
                    <button type="button" class="btn btn-primary" id="btnOpenTataTertibModal" title="Tambah Aturan Tata Tertib"
                        style="width: 38px; height: 38px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: var(--radius-md, 8px);">
                        <i class="fas fa-plus"></i>
                    </button>
                @else
                    <button type="button" class="btn btn-outline" id="btnOpenTataTertibModal" title="Tambah Aturan Tata Tertib"
                        style="width: 38px; height: 38px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: var(--radius-md, 8px);">
                        <i class="fas fa-book-bookmark text-primary"></i>
                    </button>
                    <button type="button" class="btn btn-primary" id="btnOpenPoinModal" title="Catat Pelanggaran Poin Siswa"
                        style="width: 38px; height: 38px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: var(--radius-md, 8px); background: var(--danger, #ef4444); border-color: var(--danger, #ef4444);">
                        <i class="fas fa-triangle-exclamation"></i>
                    </button>
                    <button type="button" class="btn btn-outline" id="btnOpenPembinaanModal"
                        title="Catat Sesi Pembinaan Konseling"
                        style="width: 38px; height: 38px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: var(--radius-md, 8px);">
                        <i class="fas fa-user-doctor text-success"></i>
                    </button>
                    <button type="button" class="btn btn-outline" id="btnOpenPanggilanModal"
                        title="Terbitkan Surat Panggilan Wali"
                        style="width: 38px; height: 38px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: var(--radius-md, 8px);">
                        <i class="fas fa-envelope-open-text text-warning"></i>
                    </button>
                @endif
            @endif
        </div>
    </div>

    <!-- 2. Stat Grid Baku SAE (4 Kolom Desktop, 2 Kolom Tablet/Mobile) -->
    <div class="dash-stat-grid kedisiplinan-stat-grid">
        <div class="dash-stat-card">
            <div class="dash-stat-icon" style="background: rgba(59,130,246,0.12); color: var(--primary-hover, #2563eb);">
                <i class="fas fa-list-check"></i>
            </div>
            <div class="dash-stat-info">
                <div class="dash-stat-value">{{ number_format($stats['total_aturan'] ?? 0) }}</div>
                <div class="dash-stat-label">Aturan Tata Tertib</div>
            </div>
        </div>
        <div class="dash-stat-card">
            <div class="dash-stat-icon" style="background: rgba(239,68,68,0.12); color: var(--danger, #ef4444);">
                <i class="fas fa-triangle-exclamation"></i>
            </div>
            <div class="dash-stat-info">
                <div class="dash-stat-value">{{ number_format($stats['total_pelanggaran'] ?? 0) }}</div>
                <div class="dash-stat-label">Kasus Pelanggaran</div>
            </div>
        </div>
        <div class="dash-stat-card">
            <div class="dash-stat-icon" style="background: rgba(16,185,129,0.12); color: var(--success, #10b981);">
                <i class="fas fa-user-doctor"></i>
            </div>
            <div class="dash-stat-info">
                <div class="dash-stat-value">{{ number_format($stats['total_pembinaan'] ?? 0) }}</div>
                <div class="dash-stat-label">Sesi Pembinaan</div>
            </div>
        </div>
        <div class="dash-stat-card">
            <div class="dash-stat-icon" style="background: rgba(245,158,11,0.12); color: var(--warning, #f59e0b);">
                <i class="fas fa-envelope-open-text"></i>
            </div>
            <div class="dash-stat-info">
                <div class="dash-stat-value">{{ number_format($stats['total_panggilan'] ?? 0) }}</div>
                <div class="dash-stat-label">Panggilan Ortu</div>
            </div>
        </div>
    </div>

    <!-- 3. Navigation Tabs Wrapper (Urutan SOP: Rekap -> Tata Tertib -> Poin & Sanggah -> Pembinaan -> Pemanggilan -> Tindak Lanjut -> Riwayat) -->
    <div class="periode-nav-wrapper" style="margin-bottom: 20px;">
        <div class="periode-nav-desktop">
            <a href="{{ route('dashboard.kesiswaan.kedisiplinan.index', ['tab' => 'rekap']) }}"
                class="periode-nav-tab {{ $activeTab === 'rekap' ? 'active' : '' }}">
                <i class="fas fa-chart-pie"></i> Rekapitulasi &amp; Analisis
            </a>
            <a href="{{ route('dashboard.kesiswaan.kedisiplinan.index', ['tab' => 'tata_tertib']) }}"
                class="periode-nav-tab {{ $activeTab === 'tata_tertib' ? 'active' : '' }}">
                <i class="fas fa-book-bookmark"></i> Tata Tertib
                <span class="badge badge-secondary" style="font-size: var(--text-2xs, 0.65rem); margin-left: 4px;">{{ $stats['total_aturan'] ?? 0 }}</span>
            </a>
            <a href="{{ route('dashboard.kesiswaan.kedisiplinan.index', ['tab' => 'poin']) }}"
                class="periode-nav-tab {{ $activeTab === 'poin' ? 'active' : '' }}">
                <i class="fas fa-triangle-exclamation"></i> Poin &amp; Sanggah
                @if (($stats['total_pending'] ?? 0) > 0)
                    <span class="badge badge-warning" style="font-size: var(--text-2xs, 0.65rem); margin-left: 4px;">{{ $stats['total_pending'] }}</span>
                @endif
            </a>
            <a href="{{ route('dashboard.kesiswaan.kedisiplinan.index', ['tab' => 'pembinaan']) }}"
                class="periode-nav-tab {{ $activeTab === 'pembinaan' ? 'active' : '' }}">
                <i class="fas fa-user-doctor"></i> Pembinaan
                <span class="badge badge-secondary" style="font-size: var(--text-2xs, 0.65rem); margin-left: 4px;">{{ $stats['total_pembinaan'] ?? 0 }}</span>
            </a>
            <a href="{{ route('dashboard.kesiswaan.kedisiplinan.index', ['tab' => 'pemanggilan']) }}"
                class="periode-nav-tab {{ $activeTab === 'pemanggilan' ? 'active' : '' }}">
                <i class="fas fa-envelope-open-text"></i> Pemanggilan Wali
                @if (($stats['total_lewat_sanggah'] ?? 0) > 0)
                    <span class="badge badge-danger" style="font-size: var(--text-2xs, 0.65rem); margin-left: 4px;" title="Perlu Pemanggilan Ortu (Lewat 7 Hari Sanggah)">{{ $stats['total_lewat_sanggah'] }}</span>
                @endif
            </a>
            <a href="{{ route('dashboard.kesiswaan.kedisiplinan.index', ['tab' => 'tindak_lanjut']) }}"
                class="periode-nav-tab {{ $activeTab === 'tindak_lanjut' ? 'active' : '' }}">
                <i class="fas fa-scale-balanced"></i> Tindak Lanjut
                @if (($stats['total_tindak_lanjut'] ?? 0) > 0)
                    <span class="badge badge-danger" style="font-size: var(--text-2xs, 0.65rem); margin-left: 4px;" title="Kasus Eskalasi SOP">{{ $stats['total_tindak_lanjut'] }}</span>
                @endif
            </a>
            <a href="{{ route('dashboard.kesiswaan.kedisiplinan.index', ['tab' => 'riwayat']) }}"
                class="periode-nav-tab {{ $activeTab === 'riwayat' ? 'active' : '' }}">
                <i class="fas fa-clock-rotate-left"></i> Riwayat Pelanggaran
                <span class="badge badge-success" style="font-size: var(--text-2xs, 0.65rem); margin-left: 4px;">{{ $stats['total_disanggah'] ?? 0 }} Selesai</span>
            </a>
        </div>

        {{-- Mobile Responsive Dropdown Switcher (Mode HP: Hanya Dropdown) --}}
        <div class="periode-nav-mobile">
            <div class="periode-mobile-select-box" style="margin-bottom: 0;">
                <label><i class="fas fa-layer-group text-primary me-1"></i> Pilih Alur Kedisiplinan:</label>
                <select class="periode-mobile-select form-select"
                    onchange="if(this.value) window.location.href=this.value;"
                    style="font-size: var(--text-base, 0.875rem); height: 42px; border-radius: var(--radius-md, 8px);">
                    <option value="{{ route('dashboard.kesiswaan.kedisiplinan.index', ['tab' => 'rekap']) }}"
                        {{ $activeTab === 'rekap' ? 'selected' : '' }}>
                        Rekapitulasi &amp; Analisis
                    </option>
                    <option value="{{ route('dashboard.kesiswaan.kedisiplinan.index', ['tab' => 'tata_tertib']) }}"
                        {{ $activeTab === 'tata_tertib' ? 'selected' : '' }}>
                        Tata Tertib ({{ $stats['total_aturan'] ?? 0 }} Aturan)
                    </option>
                    <option value="{{ route('dashboard.kesiswaan.kedisiplinan.index', ['tab' => 'poin']) }}"
                        {{ $activeTab === 'poin' ? 'selected' : '' }}>
                        Poin &amp; Sanggah {{ ($stats['total_pending'] ?? 0) > 0 ? '(' . $stats['total_pending'] . ' Pending)' : '' }}
                    </option>
                    <option value="{{ route('dashboard.kesiswaan.kedisiplinan.index', ['tab' => 'pembinaan']) }}"
                        {{ $activeTab === 'pembinaan' ? 'selected' : '' }}>
                        Sesi Pembinaan Konseling ({{ $stats['total_pembinaan'] ?? 0 }})
                    </option>
                    <option value="{{ route('dashboard.kesiswaan.kedisiplinan.index', ['tab' => 'pemanggilan']) }}"
                        {{ $activeTab === 'pemanggilan' ? 'selected' : '' }}>
                        Pemanggilan Orang Tua / Wali {{ ($stats['total_lewat_sanggah'] ?? 0) > 0 ? '(' . $stats['total_lewat_sanggah'] . ' Perlu)' : '' }}
                    </option>
                    <option value="{{ route('dashboard.kesiswaan.kedisiplinan.index', ['tab' => 'tindak_lanjut']) }}"
                        {{ $activeTab === 'tindak_lanjut' ? 'selected' : '' }}>
                        Tindak Lanjut SOP {{ ($stats['total_tindak_lanjut'] ?? 0) > 0 ? '(' . $stats['total_tindak_lanjut'] . ' Kasus)' : '' }}
                    </option>
                    <option value="{{ route('dashboard.kesiswaan.kedisiplinan.index', ['tab' => 'riwayat']) }}"
                        {{ $activeTab === 'riwayat' ? 'selected' : '' }}>
                        Riwayat Pelanggaran ({{ $stats['total_disanggah'] ?? 0 }} Selesai)
                    </option>
                </select>
            </div>
        </div>
    </div>

    <!-- Unified Datatable Kedisiplinan Siswa (Toolbar + Table + Pagination dalam 1 Card Terpadu) -->
    <div class="card datatable-card-wrapper" id="tableDataContainer">
        <!-- 1. Toolbar Header (Entries, Filters & Live Search) -->
        <div class="datatable-toolbar">
            <div style="display: flex; flex-wrap: wrap; gap: 12px; justify-content: space-between; align-items: center;">
                <div style="display: flex; flex-wrap: wrap; gap: 10px; align-items: center;">
                    @if ($activeTab !== 'rekap')
                        <div class="toolbar-entries">
                            <label for="perPageSelect" style="margin: 0;">Tampilkan</label>
                            <select id="perPageSelect" name="perPage" class="per-page-select" style="height: 38px;">
                                @foreach ([10, 15, 25, 50, 100] as $n)
                                    <option value="{{ $n }}" {{ ($perPage ?? 25) == $n ? 'selected' : '' }}>
                                        {{ $n }}</option>
                                @endforeach
                            </select>
                            <span>entri</span>
                        </div>
                    @else
                        <div style="font-weight: 700; font-size: var(--text-sm, 0.8125rem); color: var(--text-muted); display: flex; align-items: center; gap: 6px;">
                            <i class="fas fa-chart-pie" style="color: var(--primary);"></i> Ringkasan Analitik &amp; Leaderboard Kedisiplinan
                        </div>
                    @endif

                    @if ($activeTab === 'poin')
                        <select id="filterStatus" name="status" class="toolbar-filter-select" style="height: 38px;">
                            <option value="">Semua Status Tindak Lanjut</option>
                            <option value="pending" {{ ($status ?? '') === 'pending' ? 'selected' : '' }}>Pending</option>
                            <option value="proses" {{ ($status ?? '') === 'proses' ? 'selected' : '' }}>Proses</option>
                            <option value="selesai" {{ ($status ?? '') === 'selesai' ? 'selected' : '' }}>Selesai</option>
                        </select>
                    @endif

                    @if ($activeTab === 'tata_tertib')
                        <select id="filterTingkat" name="tingkat" class="toolbar-filter-select" style="height: 38px;">
                            <option value="">Semua Tingkat (Ringan / Sedang / Berat)</option>
                            <option value="ringan" {{ ($tingkat ?? '') === 'ringan' ? 'selected' : '' }}>Ringan</option>
                            <option value="sedang" {{ ($tingkat ?? '') === 'sedang' ? 'selected' : '' }}>Sedang</option>
                            <option value="berat" {{ ($tingkat ?? '') === 'berat' ? 'selected' : '' }}>Berat</option>
                        </select>

                        <select id="filterKategori" name="kategori" class="toolbar-filter-select" style="height: 38px;">
                            <option value="">Semua Kategori</option>
                            <option value="kerapian" {{ ($kategori ?? '') === 'kerapian' ? 'selected' : '' }}>Kerapian</option>
                            <option value="kehadiran" {{ ($kategori ?? '') === 'kehadiran' ? 'selected' : '' }}>Kehadiran</option>
                            <option value="perilaku" {{ ($kategori ?? '') === 'perilaku' ? 'selected' : '' }}>Perilaku</option>
                            <option value="larangan_berat" {{ ($kategori ?? '') === 'larangan_berat' ? 'selected' : '' }}>Larangan Berat</option>
                        </select>
                    @endif

                    @if (!empty($q) || !empty($status) || !empty($kategori) || !empty($tingkat))
                        <a href="{{ route('dashboard.kesiswaan.kedisiplinan.index', ['tab' => $activeTab]) }}"
                            class="btn btn-outline btn-reset-filter"
                            style="width: 38px; height: 38px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: var(--radius-md, 8px);"
                            title="Reset filter" data-live-reset>
                            <i class="fas fa-undo"></i>
                        </a>
                    @endif
                </div>

                <div class="live-search-wrap" style="height: 38px;">
                    <i class="fas fa-search search-icon"></i>
                    <input type="text" id="liveSearch" name="q"
                        placeholder="Cari siswa / nomor / pelanggaran..." value="{{ $q ?? '' }}"
                        autocomplete="off">
                    <button type="button" id="clearSearch" class="clear-search {{ !empty($q) ? 'visible' : '' }}"
                        title="Hapus pencarian">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </div>
        </div>

        <!-- 2. Content Sesuai Tab -->
