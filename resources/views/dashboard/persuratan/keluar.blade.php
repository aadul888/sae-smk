@extends('layouts.dashboard')

@php
    $currentTab = $tab ?? 'keluar';
    $bannerTitles = [
        'template'  => ['title' => 'Buat Surat Keluar', 'desc' => 'Penerbitan surat dinas otomatis dari berbagai template naskah dinas siap pakai.'],
        'ekspedisi' => ['title' => 'Buku Ekspedisi Surat Keluar', 'desc' => 'Tanda terima pengiriman dan tracking distribusi surat keluar.'],
        'keluar'    => ['title' => 'Buku Agenda Surat Keluar', 'desc' => 'Penomoran surat dinas otomatis, surat keterangan siswa, SPT, dan arsip dokumen di harddisk.'],
    ];
    $bannerInfo = $bannerTitles[$currentTab] ?? $bannerTitles['keluar'];
@endphp

@section('title', $bannerInfo['title'] . ' — SAE')
@section('dash_title', $bannerInfo['title'])

@section('content')
    <div id="suratKeluarContainer" data-cetak-id="{{ session('cetak_id') ?? '' }}"
        data-cetak-template-id="{{ session('cetak_template_id') ?? '' }}"
        data-cetak-base-url="{{ url('/dashboard/persuratan/keluar/keterangan') }}"
        data-cetak-template-base-url="{{ url('/dashboard/persuratan/keluar/template') }}"
        data-store-url="{{ route('dashboard.persuratan.keluar.store') }}"
        data-base-url="{{ url('/dashboard/persuratan/keluar') }}"
        data-next-number-url="{{ route('dashboard.persuratan.keluar.next-number') }}"
        data-search-siswa-url="{{ route('dashboard.persuratan.keluar.search-siswa') }}"
        data-store-ket-url="{{ route('dashboard.persuratan.keterangan.store') }}">

        <!-- 1. Header Banner & Actions -->
        <div class="dash-banner">
            <div>
                <div>
                    <h2 style="font-size: var(--text-xl, 1.25rem); font-weight: 800; color: var(--text-color); margin: 0;">
                        Surat Keluar
                    </h2>
                    <p style="margin: 2px 0 0 0; font-size: var(--text-sm, 0.8125rem); color: var(--text-muted);">
                        Agenda surat keluar, template, dan ekspedisi.
                    </p>
                </div>
            </div>

            <div class="dash-banner-actions" style="display: flex; gap: 8px; align-items: center; flex-wrap: wrap;">
                @if (($tab ?? '') === 'ekspedisi')
                    <a href="{{ route('dashboard.persuratan.keluar.ekspedisi.cetak', array_filter(['q' => $q ?? '', 'status' => $status ?? '', 'kode_indeks' => $kodeIndeks ?? ''])) }}"
                        target="_blank" class="btn btn-outline"
                        style="width: 38px; height: 38px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: var(--radius-md, 8px); font-size: var(--text-md, 1rem);"
                        title="Cetak Buku Ekspedisi Pengiriman Surat Keluar">
                        <i class="fas fa-print text-primary"></i>
                    </a>
                @else
                    <button type="button" class="btn btn-outline" id="btnOpenCetakAgendaKeluar"
                        style="width: 38px; height: 38px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: var(--radius-md, 8px); font-size: var(--text-md, 1rem);"
                        title="Cetak Buku Agenda Surat Keluar">
                        <i class="fas fa-print text-primary"></i>
                    </button>
                @endif

                @if ($canCreate)
                    <button type="button" class="btn btn-outline" id="btnOpenImportKeluar"
                        style="width: 38px; height: 38px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: var(--radius-md, 8px); font-size: var(--text-md, 1rem); border-color: rgba(16,185,129,0.4);"
                        title="Import Surat Keluar via Excel">
                        <i class="fas fa-file-excel text-success"></i>
                    </button>

                    @if (($tab ?? '') === 'template')
                        <button type="button" class="btn btn-primary" id="btnOpenPilihJenisSurat"
                            style="width: 38px; height: 38px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: var(--radius-md, 8px); font-size: var(--text-md, 1rem);"
                            title="Pilih Jenis &amp; Buat Surat Baru">
                            <i class="fas fa-plus"></i>
                        </button>
                    @else
                        <button type="button" class="btn btn-primary" id="btnOpenCreateKeluar"
                            style="width: 38px; height: 38px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: var(--radius-md, 8px); font-size: var(--text-md, 1rem);"
                            title="Catat Surat Keluar Baru">
                            <i class="fas fa-plus"></i>
                        </button>
                    @endif
                @endif
            </div>
        </div>

        <!-- 2. Flash Messages -->
        @if (session('success'))
            <div
                style="background: rgba(16,185,129,0.12); border: 1px solid rgba(16,185,129,0.3); color: var(--success, #10b981); padding: 12px 16px; border-radius: var(--radius-lg, 12px); margin-bottom: 18px; font-size: var(--text-base, 0.875rem); display: flex; align-items: center; gap: 8px;">
                <i class="fas fa-check-circle"></i>
                <div>{{ session('success') }}</div>
            </div>
        @endif
        @if (session('error'))
            <div
                style="background: rgba(239,68,68,0.12); border: 1px solid rgba(239,68,68,0.3); color: var(--danger, #ef4444); padding: 12px 16px; border-radius: var(--radius-lg, 12px); margin-bottom: 18px; font-size: var(--text-base, 0.875rem); display: flex; align-items: center; gap: 8px;">
                <i class="fas fa-circle-exclamation"></i>
                <div>{{ session('error') }}</div>
            </div>
        @endif

        <!-- 3. Stat Grid Baku SAE (4 Card Simetris Dinamis Sesuai Tab) -->
        <div class="dash-stat-grid" style="margin-bottom: 20px;">
            @if (($tab ?? '') === 'template')
                <div class="dash-stat-card">
                    <div class="dash-stat-icon" style="background: rgba(124,58,237,0.12); color: var(--purple, #7c3aed);">
                        <i class="fas fa-wand-magic-sparkles"></i>
                    </div>
                    <div class="dash-stat-info">
                        <div class="dash-stat-value">{{ number_format($stats['template'] ?? 0) }}</div>
                        <div class="dash-stat-label">Katalog Template Siap Pakai</div>
                    </div>
                </div>

                <div class="dash-stat-card">
                    <div class="dash-stat-icon" style="background: rgba(16,185,129,0.12); color: var(--success, #10b981);">
                        <i class="fas fa-file-circle-check"></i>
                    </div>
                    <div class="dash-stat-info">
                        <div class="dash-stat-value">{{ number_format($stats['template_terbit'] ?? 0) }}</div>
                        <div class="dash-stat-label">Surat Template Diterbitkan</div>
                    </div>
                </div>

                <div class="dash-stat-card">
                    <div class="dash-stat-icon" style="background: rgba(99,102,241,0.12); color: var(--primary);">
                        <i class="fas fa-folder-tree"></i>
                    </div>
                    <div class="dash-stat-info">
                        <div class="dash-stat-value">{{ number_format($stats['template_kategori'] ?? 0) }}</div>
                        <div class="dash-stat-label">Kategori Klasifikasi</div>
                    </div>
                </div>

                <div class="dash-stat-card">
                    <div class="dash-stat-icon" style="background: rgba(37,99,235,0.12); color: var(--primary-hover, #2563eb);">
                        <i class="fas fa-qrcode"></i>
                    </div>
                    <div class="dash-stat-info">
                        <div class="dash-stat-value">E-Kop &amp; QR</div>
                        <div class="dash-stat-label">Verifikasi Digital Otomatis</div>
                    </div>
                </div>
            @elseif (($tab ?? '') === 'ekspedisi')
                <div class="dash-stat-card">
                    <div class="dash-stat-icon" style="background: rgba(245,158,11,0.12); color: var(--warning, #f59e0b);">
                        <i class="fas fa-truck-fast"></i>
                    </div>
                    <div class="dash-stat-info">
                        <div class="dash-stat-value">{{ number_format($stats['ekspedisi'] ?? 0) }}</div>
                        <div class="dash-stat-label">Total Entri Ekspedisi</div>
                    </div>
                </div>

                <div class="dash-stat-card">
                    <div class="dash-stat-icon" style="background: rgba(59,130,246,0.12); color: var(--primary, #3b82f6);">
                        <i class="fas fa-calendar-check"></i>
                    </div>
                    <div class="dash-stat-info">
                        <div class="dash-stat-value">{{ number_format($stats['ekspedisi_bulan_ini'] ?? 0) }}</div>
                        <div class="dash-stat-label">Distribusi Bulan Ini</div>
                    </div>
                </div>

                <div class="dash-stat-card">
                    <div class="dash-stat-icon" style="background: rgba(16,185,129,0.12); color: var(--success, #10b981);">
                        <i class="fas fa-circle-check"></i>
                    </div>
                    <div class="dash-stat-info">
                        <div class="dash-stat-value">{{ number_format($stats['ekspedisi_terkirim'] ?? 0) }}</div>
                        <div class="dash-stat-label">Surat Terbit &amp; Dikirim</div>
                    </div>
                </div>

                <div class="dash-stat-card">
                    <div class="dash-stat-icon" style="background: rgba(124,58,237,0.12); color: var(--purple, #7c3aed);">
                        <i class="fas fa-location-dot"></i>
                    </div>
                    <div class="dash-stat-info">
                        <div class="dash-stat-value">{{ number_format($stats['ekspedisi_tujuan'] ?? 0) }}</div>
                        <div class="dash-stat-label">Tujuan Penerima Aktif</div>
                    </div>
                </div>
            @else
                <div class="dash-stat-card">
                    <div class="dash-stat-icon" style="background: rgba(16,185,129,0.12); color: var(--success, #10b981);">
                        <i class="fas fa-paper-plane"></i>
                    </div>
                    <div class="dash-stat-info">
                        <div class="dash-stat-value">{{ number_format($stats['total'] ?? 0) }}</div>
                        <div class="dash-stat-label">Total Surat Keluar</div>
                    </div>
                </div>

                <div class="dash-stat-card">
                    <div class="dash-stat-icon" style="background: rgba(99,102,241,0.12); color: var(--primary);">
                        <i class="fas fa-user-graduate"></i>
                    </div>
                    <div class="dash-stat-info">
                        <div class="dash-stat-value">{{ number_format($stats['surat_keterangan'] ?? 0) }}</div>
                        <div class="dash-stat-label">Surat Keterangan Siswa</div>
                    </div>
                </div>

                <div class="dash-stat-card">
                    <div class="dash-stat-icon" style="background: rgba(37,99,235,0.12); color: var(--primary-hover, #2563eb);">
                        <i class="fas fa-file-contract"></i>
                    </div>
                    <div class="dash-stat-info">
                        <div class="dash-stat-value">{{ number_format($stats['spt'] ?? 0) }}</div>
                        <div class="dash-stat-label">Surat Perintah Tugas (SPT)</div>
                    </div>
                </div>

                <div class="dash-stat-card">
                    <div class="dash-stat-icon" style="background: rgba(124,58,237,0.12); color: var(--purple, #7c3aed);">
                        <i class="fas fa-wand-magic-sparkles"></i>
                    </div>
                    <div class="dash-stat-info">
                        <div class="dash-stat-value">{{ number_format($stats['template'] ?? 0) }}</div>
                        <div class="dash-stat-label">Template Naskah</div>
                    </div>
                </div>
            @endif
        </div>

        <!-- 4. Tab Navigasi Modul Persuratan -->
        @include('dashboard.persuratan.partials.tab-nav')

        @php
            $activeTab = $tab ?? 'keluar';
            $tabConfigs = [
                'template' => [
                    'label' => 'Template Naskah Dinas & Otomasi',
                    'nomor' => 'HM.01.02',
                    'sublabel' => 'Indeks Terbanyak',
                    'badge' => 'Autokrat & Generator',
                    'icon' => 'fas fa-wand-magic-sparkles',
                    'color' => '#7c3aed',
                    'bg' => 'rgba(124,58,237,0.12)',
                    'border' => 'rgba(124,58,237,0.25)',
                    'gradient' => 'linear-gradient(135deg, rgba(124,58,237,0.06) 0%, rgba(99,102,241,0.03) 100%)',
                ],
                'keluar' => [
                    'label' => 'Nomor Surat Keluar Terakhir',
                    'nomor' => $stats['nomor_terakhir'] ?? '-',
                    'sublabel' => '',
                    'badge' => 'Terkoordinir',
                    'icon' => 'fas fa-paper-plane',
                    'color' => '#10b981',
                    'bg' => 'rgba(16,185,129,0.12)',
                    'border' => 'rgba(16,185,129,0.25)',
                    'gradient' => 'linear-gradient(135deg, rgba(16,185,129,0.06) 0%, rgba(99,102,241,0.03) 100%)',
                ],
                'ekspedisi' => [
                    'label' => 'Nomor Resi / Surat Ekspedisi Terakhir',
                    'nomor' => $stats['nomor_terakhir'] ?? '-',
                    'sublabel' => '',
                    'badge' => 'Tanda Terima',
                    'icon' => 'fas fa-truck-fast',
                    'color' => '#f59e0b',
                    'bg' => 'rgba(245,158,11,0.12)',
                    'border' => 'rgba(245,158,11,0.25)',
                    'gradient' => 'linear-gradient(135deg, rgba(245,158,11,0.06) 0%, rgba(16,185,129,0.03) 100%)',
                ],
            ];
            $curCfg = $tabConfigs[$activeTab] ?? $tabConfigs['keluar'];
        @endphp

        <!-- Card Interaktif: Nomor Surat / Aksi Cepat (Diatas Datatable) -->
        <div class="card card-nomor-terakhir"
            style="padding: 16px 20px; margin-bottom: 20px; border-radius: var(--radius-xl, 16px); border: 1px solid {{ $curCfg['border'] }}; background: {{ $curCfg['gradient'] }}; display: flex; align-items: center; justify-content: space-between; gap: 16px; flex-wrap: wrap; box-shadow: 0 2px 8px rgba(0,0,0,0.03);">
            <div style="display: flex; align-items: center; gap: 16px; min-width: 260px; flex: 1;">
                <div
                    style="width: 48px; height: 48px; border-radius: var(--radius-lg, 12px); background: {{ $curCfg['bg'] }}; color: {{ $curCfg['color'] }}; display: flex; align-items: center; justify-content: center; font-size: var(--text-2xl, 1.5rem); flex-shrink: 0;">
                    <i class="{{ $curCfg['icon'] }}"></i>
                </div>
                <div style="min-width: 0;">
                    <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                        <span
                            style="font-size: var(--text-xs, 0.75rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.5px;">
                            {{ $curCfg['label'] }}
                        </span>
                        <span class="badge"
                            style="font-size: var(--text-2xs, 0.6875rem); padding: 2px 8px; border-radius: var(--radius-lg, 12px); background: {{ $curCfg['bg'] }}; color: {{ $curCfg['color'] }}; border: 1px solid {{ $curCfg['border'] }};">
                            {{ $curCfg['badge'] }}
                        </span>
                        @if ($activeTab === 'keluar')
                            <span class="badge"
                                style="font-size: var(--text-2xs, 0.6875rem); padding: 2px 8px; border-radius: var(--radius-lg, 12px); background: rgba(99,102,241,0.1); color: var(--primary); border: 1px solid rgba(99,102,241,0.25);">
                                SKET: {{ $stats['nomor_terakhir_keterangan'] ?? '-' }}
                            </span>
                            <span class="badge"
                                style="font-size: var(--text-2xs, 0.6875rem); padding: 2px 8px; border-radius: var(--radius-lg, 12px); background: rgba(37,99,235,0.1); color: var(--primary-hover, #2563eb); border: 1px solid rgba(37,99,235,0.25);">
                                SPT: {{ $stats['nomor_terakhir_spt'] ?? '-' }}
                            </span>
                        @elseif ($activeTab === 'ekspedisi')
                            <span class="badge"
                                style="font-size: var(--text-2xs, 0.6875rem); padding: 2px 8px; border-radius: var(--radius-lg, 12px); background: rgba(16,185,129,0.1); color: var(--success, #10b981); border: 1px solid rgba(16,185,129,0.25);">
                                Siap Distribusi: {{ number_format($stats['ekspedisi'] ?? 0) }} Surat
                            </span>
                        @elseif ($activeTab === 'template')
                            <span class="badge"
                                style="font-size: var(--text-2xs, 0.6875rem); padding: 2px 8px; border-radius: var(--radius-lg, 12px); background: rgba(124,58,237,0.1); color: var(--purple, #7c3aed); border: 1px solid rgba(124,58,237,0.25);">
                                 Autocrat &mdash; 62 Klasifikasi Indeks Surat
                            </span>
                        @endif
                    </div>
                    <div style="display: flex; align-items: center; gap: 10px; margin-top: 4px; flex-wrap: wrap;">
                        @if ($activeTab === 'template')
                            <span
                                style="font-family: inherit; font-size: var(--text-lg, 1.125rem); font-weight: 700; color: var(--text-color);">
                                Penerbitan Surat Dinas Otomatis &amp; Lembar Ber-KOP Resmi
                            </span>
                        @else
                            <span id="labelNomorSuratKeluar"
                                style="font-family: 'JetBrains Mono', 'Fira Code', 'Courier New', monospace; font-size: var(--text-xl, 1.25rem); font-weight: 800; color: {{ $curCfg['color'] }}; background: {{ $curCfg['bg'] }}; padding: 4px 12px; border-radius: var(--radius-md, 8px); border: 1px solid {{ $curCfg['border'] }}; letter-spacing: 0.5px;">
                                {{ $curCfg['nomor'] }}
                            </span>
                        @endif
                    </div>
                </div>
            </div>

            <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                @if ($activeTab === 'template')
                    @if ($canCreate)
                        <button type="button" class="btn btn-primary" id="btnHeroOpenPilihJenisSurat" onclick="document.getElementById('btnOpenPilihJenisSurat')?.click()"
                            style="padding: 8px 14px; font-size: var(--text-base, 0.875rem); border-radius: var(--radius-md, 8px); display: inline-flex; align-items: center; gap: 7px; background: {{ $curCfg['color'] }}; border-color: {{ $curCfg['color'] }};"
                            title="Buat Surat Baru Menggunakan Template">
                            <i class="fas fa-plus"></i> <span>Buat Surat Baru</span>
                        </button>
                    @endif
                @else
                    <button type="button" class="btn btn-outline" onclick="copyNomorSurat(this, '{{ $curCfg['nomor'] }}')"
                        style="padding: 8px 14px; font-size: var(--text-base, 0.875rem); border-radius: var(--radius-md, 8px); display: inline-flex; align-items: center; gap: 7px; background: var(--card-bg);"
                        title="Salin nomor surat ke clipboard">
                        <i class="fas fa-copy" style="color: {{ $curCfg['color'] }};"></i> <span>Salin Nomor</span>
                    </button>

                    @if ($curCfg['nomor'] !== '-')
                        <button type="button" class="btn btn-primary"
                            onclick="filterByNomorSurat('{{ $curCfg['nomor'] }}')"
                            style="padding: 8px 14px; font-size: var(--text-base, 0.875rem); border-radius: var(--radius-md, 8px); display: inline-flex; align-items: center; gap: 7px; background: {{ $curCfg['color'] }}; border-color: {{ $curCfg['color'] }};"
                            title="Filter / temukan nomor ini pada datatable">
                            <i class="fas fa-search"></i> <span>Cari di Datatable</span>
                        </button>
                    @endif

                    @if ($activeTab === 'ekspedisi')
                        <a href="{{ route('dashboard.persuratan.keluar.ekspedisi.cetak', array_filter(['q' => $q ?? '', 'status' => $status ?? '', 'kode_indeks' => $kodeIndeks ?? ''])) }}"
                            target="_blank" class="btn btn-outline"
                            style="padding: 8px 14px; font-size: var(--text-base, 0.875rem); border-radius: var(--radius-md, 8px); display: inline-flex; align-items: center; gap: 7px; background: var(--card-bg); border-color: rgba(245,158,11,0.4); color: #f59e0b;"
                            title="Cetak Buku Ekspedisi Lengkap">
                            <i class="fas fa-print"></i> <span>Cetak Ekspedisi</span>
                        </a>
                    @endif
                @endif
            </div>
        </div>

        <!-- Unified Datatable Surat Keluar (Toolbar + Table + Pagination dalam 1 Card Terpadu) -->
        <div class="card datatable-card-wrapper" id="tableDataContainer">
            <!-- 1. Toolbar Header (Entries, Filters & Live Search) -->
            <div class="datatable-toolbar">
                <div
                    style="display: flex; flex-wrap: wrap; gap: 12px; justify-content: space-between; align-items: center;">
                    <div style="display: flex; flex-wrap: wrap; gap: 10px; align-items: center;">
                        <div class="toolbar-entries">
                            <label for="perPageSelect" style="margin: 0;">Tampilkan</label>
                            <select id="perPageSelect" name="perPage" class="per-page-select" style="height: 38px;">
                                @foreach ([10, 15, 25, 50, 100] as $n)
                                    <option value="{{ $n }}" {{ ($perPage ?? 25) == $n ? 'selected' : '' }}>{{ $n }}</option>
                                @endforeach
                            </select>
                            <span>entri</span>
                        </div>

                        @if (($tab ?? '') !== 'spt')
                            <select id="filterKodeIndeks" name="kode_indeks" class="toolbar-filter-select"
                                style="height: 38px;">
                                <option value="">Semua Kategori Indeks</option>
                                @foreach ($indeksList as $idx)
                                    <option value="{{ $idx->kode }}" {{ ($kodeIndeks ?? '') === $idx->kode ? 'selected' : '' }}>{{ $idx->kode }} - {{ $idx->judul }}</option>
                                @endforeach
                            </select>
                        @endif

                        @if (($tab ?? '') !== 'spt' && ($tab ?? '') !== 'template')
                            <select id="filterStatus" name="status" class="toolbar-filter-select"
                                style="height: 38px;">
                                <option value="">Semua Status</option>
                                <option value="selesai" {{ ($status ?? '') === 'selesai' ? 'selected' : '' }}>Selesai / Terbit</option>
                                <option value="draf" {{ ($status ?? '') === 'draf' ? 'selected' : '' }}>Draf</option>
                                <option value="diarsipkan" {{ ($status ?? '') === 'diarsipkan' ? 'selected' : '' }}>Diarsipkan</option>
                            </select>
                        @endif

                        @if (($tab ?? '') !== 'template')
                            <select id="filterBulan" name="bulan" class="toolbar-filter-select"
                                style="height: 38px; min-width: 120px;" title="Filter Bulan Surat">
                                <option value="">Semua Bulan</option>
                                @foreach ([1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'] as $mNum => $mName)
                                    <option value="{{ $mNum }}" {{ (string) ($bulan ?? '') === (string) $mNum ? 'selected' : '' }}>{{ $mName }}</option>
                                @endforeach
                            </select>

                            <div
                                style="display: inline-flex; align-items: center; gap: 6px; background: var(--card-bg); border: 1px solid var(--border-color); border-radius: var(--radius-md, 8px); padding: 0 10px; height: 38px; box-sizing: border-box; flex-shrink: 0;">
                                <i class="fas fa-calendar-day text-primary" style="font-size: var(--text-sm, 0.8125rem);"
                                    title="Rentang Tanggal Surat"></i>
                                <input type="date" id="filterTanggalMulai" name="tanggal_mulai"
                                    value="{{ $tglMulai ?? '' }}" title="Tanggal Mulai"
                                    style="border: none; background: transparent; color: var(--text-color); font-size: var(--text-sm, 0.8125rem); outline: none; width: 122px;">
                                <span style="color: var(--text-muted); font-size: var(--text-sm, 0.8125rem);">s.d.</span>
                                <input type="date" id="filterTanggalSelesai" name="tanggal_selesai"
                                    value="{{ $tglSelesai ?? '' }}" title="Tanggal Selesai"
                                    style="border: none; background: transparent; color: var(--text-color); font-size: var(--text-sm, 0.8125rem); outline: none; width: 122px;">
                            </div>
                        @endif

                        @if (!empty($q) || !empty($status) || !empty($kodeIndeks) || !empty($bulan) || !empty($tglMulai) || !empty($tglSelesai))
                            <a href="{{ route('dashboard.persuratan.keluar.index', ['tab' => $tab ?? 'keluar']) }}"
                                class="btn btn-outline btn-reset-filter"
                                style="width: 38px; height: 38px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: var(--radius-md, 8px);"
                                title="Reset filter" data-live-reset>
                                <i class="fas fa-undo"></i>
                            </a>
                        @endif

                        @if (($tab ?? '') === 'ekspedisi')
                            <a href="{{ route('dashboard.persuratan.keluar.ekspedisi.cetak', array_filter(['q' => $q ?? '', 'status' => $status ?? '', 'kode_indeks' => $kodeIndeks ?? ''])) }}"
                                target="_blank" class="btn btn-outline"
                                style="padding: 7px 12px; font-size: var(--text-base, 0.875rem); display: inline-flex; align-items: center; gap: 6px; color: var(--success, #10b981); border-color: rgba(16,185,129,0.35);"
                                title="Cetak Buku Ekspedisi Kolektif Sesuai Filter">
                                <i class="fas fa-print"></i> Cetak Rekap Ekspedisi
                            </a>
                        @endif
                    </div>

                    <div class="live-search-wrap" style="height: 38px;">
                        <i class="fas fa-search search-icon"></i>
                        <input type="text" id="liveSearch" name="q"
                            placeholder="{{ ($tab ?? '') === 'template' ? 'Cari template naskah, kode indeks...' : (($tab ?? '') === 'spt' ? 'Cari nomor SPT, kegiatan, tujuan...' : 'Cari nomor surat, perihal, tujuan...') }}"
                            value="{{ $q ?? '' }}" autocomplete="off">
                        <button type="button" id="clearSearch" class="clear-search {{ !empty($q) ? 'visible' : '' }}"
                            title="Hapus pencarian">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                </div>
            </div>

            <!-- 2. Konten Datatable Sesuai Tab Aktif -->
            @if (($tab ?? '') === 'template')
                <!-- Container Datatable: Katalog Template Naskah Dinas -->
                <div class="table-responsive-stack" style="overflow-x: auto; width: 100%;">
                    <table class="table table-pd" style="width: 100%; border-collapse: collapse; margin-bottom: 0;">
                        <thead>
                            <tr style="border-bottom: 1px solid var(--border-color); background: rgba(0,0,0,0.02);">
                                <th
                                    style="padding: 12px 16px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; width: 45px; text-align: center;">
                                    No</th>
                                <th
                                    style="padding: 12px 16px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; width: 140px;">
                                    Kode Indeks</th>
                                <th
                                    style="padding: 12px 16px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase;">
                                    Nama Naskah / Template</th>
                                <th
                                    style="padding: 12px 16px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; width: 160px;">
                                    Kategori</th>
                                <th
                                    style="padding: 12px 16px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase;">
                                    Deskripsi Naskah Dinas</th>
                                <th
                                    style="padding: 12px 16px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; text-align: center; width: 140px;">
                                    Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($items as $idx => $tmpl)
                                <tr style="border-bottom: 1px solid var(--border-color);">
                                    <td style="padding: 12px 16px; text-align: center; font-size: var(--text-base, 0.875rem); color: var(--text-muted);"
                                        data-label="No">
                                        {{ $items->firstItem() + $idx }}
                                    </td>
                                    <td style="padding: 12px 16px;" data-label="Kode Indeks">
                                        <span class="badge-compact"
                                            style="background: rgba(99,102,241,0.12); color: var(--primary); font-family: monospace; font-weight: 700; font-size: var(--text-sm, 0.8125rem);">
                                            <i class="fas fa-hashtag me-1"></i> {{ $tmpl->kode }}
                                        </span>
                                    </td>
                                    <td style="padding: 12px 16px;" data-label="Nama Naskah">
                                        <div style="font-weight: 700; color: var(--text-color); font-size: var(--text-base, 0.875rem);">
                                            {{ $tmpl->judul }}
                                        </div>
                                    </td>
                                    <td style="padding: 12px 16px;" data-label="Kategori">
                                        <span class="badge-compact"
                                            style="background: rgba(16,185,129,0.1); color: var(--success, #10b981); text-transform: capitalize; font-weight: 600;">
                                            <i class="fas fa-folder me-1"></i> {{ $tmpl->kategori }}
                                        </span>
                                    </td>
                                    <td style="padding: 12px 16px; font-size: var(--text-sm, 0.8125rem); color: var(--text-muted); line-height: 1.4;" data-label="Deskripsi">
                                        {{ $tmpl->keterangan ?: 'Format baku naskah dinas kedinasan sekolah.' }}
                                    </td>
                                    <td style="padding: 12px 16px; text-align: center;" data-label="Aksi">
                                        @if ($canCreate)
                                            <button type="button" class="btn btn-sm btn-primary btn-trigger-template-row"
                                                data-code="{{ $tmpl->kode }}" data-judul="{{ $tmpl->judul }}" data-kategori="{{ $tmpl->kategori }}"
                                                style="padding: 5px 12px; font-size: var(--text-xs, 0.75rem); display: inline-flex; align-items: center; gap: 5px; border-radius: var(--radius-sm, 6px);"
                                                title="Buat Surat Menggunakan Template Ini">
                                                <i class="fas fa-pen-to-square"></i> Buat Surat
                                            </button>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6"
                                        style="padding: 30px; text-align: center; color: var(--text-muted);">
                                        <i class="fas fa-search mb-2"
                                            style="font-size: var(--text-3xl, 1.875rem); opacity: 0.5; display: block;"></i>
                                        <div>Tidak ada template naskah dinas yang sesuai dengan kata kunci pencarian.</div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @else
                <!-- Container Datatable: Surat Keluar Terpadu (Mengkoordinir Surat Umum, SKET, dan SPT) -->
                <div class="table-responsive-stack" style="overflow-x: auto; width: 100%;">
                    <table class="table table-pd" style="width: 100%; border-collapse: collapse; margin-bottom: 0;">
                        <thead>
                            <tr style="border-bottom: 1px solid var(--border-color); background: rgba(0,0,0,0.02);">
                                <th class="sortable-th {{ ($sort ?? '') === 'nomor_surat' ? 'sorted' : '' }}"
                                    data-sort="nomor_surat"
                                    style="padding: 12px 16px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase;">
                                    No. Surat &amp; Kategori
                                    <span class="sort-icon">{!! ($sort ?? '') === 'nomor_surat' ? (($sortDir ?? '') === 'asc' ? '&#9650;' : '&#9660;') : '&#9650;&#9660;' !!}</span>
                                </th>
                                <th
                                    style="padding: 12px 16px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase;">
                                    Perihal &amp; Tujuan Penerima
                                </th>
                                <th class="sortable-th {{ ($sort ?? '') === 'tanggal_surat' ? 'sorted' : '' }}"
                                    data-sort="tanggal_surat"
                                    style="padding: 12px 16px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; width: 130px;">
                                    Tgl Surat
                                    <span class="sort-icon">{!! ($sort ?? '') === 'tanggal_surat' ? (($sortDir ?? '') === 'asc' ? '&#9650;' : '&#9660;') : '&#9650;&#9660;' !!}</span>
                                </th>
                                <th
                                    style="padding: 12px 16px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; width: 100px; text-align: center;">
                                    Arsip HDD
                                </th>
                                <th
                                    style="padding: 12px 16px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; width: 110px; text-align: center;">
                                    Status
                                </th>
                                <th
                                    style="padding: 12px 16px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; width: 120px; text-align: center;">
                                    Aksi
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($items as $item)
                                @php
                                    $suratKet = $item->suratKeterangan;
                                    $isKet = !empty($suratKet);
                                    $jenisKet = $suratKet?->jenis_surat;
                                    $labelKet = match ($jenisKet) {
                                        'kelakuan_baik' => 'Berkelakuan Baik',
                                        'panggilan_ortu' => 'Panggilan Ortu',
                                        'rekomendasi' => 'Rekomendasi',
                                        default => 'Siswa Aktif',
                                    };
                                    $badgeKetStyle = match ($jenisKet) {
                                        'kelakuan_baik' => 'background: rgba(16,185,129,0.1); color: #10b981;',
                                        'panggilan_ortu' => 'background: rgba(239,68,68,0.1); color: #ef4444;',
                                        'rekomendasi' => 'background: rgba(245,158,11,0.1); color: #f59e0b;',
                                        default => 'background: rgba(99,102,241,0.1); color: var(--primary);',
                                    };

                                    $sptItem =
                                        $item->spt ??
                                        (str_contains($item->nomor_surat, '/SPT/') ||
                                        ($item->kode_indeks === '800' &&
                                            str_contains(strtolower($item->perihal), 'tugas'))
                                            ? \Illuminate\Support\Facades\DB::table('gtk_spt')
                                                ->where('nomor_spt', $item->nomor_surat)
                                                ->first()
                                            : null);
                                    $isSpt = !empty($sptItem) || str_contains($item->nomor_surat, '/SPT/');

                                    $tmplItem =
                                        $item->templateDoc ??
                                        (str_contains(strtolower($item->keterangan ?? ''), 'autocrat')
                                            ? \Illuminate\Support\Facades\DB::table('persuratan_templates')
                                                ->where('nomor_surat', $item->nomor_surat)
                                                ->first()
                                            : null);
                                    $isTmpl =
                                        !empty($tmplItem) ||
                                        str_contains(strtolower($item->keterangan ?? ''), 'autocrat');
                                @endphp
                                <tr style="border-bottom: 1px solid var(--border-color);">
                                    <td style="padding: 12px 16px;">
                                        <div
                                            style="font-family: monospace; font-weight: 700; font-size: var(--text-base, 0.875rem); color: var(--text-color);">
                                            {{ $item->nomor_surat }}
                                        </div>
                                        <div
                                            style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted); margin-top: 2px; display: flex; flex-wrap: wrap; gap: 4px; align-items: center;">
                                            <span class="badge-compact"
                                                style="background: rgba(16,185,129,0.1); color: var(--success, #10b981);">Idx:
                                                {{ $item->kode_indeks ?: '-' }}</span>
                                            @if ($isKet)
                                                <span class="badge-compact" style="{{ $badgeKetStyle }}"><i
                                                        class="fas fa-graduation-cap me-1"></i>{{ $labelKet }}</span>
                                            @elseif ($isSpt)
                                                <span class="badge-compact"
                                                    style="background: rgba(37,99,235,0.12); color: var(--primary-hover, #2563eb); border: 1px solid rgba(37,99,235,0.25);"><i
                                                        class="fas fa-file-contract me-1"></i>SPT Dinas</span>
                                            @elseif ($isTmpl)
                                                <span class="badge-compact"
                                                    style="background: rgba(124,58,237,0.12); color: var(--purple, #7c3aed); border: 1px solid rgba(124,58,237,0.25);"><i
                                                        class="fas fa-wand-magic-sparkles me-1"></i>Template</span>
                                            @else
                                                <span class="badge-compact"
                                                    style="background: rgba(16,185,129,0.1); color: var(--success, #10b981);">Surat
                                                    Dinas</span>
                                            @endif
                                            @if ($item->sarprasAset)
                                                <span class="badge-compact"
                                                    style="background: rgba(245,158,11,0.12); color: var(--warning, #d97706); border: 1px solid rgba(245,158,11,0.25);">
                                                    <i class="fas fa-boxes-stacked me-1"></i> Aset:
                                                    {{ $item->sarprasAset->kode_aset }}
                                                </span>
                                            @endif
                                        </div>
                                    </td>

                                    <td style="padding: 12px 16px;">
                                        <div
                                            style="font-weight: 600; font-size: var(--text-base, 0.875rem); color: var(--text-color); margin-bottom: 2px;">
                                            {{ $item->perihal }}
                                        </div>
                                        <div style="font-size: var(--text-sm, 0.8125rem); color: var(--text-muted);">
                                            <i class="fas fa-location-arrow text-success me-1"></i> Kepada / Lokasi:
                                            <strong>{{ $item->tujuan_penerima ?: '-' }}</strong>
                                        </div>
                                        @if ($item->sarprasAset)
                                            <div style="font-size: var(--text-xs, 0.75rem); color: var(--warning, #d97706); margin-top: 3px;">
                                                <i class="fas fa-box me-1"></i> Barang:
                                                <strong>{{ $item->sarprasAset->nama_barang }}</strong>
                                                ({{ $item->sarprasAset->merk_tipe ?: 'Merk -' }} &bull; Kondisi:
                                                {{ ucfirst($item->sarprasAset->kondisi) }})
                                            </div>
                                        @endif
                                        @if ($isKet && $suratKet && $suratKet->siswa)
                                            <div style="font-size: var(--text-xs, 0.75rem); color: var(--primary); margin-top: 3px;">
                                                <i class="fas fa-user-graduate me-1"></i> Siswa:
                                                <strong>{{ $suratKet->siswa->nama }}</strong> (NISN:
                                                {{ $suratKet->siswa->nisn ?: '-' }})
                                            </div>
                                        @elseif ($isSpt && $sptItem)
                                            <div style="font-size: var(--text-xs, 0.75rem); color: var(--primary-hover, #2563eb); margin-top: 3px;">
                                                <i class="fas fa-calendar-day me-1"></i> Waktu:
                                                {{ \Carbon\Carbon::parse($sptItem->tanggal_berangkat)->translatedFormat('d M Y') }}
                                                s/d
                                                {{ \Carbon\Carbon::parse($sptItem->tanggal_kembali)->translatedFormat('d M Y') }}
                                                ({{ $sptItem->lama_hari }} Hari) &bull; Anggaran:
                                                {{ $sptItem->beban_anggaran }}
                                            </div>
                                        @endif
                                    </td>

                                    <td style="padding: 12px 16px;">
                                        <div style="font-size: var(--text-sm, 0.8125rem); color: var(--text-color);">
                                            <i class="far fa-calendar-alt text-muted me-1"></i>
                                            {{ date('d/m/Y', strtotime($item->tanggal_surat)) }}
                                        </div>
                                        <div style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted); margin-top: 2px;">
                                            Oleh: {{ $item->created_by ?: 'Petugas' }}
                                        </div>
                                    </td>

                                    <td style="padding: 12px 16px; text-align: center;">
                                        @if (!empty($item->file_path))
                                            <button type="button" class="btn-icon text-primary btn-view-dokumen"
                                                title="Pratinjau Berkas dari HDD"
                                                data-view-url="{{ route('dashboard.persuratan.dokumen.view', $item->id) }}"
                                                data-download-url="{{ route('dashboard.persuratan.dokumen.download', $item->id) }}"
                                                data-title="Surat Keluar: {{ $item->nomor_surat }} - {{ $item->perihal }}"
                                                data-mime="{{ str_contains($item->file_path, '.pdf') ? 'application/pdf' : 'image/jpeg' }}">
                                                <i class="fas fa-file-pdf" style="font-size: var(--text-lg, 1.125rem); color: var(--danger, #ef4444);"></i>
                                            </button>
                                        @else
                                            <span
                                                style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted); font-style: italic;">
                                                Tanpa Berkas
                                            </span>
                                        @endif
                                    </td>

                                    <td style="padding: 12px 16px; text-align: center;">
                                        <span
                                            class="badge-compact {{ $item->status === 'selesai' ? 'badge-success' : ($item->status === 'draf' ? 'badge-warning' : 'badge-secondary') }}">
                                            {{ $item->status === 'selesai' ? 'Terbit' : ucfirst($item->status) }}
                                        </span>
                                    </td>

                                    <td style="padding: 12px 16px; text-align: center;">
                                        <div class="table-actions"
                                            style="display: flex; gap: 4px; justify-content: center;">
                                            <!-- Jika Surat Keterangan Siswa: Tombol Cetak Resmi -->
                                            @if ($isKet && $suratKet)
                                                <a href="{{ route('dashboard.persuratan.keterangan.cetak', $suratKet->id) }}"
                                                    target="_blank" class="btn-icon text-primary"
                                                    title="Cetak Lembar Resmi Surat Keterangan (Kop &amp; QR Code)">
                                                    <i class="fas fa-print"></i>
                                                </a>
                                                <a href="{{ url('/v/doc/' . $suratKet->doc_id) }}" target="_blank"
                                                    class="btn-icon text-info"
                                                    title="Lihat Halaman Verifikasi Publik (QR)">
                                                    <i class="fas fa-qrcode"></i>
                                                </a>
                                            @endif

                                            <!-- Jika SPT Dinas: Tombol Cetak SPT Resmi -->
                                            @if ($isSpt && $sptItem)
                                                <a href="{{ route('dashboard.persuratan.keluar.spt.cetak', $sptItem->id) }}"
                                                    target="_blank" class="btn-icon" style="color: var(--primary-hover, #2563eb);"
                                                    title="Cetak Lembar SPT Resmi (A4 Ber-KOP)">
                                                    <i class="fas fa-print"></i>
                                                </a>
                                            @endif

                                            <!-- Jika Template Autocrat: Tombol Cetak Template -->
                                            @if ($isTmpl && $tmplItem)
                                                <a href="{{ route('dashboard.persuratan.keluar.template.cetak', $tmplItem->id) }}"
                                                    target="_blank" class="btn-icon text-primary"
                                                    title="Cetak Surat Template">
                                                    <i class="fas fa-print"></i>
                                                </a>
                                                <a href="{{ url('/v/doc/' . $tmplItem->doc_id) }}" target="_blank"
                                                    class="btn-icon text-info"
                                                    title="Halaman Verifikasi Publik (QR Code)">
                                                    <i class="fas fa-qrcode"></i>
                                                </a>
                                            @endif

                                            <!-- Tombol Cetak Lembar Ekspedisi / Tanda Terima -->
                                            <a href="{{ route('dashboard.persuratan.keluar.ekspedisi.cetak', $item->id) }}"
                                                target="_blank" class="btn-icon text-success"
                                                title="Cetak Tanda Terima Ekspedisi Surat Ini">
                                                <i class="fas fa-receipt"></i>
                                            </a>

                                            @if ($canUpdate && !$isSpt && !$isTmpl)
                                                <button type="button" class="btn-icon btn-edit-keluar"
                                                    title="Edit Surat Keluar" data-id="{{ $item->id }}"
                                                    data-nomor="{{ $item->nomor_surat }}"
                                                    data-indeks="{{ $item->kode_indeks }}"
                                                    data-perihal="{{ $item->perihal }}"
                                                    data-tujuan="{{ $item->tujuan_penerima }}"
                                                    data-tgl-surat="{{ $item->tanggal_surat }}"
                                                    data-aset-id="{{ $item->sarpras_aset_id }}"
                                                    data-status="{{ $item->status }}"
                                                    data-keterangan="{{ $item->keterangan }}"
                                                    data-file-path="{{ $item->file_path }}"
                                                    data-file-name="{{ $item->file_name_original }}">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                            @endif

                                            @if ($canDelete)
                                                <form
                                                    action="{{ route('dashboard.persuratan.keluar.destroy', $item->id) }}"
                                                    method="POST" data-confirm="delete"
                                                    data-name="Surat Keluar No. {{ $item->nomor_surat }}">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn-icon text-danger"
                                                        title="Hapus Surat Keluar">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6"
                                        style="text-align: center; padding: 40px 16px; color: var(--text-muted);">
                                        <i class="fas fa-paper-plane"
                                            style="font-size: var(--text-3xl, 1.875rem); opacity: 0.3; margin-bottom: 10px; display: block;"></i>
                                        Tidak ada data surat keluar yang sesuai kriteria pencarian.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @endif

            <!-- 3. Footer Paginasi Terpadu Datatable -->
            @if ($items->hasPages())
                <div class="datatable-footer">
                    @include('partials.datatable-pagination', ['paginator' => $items])
                </div>
            @endif
        </div>

        @include('dashboard.persuratan.partials.modal-surat-keluar')

        @include('dashboard.persuratan.partials.modal-import-persuratan', [
            'importJenis' => 'keluar',
            'importStoreUrl' => route('dashboard.persuratan.keluar.import'),
            'importTemplateUrl' => route('dashboard.persuratan.keluar.import.template'),
            'importKolom' => ['nomor_surat', 'kode_indeks', 'tujuan_penerima', 'perihal', 'tanggal_surat', 'status', 'keterangan'],
        ])
    @endsection

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                const modalAgenda = document.getElementById('modalAgendaKeluar');
                const btnOpenAgenda = document.getElementById('btnOpenCetakAgendaKeluar');
                const btnCloseAgenda = document.getElementById('btnCloseModalAgendaKeluar');
                const btnCancelAgenda = document.getElementById('btnCancelModalAgendaKeluar');

                if (btnOpenAgenda && modalAgenda) {
                    btnOpenAgenda.addEventListener('click', () => {
                        modalAgenda.style.display = 'flex';
                        document.body.classList.add('modal-open');
                    });
                }

                function closeAgendaModal() {
                    if (!modalAgenda) return;
                    modalAgenda.style.display = 'none';
                    document.body.classList.remove('modal-open');
                }

                if (btnCloseAgenda) btnCloseAgenda.addEventListener('click', closeAgendaModal);
                if (btnCancelAgenda) btnCancelAgenda.addEventListener('click', closeAgendaModal);
                if (modalAgenda) {
                    modalAgenda.addEventListener('click', (e) => {
                        if (e.target === modalAgenda) closeAgendaModal();
                    });
                }
            });

            function copyNomorSurat(btn, text) {
                if (!text || text === '-') return;
                const oldHtml = btn.innerHTML;
                const updateBtn = () => {
                    btn.innerHTML =
                        '<i class="fas fa-check text-success"></i> <span style="color:var(--success, #10b981);">Tersalin!</span>';
                    setTimeout(() => {
                        btn.innerHTML = oldHtml;
                    }, 2000);
                };
                if (navigator.clipboard && window.isSecureContext) {
                    navigator.clipboard.writeText(text).then(updateBtn).catch(() => fallbackCopy(text, updateBtn));
                } else {
                    fallbackCopy(text, updateBtn);
                }
            }

            function fallbackCopy(text, cb) {
                const ta = document.createElement('textarea');
                ta.value = text;
                ta.style.position = 'fixed';
                ta.style.opacity = '0';
                document.body.appendChild(ta);
                ta.select();
                try {
                    document.execCommand('copy');
                    if (cb) cb();
                } catch (e) {}
                document.body.removeChild(ta);
            }

            function filterByNomorSurat(text) {
                if (!text || text === '-') return;
                const input = document.getElementById('liveSearch');
                if (input) {
                    input.value = text;
                    input.focus();
                    input.dispatchEvent(new Event('input', {
                        bubbles: true
                    }));
                    const clearBtn = document.getElementById('clearSearch');
                    if (clearBtn) clearBtn.classList.add('visible');
                } else {
                    const url = new URL(window.location.href);
                    url.searchParams.set('q', text);
                    url.searchParams.set('page', '1');
                    window.location.href = url.toString();
                }
            }
        </script>
        <script
            src="{{ asset('js/persuratan-keluar.js') }}?v={{ file_exists(public_path('js/persuratan-keluar.js')) ? filemtime(public_path('js/persuratan-keluar.js')) : time() }}">
        </script>
        <script
            src="{{ asset('js/persuratan-import.js') }}?v={{ file_exists(public_path('js/persuratan-import.js')) ? filemtime(public_path('js/persuratan-import.js')) : time() }}">
        </script>
        <script
            src="{{ asset('js/searchable-select.js') }}?v={{ file_exists(public_path('js/searchable-select.js')) ? filemtime(public_path('js/searchable-select.js')) : time() }}">
        </script>
    @endpush
