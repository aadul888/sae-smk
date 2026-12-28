@extends('layouts.dashboard')

@section('title', 'Buku Tamu Pos Keamanan')

@section('content')
    <div class="content-wrapper">
        <!-- 1. Header Banner & Actions -->
        <div class="dash-banner">
            <div>
                <div>
                    <h2 style="font-size: var(--text-xl, 1.25rem); font-weight: 800; color: var(--text-color); margin: 0;">
                        Buku Tamu (e-Tamu)
                    </h2>
                    <p style="margin: 2px 0 0 0; font-size: var(--text-sm, 0.8125rem); color: var(--text-muted);">
                        Tamu QR mandiri dan input manual petugas.
                    </p>
                </div>
            </div>

            <div class="dash-banner-actions" style="display: flex; gap: 8px; align-items: center; flex-wrap: wrap;">
                <button type="button" class="btn btn-outline" onclick="openModalQr()"
                    style="width: 38px; height: 38px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: var(--radius-md, 8px); font-size: var(--text-md, 1rem);"
                    title="Tampilkan QR Code di Layar" aria-label="Tampilkan QR Code di Layar">
                    <i class="fas fa-qrcode"></i>
                </button>
                @if ($canCreate)
                    <button type="button" class="btn btn-outline" onclick="openModalCetakKeamanan()"
                        style="width: 38px; height: 38px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: var(--radius-md, 8px); font-size: var(--text-md, 1rem);"
                        title="Cetak Buku Tamu (pilih periode)" aria-label="Cetak Buku Tamu">
                        <i class="fas fa-print"></i>
                    </button>
                    <button type="button" class="btn btn-outline" id="btnOpenImportKeamanan"
                        style="width: 38px; height: 38px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: var(--radius-md, 8px); font-size: var(--text-md, 1rem);"
                        title="Import Buku Tamu via Excel" aria-label="Import Buku Tamu via Excel">
                        <i class="fas fa-file-excel text-success"></i>
                    </button>
                    <button type="button" class="btn btn-primary" onclick="openModalTamu()"
                        style="width: 38px; height: 38px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: var(--radius-md, 8px); font-size: var(--text-md, 1rem);"
                        title="Catat Tamu Masuk Manual" aria-label="Catat Tamu Masuk Manual">
                        <i class="fas fa-plus"></i>
                    </button>
                @endif
            </div>
        </div>

        <!-- 2. Stat Grid Baku SAE -->
        <div class="dash-stat-grid" style="margin-bottom: 20px;">
            <div class="dash-stat-card">
                <div class="dash-stat-icon" style="background: rgba(59,130,246,0.12); color: var(--primary, #3b82f6);">
                    <i class="fas fa-address-book"></i>
                </div>
                <div class="dash-stat-info">
                    <div class="dash-stat-value">{{ $stats['total'] }}</div>
                    <div class="dash-stat-label">Total Kunjungan</div>
                </div>
            </div>

            <div class="dash-stat-card">
                <div class="dash-stat-icon" style="background: rgba(59,130,246,0.12); color: var(--primary, #3b82f6);">
                    <i class="fas fa-calendar-day"></i>
                </div>
                <div class="dash-stat-info">
                    <div class="dash-stat-value">{{ $stats['hari_ini'] }}</div>
                    <div class="dash-stat-label">Tamu Hari Ini</div>
                </div>
            </div>

            <div class="dash-stat-card">
                <div class="dash-stat-icon" style="background: rgba(245,158,11,0.12); color: var(--warning, #f59e0b);">
                    <i class="fas fa-user-clock"></i>
                </div>
                <div class="dash-stat-info">
                    <div class="dash-stat-value">{{ $stats['di_lokasi'] }}</div>
                    <div class="dash-stat-label">Sedang di Lokasi</div>
                </div>
            </div>

            <div class="dash-stat-card">
                <div class="dash-stat-icon" style="background: rgba(16,185,129,0.12); color: var(--success, #10b981);">
                    <i class="fas fa-door-open"></i>
                </div>
                <div class="dash-stat-info">
                    <div class="dash-stat-value">{{ $stats['sudah_keluar'] }}</div>
                    <div class="dash-stat-label">Sudah Keluar</div>
                </div>
            </div>
        </div>

        {{-- Unified Datatable Keamanan Buku Tamu --}}
        <div class="card datatable-card-wrapper" id="tableDataContainer">
            {{-- 1. Toolbar Header (Entries, Filters & Live Search) --}}
            <div class="datatable-toolbar">
                <form method="GET" action="{{ route('dashboard.keamanan.buku-tamu.index') }}" id="filterForm"
                    style="margin: 0;">
                    <div
                        style="display: flex; flex-wrap: wrap; gap: 12px; justify-content: space-between; align-items: center;">
                        <div style="display: flex; flex-wrap: wrap; gap: 10px; align-items: center;">
                            <div class="toolbar-entries">
                                <label for="perPageSelect" style="margin: 0;">Tampilkan</label>
                                <select id="perPageSelect" name="perPage" class="per-page-select" style="height: 38px;">
                                    @foreach ([10, 15, 25, 50, 100] as $n)
                                        <option value="{{ $n }}"
                                            {{ request('perPage', 15) == $n ? 'selected' : '' }}>
                                            {{ $n }}</option>
                                    @endforeach
                                </select>
                                <span>entri</span>
                            </div>

                            <input type="date" name="tanggal" value="{{ $tanggal }}" class="form-control"
                                style="height: 38px; width: auto; min-width: 140px; padding: 4px 10px;">

                            <select name="status" class="toolbar-filter-select" style="height: 38px; min-width: 130px;">
                                <option value="">Semua Status</option>
                                <option value="berada_di_lokasi" {{ $status === 'berada_di_lokasi' ? 'selected' : '' }}>Di
                                    Lokasi
                                </option>
                                <option value="sudah_keluar" {{ $status === 'sudah_keluar' ? 'selected' : '' }}>Sudah
                                    Keluar
                                </option>
                            </select>

                            <select name="jenis_tamu" class="toolbar-filter-select" style="height: 38px; min-width: 140px;">
                                <option value="">Semua Kategori</option>
                                <option value="orang_tua" {{ $jenisTamu === 'orang_tua' ? 'selected' : '' }}>Orang Tua Siswa</option>
                                <option value="kedinasan" {{ $jenisTamu === 'kedinasan' ? 'selected' : '' }}>Kedinasan</option>
                                <option value="umum" {{ $jenisTamu === 'umum' ? 'selected' : '' }}>Umum</option>
                                <option value="alumni" {{ $jenisTamu === 'alumni' ? 'selected' : '' }}>Alumni</option>
                            </select>

                            @if ($search || $status || $tanggal || $jenisTamu)
                                <a href="{{ route('dashboard.keamanan.buku-tamu.index') }}"
                                    class="btn btn-outline btn-reset-filter"
                                    style="width: 38px; height: 38px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: var(--radius-md, 8px);"
                                    title="Reset filter" aria-label="Reset filter" data-live-reset><i class="fas fa-undo"></i></a>
                            @endif
                        </div>

                        <div class="live-search-wrap" style="height: 38px;">
                            <i class="fas fa-search search-icon"></i>
                            <input type="text" name="search" id="searchBukuTamu" value="{{ $search }}"
                                placeholder="Cari nama tamu, siswa, nopol..." autocomplete="off">
                            <button type="button" id="clearSearch"
                                class="clear-search {{ !empty($search) ? 'visible' : '' }}" title="Hapus pencarian">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                    </div>
                </form>
            </div>

            {{-- 2. Konten Datatable Responsive Stack --}}
            <div class="table-responsive-stack" style="overflow-x: auto; width: 100%;">
                <table class="table table-pd" style="width: 100%; border-collapse: collapse; margin-bottom: 0;">
                    <thead>
                        <tr>
                            <th
                                style="padding: 12px 18px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase;">
                                Tanggal & Waktu</th>
                            <th
                                style="padding: 12px 18px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase;">
                                Nama Tamu & Kategori</th>
                            <th
                                style="padding: 12px 18px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase;">
                                Tujuan & Keperluan</th>
                            <th
                                style="padding: 12px 18px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase;">
                                Visitor / Kendaraan</th>
                            <th
                                style="padding: 12px 18px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase;">
                                Status</th>
                            <th
                                style="padding: 12px 18px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; text-align: center;">
                                Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($list as $item)
                            <tr style="border-bottom: 1px solid var(--border-color);">
                                <td style="padding: 12px 18px;">
                                    <div style="font-weight: 600; color: var(--text-heading);">
                                        {{ \Carbon\Carbon::parse($item->tanggal)->translatedFormat('d M Y') }}</div>
                                    <div style="font-size: var(--text-sm, 0.8125rem); color: var(--text-muted);">
                                        In: <strong>{{ substr($item->jam_masuk, 0, 5) }}</strong>
                                        @if ($item->jam_keluar)
                                            &bull; Out: <strong>{{ substr($item->jam_keluar, 0, 5) }}</strong>
                                        @endif
                                    </div>
                                </td>
                                <td style="padding: 12px 18px;">
                                    <div style="display: flex; align-items: center; gap: 10px;">
                                        @if (!empty($item->foto_tamu))
                                            <div style="position: relative; flex-shrink: 0; cursor: pointer;"
                                                onclick="previewFotoTamu('{{ asset('storage/' . $item->foto_tamu) }}', '{{ addslashes($item->nama_tamu) }}')"
                                                title="Klik untuk perbesar foto tamu">
                                                <img src="{{ asset('storage/' . $item->foto_tamu) }}" alt="Foto {{ $item->nama_tamu }}"
                                                    style="width: 44px; height: 44px; object-fit: cover; border-radius: var(--radius-md, 8px); border: 2px solid rgba(14, 165, 233, 0.4); box-shadow: 0 2px 6px rgba(0,0,0,0.15);">
                                                <span style="position: absolute; bottom: -2px; right: -2px; background: #0ea5e9; color: #fff; border-radius: 50%; width: 14px; height: 14px; font-size: var(--text-2xs, 8px); display: flex; align-items: center; justify-content: center;">
                                                    <i class="fas fa-magnifying-glass"></i>
                                                </span>
                                            </div>
                                        @else
                                            <div style="width: 44px; height: 44px; border-radius: var(--radius-md, 8px); background: rgba(255,255,255,0.05); border: 1px dashed var(--border-color); display: flex; align-items: center; justify-content: center; flex-shrink: 0; color: var(--text-muted);">
                                                <i class="fas fa-user" style="font-size: var(--text-lg, 1.1rem); opacity: 0.5;"></i>
                                            </div>
                                        @endif
                                        <div style="min-width: 0;">
                                            <div style="font-weight: 600; color: var(--text-heading); display: flex; align-items: center; gap: 6px; flex-wrap: wrap;">
                                                <span>{{ $item->nama_tamu }}</span>
                                                @if ($item->is_mandiri)
                                                    <span class="badge" style="background: rgba(139, 92, 246, 0.12); color: var(--purple, #8b5cf6); font-size: var(--text-2xs, 10px); padding: 2px 6px;">
                                                        <i class="fas fa-qrcode me-1"></i>Mandiri
                                                    </span>
                                                @endif
                                                @if ($item->jenis_tamu === 'orang_tua')
                                                    <span class="badge" style="background: rgba(2, 132, 199, 0.12); color: var(--primary, #0284c7); font-size: var(--text-2xs, 10px); padding: 2px 6px;">
                                                        <i class="fas fa-user-graduate me-1"></i>Orang Tua
                                                    </span>
                                                @elseif ($item->jenis_tamu === 'kedinasan')
                                                    <span class="badge" style="background: rgba(99, 102, 241, 0.12); color: #6366f1; font-size: var(--text-2xs, 10px); padding: 2px 6px;">
                                                        <i class="fas fa-building me-1"></i>Dinas
                                                    </span>
                                                @endif
                                            </div>
                                            <div style="font-size: var(--text-sm, 0.8125rem); color: var(--text-muted);">
                                                {{ $item->instansi_asal ?: 'Umum / Pribadi' }}
                                                @if ($item->nomor_kontak)
                                                    &bull; Telp: {{ $item->nomor_kontak }}
                                                @endif
                                            </div>
                                            @if ($item->nama_siswa)
                                                <div style="font-size: var(--text-2xs, 11px); color: var(--primary, #0284c7); margin-top: 3px;">
                                                    <i class="fas fa-child me-1"></i> Siswa: <strong>{{ $item->nama_siswa }}</strong>
                                                    @if ($item->rombel_siswa) ({{ $item->rombel_siswa }}) @endif
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td style="padding: 12px 18px;">
                                    <div style="font-weight: 600; color: var(--text-heading); font-size: var(--text-base, 0.875rem);">Bertemu:
                                        {{ $item->tujuan_bertemu }}</div>
                                    <div style="font-size: var(--text-sm, 0.8125rem); color: var(--text-muted);">Hal: {{ $item->keperluan }}
                                    </div>
                                </td>
                                <td style="padding: 12px 18px; font-size: var(--text-sm, 0.8125rem);">
                                    @if ($item->nomor_kartu_visitor)
                                        <div><span class="badge"
                                                style="background: rgba(99, 102, 241, 0.15); color: var(--primary-light, #6366f1);">Kartu:
                                                {{ $item->nomor_kartu_visitor }}</span></div>
                                    @endif
                                    @if ($item->nomor_polisi_kendaraan)
                                        <div style="color: var(--text-muted); margin-top: 2px;">Nopol:
                                            {{ $item->nomor_polisi_kendaraan }}</div>
                                    @endif
                                </td>
                                <td style="padding: 12px 18px;">
                                    @if ($item->status === 'berada_di_lokasi')
                                        <span class="badge"
                                            style="background: rgba(245, 158, 11, 0.15); color: var(--warning, #f59e0b); border: 1px solid rgba(245, 158, 11, 0.3);">Di
                                            Lokasi</span>
                                    @else
                                        <span class="badge"
                                            style="background: rgba(16, 185, 129, 0.15); color: var(--success, #10b981); border: 1px solid rgba(16, 185, 129, 0.3);">Sudah
                                            Keluar</span>
                                    @endif
                                </td>
                                <td style="padding: 12px 18px; text-align: center;">
                                    <div class="table-actions" style="display: flex; gap: 6px; justify-content: center;">
                                        @if ($item->status === 'berada_di_lokasi')
                                            <form action="{{ route('dashboard.keamanan.buku-tamu.checkout', $item->id) }}"
                                                method="POST" style="display: inline;">
                                                @csrf
                                                <button type="submit" class="btn-icon" title="Checkout Tamu Keluar"
                                                    style="color: var(--warning, #f59e0b);">
                                                    <i class="fas fa-arrow-right-from-bracket"></i>
                                                </button>
                                            </form>
                                        @endif
                                        @if ($canUpdate)
                                            <button type="button" class="btn-icon" title="Edit"
                                                onclick="editTamu({{ json_encode($item) }})">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                        @endif
                                        @if ($canDelete)
                                            <form action="{{ route('dashboard.keamanan.buku-tamu.destroy', $item->id) }}"
                                                method="POST" data-confirm="delete" data-name="{{ $item->nama_tamu }}">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn-icon btn-icon-danger" title="Hapus">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" style="text-align: center; padding: 36px; color: var(--text-muted);">
                                    <i class="fas fa-user-friends"
                                        style="font-size: var(--text-3xl, 1.875rem); margin-bottom: 8px; opacity: 0.4;"></i>
                                    <p style="margin: 0;">Belum ada catatan tamu.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- 3. Footer Paginasi Terpadu Datatable --}}
            @if ($list->hasPages())
                <div class="datatable-footer">
                    @include('partials.datatable-pagination', ['paginator' => $list])
                </div>
            @endif
        </div>

    @include('dashboard.keamanan.partials.buku-tamu-modals')
@endsection


@push('styles')
    @include('dashboard.keamanan.partials.buku-tamu-styles')
@endpush

@push('scripts')
    <script>
        window.BUKU_TAMU_CONFIG = {
            checkStudentUrl: "{{ route('tamu.check-student') }}"
        };
    </script>
    <script
        src="{{ asset('js/keamanan-buku-tamu.js') }}?v={{ file_exists(public_path('js/keamanan-buku-tamu.js')) ? filemtime(public_path('js/keamanan-buku-tamu.js')) : time() }}">
    </script>
@endpush
