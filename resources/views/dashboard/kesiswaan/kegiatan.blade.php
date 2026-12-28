@extends('layouts.dashboard')

@section('title', 'Kegiatan Siswa (OSIS, Organisasi, Ekstrakurikuler & Agenda) — SAE')
@section('dash_title', 'Kegiatan Siswa')

@section('content')
    <!-- 1. Header Banner & Actions -->
    <div class="dash-banner">
        <div>
                <div>
                <h2 style="font-size: var(--text-xl, 1.25rem); font-weight: 800; color: var(--text-color); margin: 0;">
                        Kegiatan Siswa
                    </h2>
                <p style="margin: 2px 0 0 0; font-size: var(--text-sm, 0.8125rem); color: var(--text-muted);">
                        OSIS, ekstrakurikuler, dan agenda kegiatan sekolah.
                    </p>
            </div>
        </div>

        <div class="dash-banner-actions" style="display: flex; gap: 8px; align-items: center; flex-wrap: wrap;">
            @if ($canCreate)
                <button type="button" class="btn btn-outline" id="btnOpenOrganisasiModal"
                    title="Tambah Organisasi Kesiswaan"
                    style="width: 38px; height: 38px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: var(--radius-md, 8px);">
                    <i class="fas fa-sitemap text-primary"></i>
                </button>
                <button type="button" class="btn btn-outline" id="btnOpenEkskulModal" title="Tambah Ekstrakurikuler"
                    style="width: 38px; height: 38px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: var(--radius-md, 8px);">
                    <i class="fas fa-futbol text-success"></i>
                </button>
                <button type="button" class="btn btn-primary" id="btnOpenAgendaModal" title="Tambah Agenda Kegiatan"
                    style="width: 38px; height: 38px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: var(--radius-md, 8px);">
                    <i class="fas fa-calendar-plus"></i>
                </button>
            @endif
        </div>
    </div>

    <!-- 2. Stat Grid Baku SAE -->
    <div class="dash-stat-grid" style="margin-bottom: 20px;">
        <div class="dash-stat-card">
            <div class="dash-stat-icon" style="background: rgba(59,130,246,0.12); color: var(--primary-hover, #2563eb);">
                <i class="fas fa-id-badge"></i>
            </div>
            <div class="dash-stat-info">
                <div class="dash-stat-value">{{ $stats['total_osis'] ? 'Aktif' : '-' }}</div>
                <div class="dash-stat-label">Status OSIS</div>
            </div>
        </div>
        <div class="dash-stat-card">
            <div class="dash-stat-icon" style="background: rgba(168,85,247,0.12); color: #a855f7;">
                <i class="fas fa-sitemap"></i>
            </div>
            <div class="dash-stat-info">
                <div class="dash-stat-value">{{ number_format($stats['total_organisasi'] ?? 0) }}</div>
                <div class="dash-stat-label">Organisasi Lain</div>
            </div>
        </div>
        <div class="dash-stat-card">
            <div class="dash-stat-icon" style="background: rgba(16,185,129,0.12); color: var(--success, #10b981);">
                <i class="fas fa-futbol"></i>
            </div>
            <div class="dash-stat-info">
                <div class="dash-stat-value">{{ number_format($stats['total_ekskul'] ?? 0) }}</div>
                <div class="dash-stat-label">Ekstrakurikuler</div>
            </div>
        </div>
        <div class="dash-stat-card">
            <div class="dash-stat-icon" style="background: rgba(245,158,11,0.12); color: var(--warning, #f59e0b);">
                <i class="fas fa-calendar-check"></i>
            </div>
            <div class="dash-stat-info">
                <div class="dash-stat-value">{{ number_format($stats['total_agenda'] ?? 0) }}</div>
                <div class="dash-stat-label">Total Agenda</div>
            </div>
        </div>
    </div>

    <!-- 3. Navigation Tabs Wrapper -->
    <div class="periode-nav-wrapper" style="margin-bottom: 20px;">
        <div class="periode-nav-desktop">
            <a href="{{ route('dashboard.kesiswaan.kegiatan.index', ['tab' => 'osis']) }}"
                class="periode-nav-tab {{ $activeTab === 'osis' ? 'active' : '' }}">
                <i class="fas fa-id-badge"></i> OSIS
            </a>
            <a href="{{ route('dashboard.kesiswaan.kegiatan.index', ['tab' => 'organisasi']) }}"
                class="periode-nav-tab {{ $activeTab === 'organisasi' ? 'active' : '' }}">
                <i class="fas fa-sitemap"></i> Organisasi
            </a>
            <a href="{{ route('dashboard.kesiswaan.kegiatan.index', ['tab' => 'ekskul']) }}"
                class="periode-nav-tab {{ $activeTab === 'ekskul' ? 'active' : '' }}">
                <i class="fas fa-futbol"></i> Ekstrakurikuler
            </a>
            <a href="{{ route('dashboard.kesiswaan.kegiatan.index', ['tab' => 'agenda']) }}"
                class="periode-nav-tab {{ $activeTab === 'agenda' ? 'active' : '' }}">
                <i class="fas fa-calendar-days"></i> Agenda
            </a>
        </div>
    </div>

    <!-- Unified Datatable Kegiatan Kesiswaan (Toolbar + Table + Pagination dalam 1 Card Terpadu) -->
    <div class="card datatable-card-wrapper" id="tableDataContainer">
        <!-- 1. Toolbar Header Datatable Baku SAE (Entries, Filters & Live Search) -->
        <div class="datatable-toolbar">
            <div style="display: flex; flex-wrap: wrap; gap: 12px; justify-content: space-between; align-items: center;">
                <div style="display: flex; flex-wrap: wrap; gap: 10px; align-items: center;">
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

                    @if ($activeTab === 'ekskul')
                        <select id="filterKategori" name="kategori" class="toolbar-filter-select" style="height: 38px;">
                            <option value="">Semua Kategori Ekskul</option>
                            <option value="olahraga" {{ $kategori === 'olahraga' ? 'selected' : '' }}>Olahraga</option>
                            <option value="seni" {{ $kategori === 'seni' ? 'selected' : '' }}>Seni &amp; Budaya</option>
                            <option value="akademik" {{ $kategori === 'akademik' ? 'selected' : '' }}>Akademik</option>
                            <option value="keagamaan" {{ $kategori === 'keagamaan' ? 'selected' : '' }}>Keagamaan</option>
                            <option value="bela_negara" {{ $kategori === 'bela_negara' ? 'selected' : '' }}>Bela Negara
                            </option>
                        </select>
                    @endif

                    @if (!empty($q) || !empty($kategori))
                        <a href="{{ route('dashboard.kesiswaan.kegiatan.index', ['tab' => $activeTab]) }}"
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
                        placeholder="Cari kegiatan / organisasi / ekskul..." value="{{ $q ?? '' }}"
                        autocomplete="off">
                    <button type="button" id="clearSearch" class="clear-search {{ !empty($q) ? 'visible' : '' }}"
                        title="Hapus pencarian">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </div>
        </div>

        <!-- 2. Content Sesuai Tab -->
        @if ($activeTab === 'osis')
            <!-- TAB 1: OSIS -->
            <div style="padding: 20px;">
                @if ($osis)
                    <div style="display: grid; grid-template-columns: 1fr 2fr; gap: 20px;">
                        <div class="card" style="padding: 24px; text-align: center;">
                            <div
                                style="width: 80px; height: 80px; border-radius: 50%; background: rgba(59,130,246,0.12); color: var(--primary-hover, #2563eb); display: flex; align-items: center; justify-content: center; font-size: var(--text-3xl, 1.875rem); margin: 0 auto 14px;">
                                <i class="fas fa-id-badge"></i>
                            </div>
                            <h3 style="margin: 0; font-size: var(--text-xl, 1.25rem); font-weight: 800; color: var(--text-color);">
                                {{ $osis->nama_organisasi }}</h3>
                            <div style="font-size: var(--text-base, 0.875rem); color: var(--primary); font-weight: 700; margin-top: 4px;">Masa
                                Bakti:
                                {{ $osis->masa_bakti }}</div>
                            <hr style="border: none; border-top: 1px solid var(--border-color); margin: 16px 0;">
                            <div style="text-align: left; font-size: var(--text-base, 0.875rem); line-height: 1.8;">
                                <div><strong>Ketua:</strong> {{ $osis->ketua?->nama ?: '-' }}</div>
                                <div><strong>Pembina:</strong> {{ $osis->pembina?->nama ?: '-' }}</div>
                            </div>
                        </div>
                        <div class="card table-responsive-stack" id="tableDataContainer" style="padding: 20px;">
                            <h4 style="margin: 0 0 14px 0; font-size: var(--text-md, 1rem); font-weight: 800; color: var(--text-color);">
                                Struktur
                                Pengurus OSIS</h4>
                            <table class="table table-pd"
                                style="width: 100%; border-collapse: collapse; margin-bottom: 0;">
                                <thead>
                                    <tr
                                        style="background: rgba(0,0,0,0.02); border-bottom: 1px solid var(--border-color);">
                                        <th
                                            style="padding: 10px 14px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase;">
                                            Jabatan</th>
                                        <th
                                            style="padding: 10px 14px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase;">
                                            Nama Pengurus</th>
                                        <th
                                            style="padding: 10px 14px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase;">
                                            NISN</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($osis->anggota as $ag)
                                        <tr style="border-bottom: 1px solid var(--border-color);">
                                            <td style="padding: 10px 14px; font-weight: 700; color: var(--primary);">
                                                {{ $ag->jabatan }}</td>
                                            <td style="padding: 10px 14px; font-weight: 700; color: var(--text-color);">
                                                {{ $ag->siswa?->nama ?: '-' }}</td>
                                            <td style="padding: 10px 14px; font-family: monospace; font-size: var(--text-sm, 0.8125rem);">
                                                {{ $ag->siswa?->nisn ?: '-' }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="3"
                                                style="text-align: center; padding: 30px 16px; color: var(--text-muted);">
                                                <i class="fas fa-folder-open"
                                                    style="font-size: var(--text-3xl, 1.875rem); opacity: 0.3; margin-bottom: 8px; display: block;"></i>
                                                Belum ada data anggota pengurus terdaftar.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                @else
                    <div style="padding: 40px; text-align: center; color: var(--text-muted);">
                        <i class="fas fa-id-badge mb-2" style="font-size: var(--text-4xl, 2.25rem); opacity: 0.5;"></i>
                        <div style="font-size: var(--text-lg, 1.125rem); font-weight: 700; color: var(--text-color); margin-bottom: 6px;">
                            Belum Ada
                            Data Kepengurusan OSIS</div>
                        <p style="margin: 0 0 16px 0; font-size: var(--text-base, 0.875rem);">Silakan buat data OSIS periode aktif untuk
                            memetakan
                            pengurus dan program kerja.</p>
                        @if ($canCreate)
                            <button type="button" class="btn btn-primary"
                                onclick="document.getElementById('btnOpenOrganisasiModal').click()"
                                style="border-radius: var(--radius-md, 8px);">
                                <i class="fas fa-plus"></i> Buat Data OSIS
                            </button>
                        @endif
                    </div>
                @endif
            </div>
        @elseif ($activeTab === 'organisasi')
            <!-- TAB 2: ORGANISASI LAIN -->
            <div class="table-responsive-stack" style="overflow-x: auto; width: 100%;">
                <table class="table table-pd" style="width: 100%; border-collapse: collapse; margin-bottom: 0;">
                    <thead>
                        <tr style="background: rgba(0,0,0,0.02); border-bottom: 1px solid var(--border-color);">
                            <th
                                style="padding: 12px 16px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; width: 130px;">
                                Jenis</th>
                            <th
                                style="padding: 12px 16px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase;">
                                Nama Organisasi</th>
                            <th
                                style="padding: 12px 16px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; width: 130px;">
                                Masa Bakti</th>
                            <th
                                style="padding: 12px 16px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; width: 180px;">
                                Ketua</th>
                            <th
                                style="padding: 12px 16px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; width: 180px;">
                                Pembina</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($organisasiList as $org)
                            <tr style="border-bottom: 1px solid var(--border-color);">
                                <td style="padding: 12px 16px;"><span
                                        class="badge badge-primary">{{ strtoupper($org->jenis) }}</span></td>
                                <td style="padding: 12px 16px; font-weight: 700; color: var(--text-color);">
                                    {{ $org->nama_organisasi }}</td>
                                <td style="padding: 12px 16px; font-size: var(--text-base, 0.875rem);">{{ $org->masa_bakti }}</td>
                                <td style="padding: 12px 16px; font-size: var(--text-base, 0.875rem);">{{ $org->ketua?->nama ?: '-' }}</td>
                                <td style="padding: 12px 16px; font-size: var(--text-base, 0.875rem); color: var(--text-muted);">
                                    {{ $org->pembina?->nama ?: '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5"
                                    style="text-align: center; padding: 40px 16px; color: var(--text-muted);">
                                    <i class="fas fa-folder-open"
                                        style="font-size: var(--text-3xl, 1.875rem); opacity: 0.3; margin-bottom: 10px; display: block;"></i>
                                    Belum ada organisasi kesiswaan lain yang cocok dengan pencarian.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @elseif ($activeTab === 'ekskul')
            <!-- TAB 3: EKSTRAKURIKULER -->
            <div class="table-responsive-stack" style="overflow-x: auto; width: 100%;">
                <table class="table table-pd" style="width: 100%; border-collapse: collapse; margin-bottom: 0;">
                    <thead>
                        <tr style="background: rgba(0,0,0,0.02); border-bottom: 1px solid var(--border-color);">
                            <th
                                style="padding: 12px 16px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase;">
                                Nama Ekstrakurikuler</th>
                            <th
                                style="padding: 12px 16px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; width: 140px;">
                                Kategori</th>
                            <th
                                style="padding: 12px 16px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; width: 170px;">
                                Jadwal Latihan</th>
                            <th
                                style="padding: 12px 16px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; width: 140px;">
                                Tempat</th>
                            <th
                                style="padding: 12px 16px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; width: 170px;">
                                Pembina / Pelatih</th>
                            <th
                                style="padding: 12px 16px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; width: 110px; text-align: center;">
                                Anggota</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($ekskulList as $ek)
                            <tr style="border-bottom: 1px solid var(--border-color);">
                                <td style="padding: 12px 16px; font-weight: 700; color: var(--text-color);">
                                    {{ $ek->nama_ekskul }}</td>
                                <td style="padding: 12px 16px;"><span
                                        class="badge badge-accent">{{ strtoupper($ek->kategori) }}</span></td>
                                <td style="padding: 12px 16px; font-size: var(--text-base, 0.875rem);">{{ $ek->jadwal_hari ?: '-' }}
                                    {{ $ek->jam_mulai ? '(' . substr($ek->jam_mulai, 0, 5) . ' - ' . substr($ek->jam_selesai, 0, 5) . ')' : '' }}
                                </td>
                                <td style="padding: 12px 16px; font-size: var(--text-base, 0.875rem);">{{ $ek->tempat ?: '-' }}</td>
                                <td style="padding: 12px 16px; font-size: var(--text-base, 0.875rem); color: var(--text-muted);">
                                    {{ $ek->pembina?->nama ?: ($ek->pelatih_nama ?: '-') }}</td>
                                <td style="padding: 12px 16px; text-align: center; font-weight: 700;">
                                    {{ $ek->anggota->count() }} Siswa</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6"
                                    style="text-align: center; padding: 40px 16px; color: var(--text-muted);">
                                    <i class="fas fa-folder-open"
                                        style="font-size: var(--text-3xl, 1.875rem); opacity: 0.3; margin-bottom: 10px; display: block;"></i>
                                    Belum ada data ekstrakurikuler yang cocok dengan pencarian.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @elseif ($activeTab === 'agenda')
            <!-- TAB 4: AGENDA KEGIATAN -->
            <div class="table-responsive-stack" style="overflow-x: auto; width: 100%;">
                <table class="table table-pd" style="width: 100%; border-collapse: collapse; margin-bottom: 0;">
                    <thead>
                        <tr style="background: rgba(0,0,0,0.02); border-bottom: 1px solid var(--border-color);">
                            <th
                                style="padding: 12px 16px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; width: 110px;">
                                Tanggal</th>
                            <th
                                style="padding: 12px 16px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase;">
                                Judul Kegiatan</th>
                            <th
                                style="padding: 12px 16px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; width: 130px;">
                                Jenis</th>
                            <th
                                style="padding: 12px 16px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; width: 140px;">
                                Tempat</th>
                            <th
                                style="padding: 12px 16px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; width: 160px;">
                                Penanggung Jawab</th>
                            <th
                                style="padding: 12px 16px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; width: 120px; text-align: center;">
                                Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($agendaList as $ag)
                            <tr style="border-bottom: 1px solid var(--border-color);">
                                <td style="padding: 12px 16px; font-size: var(--text-base, 0.875rem);">
                                    {{ date('d/m/Y', strtotime($ag->tanggal_mulai)) }}</td>
                                <td style="padding: 12px 16px; font-weight: 700; color: var(--text-color);">
                                    {{ $ag->judul_kegiatan }}</td>
                                <td style="padding: 12px 16px;"><span
                                        class="badge badge-outline">{{ strtoupper($ag->jenis_kegiatan) }}</span></td>
                                <td style="padding: 12px 16px; font-size: var(--text-base, 0.875rem);">{{ $ag->tempat ?: '-' }}</td>
                                <td style="padding: 12px 16px; font-size: var(--text-base, 0.875rem); color: var(--text-muted);">
                                    {{ $ag->penanggung_jawab ?: '-' }}</td>
                                <td style="padding: 12px 16px; text-align: center;">
                                    @php
                                        $agColor = match ($ag->status) {
                                            'selesai' => 'badge-success',
                                            'berlangsung' => 'badge-warning',
                                            'dibatalkan' => 'badge-danger',
                                            default => 'badge-primary',
                                        };
                                    @endphp
                                    <span class="badge {{ $agColor }}">{{ strtoupper($ag->status) }}</span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6"
                                    style="text-align: center; padding: 40px 16px; color: var(--text-muted);">
                                    <i class="fas fa-folder-open"
                                        style="font-size: var(--text-3xl, 1.875rem); opacity: 0.3; margin-bottom: 10px; display: block;"></i>
                                    Belum ada agenda kegiatan kesiswaan yang cocok dengan pencarian.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- 3. Footer Paginasi Terpadu Datatable -->
            @if ($agendaList->hasPages())
                <div class="datatable-footer">
                    @include('partials.datatable-pagination', ['paginator' => $agendaList])
                </div>
            @endif
        @endif
    </div>
    <!-- MODAL 1: ORGANISASI KESISWAAN -->
    <div id="modalOrganisasi" class="modal-backdrop"
        style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.6); z-index: 99999 !important; align-items: center; justify-content: center; backdrop-filter: blur(4px);">
        <div class="card" style="width: 100%; max-width: 500px; padding: 24px; border-radius: var(--radius-lg, 12px); margin: 16px;">
            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 18px;">
                <h3 style="font-size: var(--text-xl, 1.25rem); font-weight: 800; color: var(--text-color); margin: 0;">Tambah Organisasi
                    Siswa</h3>
                <button type="button" class="close-modal" data-target="#modalOrganisasi"
                    style="background: none; border: none; color: var(--text-muted); cursor: pointer; font-size: var(--text-lg, 1.125rem); padding: 4px; display: inline-flex; align-items: center; justify-content: center; transition: color 0.2s ease;" aria-label="Tutup"><i
                        class="fas fa-times"></i></button>
            </div>
            <form id="formOrganisasi" method="POST"
                action="{{ route('dashboard.kesiswaan.kegiatan.organisasi.store') }}">
                @csrf
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 14px;">
                    <div class="form-group">
                        <label
                            style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); margin-bottom: 6px;">Jenis
                            Organisasi <span class="text-danger">*</span></label>
                        <select name="jenis" class="form-control" required style="width: 100%; border-radius: var(--radius-md, 8px);">
                            <option value="osis">OSIS</option>
                            <option value="mpk">MPK</option>
                            <option value="pramuka">Pramuka</option>
                            <option value="pmr">PMR</option>
                            <option value="rohis">Rohis</option>
                            <option value="paskibra">Paskibra</option>
                            <option value="lainnya">Lainnya</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label
                            style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); margin-bottom: 6px;">Masa
                            Bakti <span class="text-danger">*</span></label>
                        <input type="text" name="masa_bakti" class="form-control" placeholder="Contoh: 2026/2027"
                            required style="width: 100%; border-radius: var(--radius-md, 8px);">
                    </div>
                </div>
                <div class="form-group" style="margin-bottom: 14px;">
                    <label
                        style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); margin-bottom: 6px;">Nama
                        Organisasi <span class="text-danger">*</span></label>
                    <input type="text" name="nama_organisasi" class="form-control"
                        placeholder="Contoh: OSIS SMK Negeri 1" required style="width: 100%; border-radius: var(--radius-md, 8px);">
                </div>
                <div class="form-group" style="margin-bottom: 14px;">
                    <label
                        style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); margin-bottom: 6px;">Ketua
                        Organisasi</label>
                    <input type="search" id="ketuaSiswaLookup" class="form-control"
                        placeholder="Cari ketua peserta didik..." autocomplete="off"
                        data-people-search="{{ route('dashboard.people.search') }}" data-people-kind="siswa"
                        data-people-target="#ketuaSiswaId" style="width: 100%; border-radius: var(--radius-md, 8px);">
                    <input type="hidden" id="ketuaSiswaId" name="ketua_peserta_didik_id">
                </div>
                <div class="form-group" style="margin-bottom: 18px;">
                    <label
                        style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); margin-bottom: 6px;">Guru
                        Pembina</label>
                    <input type="search" id="organisasiPembinaLookup" class="form-control"
                        placeholder="Cari guru pembina..." autocomplete="off"
                        data-people-search="{{ route('dashboard.people.search') }}" data-people-kind="gtk"
                        data-people-target="#organisasiPembinaId" data-people-gtk-type="guru"
                        style="width: 100%; border-radius: var(--radius-md, 8px);">
                    <input type="hidden" id="organisasiPembinaId" name="pembina_ptk_id">
                </div>
                <div style="display: flex; justify-content: flex-end; gap: 8px;">
                    <button type="button" class="btn btn-outline close-modal" data-target="#modalOrganisasi"
                        style="border-radius: var(--radius-md, 8px);">Batal</button>
                    <button type="submit" class="btn btn-primary" style="border-radius: var(--radius-md, 8px);"><i
                            class="fas fa-save"></i> Simpan Organisasi</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL 2: EKSTRAKURIKULER -->
    <div id="modalEkskul" class="modal-backdrop"
        style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.6); z-index: 99999 !important; align-items: center; justify-content: center; backdrop-filter: blur(4px);">
        <div class="card" style="width: 100%; max-width: 500px; padding: 24px; border-radius: var(--radius-lg, 12px); margin: 16px;">
            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 18px;">
                <h3 style="font-size: var(--text-xl, 1.25rem); font-weight: 800; color: var(--text-color); margin: 0;">Tambah
                    Ekstrakurikuler</h3>
                <button type="button" class="close-modal" data-target="#modalEkskul"
                    style="background: none; border: none; color: var(--text-muted); cursor: pointer; font-size: var(--text-lg, 1.125rem); padding: 4px; display: inline-flex; align-items: center; justify-content: center; transition: color 0.2s ease;" aria-label="Tutup"><i
                        class="fas fa-times"></i></button>
            </div>
            <form id="formEkskul" method="POST" action="{{ route('dashboard.kesiswaan.kegiatan.ekskul.store') }}">
                @csrf
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 14px;">
                    <div class="form-group">
                        <label
                            style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); margin-bottom: 6px;">Nama
                            Ekskul <span class="text-danger">*</span></label>
                        <input type="text" name="nama_ekskul" class="form-control" placeholder="Contoh: Futsal"
                            required style="width: 100%; border-radius: var(--radius-md, 8px);">
                    </div>
                    <div class="form-group">
                        <label
                            style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); margin-bottom: 6px;">Kategori
                            <span class="text-danger">*</span></label>
                        <select name="kategori" class="form-control" required style="width: 100%; border-radius: var(--radius-md, 8px);">
                            <option value="olahraga">Olahraga</option>
                            <option value="seni">Seni &amp; Musik</option>
                            <option value="keagamaan">Keagamaan</option>
                            <option value="bela_diri">Bela Diri</option>
                            <option value="sains">Sains &amp; Riset</option>
                            <option value="teknologi">Teknologi &amp; Robotik</option>
                        </select>
                    </div>
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 14px;">
                    <div class="form-group">
                        <label
                            style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); margin-bottom: 6px;">Hari
                            Latihan</label>
                        <input type="text" name="jadwal_hari" class="form-control" placeholder="Contoh: Jumat Sore"
                            style="width: 100%; border-radius: var(--radius-md, 8px);">
                    </div>
                    <div class="form-group">
                        <label
                            style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); margin-bottom: 6px;">Tempat
                            Latihan</label>
                        <input type="text" name="tempat" class="form-control" placeholder="Contoh: Lapangan Utama"
                            style="width: 100%; border-radius: var(--radius-md, 8px);">
                    </div>
                </div>
                <div class="form-group" style="margin-bottom: 18px;">
                    <label
                        style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); margin-bottom: 6px;">Guru
                        Pembina</label>
                    <input type="search" id="ekskulPembinaLookup" class="form-control"
                        placeholder="Cari guru pembina..." autocomplete="off"
                        data-people-search="{{ route('dashboard.people.search') }}" data-people-kind="gtk"
                        data-people-target="#ekskulPembinaId" data-people-gtk-type="guru"
                        style="width: 100%; border-radius: var(--radius-md, 8px);">
                    <input type="hidden" id="ekskulPembinaId" name="pembina_ptk_id">
                </div>
                <div style="display: flex; justify-content: flex-end; gap: 8px;">
                    <button type="button" class="btn btn-outline close-modal" data-target="#modalEkskul"
                        style="border-radius: var(--radius-md, 8px);">Batal</button>
                    <button type="submit" class="btn btn-primary" style="border-radius: var(--radius-md, 8px);"><i
                            class="fas fa-save"></i> Simpan Ekskul</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL 3: AGENDA KEGIATAN -->
    <div id="modalAgenda" class="modal-backdrop"
        style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.6); z-index: 99999 !important; align-items: center; justify-content: center; backdrop-filter: blur(4px);">
        <div class="card" style="width: 100%; max-width: 500px; padding: 24px; border-radius: var(--radius-lg, 12px); margin: 16px;">
            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 18px;">
                <h3 style="font-size: var(--text-xl, 1.25rem); font-weight: 800; color: var(--text-color); margin: 0;">Tambah Agenda
                    Kegiatan</h3>
                <button type="button" class="close-modal" data-target="#modalAgenda"
                    style="background: none; border: none; color: var(--text-muted); cursor: pointer; font-size: var(--text-lg, 1.125rem); padding: 4px; display: inline-flex; align-items: center; justify-content: center; transition: color 0.2s ease;" aria-label="Tutup"><i
                        class="fas fa-times"></i></button>
            </div>
            <form id="formAgenda" method="POST" action="{{ route('dashboard.kesiswaan.kegiatan.agenda.store') }}">
                @csrf
                <div class="form-group" style="margin-bottom: 14px;">
                    <label
                        style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); margin-bottom: 6px;">Judul
                        Kegiatan <span class="text-danger">*</span></label>
                    <input type="text" name="judul_kegiatan" class="form-control"
                        placeholder="Contoh: Latihan Dasar Kepemimpinan Siswa (LDKS)" required
                        style="width: 100%; border-radius: var(--radius-md, 8px);">
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 14px;">
                    <div class="form-group">
                        <label
                            style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); margin-bottom: 6px;">Jenis
                            Kegiatan <span class="text-danger">*</span></label>
                        <select name="jenis_kegiatan" class="form-control" required
                            style="width: 100%; border-radius: var(--radius-md, 8px);">
                            <option value="internal">Internal Sekolah</option>
                            <option value="eksternal">Eksternal</option>
                            <option value="lomba">Lomba / Kejuaraan</option>
                            <option value="upacara">Upacara / Peringatan</option>
                            <option value="bakti_sosial">Bakti Sosial</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label
                            style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); margin-bottom: 6px;">Status
                            <span class="text-danger">*</span></label>
                        <select name="status" class="form-control" required style="width: 100%; border-radius: var(--radius-md, 8px);">
                            <option value="rencana">Rencana</option>
                            <option value="berlangsung">Berlangsung</option>
                            <option value="selesai">Selesai</option>
                        </select>
                    </div>
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 14px;">
                    <div class="form-group">
                        <label
                            style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); margin-bottom: 6px;">Tanggal
                            Mulai <span class="text-danger">*</span></label>
                        <input type="date" name="tanggal_mulai" class="form-control" value="{{ date('Y-m-d') }}"
                            required style="width: 100%; border-radius: var(--radius-md, 8px);">
                    </div>
                    <div class="form-group">
                        <label
                            style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); margin-bottom: 6px;">Tanggal
                            Selesai</label>
                        <input type="date" name="tanggal_selesai" class="form-control"
                            style="width: 100%; border-radius: var(--radius-md, 8px);">
                    </div>
                </div>
                <div class="form-group" style="margin-bottom: 18px;">
                    <label
                        style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); margin-bottom: 6px;">Tempat
                        Kegiatan</label>
                    <input type="text" name="tempat" class="form-control" placeholder="Contoh: Aula Utama Sekolah"
                        style="width: 100%; border-radius: var(--radius-md, 8px);">
                </div>
                <div style="display: flex; justify-content: flex-end; gap: 8px;">
                    <button type="button" class="btn btn-outline close-modal" data-target="#modalAgenda"
                        style="border-radius: var(--radius-md, 8px);">Batal</button>
                    <button type="submit" class="btn btn-primary" style="border-radius: var(--radius-md, 8px);"><i
                            class="fas fa-save"></i> Simpan Agenda</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script
        src="{{ asset('js/kesiswaan-kegiatan.js') }}?v={{ file_exists(public_path('js/kesiswaan-kegiatan.js')) ? filemtime(public_path('js/kesiswaan-kegiatan.js')) : time() }}">
    </script>
@endpush
