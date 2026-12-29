@extends('layouts.dashboard')

@section('title', 'Admin Dashboard — Sistem Aplikasi Edukasi (SAE)')
@section('dash_title', 'Dashboard Admin')

@section('content')
    @php
        $hour = date('H');
        $greeting =
            $hour < 11
                ? 'Selamat Pagi,'
                : ($hour < 15
                    ? 'Selamat Siang,'
                    : ($hour < 18
                        ? 'Selamat Sore,'
                        : 'Selamat Malam,'));

        $sessionUser = session('user');
        $userName = is_array($sessionUser)
            ? $sessionUser['name'] ?? ($sessionUser['nama'] ?? 'Admin')
            : $sessionUser->name ?? ($sessionUser->nama ?? 'Admin');
    @endphp
    <!-- Welcome Banner (slider: sapaan + informasi sekolah) -->
    <div class="dash-banner dash-banner-slider" data-dash-slider>
        <div class="dash-slider-track">
            <div class="dash-slide dash-slide-welcome is-active" data-slide>
                <div>
                    <span class="dash-banner-greeting">{{ $greeting }}</span>
                    <h2 class="dash-banner-name">{{ $userName }}</h2>
                    <p class="dash-banner-desc">
                        Ringkasan data sekolah, kehadiran, GTK, dan aktivitas administrator.
                    </p>
                    <div style="display: flex; align-items: center; gap: 6px; flex-wrap: wrap; margin-top: 6px;">
                        <span class="badge badge-danger">Administrator</span>
                        @if (!empty($sekolah->npsn))
                            <span class="badge badge-outline">NPSN {{ $sekolah->npsn }}</span>
                        @endif
                        <span class="badge badge-primary">TA. {{ \App\Support\SemesterHelper::getActiveSemesterLabel() }}</span>
                    </div>
                </div>
            </div>
            @include('partials.dash-slide-info', ['infoRole' => 'admin'])
        </div>
    </div>

    <!-- Stats Counter -->
    <div class="dash-stat-grid" style="grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));">
        <div class="dash-stat-card">
            <div class="dash-stat-icon" style="background: rgba(99,102,241,0.15); color: var(--primary);">
                <i class="fas fa-user-graduate"></i>
            </div>
            <div class="dash-stat-info">
                <div class="dash-stat-value">{{ number_format($stats['total_peserta_didik']) }}</div>
                <div class="dash-stat-label">Peserta Didik</div>
            </div>
        </div>

        <div class="dash-stat-card">
            <div class="dash-stat-icon" style="background: rgba(16,185,129,0.15); color: var(--success, #10b981);">
                <i class="fas fa-chalkboard-user"></i>
            </div>
            <div class="dash-stat-info">
                <div class="dash-stat-value">{{ $stats['total_guru'] }}</div>
                <div class="dash-stat-label">Guru &amp; Tendik</div>
                    <div class="dash-stat-sub">+{{ $stats['total_tendik'] }} tendik</div>
            </div>
        </div>

        <div class="dash-stat-card">
            <div class="dash-stat-icon" style="background: rgba(6,182,212,0.15); color: var(--accent);">
                <i class="fas fa-school"></i>
            </div>
            <div class="dash-stat-info">
                <div class="dash-stat-value">{{ $stats['total_kelas'] }}</div>
                <div class="dash-stat-label">Rombel</div>
            </div>
        </div>

        <div class="dash-stat-card">
            <div class="dash-stat-icon" style="background: rgba(245,158,11,0.15); color: var(--warning, #f59e0b);">
                <i class="fas fa-book-bookmark"></i>
            </div>
            <div class="dash-stat-info">
                <div class="dash-stat-value">{{ number_format($stats['total_pembelajaran']) }}</div>
                <div class="dash-stat-label">Pembelajaran</div>
            </div>
        </div>

        <div class="dash-stat-card">
            <div class="dash-stat-icon" style="background: rgba(168,85,247,0.15); color: #a855f7;">
                <i class="fas fa-users-gear"></i>
            </div>
            <div class="dash-stat-info">
                <div class="dash-stat-value">{{ number_format($stats['total_pengguna']) }}</div>
                <div class="dash-stat-label" title="Akun Pengguna">Pengguna</div>
            </div>
        </div>

        <div class="dash-stat-card">
            <div class="dash-stat-icon" style="background: rgba(239,68,68,0.15); color: var(--danger, #ef4444);">
                <i class="fas fa-id-card-clip"></i>
            </div>
            <div class="dash-stat-info">
                <div class="dash-stat-value">{{ $stats['presensi_today'] }}%</div>
                <div class="dash-stat-label" title="Presensi Masuk Hari Ini">Presensi</div>
            </div>
        </div>
    </div>

    <!-- Interactive Mixed Analytics Charts Section -->
    <div id="dashChartsSection" style="margin-top: 24px; margin-bottom: 24px;">
        <div
            style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; flex-wrap: wrap; gap: 8px;">
            <div>
                <h3
                    style="font-size: var(--text-xl, 1.25rem); font-weight: 800; color: var(--text-color); margin: 0; display: flex; align-items: center; gap: 8px;">
                    <i class="fas fa-chart-line text-primary"></i> Analitik Data
                </h3>
                <p style="font-size: var(--text-sm, 0.8125rem); color: var(--text-muted); margin: 2px 0 0 0;">
                    Ringkasan kehadiran, jurusan, GTK, dan kelas.
                </p>
            </div>
            <div
                style="display: inline-flex; align-items: center; gap: 6px; padding: 4px 12px; background: rgba(99,102,241,0.1); border: 1px solid rgba(99,102,241,0.2); border-radius: var(--radius-2xl, 20px); font-size: var(--text-xs, 0.75rem); font-weight: 700; color: var(--primary);">
                <i class="fas fa-circle-dot" style="font-size: var(--text-2xs, 0.6875rem); color: var(--success, #10b981);"></i> Real-Time
            </div>
        </div>

        {{-- Ponsel: 7 grafik bertumpuk membuat halaman ±5.000px. Grafik dilipat
             dulu; tombol hanya tampil <=768px (d-md-none). Logika di
             public/js/admin-dashboard.js (initAdminChartsToggle). --}}
        <button type="button" class="btn btn-outline dash-charts-toggle d-md-none" aria-expanded="false"
            aria-controls="dashChartsBody">
            <i class="fas fa-chart-line"></i>
            <span class="dash-charts-toggle-label">Grafik</span>
        </button>

        <div id="dashChartsBody" class="dash-charts-body">
        <!-- Charts Row 1: Line Chart & Doughnut Chart -->
        <div class="dash-grid-2" style="margin-bottom: 20px;">
            <!-- Chart 1: Tren Presensi 7 Hari -->
            <div class="card" style="margin-bottom: 0;">
                <div
                    style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; flex-wrap: wrap; gap: 8px;">
                    <div>
                        <h4
                            style="font-size: var(--text-md, 1rem); font-weight: 700; color: var(--text-color); margin: 0; display: flex; align-items: center; gap: 8px;">
                            <i class="fas fa-chart-area text-primary"></i> Tren Kehadiran Presensi Harian
                        </h4>
                        <span style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted);">Tingkat kehadiran Peserta Didik vs
                            Guru</span>
                    </div>
                    <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                        <div class="trend-filter-group"
                            style="display: inline-flex; background: rgba(255,255,255,0.05); border: 1px solid var(--border-color); border-radius: var(--radius-md, 8px); padding: 2px; gap: 2px;">
                            <button type="button" class="btn-trend-filter active" data-filter="all"
                                style="padding: 3px 8px; font-size: var(--text-xs, 0.75rem); font-weight: 700; border: none; border-radius: var(--radius-sm, 6px); cursor: pointer; background: var(--primary); color: #fff; transition: all 0.2s ease;">Semua</button>
                            <button type="button" class="btn-trend-filter" data-filter="siswa"
                                style="padding: 3px 8px; font-size: var(--text-xs, 0.75rem); font-weight: 600; border: none; border-radius: var(--radius-sm, 6px); cursor: pointer; background: transparent; color: var(--text-muted); transition: all 0.2s ease;">Siswa</button>
                            <button type="button" class="btn-trend-filter" data-filter="guru"
                                style="padding: 3px 8px; font-size: var(--text-xs, 0.75rem); font-weight: 600; border: none; border-radius: var(--radius-sm, 6px); cursor: pointer; background: transparent; color: var(--text-muted); transition: all 0.2s ease;">Guru</button>
                        </div>
                        <span class="badge badge-success" style="font-size: var(--text-xs, 0.75rem); padding: 3px 8px;">
                            <i class="fas fa-arrow-trend-up me-1"></i> Rata-rata {{ $chartTrend['average'] ?? '0' }}%
                        </span>
                    </div>
                </div>
                <div style="position: relative; height: 230px; width: 100%;">
                    <canvas id="chartPresensiTrend"></canvas>
                </div>
            </div>

            <!-- Chart 2: Komposisi GTK -->
            <div class="card" style="margin-bottom: 0;">
                <div
                    style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; flex-wrap: wrap; gap: 8px;">
                    <div>
                        <h4
                            style="font-size: var(--text-md, 1rem); font-weight: 700; color: var(--text-color); margin: 0; display: flex; align-items: center; gap: 8px;">
                            <i class="fas fa-chart-pie text-accent"></i> Komposisi GTK: Pendidik vs Tendik
                        </h4>
                        <span style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted);">Total
                            {{ $stats['total_guru'] + $stats['total_tendik'] }} Tenaga Pendidik &amp; Kependidikan</span>
                    </div>
                    <span class="badge"
                        style="background: rgba(99,102,241,0.12); color: var(--primary); font-size: var(--text-xs, 0.75rem); padding: 3px 8px;">
                        {{ $stats['total_guru'] }} Guru : {{ $stats['total_tendik'] }} Tendik
                    </span>
                </div>
                <div style="position: relative; height: 230px; width: 100%;">
                    <canvas id="chartGtkComposition"></canvas>
                </div>
            </div>
        </div>

        <!-- Charts Row 2: Bar Chart & Polar Area Chart -->
        <div class="dash-grid-2">
            <!-- Chart 3: Sebaran Jurusan -->
            <div class="card" style="margin-bottom: 0;">
                <div
                    style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; flex-wrap: wrap; gap: 8px;">
                    <div>
                        <h4
                            style="font-size: var(--text-md, 1rem); font-weight: 700; color: var(--text-color); margin: 0; display: flex; align-items: center; gap: 8px;">
                            <i class="fas fa-chart-column text-warning"></i> Sebaran Siswa per Konsentrasi Keahlian
                        </h4>
                        <span style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted);">{{ ($stats['jurusanStats'] ?? collect())->count() }} Program Keahlian / Jurusan
                            Terbesar</span>
                    </div>
                    <span class="badge"
                        style="background: rgba(245,158,11,0.12); color: var(--warning, #f59e0b); font-size: var(--text-xs, 0.75rem); padding: 3px 8px;">
                        {{ $stats['total_kelas'] }} Rombel Aktif
                    </span>
                </div>
                <div style="position: relative; height: 220px; width: 100%;">
                    <canvas id="chartJurusan"></canvas>
                </div>
            </div>

            <!-- Chart 4: Tingkat Kelas -->
            <div class="card" style="margin-bottom: 0;">
                <div
                    style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; flex-wrap: wrap; gap: 8px;">
                    <div>
                        <h4
                            style="font-size: var(--text-md, 1rem); font-weight: 700; color: var(--text-color); margin: 0; display: flex; align-items: center; gap: 8px;">
                            <i class="fas fa-compass text-primary"></i> Proporsi Siswa per Tingkat Kelas
                        </h4>
                        <span style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted);">Distribusi Kelas X, Kelas XI, dan Kelas
                            XII</span>
                    </div>
                    <span class="badge"
                        style="background: rgba(16,185,129,0.12); color: var(--success, #10b981); font-size: var(--text-xs, 0.75rem); padding: 3px 8px;">
                        Total {{ number_format($stats['total_peserta_didik']) }} Siswa
                    </span>
                </div>
                <div style="position: relative; height: 220px; width: 100%;">
                    <canvas id="chartTingkat"></canvas>
                </div>
            </div>
        </div>

        <!-- Chart Full Width: Tren Jumlah Peserta Didik per Bulan dalam 1 Tahun Pelajaran -->
        <div class="card" style="margin-top: 20px; margin-bottom: 0; width: 100%;">
            <div
                style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; flex-wrap: wrap; gap: 8px;">
                <div>
                    <h4
                        style="font-size: var(--text-md, 1rem); font-weight: 700; color: var(--text-color); margin: 0; display: flex; align-items: center; gap: 8px;">
                        <i class="fas fa-chart-line text-primary"></i> Tren Jumlah Peserta Didik per Bulan
                    </h4>
                    <span style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted);">
                        Distribusi populasi peserta didik aktif per bulan dalam 1 Tahun Pelajaran
                        ({{ $chartSiswaBulanan['tahun_ajaran'] ?? '' }})
                    </span>
                </div>
                <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                    <span class="badge"
                        style="background: rgba(99,102,241,0.12); color: var(--primary); font-size: var(--text-xs, 0.75rem); padding: 3px 8px;">
                        <i class="fas fa-calendar-days me-1"></i> Tahun Pelajaran
                        {{ $chartSiswaBulanan['tahun_ajaran'] ?? '' }}
                    </span>
                    <span class="badge badge-success" style="font-size: var(--text-xs, 0.75rem); padding: 3px 8px;">
                        <i class="fas fa-user-graduate me-1"></i> {{ number_format($stats['total_peserta_didik']) }} Siswa
                        Aktif
                    </span>
                </div>
            </div>
            <div style="position: relative; height: 230px; width: 100%;">
                <canvas id="chartSiswaBulanan"></canvas>
            </div>
        </div>

        <!-- Charts Row 3: Statistik Usia Peserta Didik & Kondisi Ruangan dan Aset -->
        <div class="dash-grid-2" style="margin-top: 20px;">
            <!-- Chart 5: Statistik Usia Peserta Didik -->
            <div class="card" style="margin-bottom: 0;">
                <div
                    style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; flex-wrap: wrap; gap: 8px;">
                    <div>
                        <h4
                            style="font-size: var(--text-md, 1rem); font-weight: 700; color: var(--text-color); margin: 0; display: flex; align-items: center; gap: 8px;">
                            <i class="fas fa-users-line text-primary"></i> Statistik Usia Peserta Didik
                        </h4>
                        <span style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted);">Sebaran jumlah peserta didik
                            berdasarkan kelompok usia (tahun)</span>
                    </div>
                    <span class="badge badge-outline"
                        style="font-size: var(--text-xs, 0.75rem); padding: 3px 8px; border: 1px solid var(--border-color);">
                        {{ number_format($usiaStats['total'] ?? 0) }} Terdata
                    </span>
                </div>
                <div style="position: relative; height: 240px; width: 100%;">
                    <canvas id="chartUsiaPd"></canvas>
                </div>
            </div>

            <!-- Chart 6: Kondisi Ruangan & Aset -->
            <div class="card" style="margin-bottom: 0;">
                <div
                    style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; flex-wrap: wrap; gap: 8px;">
                    <div>
                        <h4
                            style="font-size: var(--text-md, 1rem); font-weight: 700; color: var(--text-color); margin: 0; display: flex; align-items: center; gap: 8px;">
                            <i class="fas fa-warehouse text-warning"></i> Kondisi Ruangan &amp; Aset
                        </h4>
                        <span style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted);">Jumlah ruangan dan unit aset
                            per kondisi (Baik / Rusak Ringan / Rusak Berat)</span>
                    </div>
                    <span class="badge"
                        style="background: rgba(245,158,11,0.12); color: var(--warning, #f59e0b); font-size: var(--text-xs, 0.75rem); padding: 3px 8px;">
                        {{ number_format($ruangAsetStats['total_ruangan'] ?? 0) }} Ruang &bull;
                        {{ number_format($ruangAsetStats['total_aset'] ?? 0) }} Aset
                    </span>
                </div>
                <div style="position: relative; height: 240px; width: 100%;">
                    <canvas id="chartRuangAset"></canvas>
                </div>
            </div>
        </div>
        </div>{{-- /#dashChartsBody --}}
    </div>

    <!-- Main Section: Grid 2 Columns (Datatable Aktivitas & Status Sistem) -->
    <div class="dash-admin-main-grid">
        <!-- Left: Datatable Log Aktivitas Administrator -->
        <div class="card table-responsive-stack" id="tableDataContainer" style="padding: 0; margin-bottom: 0;">
            <div
                style="padding: 16px 20px; border-bottom: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
                <div>
                    <h3
                        style="font-size: var(--text-lg, 1.125rem); font-weight: 700; color: var(--text-color); margin: 0; display: flex; align-items: center; gap: 8px;">
                        <i class="fas fa-user-shield text-primary"></i> Log Aktivitas Administrator
                    </h3>
                    <p style="font-size: var(--text-sm, 0.8125rem); color: var(--text-muted); margin: 2px 0 0 0;">
                        Riwayat aktivitas administrator.
                    </p>
                </div>
                <span class="badge badge-outline badge-total" id="totalRiwayatBadge" style="font-size: var(--text-xs, 0.75rem);">
                    {{ $aktivitasLogs->total() }} Riwayat Tercatat
                </span>
            </div>

            <!-- Toolbar Datatable: Entries, Filter Modul, Live Search -->
            <div
                style="padding: 12px 20px; background: var(--bg-hover); border-bottom: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
                <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                    <div class="toolbar-entries"
                        style="display: flex; align-items: center; gap: 6px; font-size: var(--text-sm, 0.8125rem); color: var(--text-muted);">
                        <label for="perPageSelectAdmin" style="margin: 0;">Tampilkan</label>
                        <select id="perPageSelectAdmin" class="per-page-select"
                            style="padding: 3px 8px; border-radius: var(--radius-sm, 6px); font-size: var(--text-sm, 0.8125rem);">
                            @foreach ([5, 10, 25, 50] as $n)
                                <option value="{{ $n }}" {{ ($perPage ?? 5) == $n ? 'selected' : '' }}>
                                    {{ $n }}</option>
                            @endforeach
                        </select>
                    </div>

                    <select id="filterModulAdmin" class="form-select"
                        style="height: 32px; padding: 2px 10px; border-radius: var(--radius-sm, 6px); font-size: var(--text-sm, 0.8125rem); min-width: 130px;">
                        <option value="">Semua Modul</option>
                        @foreach ($availableModules as $mod)
                            <option value="{{ $mod }}" {{ request('modul') === $mod ? 'selected' : '' }}>
                                {{ $mod }}</option>
                        @endforeach
                    </select>

                    @if (request('q') || request('modul'))
                        <a href="{{ route('dashboard.admin') }}" class="btn btn-outline btn-reset-filter"
                            style="height: 32px; padding: 0 10px; font-size: var(--text-sm, 0.8125rem); display: inline-flex; align-items: center; gap: 4px;"
                            title="Reset Filter" data-live-reset="true">
                            <i class="fas fa-undo"></i>
                        </a>
                    @endif
                </div>

                <div class="live-search-wrap" style="min-width: 200px;">
                    <i class="fas fa-search search-icon" style="font-size: var(--text-sm, 0.8125rem);"></i>
                    <input type="text" id="liveSearchAdmin" placeholder="Cari aktivitas..."
                        value="{{ request('q') }}" autocomplete="off" style="font-size: var(--text-sm, 0.8125rem); height: 32px;">
                    <button type="button" id="clearSearchAdmin"
                        class="clear-search {{ request('q') ? 'visible' : '' }}" title="Hapus pencarian">
                        <i class="fas fa-times" style="font-size: var(--text-xs, 0.75rem);"></i>
                    </button>
                </div>
            </div>

            <!-- Tabel Log Aktivitas -->
            <div style="overflow-x: auto;">
                <table class="table table-pd mb-0" style="width: 100%; border-collapse: collapse; font-size: var(--text-base, 0.875rem);">
                    <thead>
                        <tr style="background: var(--bg-hover); border-bottom: 1px solid var(--border-color);">
                            <th
                                style="padding: 10px 14px; font-size: var(--text-xs, 0.75rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; width: 45px; text-align: center;">
                                No</th>
                            <th
                                style="padding: 10px 14px; font-size: var(--text-xs, 0.75rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; width: 170px; white-space: nowrap;">
                                Waktu</th>
                            <th
                                style="padding: 10px 14px; font-size: var(--text-xs, 0.75rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; width: 110px;">
                                Modul</th>
                            <th
                                style="padding: 10px 14px; font-size: var(--text-xs, 0.75rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase;">
                                Aktivitas Administrator</th>
                            <th
                                style="padding: 10px 14px; font-size: var(--text-xs, 0.75rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; text-align: center; width: 80px;">
                                Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($aktivitasLogs as $idx => $act)
                            <tr style="border-bottom: 1px solid var(--border-color); transition: background 0.15s ease;">
                                <td style="padding: 12px 14px; text-align: center; color: var(--text-muted);"
                                    data-label="No">
                                    {{ $aktivitasLogs->firstItem() + $idx }}
                                </td>
                                <td style="padding: 12px 14px; white-space: nowrap;" data-label="Waktu">
                                    <span
                                        style="font-weight: 600; font-size: var(--text-sm, 0.8125rem); color: var(--text-color); white-space: nowrap; display: inline-block;">
                                        {{ $act->created_at ? $act->created_at->format('d/m/Y H:i') . ' WIB' : '-' }}
                                    </span>
                                </td>
                                <td style="padding: 12px 14px;" data-label="Modul">
                                    @php
                                        $modColors = [
                                            'Dapodik' => ['bg' => 'rgba(2, 132, 199, 0.12)', 'color' => '#0284c7'],
                                            'Formulir' => ['bg' => 'rgba(147, 51, 234, 0.12)', 'color' => '#9333ea'],
                                            'Sistem' => ['bg' => 'rgba(16, 185, 129, 0.12)', 'color' => '#10b981'],
                                            'Backup' => ['bg' => 'rgba(245, 158, 11, 0.12)', 'color' => '#f59e0b'],
                                            'Pengumuman' => [
                                                'bg' => 'rgba(99, 102, 241, 0.12)',
                                                'color' => 'var(--primary)',
                                            ],
                                            'Hak Akses' => ['bg' => 'rgba(239, 68, 68, 0.12)', 'color' => '#ef4444'],
                                            'Presensi' => ['bg' => 'rgba(6, 182, 212, 0.12)', 'color' => '#06b6d4'],
                                        ];
                                        $c = $modColors[$act->modul] ?? [
                                            'bg' => 'rgba(148, 163, 184, 0.12)',
                                            'color' => 'var(--text-muted)',
                                        ];
                                    @endphp
                                    <span class="badge"
                                        style="background: {{ $c['bg'] }}; color: {{ $c['color'] }}; font-size: var(--text-xs, 0.75rem); padding: 2px 7px; border-radius: var(--radius-xs, 4px);">
                                        {{ $act->modul }}
                                    </span>
                                </td>
                                <td style="padding: 12px 14px;" data-label="Aktivitas">
                                    <strong
                                        style="color: var(--text-color); font-size: var(--text-base, 0.875rem); display: block; line-height: 1.35; margin-bottom: 2px;">
                                        {{ $act->aktivitas }}
                                    </strong>
                                    @if ($act->keterangan)
                                        <div class="aktivitas-outline"
                                            style="font-size: var(--text-sm, 0.8125rem); color: var(--text-muted); line-height: 1.35; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; max-width: 440px;"
                                            title="{{ $act->keterangan }}">
                                            {{ \Illuminate\Support\Str::limit($act->keterangan, 65) }}
                                        </div>
                                    @endif
                                    <div
                                        style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted); margin-top: 3px; display: flex; align-items: center; gap: 6px; flex-wrap: wrap;">
                                        <span><i class="fas fa-user-circle me-1"></i>{{ $act->admin_name }}</span>
                                        @if ($act->ip_address)
                                            <span style="opacity: 0.65;">• IP: {{ $act->ip_address }}</span>
                                        @endif
                                    </div>
                                </td>
                                <td style="padding: 12px 14px; text-align: center;" data-label="Status">
                                    @if ($act->tipe === 'success')
                                        <span class="badge badge-success" style="font-size: var(--text-2xs, 0.6875rem); padding: 2px 6px;">
                                            <i class="fas fa-check me-1"></i>Sukses
                                        </span>
                                    @elseif ($act->tipe === 'info')
                                        <span class="badge"
                                            style="background: rgba(2,132,199,0.12); color: var(--accent, #0284c7); font-size: var(--text-2xs, 0.6875rem); padding: 2px 6px;">
                                            <i class="fas fa-info-circle me-1"></i>Info
                                        </span>
                                    @elseif ($act->tipe === 'warning')
                                        <span class="badge badge-warning" style="font-size: var(--text-2xs, 0.6875rem); padding: 2px 6px;">
                                            <i class="fas fa-exclamation-triangle me-1"></i>Perhatian
                                        </span>
                                    @else
                                        <span class="badge badge-danger" style="font-size: var(--text-2xs, 0.6875rem); padding: 2px 6px;">
                                            <i class="fas fa-times me-1"></i>Gagal
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5"
                                    style="padding: 30px 14px; text-align: center; color: var(--text-muted);">
                                    <i class="fas fa-clipboard-list mb-2"
                                        style="font-size: var(--text-3xl, 1.875rem); opacity: 0.4; display: block;"></i>
                                    <div>Belum ada data aktivitas administrator yang cocok.</div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Custom Pagination Footer -->
            @if ($aktivitasLogs->hasPages())
                <div
                    style="padding: 12px 20px; border-top: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px;">
                    <div style="font-size: var(--text-sm, 0.8125rem); color: var(--text-muted);">
                        Menampilkan
                        <strong>{{ $aktivitasLogs->firstItem() ?? 0 }}</strong>–<strong>{{ $aktivitasLogs->lastItem() ?? 0 }}</strong>
                        dari <strong>{{ $aktivitasLogs->total() }}</strong> aktivitas
                    </div>
                    <div class="custom-pagination" style="margin: 0; padding: 0;">
                        @if ($aktivitasLogs->onFirstPage())
                            <span class="page-btn disabled"><i class="fas fa-chevron-left"></i></span>
                        @else
                            <a href="{{ $aktivitasLogs->previousPageUrl() }}" class="page-btn" title="Sebelumnya"><i
                                    class="fas fa-chevron-left"></i></a>
                        @endif
                        @php
                            $cur = $aktivitasLogs->currentPage();
                            $last = $aktivitasLogs->lastPage();
                            $from = max(1, $cur - 1);
                            $to = min($last, $cur + 1);
                        @endphp
                        @for ($i = $from; $i <= $to; $i++)
                            <a href="{{ $aktivitasLogs->url($i) }}"
                                class="page-btn {{ $i === $cur ? 'current' : '' }}">{{ $i }}</a>
                        @endfor
                        @if ($aktivitasLogs->hasMorePages())
                            <a href="{{ $aktivitasLogs->nextPageUrl() }}" class="page-btn" title="Selanjutnya"><i
                                    class="fas fa-chevron-right"></i></a>
                        @else
                            <span class="page-btn disabled"><i class="fas fa-chevron-right"></i></span>
                        @endif
                    </div>
                </div>
            @endif
        </div>

        <!-- Right: Status Perangkat & Sistem (Sesuai Permintaan) -->
        <div class="card" style="margin-bottom: 0; min-width: 0; box-sizing: border-box; overflow: hidden;">
            <div
                style="display: flex; justify-content: space-between; align-items: center; gap: 10px; flex-wrap: wrap; margin-bottom: 18px; padding-bottom: 12px; border-bottom: 1px solid var(--border-color);">
                <div style="min-width: 0; flex: 1 1 200px;">
                    <h3
                        style="font-size: var(--text-lg, 1.125rem); font-weight: 700; color: var(--text-color); margin: 0; display: flex; align-items: center; gap: 8px;">
                        <i class="fas fa-server text-accent"></i> Status Sistem &amp; Pembaruan
                    </h3>
                    <p style="font-size: var(--text-sm, 0.8125rem); color: var(--text-muted); margin: 2px 0 0 0;">
                        Konektivitas sinkronisasi Dapodik dan siklus pembaruan aplikasi.
                    </p>
                </div>
                @if (!empty($updateStatus['updates_available']))
                    <span class="badge badge-warning" style="font-size: var(--text-xs, 0.75rem); padding: 4px 10px; border-radius: var(--radius-sm, 6px); flex-shrink: 0;">
                        <i class="fas fa-circle-exclamation me-1"></i> Update Tersedia
                    </span>
                @else
                    <span class="badge badge-success" style="font-size: var(--text-xs, 0.75rem); padding: 4px 10px; border-radius: var(--radius-sm, 6px); flex-shrink: 0;">
                        <i class="fas fa-circle-check me-1"></i> Normal
                    </span>
                @endif
            </div>

            <div style="display: flex; flex-direction: column; gap: 14px; min-width: 0;">
                <!-- 1. Sinkron Dapodik Terakhir -->
                <div
                    style="display: flex; justify-content: space-between; align-items: center; padding: 12px 14px; background: rgba(255, 255, 255, 0.02); border: 1px solid var(--border-color); border-radius: var(--radius-lg, 12px); flex-wrap: wrap; gap: 10px; min-width: 0;">
                    <div style="flex: 1 1 180px; min-width: 0;">
                        <div
                            style="font-size: var(--text-base, 0.875rem); font-weight: 700; color: var(--text-color); display: flex; align-items: center; gap: 8px;">
                            <i class="fas fa-cloud-arrow-up text-warning"></i> Sinkron Dapodik Terakhir
                        </div>
                        <div style="font-size: var(--text-sm, 0.8125rem); color: var(--text-muted); margin-top: 2px;">
                            Sinkronisasi lokal data pokok satuan pendidikan
                        </div>
                    </div>
                    <span class="badge"
                        style="background: rgba(245, 158, 11, 0.12); color: var(--warning, #f59e0b); font-weight: 700; font-size: var(--text-xs, 0.75rem); padding: 5px 10px; border-radius: var(--radius-md, 8px); white-space: nowrap; flex-shrink: 0;">
                        {{ $stats['sync_dapodik'] }}
                    </span>
                </div>

                <!-- 2. Versi Aplikasi -->
                <div
                    style="display: flex; justify-content: space-between; align-items: center; padding: 12px 14px; background: rgba(255, 255, 255, 0.02); border: 1px solid var(--border-color); border-radius: var(--radius-lg, 12px); flex-wrap: wrap; gap: 10px; min-width: 0;">
                    <div style="flex: 1 1 180px; min-width: 0;">
                        <div
                            style="font-size: var(--text-base, 0.875rem); font-weight: 700; color: var(--text-color); display: flex; align-items: center; gap: 8px;">
                            <i class="fas fa-code-commit text-primary"></i> Versi Aplikasi SAE
                        </div>
                        <div style="font-size: var(--text-sm, 0.8125rem); color: var(--text-muted); margin-top: 2px;">
                            Rilis core sistem aplikasi edukasi saat ini
                        </div>
                    </div>
                    <span class="badge"
                        style="background: rgba(99, 102, 241, 0.15); color: var(--primary); font-weight: 800; font-size: var(--text-xs, 0.75rem); padding: 5px 10px; border-radius: var(--radius-md, 8px); white-space: nowrap; flex-shrink: 0;">
                        v{{ $stats['app_version'] }}
                    </span>
                </div>

                <!-- 3. Informasi & Tombol Update Sistem -->
                @if (!empty($updateStatus['updates_available']))
                    <div
                        style="padding: 16px; border-radius: var(--radius-lg, 12px); background: rgba(245, 158, 11, 0.1); border: 1px solid rgba(245, 158, 11, 0.35); margin-top: 4px; min-width: 0;">
                        <div style="display: flex; align-items: flex-start; gap: 12px;">
                            <div
                                style="width: 36px; height: 36px; border-radius: var(--radius-md, 8px); background: rgba(245, 158, 11, 0.2); color: var(--warning, #f59e0b); display: flex; align-items: center; justify-content: center; flex-shrink: 0; font-size: var(--text-lg, 1.125rem);">
                                <i class="fas fa-bell"></i>
                            </div>
                            <div style="flex: 1; min-width: 0;">
                                <div style="font-size: var(--text-base, 0.875rem); font-weight: 700; color: var(--warning, #f59e0b); word-break: break-word;">
                                    Pembaruan Sistem Tersedia!
                                </div>
                                <div
                                    style="font-size: var(--text-sm, 0.8125rem); color: var(--text-muted); margin-top: 3px; line-height: 1.4; word-break: break-word;">
                                    Tersedia <strong>{{ $updateStatus['behind_count'] }} pembaruan baru</strong> untuk
                                    stabilitas dan fitur terkini.
                                </div>
                                @if (!empty($updateStatus['changes'][0]))
                                    <div
                                        style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted); background: rgba(0,0,0,0.12); padding: 4px 8px; border-radius: var(--radius-sm, 6px); margin-top: 6px; font-family: monospace; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                        {{ $updateStatus['changes'][0] }}
                                    </div>
                                @endif
                            </div>
                        </div>

                        <a href="{{ route('dashboard.update') }}" class="btn btn-primary"
                            style="width: 100%; display: flex; align-items: center; justify-content: center; gap: 8px; margin-top: 14px; padding: 10px 16px; font-weight: 700; font-size: var(--text-sm, 0.8125rem); border-radius: var(--radius-md, 8px); box-sizing: border-box; text-decoration: none;">
                            <i class="fas fa-circle-arrow-up"></i> Update Sistem
                        </a>
                    </div>
                @else
                    <div
                        style="padding: 16px; border-radius: var(--radius-lg, 12px); background: rgba(16, 185, 129, 0.08); border: 1px solid rgba(16, 185, 129, 0.25); margin-top: 4px; min-width: 0;">
                        <div style="display: flex; align-items: flex-start; gap: 12px;">
                            <div
                                style="width: 36px; height: 36px; border-radius: var(--radius-md, 8px); background: rgba(16, 185, 129, 0.18); color: var(--success, #10b981); display: flex; align-items: center; justify-content: center; flex-shrink: 0; font-size: var(--text-lg, 1.125rem);">
                                <i class="fas fa-circle-check"></i>
                            </div>
                            <div style="flex: 1; min-width: 0;">
                                <div style="font-size: var(--text-base, 0.875rem); font-weight: 700; color: var(--success, #10b981); word-break: break-word;">
                                    Sistem Berjalan pada Versi Terbaru
                                </div>
                                <div style="font-size: var(--text-sm, 0.8125rem); color: var(--text-muted); margin-top: 2px; line-height: 1.4; word-break: break-word;">
                                    Seluruh berkas, dependensi, dan database dalam keadaan mutakhir.
                                </div>
                            </div>
                        </div>

                        <a href="{{ route('dashboard.update') }}" class="btn btn-outline"
            title="Cek Pembaruan Sistem" aria-label="Cek Pembaruan Sistem"
                            style="width: 100%; display: flex; align-items: center; justify-content: center; gap: 8px; margin-top: 14px; padding: 9px 16px; font-size: var(--text-sm, 0.8125rem); border-radius: var(--radius-md, 8px); box-sizing: border-box; text-decoration: none;">
                            <i class="fas fa-rotate" aria-hidden="true"></i> Pembaruan
                        </a>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <!-- JSON Payload untuk Chart Interaktif -->
    <script id="adminChartPayload" type="application/json">
        {!! json_encode([
            'trend' => $chartTrend,
            'jurusan' => $jurusanStats,
            'gtk' => $gtkComposition,
            'tingkat' => $tingkatStats,
            'siswaBulanan' => $chartSiswaBulanan,
            'usia' => $usiaStats,
            'ruangAset' => $ruangAsetStats,
        ]) !!}
    </script>

    @push('scripts')
        <script
            src="{{ asset('js/admin-dashboard.js') }}?v={{ file_exists(public_path('js/admin-dashboard.js')) ? filemtime(public_path('js/admin-dashboard.js')) : time() }}">
        </script>
    @endpush
@endsection
