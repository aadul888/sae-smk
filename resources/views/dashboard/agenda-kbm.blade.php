@extends('layouts.dashboard')

@section('title', 'Jurnal & Agenda KBM — SAE')
@section('dash_title', 'Jurnal & Agenda KBM')

@section('content')
    <!-- 1. Header Banner & Actions -->
    <div class="dash-banner"
        style="display: flex; align-items: center; justify-content: space-between; gap: 14px; flex-wrap: wrap; margin-bottom: 20px;">
        <div style="display: flex; align-items: center; gap: 12px;">
            <div
                style="width: 44px; height: 44px; border-radius: var(--radius-lg, 12px); background: rgba(99,102,241,0.12); color: var(--primary); display: flex; align-items: center; justify-content: center; font-size: var(--text-xl, 1.25rem); flex-shrink: 0;">
                <i class="fas fa-book-open-reader"></i>
            </div>
            <div>
                <h2 style="font-size: var(--text-xl, 1.25rem); font-weight: 800; color: var(--text-color); margin: 0 0 2px 0;">
                    Jurnal &amp; Agenda KBM
                </h2>
                <p style="color: var(--text-muted); font-size: var(--text-sm, 0.8125rem); margin: 0;">
                    Dokumentasi materi, tujuan pembelajaran &amp; penugasan kelas.
                </p>
            </div>
        </div>

        <div class="dash-banner-actions" style="display: flex; gap: 8px; align-items: center; flex-wrap: wrap;">
            <a href="{{ route('dashboard.agenda-kbm.cetak', request()->all()) }}" target="_blank" class="btn btn-outline"
                title="Cetak Jurnal KBM"
                style="width: 38px; height: 38px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: var(--radius-md, 8px); font-size: var(--text-md, 1rem); text-decoration: none;">
                <i class="fas fa-print text-primary"></i>
            </a>

            @if ($canCreate)
                <button type="button" class="btn btn-primary"
                    style="width: 38px; height: 38px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: var(--radius-md, 8px); font-size: var(--text-md, 1rem);"
                    id="btnOpenCreateAgenda" title="Tambah Agenda KBM">
                    <i class="fas fa-plus"></i>
                </button>
            @endif
        </div>
    </div>

    <!-- 2. Flash Messages -->
    @if (session('success'))
        <div
            style="background: rgba(16,185,129,0.12); border: 1px solid rgba(16,185,129,0.3); color: var(--success, #10b981); padding: 10px 14px; border-radius: var(--radius-lg, 12px); margin-bottom: 16px; font-size: var(--text-base, 0.875rem); display: flex; align-items: center; gap: 8px;">
            <i class="fas fa-check-circle"></i>
            <div>{{ session('success') }}</div>
        </div>
    @endif
    @if (session('error'))
        <div
            style="background: rgba(239,68,68,0.12); border: 1px solid rgba(239,68,68,0.3); color: var(--danger, #ef4444); padding: 10px 14px; border-radius: var(--radius-lg, 12px); margin-bottom: 16px; font-size: var(--text-base, 0.875rem); display: flex; align-items: center; gap: 8px;">
            <i class="fas fa-circle-exclamation"></i>
            <div>{{ session('error') }}</div>
        </div>
    @endif

    <!-- 3. Stat Grid Baku SAE (Minimalis & Compact) -->
    <div class="dash-stat-grid" style="grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); margin-bottom: 20px;">
        <div class="dash-stat-card">
            <div class="dash-stat-icon" style="background: rgba(16,185,129,0.12); color: var(--success, #10b981);">
                <i class="fas fa-calendar-days"></i>
            </div>
            <div class="dash-stat-info">
                <div class="dash-stat-value" style="color: var(--success, #10b981);">{{ number_format($stats['hari_efektif'] ?? 0) }} <span
                        style="font-size: var(--text-xs, 0.75rem); font-weight: 500;">Hari</span></div>
                <div class="dash-stat-label">HEB Bulan Ini (Jalan: {{ $stats['hari_efektif_berjalan'] ?? 0 }})</div>
            </div>
        </div>
        <div class="dash-stat-card">
            <div class="dash-stat-icon" style="background: rgba(99,102,241,0.12); color: var(--primary);">
                <i class="fas fa-book-bookmark"></i>
            </div>
            <div class="dash-stat-info">
                <div class="dash-stat-value">{{ number_format($stats['total'] ?? 0) }}</div>
                <div class="dash-stat-label">Total Agenda</div>
            </div>
        </div>
        <div class="dash-stat-card">
            <div class="dash-stat-icon" style="background: rgba(16,185,129,0.12); color: var(--success, #10b981);">
                <i class="fas fa-check-double"></i>
            </div>
            <div class="dash-stat-info">
                <div class="dash-stat-value">{{ number_format($stats['terlaksana'] ?? 0) }}</div>
                <div class="dash-stat-label">Terlaksana</div>
            </div>
        </div>
        <div class="dash-stat-card">
            <div class="dash-stat-icon" style="background: rgba(245,158,11,0.12); color: var(--warning, #f59e0b);">
                <i class="fas fa-hourglass-half"></i>
            </div>
            <div class="dash-stat-info">
                <div class="dash-stat-value">{{ number_format($stats['sebagian'] ?? 0) }}</div>
                <div class="dash-stat-label">Sebagian</div>
            </div>
        </div>
        <div class="dash-stat-card">
            <div class="dash-stat-icon" style="background: rgba(239,68,68,0.12); color: var(--danger, #ef4444);">
                <i class="fas fa-clock-rotate-left"></i>
            </div>
            <div class="dash-stat-info">
                <div class="dash-stat-value">{{ number_format($stats['tertunda'] ?? 0) }}</div>
                <div class="dash-stat-label">Tertunda</div>
            </div>
        </div>
        <div class="dash-stat-card">
            <div class="dash-stat-icon" style="background: rgba(6,182,212,0.12); color: var(--accent);">
                <i class="fas fa-chart-pie"></i>
            </div>
            <div class="dash-stat-info">
                <div class="dash-stat-value" style="color: var(--accent);">{{ $stats['persen'] ?? 0 }}%</div>
                <div class="dash-stat-label">% Terlaksana</div>
            </div>
        </div>
    </div>

    @php
        $isHariLiburAgenda = ($statusHariIni['is_libur'] ?? false) || ($statusHariIni['libur_gtk'] ?? false);
    @endphp
    @if ($isHariLiburAgenda || !empty($agendaHariIni))
        <!-- Banner Peringatan / Info Kalender Pendidikan Hari Ini -->
        <div class="card"
            style="padding: 12px 18px; margin-bottom: 20px; border-radius: var(--radius-lg, 12px); border: 1px solid {{ $isHariLiburAgenda ? 'rgba(239,68,68,0.3)' : 'rgba(99,102,241,0.3)' }}; background: {{ $isHariLiburAgenda ? 'rgba(239,68,68,0.06)' : 'rgba(99,102,241,0.06)' }}; display: flex; align-items: center; justify-content: space-between; gap: 14px; flex-wrap: wrap;">
            <div style="display: flex; align-items: center; gap: 12px;">
                <div
                    style="width: 38px; height: 38px; border-radius: var(--radius-lg, 12px); background: {{ $isHariLiburAgenda ? 'rgba(239,68,68,0.15)' : 'rgba(99,102,241,0.15)' }}; color: {{ $isHariLiburAgenda ? '#ef4444' : 'var(--primary)' }}; display: flex; align-items: center; justify-content: center; font-size: var(--text-lg, 1.125rem); flex-shrink: 0;">
                    <i class="fas {{ $isHariLiburAgenda ? 'fa-umbrella-beach' : 'fa-calendar-star' }}"></i>
                </div>
                <div>
                    <div style="font-size: var(--text-base, 0.875rem); font-weight: 700; color: var(--text-color);">
                        @if ($isHariLiburAgenda)
                            <span style="color: var(--danger, #ef4444);">Informasi Kalender: Hari Ini Libur Sekolah</span>
                            <span class="badge"
                                style="background: var(--danger, #ef4444); color: #fff; font-size: var(--text-xs, 0.75rem); padding: 2px 7px; margin-left: 6px;">KBM
                                Off</span>
                        @else
                            <span style="color: var(--primary);">Agenda Khusus Kalender Pendidikan</span>
                        @endif
                    </div>
                    <div style="font-size: var(--text-sm, 0.8125rem); color: var(--text-muted); margin-top: 2px;">
                        @if (!empty($agendaHariIni))
                            <strong>{{ $agendaHariIni->nama_agenda }}</strong>
                            @if ($agendaHariIni->keterangan)
                                &mdash; {{ $agendaHariIni->keterangan }}
                            @endif
                        @else
                            {{ $statusHariIni['keterangan'] ?? 'Kegiatan KBM reguler disesuaikan dengan kalender pendidikan.' }}
                        @endif
                    </div>
                </div>
            </div>
            <div>
                <a href="{{ route('dashboard.kalender-pendidikan.index') }}" class="btn btn-outline"
                    style="padding: 6px 12px; font-size: var(--text-sm, 0.8125rem);">
                    <i class="fas fa-calendar-alt me-1"></i> Detail Kalender
                </a>
            </div>
        </div>
    @endif

    <!-- Unified Datatable Agenda KBM (Toolbar + Table + Pagination dalam 1 Card Terpadu) -->
    <div class="card datatable-card-wrapper" id="tableDataContainer">
        <!-- 1. Toolbar Header (Entries, Filters & Live Search) -->
        <div class="datatable-toolbar">
            <div
                style="display: flex; flex-wrap: gap: 12px; justify-content: space-between; align-items: center; flex-wrap: wrap;">
                <div style="display: flex; flex-wrap: wrap; gap: 10px; align-items: center;">
                    <div class="toolbar-entries">
                        <label for="perPageSelect" style="margin: 0;">Tampilkan</label>
                        <select id="perPageSelect" name="per_page" class="per-page-select" style="height: 38px;">
                            @foreach ([10, 15, 25, 50, 100] as $n)
                                <option value="{{ $n }}" {{ request('per_page', 15) == $n ? 'selected' : '' }}>
                                    {{ $n }}</option>
                            @endforeach
                        </select>
                        <span>entri</span>
                    </div>

                    <!-- Filter Rentang Tanggal Inline Baku SAE -->
                    <div
                        style="display: inline-flex; align-items: center; gap: 6px; background: var(--card-bg); border: 1px solid var(--border-color); border-radius: var(--radius-md, 8px); padding: 0 10px; height: 38px; box-sizing: border-box; flex-shrink: 0;">
                        <i class="fas fa-calendar-day text-primary" style="font-size: var(--text-sm, 0.8125rem);"
                            title="Rentang Tanggal"></i>
                        <input type="date" id="filterTanggalMulai" name="tanggal_mulai"
                            value="{{ request('tanggal_mulai') }}" title="Tanggal Mulai"
                            style="background: transparent; border: none; color: var(--text-color); font-size: var(--text-sm, 0.8125rem); padding: 0; outline: none; width: 125px; cursor: pointer;">
                        <span style="color: var(--text-muted); font-size: var(--text-xs, 0.75rem);">&ndash;</span>
                        <input type="date" id="filterTanggalSelesai" name="tanggal_selesai"
                            value="{{ request('tanggal_selesai') }}" title="Tanggal Selesai"
                            style="background: transparent; border: none; color: var(--text-color); font-size: var(--text-sm, 0.8125rem); padding: 0; outline: none; width: 125px; cursor: pointer;">
                    </div>

                    <!-- Filter Rombel -->
                    <select id="filterRombel" name="rombongan_belajar_id" class="toolbar-filter-select"
                        style="min-width: 140px; height: 38px;">
                        <option value="">Semua Kelas</option>
                        @foreach ($rombelList as $r)
                            <option value="{{ $r->rombongan_belajar_id }}"
                                {{ request('rombongan_belajar_id') === $r->rombongan_belajar_id ? 'selected' : '' }}>
                                {{ $r->nama }}
                            </option>
                        @endforeach
                    </select>

                    <!-- Filter Status KBM -->
                    <select id="filterStatusKbm" name="status_kbm" class="toolbar-filter-select"
                        style="min-width: 140px; height: 38px;">
                        <option value="">Semua Status</option>
                        <option value="Terlaksana" {{ request('status_kbm') === 'Terlaksana' ? 'selected' : '' }}>
                            Terlaksana
                        </option>
                        <option value="Sebagian" {{ request('status_kbm') === 'Sebagian' ? 'selected' : '' }}>Sebagian
                        </option>
                        <option value="Tertunda" {{ request('status_kbm') === 'Tertunda' ? 'selected' : '' }}>Tertunda
                        </option>
                        <option value="Digantikan" {{ request('status_kbm') === 'Digantikan' ? 'selected' : '' }}>
                            Digantikan
                        </option>
                    </select>

                    @if (!$isGuruViewOnly && count($guruList) > 0)
                        <select id="filterPtk" name="filter_ptk_id" class="toolbar-filter-select"
                            style="min-width: 140px; height: 38px;">
                            <option value="">Semua Guru</option>
                            @foreach ($guruList as $g)
                                <option value="{{ $g->ptk_id }}"
                                    {{ request('filter_ptk_id') === $g->ptk_id ? 'selected' : '' }}>
                                    {{ $g->nama }}
                                </option>
                            @endforeach
                        </select>
                    @endif

                    @if (request('q') ||
                            request('tanggal_mulai') ||
                            request('tanggal_selesai') ||
                            request('rombongan_belajar_id') ||
                            request('status_kbm') ||
                            request('filter_ptk_id'))
                        <a href="{{ route('dashboard.agenda-kbm.index') }}" id="btnResetFilter"
                            class="btn btn-outline btn-reset-filter"
                            style="width: 38px; height: 38px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: var(--radius-md, 8px);"
                            title="Reset filter" data-live-reset>
                            <i class="fas fa-undo"></i>
                        </a>
                    @endif
                </div>

                <!-- Live Search Box Baku SAE -->
                <div class="live-search-wrap" style="height: 38px;">
                    <i class="fas fa-search search-icon"></i>
                    <input type="text" id="liveSearchInput" name="q"
                        placeholder="Cari materi, tugas, uraian kegiatan..." value="{{ request('q') }}"
                        autocomplete="off">
                    <button type="button" class="clear-search {{ request('q') ? 'visible' : '' }}"
                        title="Hapus pencarian">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </div>
        </div>

        <!-- 2. Konten Datatable Container Baku SAE -->
        <div class="table-responsive-stack" style="overflow-x: auto; width: 100%;">
            @include('dashboard.agenda-kbm-table')
        </div>

        <!-- 3. Footer Paginasi Terpadu Datatable -->
        @if ($items->hasPages())
            <div class="datatable-footer">
                @include('partials.datatable-pagination', ['paginator' => $items])
            </div>
        @endif
    </div>

    <!-- 5. Modal Form Tambah / Edit Jurnal Agenda KBM (z-index: 99999 !important) -->
    <div id="modalFormAgenda" class="modal-backdrop"
        style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.65); z-index: 99999 !important; align-items: center; justify-content: center; backdrop-filter: blur(4px); padding: 12px; overflow-y: auto;">
        <div class="card modal-card-responsive"
            style="max-width: 560px; width: 100%; max-height: 92vh; display: flex; flex-direction: column; margin: auto; border-radius: var(--radius-xl, 14px); padding: 14px 16px; box-shadow: 0 10px 30px rgba(0,0,0,0.4); border: 1px solid var(--border-color); background: var(--bg-card);">
            <div class="ma-modal-head"
                style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px; border-bottom: 1px solid var(--border-color); padding-bottom: 8px; flex-shrink: 0;">
                <h3 id="modalAgendaTitle"
                    style="font-size: var(--text-sm, 0.875rem); font-weight: 700; color: var(--text-color); margin: 0; display: flex; align-items: center; gap: 6px;">
                    <i class="fas fa-book-open-reader text-primary"></i> Jurnal &amp; Agenda KBM
                </h3>
                <button type="button" class="btn-close-modal"
                    style="background: none; border: none; color: var(--text-muted); cursor: pointer; font-size: var(--text-lg, 1.125rem); padding: 2px 4px;" aria-label="Tutup">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <div class="modal-body-scroll"
                style="overflow-y: auto; -webkit-overflow-scrolling: touch; touch-action: pan-y;">
                <form id="formAgendaKbm">
                    @csrf
                    <input type="hidden" id="agendaId" name="id">
                    <input type="hidden" id="inputJadwalKbmId" name="jadwal_kbm_id">
                    <input type="hidden" id="inputPembelajaranId" name="pembelajaran_id">
                    <input type="hidden" id="inputMataPelajaranId" name="mata_pelajaran_id">
                    <input type="hidden" id="inputPtkId" name="ptk_id" value="{{ $ptkId }}">

                    <!-- Selector Jadwal KBM (Otomatisasi) -->
                    <div id="wrapJadwalSelector" class="form-group-compact" style="margin-bottom: 6px;">
                        <label
                            style="font-size: var(--text-2xs, 0.6875rem); font-weight: 600; color: var(--text-muted); display: flex; align-items: center; gap: 4px; margin-bottom: 2px;">
                            <i class="fas fa-calendar-days text-primary"></i> Pilih dari Jadwal KBM
                        </label>
                        <select id="selectJadwalKbm"
                            style="width: 100%; height: 33px; padding: 0 8px; border: 1px solid var(--border-color); background: var(--bg-hover); color: var(--text-color); border-radius: var(--radius-md, 6px); font-size: var(--text-xs, 0.75rem); box-sizing: border-box;">
                            <option value="">-- Pilih dari Jadwal KBM (Otomatis) --</option>
                            @foreach ($jadwalList as $j)
                                <option value="{{ $j['id'] }}" data-rombel-id="{{ $j['rombongan_belajar_id'] }}"
                                    data-mapel="{{ $j['nama_mata_pelajaran'] }}"
                                    data-pembelajaran-id="{{ $j['pembelajaran_id'] }}"
                                    data-mapel-id="{{ $j['mata_pelajaran_id'] }}" data-hari="{{ $j['hari'] }}"
                                    data-jam-mulai="{{ $j['jam_ke_mulai'] }}"
                                    data-jam-selesai="{{ $j['jam_ke_selesai'] }}"
                                    data-jam-waktu="{{ $j['jam_waktu_range'] }}" data-durasi-jp="{{ $j['durasi_jp'] }}"
                                    data-ptk-id="{{ $j['ptk_id'] }}">
                                    [{{ $j['hari'] }}] {{ $j['rombel_nama'] }} — {{ $j['nama_mata_pelajaran'] }} (Jam
                                    {{ $j['jam_ke_mulai'] }}-{{ $j['jam_ke_selesai'] }}{{ !empty($j['jam_waktu_range']) ? ' • ' . $j['jam_waktu_range'] : '' }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Alert Info Kalender Pendidikan pada Tanggal Terpilih -->
                    <div id="infoKalenderTanggalAgenda"
                        style="display: none; margin-bottom: 12px; padding: 8px 12px; border-radius: var(--radius-md, 8px); font-size: var(--text-sm, 0.8125rem);">
                    </div>

                    <div class="form-grid-2" style="margin-bottom: 6px;">
                        <div>
                            <label
                                style="font-size: var(--text-2xs, 0.6875rem); font-weight: 600; color: var(--text-muted); display: flex; align-items: center; gap: 4px; margin-bottom: 2px;">
                                <i class="fas fa-chalkboard text-primary"></i> Kelas <span
                                    style="color: var(--danger, #ef4444);">*</span>
                            </label>
                            <select id="inputRombonganBelajarId" name="rombongan_belajar_id" required
                                style="width: 100%; height: 33px; padding: 0 8px; border: 1px solid var(--border-color); background: var(--bg-hover); color: var(--text-color); border-radius: var(--radius-md, 6px); font-size: var(--text-xs, 0.75rem); box-sizing: border-box;">
                                <option value="">-- Pilih Kelas --</option>
                                @foreach ($rombelList as $r)
                                    <option value="{{ $r->rombongan_belajar_id }}">{{ $r->nama }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label
                                style="font-size: var(--text-2xs, 0.6875rem); font-weight: 600; color: var(--text-muted); display: flex; align-items: center; gap: 4px; margin-bottom: 2px;">
                                <i class="fas fa-book text-primary"></i> Mata Pelajaran <span
                                    style="color: var(--danger, #ef4444);">*</span>
                            </label>
                            <input type="text" id="inputNamaMataPelajaran" name="nama_mata_pelajaran" required
                                placeholder="Mata Pelajaran..."
                                style="width: 100%; height: 33px; padding: 0 8px; border: 1px solid var(--border-color); background: var(--bg-hover); color: var(--text-color); border-radius: var(--radius-md, 6px); font-size: var(--text-xs, 0.75rem); box-sizing: border-box;">
                        </div>
                    </div>

                    <div class="form-grid-3" style="margin-bottom: 6px;">
                        <div>
                            <label
                                style="font-size: var(--text-2xs, 0.6875rem); font-weight: 600; color: var(--text-muted); display: flex; align-items: center; gap: 4px; margin-bottom: 2px;">
                                <i class="fas fa-calendar-day text-primary"></i> Tanggal <span
                                    style="color: var(--danger, #ef4444);">*</span>
                            </label>
                            <input type="date" id="inputTanggal" name="tanggal" value="{{ date('Y-m-d') }}" required
                                style="width: 100%; height: 33px; padding: 0 6px; border: 1px solid var(--border-color); background: var(--bg-hover); color: var(--text-color); border-radius: var(--radius-md, 6px); font-size: var(--text-xs, 0.75rem); box-sizing: border-box;">
                        </div>
                        <div>
                            <label
                                style="font-size: var(--text-2xs, 0.6875rem); font-weight: 600; color: var(--text-muted); display: flex; align-items: center; gap: 4px; margin-bottom: 2px;">
                                <i class="fas fa-hashtag text-primary"></i> Ke- <span
                                    style="color: var(--danger, #ef4444);">*</span>
                            </label>
                            <input type="number" id="inputPertemuanKe" name="pertemuan_ke" min="1"
                                max="100" value="1" required
                                style="width: 100%; height: 33px; padding: 0 6px; border: 1px solid var(--border-color); background: var(--bg-hover); color: var(--text-color); border-radius: var(--radius-md, 6px); font-size: var(--text-xs, 0.75rem); box-sizing: border-box; font-weight: 700; text-align: center;">
                        </div>
                        <div>
                            <label
                                style="font-size: var(--text-2xs, 0.6875rem); font-weight: 600; color: var(--text-muted); display: flex; align-items: center; gap: 4px; margin-bottom: 2px;">
                                <i class="fas fa-signal text-primary"></i> Status <span
                                    style="color: var(--danger, #ef4444);">*</span>
                            </label>
                            <select id="inputStatusKbm" name="status_kbm" required
                                style="width: 100%; height: 33px; padding: 0 6px; border: 1px solid var(--border-color); background: var(--bg-hover); color: var(--text-color); border-radius: var(--radius-md, 6px); font-size: var(--text-xs, 0.75rem); box-sizing: border-box;">
                                <option value="Terlaksana">Terlaksana</option>
                                <option value="Sebagian">Sebagian</option>
                                <option value="Tertunda">Tertunda</option>
                                <option value="Digantikan">Digantikan</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-grid-2 form-grid-jam">
                        <div>
                            <label
                                style="font-size: var(--text-2xs, 0.6875rem); font-weight: 600; color: var(--text-muted); display: flex; align-items: center; justify-content: space-between; margin-bottom: 2px;">
                                <span style="display: flex; align-items: center; gap: 4px;">
                                    <i class="fas fa-play text-primary"></i> Jam Mulai (Ke-)
                                </span>
                                <span id="badgeAutoJamMulai"
                                    style="font-size: var(--text-2xs, 0.6875rem); color: var(--success, #10b981); font-weight: 600; display: none;">
                                    <i class="fas fa-lock me-1"></i> Auto
                                </span>
                            </label>
                            <input type="number" id="inputJamKeMulai" name="jam_ke_mulai" min="0"
                                max="20" value="1" readonly
                                style="width: 100%; height: 33px; padding: 0 8px; border: 1px solid var(--border-color); background: var(--bg-hover); color: var(--text-color); border-radius: var(--radius-md, 6px); font-size: var(--text-xs, 0.75rem); font-weight: 700; box-sizing: border-box; cursor: not-allowed;">
                        </div>
                        <div>
                            <label
                                style="font-size: var(--text-2xs, 0.6875rem); font-weight: 600; color: var(--text-muted); display: flex; align-items: center; justify-content: space-between; margin-bottom: 2px;">
                                <span style="display: flex; align-items: center; gap: 4px;">
                                    <i class="fas fa-stop text-primary"></i> Jam Selesai (Ke-)
                                </span>
                                <span id="labelDurasiJp"
                                    style="font-size: var(--text-2xs, 0.6875rem); color: var(--text-muted); display: none;">
                                    - JP
                                </span>
                            </label>
                            <input type="number" id="inputJamKeSelesai" name="jam_ke_selesai" min="0"
                                max="20" value="2" readonly
                                style="width: 100%; height: 33px; padding: 0 8px; border: 1px solid var(--border-color); background: var(--bg-hover); color: var(--text-color); border-radius: var(--radius-md, 6px); font-size: var(--text-xs, 0.75rem); font-weight: 700; box-sizing: border-box; cursor: not-allowed;">
                        </div>
                    </div>

                    <!-- Info Banner Waktu Nyata KBM dari Jadwal -->
                    <div id="wrapWaktuKbm"
                        style="display: none; margin-bottom: 6px; margin-top: -2px; padding: 4px 8px; border-radius: var(--radius-md, 6px); background: rgba(99,102,241,0.08); border: 1px dashed rgba(99,102,241,0.3); font-size: var(--text-2xs, 0.6875rem); color: var(--text-color); justify-content: space-between; align-items: center;">
                        <div style="display: flex; align-items: center; gap: 5px;">
                            <i class="far fa-clock text-primary"></i>
                            <span>Waktu KBM: <strong id="textWaktuKbm" style="color: var(--primary);">-</strong></span>
                        </div>
                        <span id="badgeHariJadwal" class="badge"
                            style="background: rgba(99,102,241,0.15); color: var(--primary); font-size: var(--text-2xs, 0.6875rem); padding: 1px 6px; font-weight: 600;">-</span>
                    </div>

                    <!-- Materi Pokok -->
                    <div class="form-group-compact" style="margin-bottom: 6px;">
                        <label
                            style="font-size: var(--text-2xs, 0.6875rem); font-weight: 600; color: var(--text-muted); display: flex; align-items: center; gap: 4px; margin-bottom: 2px;">
                            <i class="fas fa-heading text-primary"></i> Materi Pokok / Tujuan Pembelajaran <span
                                style="color: var(--danger, #ef4444);">*</span>
                        </label>
                        <input type="text" id="inputMateriPokok" name="materi_pokok" required
                            placeholder="Contoh: Algoritma Pengurutan (Sorting)..."
                            style="width: 100%; height: 33px; padding: 0 8px; border: 1px solid var(--border-color); background: var(--bg-hover); color: var(--text-color); border-radius: var(--radius-md, 6px); font-size: var(--text-xs, 0.75rem); box-sizing: border-box;">
                    </div>

                    <!-- Uraian Kegiatan KBM -->
                    <div class="form-group-compact" style="margin-bottom: 6px;">
                        <label
                            style="font-size: var(--text-2xs, 0.6875rem); font-weight: 600; color: var(--text-muted); display: flex; align-items: center; gap: 4px; margin-bottom: 2px;">
                            <i class="fas fa-list-check text-primary"></i> Uraian Aktivitas KBM <span
                                style="color: var(--danger, #ef4444);">*</span>
                        </label>
                        <textarea id="inputUraianKegiatan" name="uraian_kegiatan" rows="2" required
                            placeholder="Uraian kegiatan KBM, apersepsi, eksplorasi materi, refleksi..."
                            style="width: 100%; padding: 5px 8px; border: 1px solid var(--border-color); background: var(--bg-hover); color: var(--text-color); border-radius: var(--radius-md, 6px); font-size: var(--text-xs, 0.75rem); box-sizing: border-box; resize: vertical; min-height: 40px;"></textarea>
                    </div>

                    <!-- Penugasan & Catatan Kendala -->
                    <div class="form-grid-2" style="margin-bottom: 6px;">
                        <div>
                            <label
                                style="font-size: var(--text-2xs, 0.6875rem); font-weight: 600; color: var(--text-muted); display: flex; align-items: center; gap: 4px; margin-bottom: 2px;">
                                <i class="fas fa-tasks text-success"></i> Penugasan <span
                                    style="font-size: var(--text-2xs, 0.6875rem); font-weight: 400; color: var(--text-muted);">(Opsional)</span>
                            </label>
                            <input type="text" id="inputPenugasan" name="penugasan"
                                placeholder="Tugas mandiri, LKPD, kuis..."
                                style="width: 100%; height: 33px; padding: 0 8px; border: 1px solid var(--border-color); background: var(--bg-hover); color: var(--text-color); border-radius: var(--radius-md, 6px); font-size: var(--text-xs, 0.75rem); box-sizing: border-box;">
                        </div>
                        <div>
                            <label
                                style="font-size: var(--text-2xs, 0.6875rem); font-weight: 600; color: var(--text-muted); display: flex; align-items: center; gap: 4px; margin-bottom: 2px;">
                                <i class="fas fa-triangle-exclamation text-warning"></i> Catatan Kendala <span
                                    style="font-size: var(--text-2xs, 0.6875rem); font-weight: 400; color: var(--text-muted);">(Opsional)</span>
                            </label>
                            <input type="text" id="inputHambatanCatatan" name="hambatan_catatan"
                                placeholder="Kendala / catatan khusus..."
                                style="width: 100%; height: 33px; padding: 0 8px; border: 1px solid var(--border-color); background: var(--bg-hover); color: var(--text-color); border-radius: var(--radius-md, 6px); font-size: var(--text-xs, 0.75rem); box-sizing: border-box;">
                        </div>
                    </div>

                    <div class="ma-actions"
                        style="display: flex; justify-content: flex-end; gap: 8px; border-top: 1px solid var(--border-color); padding-top: 12px; flex-shrink: 0;">
                        <button type="button" class="btn btn-outline btn-close-modal"
                            style="padding: 7px 14px; font-size: var(--text-sm, 0.8125rem); border-radius: var(--radius-md, 8px);">
                            Batal
                        </button>
                        <button type="submit" id="btnSaveAgenda" class="btn btn-primary"
                            style="padding: 7px 18px; font-size: var(--text-sm, 0.8125rem); border-radius: var(--radius-md, 8px); font-weight: 600;">
                            <i class="fas fa-check me-1"></i> Simpan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- 6. Modal Detail Jurnal Agenda KBM (z-index: 99999 !important) -->
    <div id="modalDetailAgenda" class="modal-backdrop"
        style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.65); z-index: 99999 !important; align-items: center; justify-content: center; backdrop-filter: blur(4px); padding: 12px; overflow-y: auto;">
        <div class="card modal-card-responsive"
            style="max-width: 520px; width: 100%; max-height: 90vh; overflow-y: auto; margin: auto; border-radius: var(--radius-xl, 16px); padding: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.4); border: 1px solid var(--border-color); background: var(--bg-card);">
            <div
                style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px; border-bottom: 1px solid var(--border-color); padding-bottom: 10px;">
                <h3
                    style="font-size: var(--text-md, 1rem); font-weight: 700; color: var(--text-color); margin: 0; display: flex; align-items: center; gap: 8px;">
                    <i class="fas fa-book-open text-primary"></i> Rincian Agenda KBM
                </h3>
                <button type="button" class="btn-close-detail-agenda"
                    style="background: none; border: none; color: var(--text-muted); cursor: pointer; font-size: var(--text-xl, 1.25rem); padding: 4px;" aria-label="Tutup">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <div id="detailAgendaContent" style="font-size: var(--text-base, 0.875rem); display: flex; flex-direction: column; gap: 10px;">
                <!-- Konten dinamis via JS -->
            </div>

            <div
                style="display: flex; justify-content: flex-end; gap: 8px; border-top: 1px solid var(--border-color); padding-top: 12px; margin-top: 14px;">
                <button type="button" class="btn btn-outline btn-close-detail-agenda"
                    style="padding: 7px 16px; font-size: var(--text-sm, 0.8125rem); border-radius: var(--radius-md, 8px);">
                    Tutup
                </button>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script
        src="{{ asset('js/agenda-kbm.js') }}?v={{ file_exists(public_path('js/agenda-kbm.js')) ? filemtime(public_path('js/agenda-kbm.js')) : time() }}">
    </script>
@endpush
