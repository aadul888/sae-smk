@extends('layouts.dashboard')

@section('title', 'Prestasi Siswa (Akademik, Nonakademik & Rekap) — SAE')
@section('dash_title', 'Prestasi Siswa')

@section('content')
    <!-- 1. Header Banner & Actions -->
    <div class="dash-banner">
        <div>
                <div>
                <h2 style="font-size: var(--text-xl, 1.25rem); font-weight: 800; color: var(--text-color); margin: 0;">
                        Prestasi Siswa
                    </h2>
                <p style="margin: 2px 0 0 0; font-size: var(--text-sm, 0.8125rem); color: var(--text-muted);">
                        Medali, kejuaraan, sertifikat, dan rekap siswa.
                    </p>
            </div>
        </div>

        <div class="dash-banner-actions" style="display: flex; gap: 8px; align-items: center; flex-wrap: wrap;">
            <a href="{{ route('dashboard.kesiswaan.prestasi.cetak', request()->all()) }}" target="_blank"
                class="btn btn-outline" title="Cetak Laporan Rekap Prestasi"
                style="width: 38px; height: 38px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: var(--radius-md, 8px);">
                <i class="fas fa-print"></i>
            </a>
            @if ($canCreate)
                <button type="button" class="btn btn-primary" id="btnOpenPrestasiModal" title="Catat Prestasi Siswa Baru"
                    style="width: 38px; height: 38px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: var(--radius-md, 8px);">
                    <i class="fas fa-plus"></i>
                </button>
            @endif
        </div>
    </div>

    <!-- 2. Stat Grid Baku SAE -->
    <div class="dash-stat-grid" style="margin-bottom: 20px;">
        <div class="dash-stat-card">
            <div class="dash-stat-icon" style="background: rgba(59,130,246,0.12); color: var(--primary-hover, #2563eb);">
                <i class="fas fa-award"></i>
            </div>
            <div class="dash-stat-info">
                <div class="dash-stat-value">{{ number_format($stats['total_akademik'] ?? 0) }}</div>
                <div class="dash-stat-label">Prestasi Akademik</div>
            </div>
        </div>
        <div class="dash-stat-card">
            <div class="dash-stat-icon" style="background: rgba(16,185,129,0.12); color: var(--success, #10b981);">
                <i class="fas fa-medal"></i>
            </div>
            <div class="dash-stat-info">
                <div class="dash-stat-value">{{ number_format($stats['total_nonakademik'] ?? 0) }}</div>
                <div class="dash-stat-label">Prestasi Nonakademik</div>
            </div>
        </div>
        <div class="dash-stat-card">
            <div class="dash-stat-icon" style="background: rgba(239,68,68,0.12); color: var(--danger, #ef4444);">
                <i class="fas fa-earth-asia"></i>
            </div>
            <div class="dash-stat-info">
                <div class="dash-stat-value">{{ number_format($stats['total_nasional'] ?? 0) }}</div>
                <div class="dash-stat-label">Tingkat Nasional / Int.</div>
            </div>
        </div>
        <div class="dash-stat-card">
            <div class="dash-stat-icon" style="background: rgba(245,158,11,0.12); color: var(--warning, #f59e0b);">
                <i class="fas fa-trophy"></i>
            </div>
            <div class="dash-stat-info">
                <div class="dash-stat-value">{{ number_format($stats['total_juara_1'] ?? 0) }}</div>
                <div class="dash-stat-label">Juara 1 (Emas)</div>
            </div>
        </div>
    </div>

    <!-- 3. Navigation Tabs Wrapper -->
    <div class="periode-nav-wrapper" style="margin-bottom: 20px;">
        <div class="periode-nav-desktop">
            <a href="{{ route('dashboard.kesiswaan.prestasi.index', ['tab' => 'akademik']) }}"
                class="periode-nav-tab {{ $activeTab === 'akademik' ? 'active' : '' }}">
                <i class="fas fa-award"></i> Akademik
            </a>
            <a href="{{ route('dashboard.kesiswaan.prestasi.index', ['tab' => 'nonakademik']) }}"
                class="periode-nav-tab {{ $activeTab === 'nonakademik' ? 'active' : '' }}">
                <i class="fas fa-medal"></i> Nonakademik
            </a>
            <a href="{{ route('dashboard.kesiswaan.prestasi.index', ['tab' => 'rekap']) }}"
                class="periode-nav-tab {{ $activeTab === 'rekap' ? 'active' : '' }}">
                <i class="fas fa-chart-column"></i> Rekapitulasi
            </a>
        </div>
    </div>

    <!-- 4. Content Sesuai Tab -->
    @if ($activeTab === 'akademik' || $activeTab === 'nonakademik')
        @php
            $currentList = $activeTab === 'akademik' ? $akademikList : $nonakademikList;
        @endphp
        <!-- Unified Datatable Prestasi Siswa (Toolbar + Table + Pagination dalam 1 Card Terpadu) -->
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
                                    <option value="{{ $n }}" {{ ($perPage ?? 25) == $n ? 'selected' : '' }}>
                                        {{ $n }}</option>
                                @endforeach
                            </select>
                            <span>entri</span>
                        </div>

                        <select id="filterTingkat" name="tingkat" class="toolbar-filter-select" style="height: 38px;">
                            <option value="">Semua Tingkat</option>
                            <option value="sekolah" {{ $tingkat === 'sekolah' ? 'selected' : '' }}>Sekolah</option>
                            <option value="kecamatan" {{ $tingkat === 'kecamatan' ? 'selected' : '' }}>Kecamatan</option>
                            <option value="kabupaten_kota" {{ $tingkat === 'kabupaten_kota' ? 'selected' : '' }}>Kabupaten
                                /
                                Kota</option>
                            <option value="provinsi" {{ $tingkat === 'provinsi' ? 'selected' : '' }}>Provinsi</option>
                            <option value="nasional" {{ $tingkat === 'nasional' ? 'selected' : '' }}>Nasional</option>
                            <option value="internasional" {{ $tingkat === 'internasional' ? 'selected' : '' }}>
                                Internasional
                            </option>
                        </select>

                        @if (!empty($q) || !empty($tingkat))
                            <a href="{{ route('dashboard.kesiswaan.prestasi.index', ['tab' => $activeTab]) }}"
                                class="btn btn-outline btn-reset-filter"
                                style="width: 38px; height: 38px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: var(--radius-md, 8px);"
                                title="Reset filter" data-live-reset>
                                <i class="fas fa-undo"></i>
                            </a>
                        @endif
                    </div>

                    <div class="live-search-wrap" style="height: 38px;">
                        <i class="fas fa-search search-icon"></i>
                        <input type="text" id="liveSearch" name="q" placeholder="Cari event, lomba, atau siswa..."
                            value="{{ $q ?? '' }}" autocomplete="off">
                        <button type="button" id="clearSearch" class="clear-search {{ !empty($q) ? 'visible' : '' }}"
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
                        <tr style="background: rgba(0,0,0,0.02); border-bottom: 1px solid var(--border-color);">
                            <th
                                style="padding: 12px 16px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; width: 140px;">
                                Peringkat</th>
                            <th
                                style="padding: 12px 16px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase;">
                                Nama Siswa</th>
                            <th
                                style="padding: 12px 16px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase;">
                                Bidang Lomba / Event</th>
                            <th
                                style="padding: 12px 16px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; width: 140px;">
                                Tingkat</th>
                            <th
                                style="padding: 12px 16px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; width: 110px;">
                                Tanggal</th>
                            <th
                                style="padding: 12px 16px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; width: 160px;">
                                Pembimbing</th>
                            <th
                                style="padding: 12px 16px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; text-align: right; width: 80px;">
                                Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($currentList as $item)
                            <tr style="border-bottom: 1px solid var(--border-color);">
                                <td style="padding: 12px 16px;">
                                    @php
                                        $pColor = match ($item->peringkat) {
                                            'juara_1'
                                                => 'background: rgba(245,158,11,0.15); color: #f59e0b; border: 1px solid rgba(245,158,11,0.4);',
                                            'juara_2'
                                                => 'background: rgba(148,163,184,0.15); color: #64748b; border: 1px solid rgba(148,163,184,0.4);',
                                            'juara_3'
                                                => 'background: rgba(180,83,9,0.15); color: #b45309; border: 1px solid rgba(180,83,9,0.4);',
                                            default => 'background: rgba(59,130,246,0.1); color: #2563eb;',
                                        };
                                    @endphp
                                    <span class="badge"
                                        style="{{ $pColor }} font-weight: 800;">{{ strtoupper(str_replace('_', ' ', $item->peringkat)) }}</span>
                                </td>
                                <td style="padding: 12px 16px; font-weight: 700; color: var(--text-color);">
                                    {{ $item->siswa?->nama ?: '-' }}
                                    <div style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted); font-family: monospace;">
                                        NISN:
                                        {{ $item->siswa?->nisn ?: '-' }}</div>
                                </td>
                                <td style="padding: 12px 16px; font-size: var(--text-base, 0.875rem);">
                                    <strong>{{ $item->bidang_lomba }}</strong>
                                    <div style="font-size: var(--text-sm, 0.8125rem); color: var(--text-muted);">{{ $item->nama_event }}
                                    </div>
                                </td>
                                <td style="padding: 12px 16px;">
                                    <span
                                        class="badge badge-outline">{{ strtoupper(str_replace('_', ' ', $item->tingkat)) }}</span>
                                </td>
                                <td style="padding: 12px 16px; font-size: var(--text-base, 0.875rem);">
                                    {{ date('d/m/Y', strtotime($item->tanggal_prestasi)) }}
                                </td>
                                <td style="padding: 12px 16px; font-size: var(--text-sm, 0.8125rem); color: var(--text-muted);">
                                    {{ $item->pembimbing?->nama ?: ($item->pembimbing_nama ?: '-') }}
                                </td>
                                <td style="padding: 12px 16px; text-align: right;">
                                    <div class="table-actions">
                                        @if ($item->sertifikat_file)
                                            <a href="{{ asset($item->sertifikat_file) }}" target="_blank"
                                                class="btn-icon" title="Lihat Sertifikat">
                                                <i class="fas fa-file-pdf text-danger"></i>
                                            </a>
                                        @endif
                                        @if ($canDelete)
                                            <form action="{{ route('dashboard.kesiswaan.prestasi.destroy', $item->id) }}"
                                                method="POST" style="display:inline;" data-confirm="delete"
                                                data-name="prestasi ini">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="btn-icon" title="Hapus Prestasi"><i
                                                        class="fas fa-trash"></i></button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7"
                                    style="text-align: center; padding: 40px 16px; color: var(--text-muted);">
                                    <i class="fas fa-folder-open"
                                        style="font-size: var(--text-3xl, 1.875rem); opacity: 0.3; margin-bottom: 10px; display: block;"></i>
                                    Belum ada catatan prestasi yang cocok dengan pencarian.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- 3. Footer Paginasi Terpadu Datatable -->
            @if ($currentList->hasPages())
                <div class="datatable-footer">
                    @include('partials.datatable-pagination', ['paginator' => $currentList])
                </div>
            @endif
        </div>
    @elseif ($activeTab === 'rekap')
        <!-- TAB 3: REKAPITULASI PRESTASI -->
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 24px;">
            <div class="card" style="padding: 24px;">
                <h4 style="margin: 0 0 16px 0; font-size: var(--text-md, 1rem); font-weight: 800; color: var(--text-color);">Perolehan
                    Berdasarkan Tingkat Kejuaraan</h4>
                <table class="table table-pd" style="width: 100%; border-collapse: collapse;">
                    <thead>
                        <tr style="border-bottom: 1px solid var(--border-color);">
                            <th
                                style="padding: 10px 14px; font-size: var(--text-sm, 0.8125rem); color: var(--text-muted); text-transform: uppercase;">
                                Tingkat</th>
                            <th
                                style="padding: 10px 14px; font-size: var(--text-sm, 0.8125rem); color: var(--text-muted); text-transform: uppercase; text-align: right;">
                                Total Prestasi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rekapPerTingkat as $rk)
                            <tr style="border-bottom: 1px solid var(--border-color);">
                                <td style="padding: 10px 14px; font-weight: 700; color: var(--text-color);">
                                    {{ strtoupper(str_replace('_', ' ', $rk->tingkat)) }}</td>
                                <td
                                    style="padding: 10px 14px; text-align: right; font-weight: 800; color: var(--primary);">
                                    {{ $rk->total }} Prestasi</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="2" style="padding: 20px; text-align: center; color: var(--text-muted);">
                                    Belum ada data rekap.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="card" style="padding: 24px;">
                <h4 style="margin: 0 0 16px 0; font-size: var(--text-md, 1rem); font-weight: 800; color: var(--text-color);">Siswa Paling
                    Berprestasi (Top 10)</h4>
                <table class="table table-pd" style="width: 100%; border-collapse: collapse;">
                    <thead>
                        <tr style="border-bottom: 1px solid var(--border-color);">
                            <th
                                style="padding: 10px 14px; font-size: var(--text-sm, 0.8125rem); color: var(--text-muted); text-transform: uppercase;">
                                Nama Siswa</th>
                            <th
                                style="padding: 10px 14px; font-size: var(--text-sm, 0.8125rem); color: var(--text-muted); text-transform: uppercase; text-align: right;">
                                Perolehan Juara</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($topSiswa as $ts)
                            <tr style="border-bottom: 1px solid var(--border-color);">
                                <td style="padding: 10px 14px; font-weight: 700; color: var(--text-color);">
                                    {{ $ts->nama }}
                                    <div style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted);">NISN:
                                        {{ $ts->nisn ?: '-' }}</div>
                                </td>
                                <td style="padding: 10px 14px; text-align: right; font-weight: 800; color: var(--warning, #f59e0b);">
                                    {{ $ts->total_prestasi }} Medali / Juara</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="2" style="padding: 20px; text-align: center; color: var(--text-muted);">
                                    Belum ada data siswa berprestasi.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <!-- MODAL: CATAT PRESTASI SISWA -->
    <div id="modalPrestasi" class="modal-backdrop"
        style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.6); z-index: 99999 !important; align-items: center; justify-content: center; backdrop-filter: blur(4px);">
        <div class="card" style="width: 100%; max-width: 520px; padding: 24px; border-radius: var(--radius-lg, 12px); margin: 16px;">
            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 18px;">
                <h3 style="font-size: var(--text-xl, 1.25rem); font-weight: 800; color: var(--text-color); margin: 0;">Catat Prestasi Siswa
                </h3>
                <button type="button" class="close-modal" data-target="#modalPrestasi"
                    style="background: none; border: none; color: var(--text-muted); cursor: pointer; font-size: var(--text-lg, 1.125rem); padding: 4px; display: inline-flex; align-items: center; justify-content: center; transition: color 0.2s ease;" aria-label="Tutup"><i
                        class="fas fa-times"></i></button>
            </div>
            <form id="formPrestasi" method="POST" action="{{ route('dashboard.kesiswaan.prestasi.store') }}"
                enctype="multipart/form-data">
                @csrf
                <div class="form-group" style="margin-bottom: 14px;">
                    <label
                        style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); margin-bottom: 6px;">Pilih
                        Siswa <span class="text-danger">*</span></label>
                    <input type="search" id="prestasiSiswaLookup" class="form-control"
                        placeholder="Cari nama, NISN, atau NIPD..." autocomplete="off"
                        data-people-search="{{ route('dashboard.people.search') }}" data-people-kind="siswa"
                        data-people-target="#prestasiSiswaId" data-people-require-selection="true" required
                        style="width: 100%; border-radius: var(--radius-md, 8px);">
                    <input type="hidden" id="prestasiSiswaId" name="peserta_didik_id">
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 14px;">
                    <div class="form-group">
                        <label
                            style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); margin-bottom: 6px;">Kategori
                            <span class="text-danger">*</span></label>
                        <select name="kategori" class="form-control" required style="width: 100%; border-radius: var(--radius-md, 8px);">
                            <option value="akademik">Akademik (OSN/LKS/Debat)</option>
                            <option value="nonakademik">Nonakademik (Olahraga/Seni)</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label
                            style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); margin-bottom: 6px;">Peringkat
                            Juara <span class="text-danger">*</span></label>
                        <select name="peringkat" class="form-control" required style="width: 100%; border-radius: var(--radius-md, 8px);">
                            <option value="juara_1">Juara 1 (Emas)</option>
                            <option value="juara_2">Juara 2 (Perak)</option>
                            <option value="juara_3">Juara 3 (Perunggu)</option>
                            <option value="harapan_1">Juara Harapan 1</option>
                            <option value="harapan_2">Juara Harapan 2</option>
                            <option value="finalis">Finalis</option>
                            <option value="peserta">Peserta</option>
                        </select>
                    </div>
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 14px;">
                    <div class="form-group">
                        <label
                            style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); margin-bottom: 6px;">Bidang
                            Lomba <span class="text-danger">*</span></label>
                        <input type="text" name="bidang_lomba" class="form-control"
                            placeholder="Contoh: LKS Web Technologies" required style="width: 100%; border-radius: var(--radius-md, 8px);">
                    </div>
                    <div class="form-group">
                        <label
                            style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); margin-bottom: 6px;">Tingkat
                            <span class="text-danger">*</span></label>
                        <select name="tingkat" class="form-control" required style="width: 100%; border-radius: var(--radius-md, 8px);">
                            <option value="sekolah">Sekolah</option>
                            <option value="kecamatan">Kecamatan</option>
                            <option value="kabupaten_kota">Kabupaten / Kota</option>
                            <option value="provinsi">Provinsi</option>
                            <option value="nasional">Nasional</option>
                            <option value="internasional">Internasional</option>
                        </select>
                    </div>
                </div>
                <div class="form-group" style="margin-bottom: 14px;">
                    <label
                        style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); margin-bottom: 6px;">Nama
                        Event / Kejuaraan <span class="text-danger">*</span></label>
                    <input type="text" name="nama_event" class="form-control"
                        placeholder="Contoh: Lomba Kompetensi Siswa SMK Tingkat Provinsi 2026" required
                        style="width: 100%; border-radius: var(--radius-md, 8px);">
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 14px;">
                    <div class="form-group">
                        <label
                            style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); margin-bottom: 6px;">Tanggal
                            Prestasi <span class="text-danger">*</span></label>
                        <input type="date" name="tanggal_prestasi" class="form-control" value="{{ date('Y-m-d') }}"
                            required style="width: 100%; border-radius: var(--radius-md, 8px);">
                    </div>
                    <div class="form-group">
                        <label
                            style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); margin-bottom: 6px;">Guru
                            Pembimbing</label>
                        <input type="search" id="prestasiPembimbingLookup" class="form-control"
                            placeholder="Cari guru pembimbing..." autocomplete="off"
                            data-people-search="{{ route('dashboard.people.search') }}" data-people-kind="gtk"
                            data-people-target="#prestasiPembimbingId" data-people-gtk-type="guru"
                            style="width: 100%; border-radius: var(--radius-md, 8px);">
                        <input type="hidden" id="prestasiPembimbingId" name="pembimbing_ptk_id">
                    </div>
                </div>
                <div class="form-group" style="margin-bottom: 18px;">
                    <label
                        style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); margin-bottom: 6px;">Upload
                        Sertifikat / Piagam (PDF / Foto)</label>
                    <input type="file" name="sertifikat_file" class="form-control" accept=".pdf,image/*"
                        style="width: 100%; border-radius: var(--radius-md, 8px);">
                </div>
                <div style="display: flex; justify-content: flex-end; gap: 8px;">
                    <button type="button" class="btn btn-outline close-modal" data-target="#modalPrestasi"
                        style="border-radius: var(--radius-md, 8px);">Batal</button>
                    <button type="submit" class="btn btn-primary" style="border-radius: var(--radius-md, 8px);"><i
                            class="fas fa-save"></i> Simpan Prestasi</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script
        src="{{ asset('js/kesiswaan-prestasi.js') }}?v={{ file_exists(public_path('js/kesiswaan-prestasi.js')) ? filemtime(public_path('js/kesiswaan-prestasi.js')) : time() }}">
    </script>
@endpush
