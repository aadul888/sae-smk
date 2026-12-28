@extends('layouts.dashboard')

@section('title', 'Peserta Didik Nonaktif — SAE')
@section('dash_title', 'Peserta Didik Nonaktif')

@section('content')
    @php
        $isAdmin = $isAdmin ?? (session('user')['role'] ?? (session('user')->role ?? '')) === 'admin';
        $pdTabs = [
            [
                'key' => 'aktif',
                'label' => 'Aktif',
                'icon' => 'fa-circle-check',
                'href' => route('dashboard.peserta-didik-aktif.index'),
                'active' => false,
            ],
            [
                'key' => 'tidak-aktif',
                'label' => 'Tidak Aktif / Alumni',
                'icon' => 'fa-circle-xmark',
                'href' => route('dashboard.peserta-didik-tidak-aktif.index'),
                'active' => true,
                'count' => $total ?? null,
            ],
        ];
    @endphp
    <div class="dash-banner">
        <div>
            <h2 style="font-size: var(--text-2xl, 1.5rem); font-weight: 800; color: var(--text-color); margin-bottom: 4px;">
                Peserta Didik Nonaktif
            </h2>
            <p style="color: var(--text-muted); font-size: var(--text-base, 0.875rem);">
                Data alumni, mutasi, dan keluar beserta arsipnya.
            </p>
        </div>
        <div class="dash-banner-actions" style="display: flex; gap: 8px; align-items: center; flex-wrap: wrap;">
            @if ($canCreate || $isAdmin)
                <button type="button" class="btn btn-outline" onclick="openImportExcelModal()"
                    style="width: 38px; height: 38px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: var(--radius-md, 8px); font-size: var(--text-md, 1rem); border-color: var(--success, #10b981); color: var(--success, #10b981);"
                    title="Import Excel Peserta Didik Keluar / Tidak Aktif (Format Dapodik)" aria-label="Import Excel Peserta Didik Keluar">
                    <i class="fas fa-file-excel"></i>
                </button>
            @endif
            @if (($canCreate || $canUpdate) && $grade12ActiveCount > 0)
                <button type="button" id="btnArchiveGrade12" class="btn btn-primary" data-count="{{ $grade12ActiveCount }}"
                    data-url="{{ route('dashboard.peserta-didik-tidak-aktif.archive-grade12') }}"
                    style="width: 38px; height: 38px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: var(--radius-md, 8px); font-size: var(--text-md, 1rem); box-shadow: 0 2px 8px rgba(99,102,241,0.3);"
                    title="Arsipkan Peserta Didik Kelas XII ({{ $grade12ActiveCount }})" aria-label="Arsipkan Peserta Didik Kelas XII">
                    <i class="fas fa-box-archive"></i>
                </button>
            @endif
            <a href="{{ route('dashboard.peserta-didik-tidak-aktif.export', ['status' => $status, 'tahun' => $tahun]) }}"
                class="btn btn-outline"
                style="width: 38px; height: 38px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: var(--radius-md, 8px); font-size: var(--text-md, 1rem); text-decoration: none;"
                title="Ekspor Excel (.CSV)" aria-label="Ekspor Excel (.CSV)">
                <i class="fas fa-file-excel text-success"></i>
            </a>
        </div>
    </div>

    <!-- Summary Stats Grid -->
    <div class="dash-stat-grid" style="grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); margin-bottom: 20px;">
        <div class="dash-stat-card">
            <div class="dash-stat-icon" style="background: rgba(99,102,241,0.15); color: var(--primary);">
                <i class="fas fa-user-graduate"></i>
            </div>
            <div class="dash-stat-info">
                <div class="dash-stat-value" style="font-size: var(--text-2xl, 1.5rem);">
                    {{ number_format($summary['total'], 0, ',', '.') }}
                </div>
                <div class="dash-stat-label">Total Peserta Didik Diarsipkan</div>
            </div>
        </div>

        <div class="dash-stat-card">
            <div class="dash-stat-icon" style="background: rgba(16,185,129,0.15); color: var(--success, #10b981);">
                <i class="fas fa-graduation-cap"></i>
            </div>
            <div class="dash-stat-info">
                <div class="dash-stat-value" style="font-size: var(--text-2xl, 1.5rem);">
                    {{ number_format($summary['alumni'], 0, ',', '.') }}
                </div>
                <div class="dash-stat-label">Alumni (Lulus)</div>
            </div>
        </div>

        <div class="dash-stat-card">
            <div class="dash-stat-icon" style="background: rgba(245,158,11,0.15); color: var(--warning, #f59e0b);">
                <i class="fas fa-right-from-bracket"></i>
            </div>
            <div class="dash-stat-info">
                <div class="dash-stat-value" style="font-size: var(--text-2xl, 1.5rem);">
                    {{ number_format($summary['mutasi'], 0, ',', '.') }}
                </div>
                <div class="dash-stat-label">Mutasi / Keluar</div>
            </div>
        </div>

        <div class="dash-stat-card">
            <div class="dash-stat-icon" style="background: rgba(6,182,212,0.15); color: var(--accent);">
                <i class="fas fa-camera"></i>
            </div>
            <div class="dash-stat-info">
                <div class="dash-stat-value" style="font-size: var(--text-2xl, 1.5rem);">
                    {{ number_format($summary['berfoto'], 0, ',', '.') }}
                </div>
                <div class="dash-stat-label">Foto Tersimpan</div>
            </div>
        </div>
    </div>

    <!-- Tab Navigasi Sub-Modul Peserta Didik (Di Bawah Summary Cards) -->
    @include('partials.manajemen-data-tabs', ['tabs' => $pdTabs])

    <!-- Unified Datatable Peserta Didik Nonaktif (Toolbar + Table + Pagination dalam 1 Card Terpadu) -->
    <div class="card datatable-card-wrapper" id="tableDataContainer">
        <!-- 1. Toolbar Header (Entries, Filters & Live Search) -->
        <div class="datatable-toolbar">
            <div style="display: flex; flex-wrap: wrap; gap: 12px; justify-content: space-between; align-items: center;">
                <div style="display: flex; flex-wrap: wrap; gap: 10px; align-items: center;">
                    <div class="toolbar-entries">
                        <label for="perPageSelect" style="margin: 0;">Tampilkan</label>
                        <select id="perPageSelect" name="perPage" class="per-page-select" style="height: 38px;">
                            @foreach ([10, 15, 25, 50, 100] as $n)
                                <option value="{{ $n }}" {{ $perPage == $n ? 'selected' : '' }}>
                                    {{ $n }}
                                </option>
                            @endforeach
                        </select>
                        <span>entri</span>
                    </div>

                    <select id="filterStatus" name="status" class="toolbar-filter-select"
                        style="height: 38px; min-width: 140px;">
                        <option value="">Semua Status</option>
                        <option value="Alumni" {{ $status === 'Alumni' ? 'selected' : '' }}>Alumni (Lulus)</option>
                        <option value="Mutasi" {{ $status === 'Mutasi' ? 'selected' : '' }}>Mutasi / Keluar</option>
                    </select>

                    <select id="filterTahun" name="tahun" class="toolbar-filter-select"
                        style="height: 38px; min-width: 150px;">
                        <option value="">Semua Tahun Lulus</option>
                        @foreach ($filterTahun as $t)
                            <option value="{{ $t }}" {{ $tahun === $t ? 'selected' : '' }}>Tahun
                                {{ $t }}</option>
                        @endforeach
                    </select>

                    @if ($q || $status || $tahun)
                        <a href="{{ route('dashboard.peserta-didik-tidak-aktif.index') }}"
                            class="btn btn-outline btn-reset-filter"
                            style="width: 38px; height: 38px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: var(--radius-md, 8px);"
                            title="Reset filter" data-live-reset>
                            <i class="fas fa-undo"></i>
                        </a>
                    @endif

                    @if ($canCreate || $isAdmin)
                        <button type="button" class="btn btn-outline"
                            onclick="openImportExcelModal()"
                            style="width: 38px; height: 38px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: var(--radius-md, 8px); font-size: var(--text-md, 1rem); border-color: var(--success, #10b981); color: var(--success, #10b981);"
                            title="Import Excel Peserta Didik Keluar / Tidak Aktif (Format Dapodik)">
                            <i class="fas fa-file-excel"></i>
                        </button>
                    @endif
                </div>

                <div class="live-search-wrap" style="height: 38px;">
                    <i class="fas fa-search search-icon"></i>
                    <input type="text" id="liveSearch" name="q" placeholder="Cari nama / NISN / NIK / rombel..."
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
                            $cols = [
                                ['nama', 'Nama Lengkap'],
                                ['nisn', 'NISN / NIPD'],
                                ['jenis_kelamin', 'L/P'],
                                ['nama_rombel_terakhir', 'Rombel Terakhir'],
                                ['tingkat_pendidikan_terakhir', 'Tingkat'],
                                ['tahun_lulus', 'Status & Tahun'],
                            ];
                        @endphp
                        @foreach ($cols as [$key, $label])
                            <th class="sortable-th {{ $sort === $key ? 'sorted' : '' }}"
                                style="padding: 12px 18px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; {{ $key === 'jenis_kelamin' ? 'text-align: center;' : '' }}"
                                data-sort="{{ $key }}">
                                {{ $label }}
                                <span class="sort-icon">{!! $sort === $key ? ($sortDir === 'asc' ? '&#9650;' : '&#9660;') : '&#9650;&#9660;' !!}</span>
                            </th>
                        @endforeach
                        <th
                            style="padding: 12px 18px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase;">
                            Kontak &amp; Alamat
                        </th>
                        <th
                            style="padding: 12px 18px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; text-align: right;">
                            Aksi
                        </th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($list as $item)
                        <tr style="border-bottom: 1px solid var(--border-color); transition: background 0.2s ease;">
                            <td class="cell-pd-nama"
                                style="padding: 14px 18px; font-weight: 700; color: var(--text-color); font-size: var(--text-base, 0.875rem);"
                                data-label="Nama">
                                <div class="pd-main-wrapper" style="display: flex; align-items: center; gap: 12px;">
                                    @if (!empty($item->foto_url))
                                        <div class="pd-foto-thumb" id="pdFotoThumb_{{ $item->peserta_didik_id }}"
                                            onclick="openPhotoPreviewModal('{{ $item->foto_url }}', '{{ addslashes($item->nama) }}')"
                                            title="Klik untuk memperbesar pasfoto"
                                            style="width: 42px; height: 42px; border-radius: var(--radius-lg, 12px); background: repeating-conic-gradient(#2a3447 0% 25%, #182030 0% 50%) 50% / 8px 8px; border: 1.5px solid var(--border-color); display: flex; align-items: center; justify-content: center; overflow: hidden; cursor: pointer; flex-shrink: 0; box-shadow: 0 2px 6px rgba(0,0,0,0.25); transition: transform 0.2s ease, border-color 0.2s ease;">
                                            <img src="{{ $item->foto_url }}" alt="Foto {{ $item->nama }}"
                                                style="width: 100%; height: 100%; object-fit: cover;">
                                        </div>
                                    @else
                                        <div class="pd-foto-thumb empty"
                                            style="width: 42px; height: 42px; border-radius: var(--radius-lg, 12px); background: rgba(239,68,68,0.08); border: 1.5px dashed rgba(239,68,68,0.4); display: flex; align-items: center; justify-content: center; color: var(--danger, #ef4444); font-size: var(--text-lg, 1.125rem); flex-shrink: 0;">
                                            <i class="fas fa-user-slash" style="opacity: 0.7;"></i>
                                        </div>
                                    @endif
                                    <div class="pd-info">
                                        <div class="pd-title-row"
                                            style="display: flex; align-items: center; gap: 6px; flex-wrap: wrap;">
                                            <span class="pd-nama"
                                                style="font-weight: 700; color: var(--text-color);">{{ $item->nama }}</span>
                                            @if ($item->status_keluar === 'Alumni')
                                                <span class="badge"
                                                    style="font-size: var(--text-2xs, 0.6875rem); background: rgba(16,185,129,0.12); color: var(--success, #10b981); padding: 2px 6px; white-space: nowrap;">
                                                    <i class="fas fa-graduation-cap me-1"></i>Alumni
                                                </span>
                                            @else
                                                <span class="badge"
                                                    style="font-size: var(--text-2xs, 0.6875rem); background: rgba(245,158,11,0.12); color: var(--warning, #f59e0b); padding: 2px 6px; white-space: nowrap;">
                                                    <i
                                                        class="fas fa-right-from-bracket me-1"></i>{{ $item->status_keluar }}
                                                </span>
                                            @endif
                                        </div>
                                        @if ($item->nik)
                                            <div
                                                style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted); font-family: monospace; margin-top: 2px;">
                                                <span class="copyable" data-copy="{{ $item->nik }}" data-label="NIK"
                                                    title="Klik untuk salin NIK">
                                                    NIK: {{ $item->nik }}
                                                </span>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="cell-pd-nisn"
                                style="padding: 14px 18px; font-family: monospace; font-size: var(--text-base, 0.875rem); color: var(--primary);"
                                data-label="NISN/NIPD">
                                <div class="cell-col-right">
                                    <div>
                                        @if ($item->nisn)
                                            <span class="copyable" data-copy="{{ $item->nisn }}" data-label="NISN"
                                                title="Klik untuk salin NISN">{{ $item->nisn }}</span>
                                        @else
                                            -
                                        @endif
                                    </div>
                                    @if ($item->nipd)
                                        <div style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted); margin-top: 2px;">
                                            <span class="copyable" data-copy="{{ $item->nipd }}" data-label="NIPD"
                                                title="Klik untuk salin NIPD">NIPD: {{ $item->nipd }}</span>
                                        </div>
                                    @endif
                                </div>
                            </td>
                            <td class="cell-pd-gender" style="padding: 14px 18px; text-align: center;" data-label="L/P">
                                <span class="badge {{ $item->jenis_kelamin === 'L' ? 'badge-primary' : 'badge-danger' }}"
                                    style="font-size: var(--text-xs, 0.75rem); padding: 2px 7px;">
                                    {{ $item->jenis_kelamin ?: '-' }}
                                </span>
                            </td>
                            <td class="cell-pd-rombel"
                                style="padding: 14px 18px; font-weight: 600; color: var(--text-color); font-size: var(--text-base, 0.875rem);"
                                data-label="Rombel">
                                <span class="badge badge-outline" style="font-size: var(--text-sm, 0.8125rem); padding: 3px 8px;">
                                    {{ $item->nama_rombel_terakhir ?: '-' }}
                                </span>
                            </td>
                            <td class="cell-pd-tingkat"
                                style="padding: 14px 18px; font-size: var(--text-sm, 0.8125rem); color: var(--text-muted);"
                                data-label="Tingkat">
                                {{ $item->tingkat_pendidikan_terakhir ?: '-' }}
                            </td>
                            <td class="cell-pd-ttl"
                                style="padding: 14px 18px; font-size: var(--text-sm, 0.8125rem); color: var(--text-muted);"
                                data-label="Status">
                                <div class="cell-col-right">
                                    <div style="font-weight: 600; color: var(--text-color);">
                                        {{ $item->status_keluar === 'Alumni' ? 'Lulus ' . ($item->tahun_lulus ?: '-') : $item->status_keluar }}
                                    </div>
                                    <div style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted);">
                                        {{ $item->tanggal_keluar ? \Carbon\Carbon::parse($item->tanggal_keluar)->format('d/m/Y') : '-' }}
                                    </div>
                                </div>
                            </td>
                            <td style="padding: 14px 18px; font-size: var(--text-sm, 0.8125rem); color: var(--text-muted); max-width: 220px;"
                                data-label="Kontak">
                                <div class="cell-col-right">
                                    @if ($item->nomor_telepon_seluler)
                                        <div><i class="fas fa-phone-alt me-1 text-primary"
                                                style="font-size: var(--text-xs, 0.75rem);"></i>
                                            <span class="copyable" data-copy="{{ $item->nomor_telepon_seluler }}"
                                                data-label="No HP"
                                                title="Klik untuk salin No HP">{{ $item->nomor_telepon_seluler }}</span>
                                        </div>
                                    @else
                                        <div>-</div>
                                    @endif
                                    @if ($item->alamat_jalan)
                                        <div style="white-space: nowrap; overflow: hidden; text-overflow: ellipsis; font-size: var(--text-xs, 0.75rem);"
                                            title="{{ $item->alamat_jalan }}">
                                            <i class="fas fa-location-dot me-1 text-muted"></i> {{ $item->alamat_jalan }}
                                        </div>
                                    @endif
                                </div>
                            </td>
                            <td class="cell-pd-aksi" style="padding: 14px 18px; text-align: right;" data-label="Aksi">
                                <div class="table-actions">
                                    @if ($isAdmin)
                                        <button type="button" class="btn-icon" title="Lihat Biodata Arsip Lengkap"
                                            onclick="openBiodataModal('{{ $item->id }}')">
                                            <i class="fas fa-id-card"></i>
                                        </button>
                                    @else
                                        <span style="color: var(--text-muted); font-size: var(--text-sm, 0.8125rem);">-</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8"
                                style="padding: 30px; text-align: center; color: var(--text-muted); font-size: var(--text-base, 0.875rem);">
                                <i class="fas fa-user-slash mb-2" style="font-size: var(--text-3xl, 1.875rem); opacity: 0.5;"></i>
                                <div>Belum ada data peserta didik tidak aktif / alumni yang cocok.</div>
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

    {{-- Modal Biodata Peserta Didik Nonaktif / Alumni --}}
    <div id="biodataModal" class="modal-backdrop"
        style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.6); z-index: 99999 !important; align-items: center; justify-content: center; backdrop-filter: blur(4px);">
        <div class="card"
            style="max-width: 720px; width: 94%; max-height: 85vh; display: flex; flex-direction: column; margin: 0; border-radius: var(--radius-xl, 16px); padding: 22px;">
            <div
                style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px; padding-bottom: 12px; border-bottom: 1px solid var(--border-color);">
                <div style="display: flex; align-items: center; gap: 14px;">
                    <div id="bioFotoContainer"
                        style="width: 50px; height: 50px; border-radius: var(--radius-lg, 12px); background: rgba(99,102,241,0.12); display: flex; align-items: center; justify-content: center; overflow: hidden; border: 1.5px solid var(--border-color); flex-shrink: 0; box-shadow: 0 2px 8px rgba(0,0,0,0.25);">
                        <i class="fas fa-user-graduate text-primary" style="font-size: var(--text-xl, 1.25rem);"></i>
                    </div>
                    <div>
                        <h3 id="bioNama"
                            style="font-size: var(--text-lg, 1.125rem); font-weight: 700; color: var(--text-color); margin: 0;">
                            Biodata Arsip Peserta Didik</h3>
                        <div id="bioRombel" style="font-size: var(--text-sm, 0.8125rem); color: var(--text-muted); margin-top: 2px;">-</div>
                    </div>
                </div>
                <button type="button" onclick="closeBiodataModal()"
                    style="background: none; border: none; color: var(--text-muted); cursor: pointer; font-size: var(--text-lg, 1.125rem);" aria-label="Tutup">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <div id="bioLoading" style="text-align: center; padding: 40px; color: var(--text-muted);">
                <i class="fas fa-spinner fa-spin me-2" style="font-size: var(--text-2xl, 1.5rem);"></i>
                <div>Memuat rincian arsip peserta didik...</div>
            </div>

            <div id="bioContent" style="overflow-y: auto; flex: 1; display: none; font-size: var(--text-base, 0.875rem);">
                {{-- 1. Data Pribadi --}}
                <div style="margin-bottom: 12px;">
                    <div
                        style="font-weight: 700; color: var(--primary); font-size: var(--text-sm, 0.8125rem); margin-bottom: 6px; text-transform: uppercase; letter-spacing: 0.5px;">
                        <i class="fas fa-user me-1"></i> Data Pribadi Peserta Didik
                    </div>
                    <table style="width: 100%; border-collapse: collapse; margin-bottom: 8px;">
                        <tr style="border-bottom: 1px solid var(--border-color);">
                            <td style="padding: 6px 0; color: var(--text-muted); width: 140px;">NISN / NIPD</td>
                            <td id="bioNisn" style="font-weight: 600; font-family: monospace; color: var(--primary);">-</td>
                        </tr>
                        <tr style="border-bottom: 1px solid var(--border-color);">
                            <td style="padding: 6px 0; color: var(--text-muted);">NIK</td>
                            <td id="bioNik" style="font-family: monospace;">-</td>
                        </tr>
                        <tr style="border-bottom: 1px solid var(--border-color);">
                            <td style="padding: 6px 0; color: var(--text-muted);">Jenis Kelamin</td>
                            <td id="bioJk">-</td>
                        </tr>
                        <tr style="border-bottom: 1px solid var(--border-color);">
                            <td style="padding: 6px 0; color: var(--text-muted);">Tempat, Tgl Lahir</td>
                            <td id="bioTtl">-</td>
                        </tr>
                        <tr style="border-bottom: 1px solid var(--border-color);">
                            <td style="padding: 6px 0; color: var(--text-muted);">Agama</td>
                            <td id="bioAgama">-</td>
                        </tr>
                        <tr style="border-bottom: 1px solid var(--border-color);">
                            <td style="padding: 6px 0; color: var(--text-muted);">Kebutuhan Khusus</td>
                            <td id="bioKhusus">-</td>
                        </tr>
                    </table>
                </div>

                {{-- 2. Status Pengarsipan & Akademik --}}
                <div style="margin-bottom: 12px; padding-top: 8px; border-top: 1px dashed var(--border-color);">
                    <div
                        style="font-weight: 700; color: var(--primary); font-size: var(--text-sm, 0.8125rem); margin-bottom: 6px; text-transform: uppercase; letter-spacing: 0.5px;">
                        <i class="fas fa-graduation-cap me-1"></i> Status Pengarsipan &amp; Akademik
                    </div>
                    <table style="width: 100%; border-collapse: collapse; margin-bottom: 8px;">
                        <tr style="border-bottom: 1px solid var(--border-color);">
                            <td style="padding: 6px 0; color: var(--text-muted); width: 140px;">Status Keluar</td>
                            <td id="bioStatus">-</td>
                        </tr>
                        <tr style="border-bottom: 1px solid var(--border-color);">
                            <td style="padding: 6px 0; color: var(--text-muted);">Tahun Lulus</td>
                            <td id="bioTahunLulus">-</td>
                        </tr>
                        <tr style="border-bottom: 1px solid var(--border-color);">
                            <td style="padding: 6px 0; color: var(--text-muted);">Tanggal Keluar</td>
                            <td id="bioTglKeluar">-</td>
                        </tr>
                        <tr style="border-bottom: 1px solid var(--border-color);">
                            <td style="padding: 6px 0; color: var(--text-muted);">Rombel Terakhir</td>
                            <td id="bioRombelDetail">-</td>
                        </tr>
                        <tr style="border-bottom: 1px solid var(--border-color);">
                            <td style="padding: 6px 0; color: var(--text-muted);">Alasan / Keterangan</td>
                            <td id="bioAlasan">-</td>
                        </tr>
                        <tr style="border-bottom: 1px solid var(--border-color);">
                            <td style="padding: 6px 0; color: var(--text-muted);">No. SKHUN</td>
                            <td id="bioSkhun">-</td>
                        </tr>
                    </table>
                </div>

                {{-- 3. Alamat & Domisili --}}
                <div style="margin-bottom: 12px; padding-top: 8px; border-top: 1px dashed var(--border-color);">
                    <div
                        style="font-weight: 700; color: var(--primary); font-size: var(--text-sm, 0.8125rem); margin-bottom: 6px; text-transform: uppercase; letter-spacing: 0.5px;">
                        <i class="fas fa-map-marker-alt me-1"></i> Alamat &amp; Tempat Tinggal
                    </div>
                    <table style="width: 100%; border-collapse: collapse; margin-bottom: 8px;">
                        <tr style="border-bottom: 1px solid var(--border-color);">
                            <td style="padding: 6px 0; color: var(--text-muted); width: 140px;">Alamat Jalan</td>
                            <td id="bioAlamat">-</td>
                        </tr>
                        <tr style="border-bottom: 1px solid var(--border-color);">
                            <td style="padding: 6px 0; color: var(--text-muted);">RT / RW / Dusun</td>
                            <td id="bioRtRwDusun">-</td>
                        </tr>
                        <tr style="border-bottom: 1px solid var(--border-color);">
                            <td style="padding: 6px 0; color: var(--text-muted);">Kelurahan / Desa</td>
                            <td id="bioKelurahan">-</td>
                        </tr>
                        <tr style="border-bottom: 1px solid var(--border-color);">
                            <td style="padding: 6px 0; color: var(--text-muted);">Kecamatan / Pos</td>
                            <td id="bioKecamatanPos">-</td>
                        </tr>
                        <tr style="border-bottom: 1px solid var(--border-color);">
                            <td style="padding: 6px 0; color: var(--text-muted);">Jenis Tinggal</td>
                            <td id="bioJenisTinggal">-</td>
                        </tr>
                        <tr style="border-bottom: 1px solid var(--border-color);">
                            <td style="padding: 6px 0; color: var(--text-muted);">Alat Transportasi</td>
                            <td id="bioTransportasi">-</td>
                        </tr>
                    </table>
                </div>

                {{-- 4. Kontak & Bantuan Sosial --}}
                <div style="margin-bottom: 12px; padding-top: 8px; border-top: 1px dashed var(--border-color);">
                    <div
                        style="font-weight: 700; color: var(--primary); font-size: var(--text-sm, 0.8125rem); margin-bottom: 6px; text-transform: uppercase; letter-spacing: 0.5px;">
                        <i class="fas fa-address-book me-1"></i> Kontak &amp; Bantuan Sosial
                    </div>
                    <table style="width: 100%; border-collapse: collapse; margin-bottom: 8px;">
                        <tr style="border-bottom: 1px solid var(--border-color);">
                            <td style="padding: 6px 0; color: var(--text-muted); width: 140px;">No. HP</td>
                            <td id="bioHp">-</td>
                        </tr>
                        <tr style="border-bottom: 1px solid var(--border-color);">
                            <td style="padding: 6px 0; color: var(--text-muted);">Telepon Rumah</td>
                            <td id="bioTelepon">-</td>
                        </tr>
                        <tr style="border-bottom: 1px solid var(--border-color);">
                            <td style="padding: 6px 0; color: var(--text-muted);">Email</td>
                            <td id="bioEmail">-</td>
                        </tr>
                        <tr style="border-bottom: 1px solid var(--border-color);">
                            <td style="padding: 6px 0; color: var(--text-muted);">Penerima KPS / KPS</td>
                            <td id="bioKps">-</td>
                        </tr>
                    </table>
                </div>

                {{-- 5. Data Orang Tua & Wali --}}
                <div style="margin-bottom: 12px; padding-top: 8px; border-top: 1px dashed var(--border-color);">
                    <div
                        style="font-weight: 700; color: var(--primary); font-size: var(--text-sm, 0.8125rem); margin-bottom: 6px; text-transform: uppercase; letter-spacing: 0.5px;">
                        <i class="fas fa-users me-1"></i> Data Orang Tua &amp; Wali
                    </div>
                    <table style="width: 100%; border-collapse: collapse; margin-bottom: 8px;">
                        <tr style="border-bottom: 1px solid var(--border-color);">
                            <td style="padding: 6px 0; color: var(--text-muted); width: 140px;">Data Ayah</td>
                            <td id="bioAyah">-</td>
                        </tr>
                        <tr style="border-bottom: 1px solid var(--border-color);">
                            <td style="padding: 6px 0; color: var(--text-muted);">Data Ibu</td>
                            <td id="bioIbu">-</td>
                        </tr>
                        <tr style="border-bottom: 1px solid var(--border-color);">
                            <td style="padding: 6px 0; color: var(--text-muted);">Data Wali</td>
                            <td id="bioWali">-</td>
                        </tr>
                    </table>
                </div>
            </div>

            <div
                style="padding-top: 14px; border-top: 1px solid var(--border-color); display: flex; justify-content: flex-end;">
                <button type="button" onclick="closeBiodataModal()" class="btn btn-outline"
                    style="padding: 8px 18px; font-size: var(--text-base, 0.875rem);">
                    Tutup
                </button>
            </div>
        </div>
    </div>

    {{-- Modal Preview Pasfoto Besar --}}
    <div id="photoPreviewModal" class="modal-backdrop"
        style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.75); z-index: 99999 !important; align-items: center; justify-content: center; backdrop-filter: blur(4px);"
        onclick="closePhotoPreviewModal()">
        <div style="position: relative; max-width: 400px; width: 90%; text-align: center;"
            onclick="event.stopPropagation()">
            <img id="imgFullPreview" src="" alt="Pasfoto"
                style="width: 100%; max-height: 70vh; object-fit: contain; border-radius: var(--radius-lg, 12px); box-shadow: 0 10px 30px rgba(0,0,0,0.5); border: 2px solid #fff;">
            <div id="txtFullPreviewName"
                style="margin-top: 10px; color: #fff; font-weight: 700; font-size: var(--text-md, 1rem); text-shadow: 0 2px 4px rgba(0,0,0,0.8);">
            </div>
            <button type="button" onclick="closePhotoPreviewModal()"
                style="position: absolute; top: -12px; right: -12px; width: 32px; height: 32px; border-radius: 50%; background: var(--danger, #ef4444); color: #fff; border: 2px solid #fff; cursor: pointer; display: flex; align-items: center; justify-content: center;" aria-label="Tutup">
                <i class="fas fa-times"></i>
            </button>
        </div>
    </div>

    {{-- Modal Import Excel Peserta Didik Keluar / Tidak Aktif (Format Dapodik) --}}
    @if ($canCreate || $isAdmin)
        @include('dashboard.kesiswaan.partials.modal-import-pd-keluar', [
            'importAction' => route('dashboard.peserta-didik-tidak-aktif.import-excel'),
            'templateUrl' => route('dashboard.peserta-didik-tidak-aktif.download-template'),
        ])
    @endif
@endsection

@push('scripts')
    <script
        src="{{ asset('js/peserta-didik-tidak-aktif.js') }}?v={{ filemtime(public_path('js/peserta-didik-tidak-aktif.js')) }}">
    </script>
    <script
        src="{{ asset('js/pd-keluar-import.js') }}?v={{ filemtime(public_path('js/pd-keluar-import.js')) }}">
    </script>
@endpush
