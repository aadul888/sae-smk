@extends('layouts.dashboard')

@section('title', 'Sertifikat Akreditasi — SAE (Sistem Aplikasi Edukasi)')
@section('dash_title', 'Sertifikat Akreditasi')

@section('content')
    <!-- 1. Header Banner & Actions -->
    <div class="dash-banner"
        style="display: flex; align-items: center; justify-content: space-between; gap: var(--space-8); flex-wrap: wrap;">
        <div style="display: flex; align-items: center; gap: var(--space-6);">
            <div
                style="width: 48px; height: 48px; border-radius: var(--radius-lg); background: rgba(59, 130, 246, 0.12); color: var(--primary); display: flex; align-items: center; justify-content: center; font-size: var(--text-xl); flex-shrink: 0;">
                <i class="fas fa-certificate"></i>
            </div>
            <div>
                <h2 style="font-size: var(--text-xl); font-weight: 800; color: var(--text-main); margin: 0 0 2px 0;">
                    Sertifikat Akreditasi Sekolah
                </h2>
                <p style="color: var(--text-muted); font-size: var(--text-sm); margin: 0;">
                    Unggah berkas sertifikat akreditasi dan publikasikan agar alumni dapat mengunduhnya kembali.
                </p>
            </div>
        </div>

        <div class="dash-banner-actions" style="display: flex; gap: var(--space-4); align-items: center; flex-wrap: wrap;">
            <a href="{{ route('dashboard.sertifikat-akreditasi.index') }}" class="btn btn-outline"
                style="width: 38px; height: 38px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: var(--radius-md);"
                title="Muat Ulang Data" aria-label="Muat Ulang Data">
                <i class="fas fa-rotate"></i>
            </a>

            <a href="{{ route('sertifikat-akreditasi.public') }}" target="_blank" rel="noopener" class="btn btn-outline"
                style="width: 38px; height: 38px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: var(--radius-md);"
                title="Buka Halaman Publik Alumni" aria-label="Buka Halaman Publik Alumni">
                <i class="fas fa-arrow-up-right-from-square"></i>
            </a>

            @if ($canCreate)
                <button type="button" class="btn btn-primary" id="btnOpenCreateModal"
                    style="width: 38px; height: 38px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: var(--radius-md);"
                    title="Unggah Sertifikat Akreditasi Baru" aria-label="Unggah Sertifikat Akreditasi Baru">
                    <i class="fas fa-plus"></i>
                </button>
            @endif
        </div>
    </div>

    <!-- 2. Stat Grid -->
    <div class="dash-stat-grid"
        style="grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); margin-bottom: var(--space-10);">
        <div class="dash-stat-card">
            <div class="dash-stat-icon" style="background: rgba(59, 130, 246, 0.12); color: var(--primary);">
                <i class="fas fa-folder-open"></i>
            </div>
            <div class="dash-stat-info">
                <div class="dash-stat-value">{{ number_format($stats['total']) }}</div>
                <div class="dash-stat-label">Total Sertifikat</div>
            </div>
        </div>
        <div class="dash-stat-card">
            <div class="dash-stat-icon" style="background: rgba(16, 185, 129, 0.12); color: var(--success);">
                <i class="fas fa-circle-check"></i>
            </div>
            <div class="dash-stat-info">
                <div class="dash-stat-value">{{ number_format($stats['aktif']) }}</div>
                <div class="dash-stat-label">Dipublikasikan</div>
            </div>
        </div>
        <div class="dash-stat-card">
            <div class="dash-stat-icon" style="background: rgba(6, 182, 212, 0.12); color: var(--accent);">
                <i class="fas fa-download"></i>
            </div>
            <div class="dash-stat-info">
                <div class="dash-stat-value">{{ number_format($stats['diunduh']) }}</div>
                <div class="dash-stat-label">Total Unduhan Alumni</div>
            </div>
        </div>
        <div class="dash-stat-card">
            <div class="dash-stat-icon" style="background: rgba(245, 158, 11, 0.12); color: var(--warning);">
                <i class="fas fa-award"></i>
            </div>
            <div class="dash-stat-info">
                <div class="dash-stat-value" style="font-size: var(--text-lg); font-weight: 800;">
                    {{ $stats['peringkat_terbaru'] }}
                    @if ($stats['tahun_terbaru'])
                        <span style="font-size: var(--text-xs); font-weight: 600; color: var(--text-muted);">
                            &bull; {{ $stats['tahun_terbaru'] }}
                        </span>
                    @endif
                </div>
                <div class="dash-stat-label">Peringkat Terbaru</div>
            </div>
        </div>
    </div>

    <!-- 3. Toolbar Datatable -->
    <div class="card" style="padding: var(--space-8); margin-bottom: var(--space-8);">
        <div style="display: flex; flex-wrap: wrap; gap: var(--space-6); justify-content: space-between; align-items: center;">
            <div style="display: flex; flex-wrap: wrap; gap: var(--space-4); align-items: center;">
                <div class="toolbar-entries">
                    <label for="perPageSelect" style="margin: 0;">Tampilkan</label>
                    <select id="perPageSelect" class="per-page-select">
                        @foreach ([10, 25, 50, 100] as $n)
                            <option value="{{ $n }}" {{ $perPage == $n ? 'selected' : '' }}>{{ $n }}</option>
                        @endforeach
                    </select>
                    <span>entri</span>
                </div>

                <select id="filterStatus" class="toolbar-filter-select"
                    style="padding: 6px 12px; font-size: var(--text-sm); border-radius: var(--radius-md); border: 1px solid var(--border-color); background: var(--bg-card); color: var(--text-main);">
                    <option value="">Semua Status</option>
                    <option value="aktif" {{ $status === 'aktif' ? 'selected' : '' }}>Dipublikasikan</option>
                    <option value="nonaktif" {{ $status === 'nonaktif' ? 'selected' : '' }}>Disembunyikan</option>
                </select>

                @if ($q !== '' || $status !== '')
                    <a href="{{ route('dashboard.sertifikat-akreditasi.index') }}" class="btn btn-outline"
                        style="padding: 6px 12px; font-size: var(--text-sm); border-radius: var(--radius-md);"
                        title="Reset Filter" aria-label="Reset Filter">
                        <i class="fas fa-rotate-left"></i>
                    </a>
                @endif
            </div>

            <div class="live-search-wrap">
                <i class="fas fa-search search-icon"></i>
                <input type="text" id="liveSearch" placeholder="Cari judul, nomor, lembaga..." value="{{ $q }}"
                    autocomplete="off">
                <button type="button" id="clearSearch" class="clear-search {{ $q !== '' ? 'visible' : '' }}"
                    title="Hapus pencarian">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        </div>
    </div>

    <!-- 4. Datatable -->
    <div class="card table-responsive-stack" id="tableDataContainer" style="padding: 0; margin-bottom: var(--space-10);">
        <table class="table table-pd" style="width: 100%; border-collapse: collapse; margin-bottom: 0;">
            <thead>
                <tr style="background: rgba(255, 255, 255, 0.02); border-bottom: 1px solid var(--border-color);">
                    <th style="padding: 12px 14px; font-size: var(--text-xs); font-weight: 700; color: var(--text-muted); text-transform: uppercase; text-align: center; width: 50px;">
                        No</th>
                    <th class="sortable-th {{ $sort === 'judul' ? 'sorted' : '' }}" data-sort="judul"
                        style="padding: 12px 14px; font-size: var(--text-xs); font-weight: 700; color: var(--text-muted); text-transform: uppercase;">
                        Judul Sertifikat
                        <span class="sort-icon">{!! $sort === 'judul' ? ($sortDir === 'asc' ? '&#9650;' : '&#9660;') : '&#9650;&#9660;' !!}</span>
                    </th>
                    <th style="padding: 12px 14px; font-size: var(--text-xs); font-weight: 700; color: var(--text-muted); text-transform: uppercase;">
                        Lembaga</th>
                    <th class="sortable-th {{ $sort === 'peringkat' ? 'sorted' : '' }}" data-sort="peringkat"
                        style="padding: 12px 14px; font-size: var(--text-xs); font-weight: 700; color: var(--text-muted); text-transform: uppercase; text-align: center;">
                        Peringkat
                        <span class="sort-icon">{!! $sort === 'peringkat' ? ($sortDir === 'asc' ? '&#9650;' : '&#9660;') : '&#9650;&#9660;' !!}</span>
                    </th>
                    <th class="sortable-th {{ $sort === 'tahun_akreditasi' ? 'sorted' : '' }}" data-sort="tahun_akreditasi"
                        style="padding: 12px 14px; font-size: var(--text-xs); font-weight: 700; color: var(--text-muted); text-transform: uppercase; text-align: center;">
                        Tahun
                        <span class="sort-icon">{!! $sort === 'tahun_akreditasi' ? ($sortDir === 'asc' ? '&#9650;' : '&#9660;') : '&#9650;&#9660;' !!}</span>
                    </th>
                    <th style="padding: 12px 14px; font-size: var(--text-xs); font-weight: 700; color: var(--text-muted); text-transform: uppercase; text-align: center;">
                        Masa Berlaku</th>
                    <th class="sortable-th {{ $sort === 'is_active' ? 'sorted' : '' }}" data-sort="is_active"
                        style="padding: 12px 14px; font-size: var(--text-xs); font-weight: 700; color: var(--text-muted); text-transform: uppercase; text-align: center;">
                        Status
                        <span class="sort-icon">{!! $sort === 'is_active' ? ($sortDir === 'asc' ? '&#9650;' : '&#9660;') : '&#9650;&#9660;' !!}</span>
                    </th>
                    <th class="sortable-th {{ $sort === 'diunduh' ? 'sorted' : '' }}" data-sort="diunduh"
                        style="padding: 12px 14px; font-size: var(--text-xs); font-weight: 700; color: var(--text-muted); text-transform: uppercase; text-align: center;">
                        Unduhan
                        <span class="sort-icon">{!! $sort === 'diunduh' ? ($sortDir === 'asc' ? '&#9650;' : '&#9660;') : '&#9650;&#9660;' !!}</span>
                    </th>
                    <th style="padding: 12px 14px; font-size: var(--text-xs); font-weight: 700; color: var(--text-muted); text-transform: uppercase; text-align: center;">
                        Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($list as $index => $item)
                    @php $badge = $item->peringkat_badge; @endphp
                    <tr style="border-bottom: 1px solid var(--border-color);">
                        <td style="padding: 12px 14px; text-align: center; font-size: var(--text-xs); color: var(--text-muted);" data-label="No">
                            {{ $list->firstItem() + $index }}
                        </td>
                        <td style="padding: 12px 14px;" data-label="Sertifikat">
                            <div style="font-size: var(--text-sm); font-weight: 700; color: var(--text-main);">
                                {{ $item->judul }}
                            </div>
                            <div style="font-size: var(--text-xs); color: var(--text-muted); margin-top: 2px;">
                                @if ($item->nomor_sertifikat)
                                    <span style="font-family: var(--font-family-mono, monospace);">{{ $item->nomor_sertifikat }}</span>
                                    &bull;
                                @endif
                                <span title="{{ $item->file_name_original }}">
                                    <i class="fas fa-paperclip"></i> {{ $item->ukuran_label }}
                                </span>
                            </div>
                        </td>
                        <td style="padding: 12px 14px; font-size: var(--text-sm); color: var(--text-main);" data-label="Lembaga">
                            {{ $item->lembaga ?: 'BAN-S/M' }}
                        </td>
                        <td style="padding: 12px 14px; text-align: center;" data-label="Peringkat">
                            <span class="badge"
                                style="background: {{ $badge['bg'] }}; color: {{ $badge['color'] }}; padding: 3px 8px; border-radius: var(--radius-pill); font-size: var(--text-xs); font-weight: 700;">
                                {{ $badge['label'] }}
                            </span>
                        </td>
                        <td style="padding: 12px 14px; text-align: center; font-size: var(--text-sm); color: var(--text-main);" data-label="Tahun">
                            {{ $item->tahun_akreditasi ?: '-' }}
                        </td>
                        <td style="padding: 12px 14px; text-align: center; font-size: var(--text-xs);" data-label="Masa Berlaku">
                            @if ($item->kedaluwarsa)
                                <span style="color: var(--danger); font-weight: 600;">
                                    <i class="fas fa-triangle-exclamation"></i> {{ $item->masa_berlaku_label }}
                                </span>
                            @else
                                <span style="color: var(--text-main);">{{ $item->masa_berlaku_label }}</span>
                            @endif
                        </td>
                        <td style="padding: 12px 14px; text-align: center;" data-label="Status">
                            @if ($item->is_active)
                                <span class="badge"
                                    style="background: rgba(16, 185, 129, 0.15); color: var(--success); padding: 3px 8px; border-radius: var(--radius-pill); font-size: var(--text-xs); font-weight: 700;">
                                    <i class="fas fa-circle-check" style="margin-right: 3px;"></i> Publik
                                </span>
                            @else
                                <span class="badge"
                                    style="background: rgba(100, 116, 139, 0.15); color: var(--text-muted); padding: 3px 8px; border-radius: var(--radius-pill); font-size: var(--text-xs); font-weight: 700;">
                                    <i class="fas fa-eye-slash" style="margin-right: 3px;"></i> Privat
                                </span>
                            @endif
                        </td>
                        <td style="padding: 12px 14px; text-align: center; font-size: var(--text-sm); font-weight: 700; color: var(--text-main);" data-label="Unduhan">
                            {{ number_format($item->diunduh) }}
                        </td>
                        <td style="padding: 12px 14px; text-align: center;" data-label="Aksi">
                            <div style="display: inline-flex; flex-wrap: wrap; gap: 4px; justify-content: center;">
                            <a href="{{ route('dashboard.sertifikat-akreditasi.download', $item->id) }}"
                                class="btn btn-outline"
                                style="width: 32px; height: 32px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: var(--radius-md);"
                                title="Unduh Berkas Sertifikat" aria-label="Unduh Berkas Sertifikat">
                                <i class="fas fa-download"></i>
                            </a>

                            @if ($canUpdate)
                                <button type="button"
                                    class="btn btn-outline btn-toggle-status"
                                    data-id="{{ $item->id }}"
                                    data-url="{{ route('dashboard.sertifikat-akreditasi.toggle', $item->id) }}"
                                    data-active="{{ $item->is_active ? '1' : '0' }}"
                                    style="width: 32px; height: 32px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: var(--radius-md);"
                                    title="{{ $item->is_active ? 'Sembunyikan dari Halaman Publik' : 'Publikasikan ke Halaman Alumni' }}"
                                    aria-label="{{ $item->is_active ? 'Sembunyikan dari Halaman Publik' : 'Publikasikan ke Halaman Alumni' }}">
                                    <i class="fas {{ $item->is_active ? 'fa-eye-slash' : 'fa-eye' }}"></i>
                                </button>

                                <button type="button"
                                    class="btn btn-outline btn-edit-item"
                                    data-id="{{ $item->id }}"
                                    data-judul="{{ $item->judul }}"
                                    data-nomor="{{ $item->nomor_sertifikat }}"
                                    data-lembaga="{{ $item->lembaga }}"
                                    data-peringkat="{{ $item->peringkat }}"
                                    data-tahun="{{ $item->tahun_akreditasi }}"
                                    data-mulai="{{ $item->tanggal_mulai?->format('Y-m-d') }}"
                                    data-tanggal="{{ $item->tanggal_berakhir?->format('Y-m-d') }}"
                                    data-keterangan="{{ $item->keterangan }}"
                                    data-active="{{ $item->is_active ? '1' : '0' }}"
                                    data-file="{{ $item->file_name_original }}"
                                    data-action="{{ route('dashboard.sertifikat-akreditasi.update', $item->id) }}"
                                    style="width: 32px; height: 32px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: var(--radius-md);"
                                    title="Edit Data Sertifikat" aria-label="Edit Data Sertifikat">
                                    <i class="fas fa-pen-to-square"></i>
                                </button>
                            @endif

                            @if ($canDelete)
                                <button type="button"
                                    class="btn btn-outline btn-delete-item"
                                    data-id="{{ $item->id }}"
                                    data-judul="{{ $item->judul }}"
                                    data-url="{{ route('dashboard.sertifikat-akreditasi.destroy', $item->id) }}"
                                    style="width: 32px; height: 32px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: var(--radius-md); color: var(--danger); border-color: rgba(239, 68, 68, 0.35);"
                                    title="Hapus Sertifikat" aria-label="Hapus Sertifikat">
                                    <i class="fas fa-trash-can"></i>
                                </button>
                            @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9"
                            style="padding: var(--space-12) var(--space-8); text-align: center; color: var(--text-muted);">
                            <i class="fas fa-folder-open"
                                style="font-size: var(--text-2xl); opacity: 0.4; margin-bottom: var(--space-4); display: block;"></i>
                            <div style="font-size: var(--text-base); font-weight: 600; color: var(--text-main); margin-bottom: var(--space-2);">
                                Belum ada sertifikat akreditasi
                            </div>
                            <div style="font-size: var(--text-sm);">
                                Unggah berkas sertifikat akreditasi pertama melalui tombol tambah di atas.
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- 5. Custom Pagination -->
    @if ($list->hasPages())
        <div class="custom-pagination" style="margin-bottom: var(--space-10);">
            @if ($list->onFirstPage())
                <span class="page-btn disabled"><i class="fas fa-chevron-left"></i></span>
            @else
                <a href="{{ $list->previousPageUrl() }}" class="page-btn" title="Sebelumnya"><i class="fas fa-chevron-left"></i></a>
            @endif

            @php
                $cur = $list->currentPage();
                $last = $list->lastPage();
                $from = max(1, $cur - 2);
                $to = min($last, $cur + 2);
            @endphp

            @if ($from > 1)
                <a href="{{ $list->url(1) }}" class="page-btn">1</a>
                @if ($from > 2)
                    <span class="page-info">&hellip;</span>
                @endif
            @endif

            @for ($i = $from; $i <= $to; $i++)
                <a href="{{ $list->url($i) }}" class="page-btn {{ $i === $cur ? 'current' : '' }}">{{ $i }}</a>
            @endfor

            @if ($to < $last)
                @if ($to < $last - 1)
                    <span class="page-info">&hellip;</span>
                @endif
                <a href="{{ $list->url($last) }}" class="page-btn">{{ $last }}</a>
            @endif

            @if ($list->hasMorePages())
                <a href="{{ $list->nextPageUrl() }}" class="page-btn" title="Berikutnya"><i class="fas fa-chevron-right"></i></a>
            @else
                <span class="page-btn disabled"><i class="fas fa-chevron-right"></i></span>
            @endif
        </div>
    @endif

    <!-- 6. Modal Unggah / Edit Sertifikat -->
    <div id="modalSertifikat" class="modal-backdrop"
        style="display: none; position: fixed; inset: 0; background: rgba(0, 0, 0, 0.6); z-index: 99999 !important; align-items: center; justify-content: center; backdrop-filter: blur(4px);">
        <div class="card"
            style="width: 100%; max-width: 720px; max-height: 92vh; overflow-y: auto; padding: var(--space-10); border-radius: var(--radius-lg);">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: var(--space-8);">
                <h3 id="modalSertifikatTitle"
                    style="margin: 0; font-size: var(--text-xl); font-weight: 700; color: var(--text-main);">
                    Unggah Sertifikat Akreditasi
                </h3>
                <button type="button" id="btnCloseModalSertifikat"
                    style="background: none; border: none; font-size: var(--text-xl); color: var(--text-muted); cursor: pointer;"
                    title="Tutup" aria-label="Tutup">&times;</button>
            </div>

            <form id="formSertifikat" method="POST" action="{{ route('dashboard.sertifikat-akreditasi.store') }}"
                enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="_method" id="sertifikatMethod" value="POST">

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: var(--space-6); margin-bottom: var(--space-6);">
                    <div style="grid-column: 1 / -1;">
                        <label for="sertifikatJudul"
                            style="display: block; font-size: var(--text-sm); font-weight: 600; margin-bottom: 6px; color: var(--text-main);">
                            Judul Sertifikat <span style="color: var(--danger);">*</span>
                        </label>
                        <input type="text" name="judul" id="sertifikatJudul" class="form-control" required
                            maxlength="200" placeholder="Contoh: Sertifikat Akreditasi Tahun 2024">
                    </div>

                    <div>
                        <label for="sertifikatNomor"
                            style="display: block; font-size: var(--text-sm); font-weight: 600; margin-bottom: 6px; color: var(--text-main);">
                            Nomor Sertifikat
                        </label>
                        <input type="text" name="nomor_sertifikat" id="sertifikatNomor" class="form-control"
                            maxlength="120" placeholder="Contoh: 123/BAN-SM/SK/2024">
                    </div>

                    <div>
                        <label for="sertifikatLembaga"
                            style="display: block; font-size: var(--text-sm); font-weight: 600; margin-bottom: 6px; color: var(--text-main);">
                            Lembaga Penerbit
                        </label>
                        <input type="text" name="lembaga" id="sertifikatLembaga" class="form-control" maxlength="150"
                            placeholder="BAN-S/M" value="BAN-S/M">
                    </div>

                    <div>
                        <label for="sertifikatPeringkat"
                            style="display: block; font-size: var(--text-sm); font-weight: 600; margin-bottom: 6px; color: var(--text-main);">
                            Peringkat Akreditasi
                        </label>
                        <input type="text" name="peringkat" id="sertifikatPeringkat" class="form-control"
                            maxlength="60" placeholder="Contoh: A (Unggul)">
                    </div>

                    <div>
                        <label for="sertifikatTahun"
                            style="display: block; font-size: var(--text-sm); font-weight: 600; margin-bottom: 6px; color: var(--text-main);">
                            Tahun Akreditasi
                        </label>
                        <input type="number" name="tahun_akreditasi" id="sertifikatTahun" class="form-control"
                            min="1990" max="{{ date('Y') + 1 }}" placeholder="{{ date('Y') }}">
                    </div>

                    <div>
                        <label for="sertifikatMulai"
                            style="display: block; font-size: var(--text-sm); font-weight: 600; margin-bottom: 6px; color: var(--text-main);">
                            Berlaku Dari
                        </label>
                        <input type="date" name="tanggal_mulai" id="sertifikatMulai" class="form-control">
                    </div>

                    <div>
                        <label for="sertifikatTanggal"
                            style="display: block; font-size: var(--text-sm); font-weight: 600; margin-bottom: 6px; color: var(--text-main);">
                            Berlaku Sampai
                        </label>
                        <input type="date" name="tanggal_berakhir" id="sertifikatTanggal" class="form-control">
                    </div>

                    <div style="grid-column: 1 / -1;">
                        <label for="sertifikatFile"
                            style="display: block; font-size: var(--text-sm); font-weight: 600; margin-bottom: 6px; color: var(--text-main);">
                            Berkas Sertifikat <span id="sertifikatFileRequired" style="color: var(--danger);">*</span>
                        </label>
                        <input type="file" name="file" id="sertifikatFile" class="form-control"
                            accept=".pdf,.jpg,.jpeg,.png,.webp">
                        <div style="font-size: var(--text-xs); color: var(--text-muted); margin-top: 4px;">
                            Format PDF, JPG, PNG, atau WEBP. Maksimal 10 MB.
                            <span id="sertifikatFileCurrent" style="display: none;">
                                &bull; Berkas saat ini: <strong id="sertifikatFileCurrentName"></strong>
                            </span>
                        </div>
                    </div>

                    <div style="grid-column: 1 / -1;">
                        <label for="sertifikatKeterangan"
                            style="display: block; font-size: var(--text-sm); font-weight: 600; margin-bottom: 6px; color: var(--text-main);">
                            Keterangan
                        </label>
                        <textarea name="keterangan" id="sertifikatKeterangan" class="form-control" rows="3"
                            maxlength="2000" placeholder="Catatan tambahan mengenai sertifikat (opsional)"></textarea>
                    </div>

                    <div style="grid-column: 1 / -1;">
                        <label style="display: inline-flex; align-items: center; gap: var(--space-4); font-size: var(--text-sm); color: var(--text-main); cursor: pointer;">
                            <input type="checkbox" name="is_active" id="sertifikatAktif" value="1" checked>
                            Publikasikan ke halaman publik alumni
                        </label>
                    </div>
                </div>

                <div style="display: flex; justify-content: flex-end; gap: var(--space-4); flex-wrap: wrap;">
                    <button type="button" class="btn btn-outline" id="btnCancelModalSertifikat">Batal</button>
                    <button type="submit" class="btn btn-primary" id="btnSubmitSertifikat">
                        <i class="fas fa-cloud-arrow-up"></i> Simpan Sertifikat
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/sertifikat-akreditasi.js') }}?v={{ @filemtime(public_path('js/sertifikat-akreditasi.js')) ?: '1' }}"></script>
@endpush
