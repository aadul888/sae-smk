@extends('layouts.dashboard')

@section('title', 'Work Order & Tiket Perbaikan - Teknisi')

@section('content')
    @include('dashboard.laboran.partials.header-actions')

    <div class="dash-content-inner">
        <!-- 1. Header Banner & Actions -->
        <div class="dash-banner">
            <div>
                <div>
                    <h2 style="font-size: var(--text-xl, 1.25rem); font-weight: 800; color: var(--text-color); margin: 0;">
                        Work Order
                    </h2>
                    <p style="margin: 2px 0 0 0; font-size: var(--text-sm, 0.8125rem); color: var(--text-muted);">
                        Tiket perbaikan sarpras lintas bidang.
                    </p>
                </div>
            </div>

            <div class="dash-banner-actions dash-banner-access">
                <x-sae.cetak-periode :route="route('dashboard.teknisi.work-order.cetak')"
                    judul="Cetak Laporan Work Order (pilih periode)" />
                <button type="button" class="btn btn-outline" data-modal-open="modalImportWO"
                    title="Import Excel">
                    <i class="fas fa-file-excel text-success"></i>
                </button>
                <button type="button" class="btn btn-primary" id="btnBuatWorkOrder"
                    title="Buat Work Order Baru">
                    <i class="fas fa-plus"></i>
                </button>
            </div>
        </div>

        <!-- 2. Stat Grid Baku SAE -->
        <div class="dash-stat-grid" style="margin-bottom: 20px;">
            <div class="dash-stat-card">
                <div class="dash-stat-icon" style="background: rgba(245,158,11,0.12); color: var(--warning, #f59e0b);">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="dash-stat-info">
                    <div class="dash-stat-value">{{ number_format($stats['total_antrean'] ?? 0) }}</div>
                    <div class="dash-stat-label">Antrean Tiket</div>
                </div>
            </div>

            <div class="dash-stat-card">
                <div class="dash-stat-icon" style="background: rgba(59,130,246,0.12); color: var(--primary, #3b82f6);">
                    <i class="fas fa-screwdriver-wrench"></i>
                </div>
                <div class="dash-stat-info">
                    <div class="dash-stat-value">{{ number_format($stats['total_proses'] ?? 0) }}</div>
                    <div class="dash-stat-label">Sedang Dikerjakan</div>
                </div>
            </div>

            <div class="dash-stat-card">
                <div class="dash-stat-icon" style="background: rgba(16,185,129,0.12); color: var(--success, #10b981);">
                    <i class="fas fa-circle-check"></i>
                </div>
                <div class="dash-stat-info">
                    <div class="dash-stat-value">{{ number_format($stats['total_selesai'] ?? 0) }}</div>
                    <div class="dash-stat-label">Perbaikan Selesai</div>
                </div>
            </div>

            <div class="dash-stat-card">
                <div class="dash-stat-icon" style="background: rgba(239,68,68,0.12); color: var(--danger, #ef4444);">
                    <i class="fas fa-triangle-exclamation"></i>
                </div>
                <div class="dash-stat-info">
                    <div class="dash-stat-value">{{ number_format($stats['total_darurat'] ?? 0) }}</div>
                    <div class="dash-stat-label">Urgensi Darurat</div>
                </div>
            </div>
        </div>

        <!-- Unified Datatable Work Order (Toolbar + Table + Pagination dalam 1 Card Terpadu) -->
        <div class="card datatable-card-wrapper" id="tableDataContainer">
            <!-- 1. Toolbar Header (Entries, Filters & Live Search) -->
            <div class="datatable-toolbar">
                <form method="GET" action="{{ route('dashboard.teknisi.work-order') }}" id="filterForm"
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

                            <select name="kategori" id="filterKategori" class="toolbar-filter-select"
                                style="height: 38px; min-width: 160px;">
                                <option value="">Semua Bidang</option>
                                <option value="bangunan_fisik"
                                    {{ ($kategori ?? '') === 'bangunan_fisik' ? 'selected' : '' }}>
                                    Bangunan & Fisik</option>
                                <option value="kelistrikan" {{ ($kategori ?? '') === 'kelistrikan' ? 'selected' : '' }}>
                                    Kelistrikan & Panel</option>
                                <option value="sanitasi_plumbing"
                                    {{ ($kategori ?? '') === 'sanitasi_plumbing' ? 'selected' : '' }}>Perairan & Sanitasi
                                </option>
                                <option value="kebersihan_lingkungan"
                                    {{ ($kategori ?? '') === 'kebersihan_lingkungan' ? 'selected' : '' }}>Kebersihan &
                                    Lingkungan</option>
                                <option value="ac_pendingin" {{ ($kategori ?? '') === 'ac_pendingin' ? 'selected' : '' }}>
                                    AC &
                                    Pendingin</option>
                                <option value="komputer" {{ ($kategori ?? '') === 'komputer' ? 'selected' : '' }}>Komputer
                                    & IT
                                </option>
                                <option value="internet_jaringan"
                                    {{ ($kategori ?? '') === 'internet_jaringan' ? 'selected' : '' }}>Jaringan & Internet
                                </option>
                                <option value="audio_bel" {{ ($kategori ?? '') === 'audio_bel' ? 'selected' : '' }}>Audio &
                                    Bel
                                    Sekolah</option>
                            </select>

                            <select name="status" id="filterStatus" class="toolbar-filter-select"
                                style="height: 38px; min-width: 140px;">
                                <option value="">Semua Status</option>
                                <option value="antrean" {{ ($status ?? '') === 'antrean' ? 'selected' : '' }}>Antrean
                                </option>
                                <option value="proses" {{ ($status ?? '') === 'proses' ? 'selected' : '' }}>Dalam Proses
                                </option>
                                <option value="menunggu_sparepart"
                                    {{ ($status ?? '') === 'menunggu_sparepart' ? 'selected' : '' }}>Menunggu Sparepart
                                </option>
                                <option value="selesai" {{ ($status ?? '') === 'selesai' ? 'selected' : '' }}>Selesai
                                </option>
                            </select>

                            <select name="urgensi" id="filterUrgensi" class="toolbar-filter-select"
                                style="height: 38px; min-width: 130px;">
                                <option value="">Semua Urgensi</option>
                                <option value="darurat" {{ ($urgensi ?? '') === 'darurat' ? 'selected' : '' }}>Darurat
                                </option>
                                <option value="normal" {{ ($urgensi ?? '') === 'normal' ? 'selected' : '' }}>Normal
                                </option>
                                <option value="rendah" {{ ($urgensi ?? '') === 'rendah' ? 'selected' : '' }}>Rendah
                                </option>
                            </select>

                            @if ($q || $kategori || $status || $urgensi)
                                <a href="{{ route('dashboard.teknisi.work-order') }}"
                                    class="btn btn-outline btn-reset-filter"
                                    style="width: 38px; height: 38px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: var(--radius-md, 8px);"
                                    title="Reset filter" data-live-reset><i class="fas fa-undo"></i></a>
                            @endif

                            <button type="button" class="btn btn-outline" data-teknisi-bulk-delete
                                data-modul="work-order" data-endpoint="{{ route('dashboard.teknisi.bulk-delete') }}"
                                style="width: 38px; height: 38px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: var(--radius-md, 8px);"
                                title="Hapus data terpilih" aria-label="Hapus data terpilih">
                                <i class="fas fa-trash-alt" style="color: var(--danger, #ef4444);"></i>
                            </button>
                        </div>

                        <div class="live-search-wrap" style="height: 38px;">
                            <i class="fas fa-search search-icon"></i>
                            <input type="text" name="q" id="searchWorkOrder" value="{{ $q ?? '' }}"
                                placeholder="Cari nomor WO, lokasi, pelapor..." autocomplete="off">
                            <button type="button" id="clearSearch"
                                class="clear-search {{ !empty($q) ? 'visible' : '' }}" title="Hapus pencarian">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                    </div>
                </form>
            </div>

            <!-- 2. Konten Datatable Responsive Stack -->
            <div class="table-responsive-stack" style="overflow-x: auto; width: 100%;">
                <table class="table table-pd" style="width: 100%; border-collapse: collapse; margin-bottom: 0;">
                    <thead>
                        <tr
                            style="border-bottom: 1px solid var(--border-color);">
                            <th
                                style="padding: 12px 18px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; width: 60px;">
                                No</th>
                            <th
                                style="padding: 12px 18px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase;">
                                Nomor WO & Tgl</th>
                            <th
                                style="padding: 12px 18px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase;">
                                Bidang & Lokasi</th>
                            <th
                                style="padding: 12px 18px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase;">
                                Deskripsi Kerusakan</th>
                            <th
                                style="padding: 12px 18px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase;">
                                Urgensi</th>
                            <th
                                style="padding: 12px 18px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase;">
                                Status</th>
                            <th
                                style="padding: 12px 18px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; text-align: center; width: 130px;">
                                Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($workOrders as $idx => $row)
                            @php
                                $kategoriLabel =
                                    [
                                        'bangunan_fisik' => 'Bangunan Fisik',
                                        'kelistrikan' => 'Kelistrikan',
                                        'sanitasi_plumbing' => 'Perairan / Plumbing',
                                        'kebersihan_lingkungan' => 'Kebersihan Lingkungan',
                                        'ac_pendingin' => 'AC & Pendingin',
                                        'komputer' => 'Komputer & IT',
                                        'internet_jaringan' => 'Jaringan Internet',
                                        'audio_bel' => 'Audio & Bel',
                                    ][$row->kategori_perbaikan] ??
                                    ucfirst(str_replace('_', ' ', $row->kategori_perbaikan));

                                $urgensiColor = [
                                    'darurat' => ['bg' => '#fee2e2', 'color' => '#b91c1c'],
                                    'normal' => ['bg' => '#e0f2fe', 'color' => '#0369a1'],
                                    'rendah' => ['bg' => '#f1f5f9', 'color' => '#475569'],
                                ][$row->tingkat_urgensi] ?? ['bg' => '#f1f5f9', 'color' => '#475569'];

                                $statusColor = [
                                    'antrean' => ['bg' => '#fef3c7', 'color' => '#92400e', 'label' => 'Antrean'],
                                    'proses' => ['bg' => '#e0e7ff', 'color' => '#3730a3', 'label' => 'Dikerjakan'],
                                    'menunggu_sparepart' => [
                                        'bg' => '#fce7f3',
                                        'color' => '#9d174d',
                                        'label' => 'Menunggu Part',
                                    ],
                                    'selesai' => ['bg' => '#dcfce7', 'color' => '#15803d', 'label' => 'Selesai'],
                                ][$row->status] ?? [
                                    'bg' => '#f1f5f9',
                                    'color' => '#475569',
                                    'label' => ucfirst($row->status),
                                ];
                            @endphp
                            <tr style="border-bottom: 1px solid var(--border-color);" data-bulk-id="{{ $row->id }}">
                                <td style="padding: 14px 18px; font-size: var(--text-base, 0.875rem); color: var(--text-muted);">
                                    {{ ($workOrders->currentPage() - 1) * $workOrders->perPage() + $loop->iteration }}
                                </td>
                                <td style="padding: 14px 18px;">
                                    <div
                                        style="font-weight: 700; color: var(--text-heading); font-family: monospace; font-size: var(--text-base, 0.875rem);">
                                        {{ $row->nomor_wo }}
                                    </div>
                                    <div style="font-size: var(--text-sm, 0.8125rem); color: var(--text-muted);">
                                        <i class="far fa-calendar-alt"></i>
                                        {{ \Carbon\Carbon::parse($row->tanggal)->format('d M Y') }}
                                    </div>
                                    @if ($row->pelapor_nama)
                                        <div style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted);">
                                            Oleh: <strong>{{ $row->pelapor_nama }}</strong>
                                        </div>
                                    @endif
                                    @if (!empty($row->foto))
                                        <a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($row->foto) }}"
                                            target="_blank" rel="noopener" title="Lihat bukti foto">
                                            <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($row->foto) }}"
                                                alt="Bukti foto" style="margin-top:6px; width:56px; height:56px; object-fit:cover; border-radius:var(--radius-sm,6px); border:1px solid var(--border-color);">
                                        </a>
                                    @endif
                                </td>
                                <td style="padding: 14px 18px;">
                                    <span class="badge"
                                        style="background: var(--bg-card-hover); color: var(--text-main); font-size: var(--text-xs, 0.75rem); padding: 3px 8px; border-radius: var(--radius-xs, 4px); font-weight: 600; border: 1px solid var(--border-color);">
                                        {{ $kategoriLabel }}
                                    </span>
                                    <div
                                        style="font-weight: 600; color: var(--text-heading); font-size: var(--text-base, 0.875rem); margin-top: 4px;">
                                        <i class="fas fa-map-marker-alt" style="color: var(--danger, #ef4444); font-size: var(--text-sm, 0.8125rem);"></i>
                                        {{ $row->lokasi_unit }}
                                    </div>
                                </td>
                                <td style="padding: 14px 18px;">
                                    <div
                                        style="font-size: var(--text-base, 0.875rem); color: var(--text-heading); max-width: 320px; line-height: 1.4;">
                                        {{ Str::limit($row->deskripsi_kerusakan, 90) }}
                                    </div>
                                    @if ($row->tindakan_perbaikan)
                                        <div style="font-size: var(--text-sm, 0.8125rem); color: var(--success, #10b981); margin-top: 4px;">
                                            <i class="fas fa-check"></i> {{ Str::limit($row->tindakan_perbaikan, 60) }}
                                        </div>
                                    @endif
                                </td>
                                <td style="padding: 14px 18px;">
                                    <span class="badge"
                                        style="background-color: {{ $urgensiColor['bg'] }}; color: {{ $urgensiColor['color'] }}; font-size: var(--text-xs, 0.75rem); padding: 3px 8px; border-radius: var(--radius-sm, 6px); font-weight: 600; text-transform: uppercase;">
                                        {{ $row->tingkat_urgensi }}
                                    </span>
                                </td>
                                <td style="padding: 14px 18px;">
                                    <span class="badge"
                                        style="background-color: {{ $statusColor['bg'] }}; color: {{ $statusColor['color'] }}; font-size: var(--text-sm, 0.8125rem); padding: 4px 10px; border-radius: var(--radius-lg, 12px); font-weight: 600;">
                                        {{ $statusColor['label'] }}
                                    </span>
                                    @if ($row->teknisi)
                                        <div style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted); margin-top: 4px;">
                                            Teknisi: {{ $row->teknisi->nama }}
                                        </div>
                                    @endif
                                </td>
                                <td style="padding: 14px 18px; text-align: center;">
                                    <div class="table-actions" style="display: flex; gap: 6px; justify-content: center;">
                                        <button type="button" class="btn-icon btn-update-wo"
                                            data-item="{{ json_encode($row) }}" title="Update Status & Tindakan"
                                            style="background-color: var(--primary, #3b82f6); color: #fff; width: 32px; height: 32px; border-radius: var(--radius-sm, 6px); border: none; cursor: pointer; display: flex; align-items: center; justify-content: center;">
                                            <i class="fas fa-edit" style="font-size: var(--text-sm, 0.8125rem);"></i>
                                        </button>
                                        <form action="{{ route('dashboard.teknisi.work-order.destroy', $row->id) }}"
                                            method="POST" style="display: inline;">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn-icon btn-delete-wo"
                                                data-nomor="{{ $row->nomor_wo }}" title="Hapus WO"
                                                style="background-color: #fee2e2; color: var(--danger, #ef4444); width: 32px; height: 32px; border-radius: var(--radius-sm, 6px); border: none; cursor: pointer; display: flex; align-items: center; justify-content: center;">
                                                <i class="fas fa-trash-alt" style="font-size: var(--text-sm, 0.8125rem);"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" style="text-align: center; padding: 36px; color: var(--text-muted);">
                                    <i class="fas fa-clipboard-check"
                                        style="font-size: var(--text-3xl, 1.875rem); margin-bottom: 10px; opacity: 0.4;"></i>
                                    <p style="margin: 0; font-size: var(--text-md, 1rem);">Belum ada tiket work order perbaikan.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- 3. Footer Paginasi Terpadu Datatable -->
            @if ($workOrders->hasPages())
                <div class="datatable-footer">
                    @include('partials.datatable-pagination', ['paginator' => $workOrders])
                </div>
            @endif
        </div>

        <!-- Modal Buat Work Order Baru -->
        <div id="modalCreateWO" class="modal-backdrop"
            style="display: none; position: fixed; top: 0; left: 0; width: 100vw; height: 100vh; background: rgba(0,0,0,0.5); z-index: 99999 !important; justify-content: center; align-items: center; padding: 20px;">
            <div class="modal-card"
                style="background: var(--card-bg, #fff); border-radius: var(--radius-lg, 12px); max-width: 620px; width: 100%; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.2); overflow: hidden;">
                <div
                    style="padding: 16px 20px; border-bottom: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center;">
                    <h3 style="margin: 0; font-size: var(--text-lg, 1.125rem); font-weight: 700; color: var(--text-heading);">
                        <i class="fas fa-plus-circle" style="color: var(--primary-color); margin-right: 8px;"></i>
                        Buat Work Order / Tiket Perbaikan
                    </h3>
                    <button type="button" onclick="closeModalCreateWO()"
                        style="background: none; border: none; font-size: var(--text-xl, 1.25rem); cursor: pointer; color: var(--text-muted);">&times;</button>
                </div>
                <form action="{{ route('dashboard.teknisi.work-order.store') }}" method="POST"
                    enctype="multipart/form-data" style="padding: 20px;">
                    @csrf
                    <div style="display: grid; grid-template-columns: 1fr; gap: 14px;">
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                            <div>
                                <label class="form-label"
                                    style="font-size: var(--text-base, 0.875rem); font-weight: 600; color: var(--text-heading); margin-bottom: 4px;">Tanggal
                                    Laporan *</label>
                                <input type="date" name="tanggal" class="form-control" value="{{ date('Y-m-d') }}"
                                    required>
                            </div>
                            <div>
                                <label class="form-label"
                                    style="font-size: var(--text-base, 0.875rem); font-weight: 600; color: var(--text-heading); margin-bottom: 4px;">Tingkat
                                    Urgensi *</label>
                                <select name="tingkat_urgensi" class="form-control" required>
                                    <option value="normal">Normal</option>
                                    <option value="darurat">Darurat (Mendesak)</option>
                                    <option value="rendah">Rendah (Dapat Ditunda)</option>
                                </select>
                            </div>
                        </div>
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                            <div>
                                <label class="form-label"
                                    style="font-size: var(--text-base, 0.875rem); font-weight: 600; color: var(--text-heading); margin-bottom: 4px;">Bidang
                                    Perbaikan *</label>
                                <select name="kategori_perbaikan" class="form-control" required>
                                    <option value="bangunan_fisik">Bangunan Fisik (Plafon, Pintu, Atap, Dinding)</option>
                                    <option value="kelistrikan">Kelistrikan (Lampu, MCB, Saklar, Genset)</option>
                                    <option value="sanitasi_plumbing">Perairan & Plumbing (Pipa, Toren, Pompa, WC)</option>
                                    <option value="kebersihan_lingkungan">Kebersihan & Lingkungan (Selokan, Drainase,
                                        Sampah)
                                    </option>
                                    <option value="ac_pendingin">AC & Pendingin Ruangan</option>
                                    <option value="komputer">Komputer & Perangkat IT</option>
                                    <option value="internet_jaringan">Jaringan Internet / WiFi</option>
                                    <option value="audio_bel">Audio & Bel Sekolah</option>
                                </select>
                            </div>
                            <div>
                                <div
                                    style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 4px;">
                                    <label class="form-label"
                                        style="font-size: var(--text-base, 0.875rem); font-weight: 600; color: var(--text-heading); margin: 0;">Lokasi
                                        / Ruangan *</label>
                                    <span style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted);"><i
                                            class="fas fa-building me-1"></i>Master Sarpras</span>
                                </div>
                                <input list="daftarRuangTeknisi" name="lokasi_unit" id="lokasiUnitInput"
                                    class="form-control" placeholder="Pilih dari Ruang Sarpras atau ketik lokasi..."
                                    required>
                                <datalist id="daftarRuangTeknisi">
                                    @foreach ($daftarRuang as $rng)
                                        <option value="{{ $rng->nama_ruang }} ({{ $rng->gedung }})">
                                            {{ $rng->nama_ruang }}
                                            - Lantai {{ $rng->lantai }}</option>
                                    @endforeach
                                </datalist>
                            </div>
                        </div>

                        {{-- Relasi Tambahan: Opsional Hubungkan Aset Sarpras & Pelapor GTK --}}
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                            <div>
                                <label class="form-label"
                                    style="font-size: var(--text-base, 0.875rem); font-weight: 600; color: var(--text-heading); margin-bottom: 4px;">
                                    <i class="fas fa-box-open" style="color: var(--primary); margin-right: 4px;"></i>
                                    Hubungkan Aset Sarpras (Opsional)
                                </label>
                                <select id="selectAsetTeknisi" name="aset_id" class="form-control">
                                    <option value="">-- Tidak Terkait Aset Spesifik --</option>
                                    @foreach ($daftarAset as $ast)
                                        <option value="{{ $ast->id }}" data-ruang-id="{{ $ast->ruang_id }}">{{ $ast->nama_barang }}
                                            [{{ $ast->kode_aset }}]</option>
                                    @endforeach
                                </select>
                                <input type="hidden" name="ruang_id" id="ruangIdWO" value="">
                            </div>
                            <div>
                                <label class="form-label"
                                    style="font-size: var(--text-base, 0.875rem); font-weight: 600; color: var(--text-heading); margin-bottom: 4px;">Nama
                                    Pelapor</label>
                                <input type="search" name="pelapor_nama" id="pelaporNamaInput" class="form-control"
                                    placeholder="Cari GTK atau ketik nama..." value="{{ session('user.nama') ?? '' }}"
                                    autocomplete="off" data-people-search="{{ route('dashboard.people.search') }}"
                                    data-people-kind="gtk">
                            </div>
                        </div>
                        <div>
                            <label class="form-label"
                                style="font-size: var(--text-base, 0.875rem); font-weight: 600; color: var(--text-heading); margin-bottom: 4px;">Deskripsi
                                Kerusakan / Kendala *</label>
                            <textarea name="deskripsi_kerusakan" class="form-control" rows="3"
                                placeholder="Jelaskan secara rinci tanda-tanda kerusakan atau permasalahan yang terjadi..." required></textarea>
                        </div>
                        <div>
                            <label class="form-label"
                                style="font-size: var(--text-base, 0.875rem); font-weight: 600; color: var(--text-heading); margin-bottom: 4px;">Bukti
                                Foto</label>
                            <input type="file" name="foto" class="form-control" accept="image/*">
                            <small style="color: var(--text-muted); font-size: var(--text-xs, 0.75rem);">Foto kondisi
                                kerusakan, maks {{ intdiv(\App\Support\TeknisiFoto::MAX_KB, 1024) }} MB.</small>
                        </div>
                    </div>
                    <div
                        style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px; border-top: 1px solid var(--border-color); padding-top: 16px;">
                        <button type="button" onclick="closeModalCreateWO()" class="btn btn-secondary">Batal</button>
                        <button type="submit" class="btn btn-primary"><i class="fas fa-paper-plane"></i> Kirim Work
                            Order</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Update Status & Tindakan Perbaikan -->
        <div id="modalUpdateWO" class="modal-backdrop"
            style="display: none; position: fixed; top: 0; left: 0; width: 100vw; height: 100vh; background: rgba(0,0,0,0.5); z-index: 99999 !important; justify-content: center; align-items: center; padding: 20px;">
            <div class="modal-card"
                style="background: var(--card-bg, #fff); border-radius: var(--radius-lg, 12px); max-width: 580px; width: 100%; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.2); overflow: hidden;">
                <div
                    style="padding: 16px 20px; border-bottom: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center;">
                    <h3 style="margin: 0; font-size: var(--text-lg, 1.125rem); font-weight: 700; color: var(--text-heading);">
                        <i class="fas fa-wrench" style="color: var(--primary, #3b82f6); margin-right: 8px;"></i>
                        Update Tindakan & Status WO
                    </h3>
                    <button type="button" onclick="closeModalUpdateWO()"
                        style="background: none; border: none; font-size: var(--text-xl, 1.25rem); cursor: pointer; color: var(--text-muted);">&times;</button>
                </div>
                <form id="formUpdateWO" action="" method="POST" enctype="multipart/form-data" style="padding: 20px;">
                    @csrf
                    <div style="display: grid; grid-template-columns: 1fr; gap: 14px;">
                        <div style="background: var(--bg-card-hover); padding: 12px; border-radius: var(--radius-md, 8px);">
                            <div style="font-size: var(--text-sm, 0.8125rem); color: var(--text-muted);">Nomor WO:</div>
                            <div id="updateNomorWO"
                                style="font-weight: 700; color: var(--text-heading); font-size: var(--text-md, 1rem); font-family: monospace;">
                                -</div>
                            <div id="updateDeskripsiWO"
                                style="font-size: var(--text-base, 0.875rem); color: var(--text-heading); margin-top: 4px;">-</div>
                        </div>
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                            <div>
                                <label class="form-label"
                                    style="font-size: var(--text-base, 0.875rem); font-weight: 600; color: var(--text-heading); margin-bottom: 4px;">Status
                                    Pengerjaan *</label>
                                <select name="status" id="updateStatusVal" class="form-control" required>
                                    <option value="antrean">Antrean</option>
                                    <option value="proses">Sedang Dikerjakan</option>
                                    <option value="menunggu_sparepart">Menunggu Sparepart</option>
                                    <option value="selesai">Selesai</option>
                                </select>
                            </div>
                            <div>
                                <label class="form-label"
                                    style="font-size: var(--text-base, 0.875rem); font-weight: 600; color: var(--text-heading); margin-bottom: 4px;">Teknisi
                                    Penanggung Jawab</label>
                                <input type="search" id="updateTeknisiVal" class="form-control"
                                    placeholder="Cari teknisi..." autocomplete="off"
                                    data-people-search="{{ route('dashboard.people.search') }}" data-people-kind="gtk"
                                    data-people-target="#updateTeknisiId">
                                <input type="hidden" id="updateTeknisiId" name="teknisi_ptk_id">
                            </div>
                        </div>
                        <div>
                            <label class="form-label"
                                style="font-size: var(--text-base, 0.875rem); font-weight: 600; color: var(--text-heading); margin-bottom: 4px;">Tindakan
                                Perbaikan yang Dilakukan</label>
                            <textarea name="tindakan_perbaikan" id="updateTindakanVal" class="form-control" rows="3"
                                placeholder="Jelaskan tindakan teknisi yang telah dilakukan untuk menyelesaikan masalah..."></textarea>
                        </div>
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                            <div>
                                <label class="form-label"
                                    style="font-size: var(--text-base, 0.875rem); font-weight: 600; color: var(--text-heading); margin-bottom: 4px;">Biaya
                                    Sparepart / Bahan (Rp)</label>
                                <input type="number" name="estimasi_biaya_part" id="updateBiayaVal"
                                    class="form-control" value="0" min="0" step="1000">
                            </div>
                            <div>
                                <label class="form-label"
                                    style="font-size: var(--text-base, 0.875rem); font-weight: 600; color: var(--text-heading); margin-bottom: 4px;">Tanggal
                                    Selesai</label>
                                <input type="date" name="tgl_selesai" id="updateTglSelesaiVal" class="form-control"
                                    value="{{ date('Y-m-d') }}">
                            </div>
                        </div>
                        <div>
                            <label class="form-label"
                                style="font-size: var(--text-base, 0.875rem); font-weight: 600; color: var(--text-heading); margin-bottom: 4px;">Bukti
                                Foto</label>
                            <input type="file" name="foto" class="form-control" accept="image/*">
                            <small style="color: var(--text-muted); font-size: var(--text-xs, 0.75rem);">Foto hasil
                                perbaikan. Kosongkan bila tidak mengganti. Maks
                                {{ intdiv(\App\Support\TeknisiFoto::MAX_KB, 1024) }} MB.</small>
                        </div>
                    </div>
                    <div
                        style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px; border-top: 1px solid var(--border-color); padding-top: 16px;">
                        <button type="button" onclick="closeModalUpdateWO()" class="btn btn-secondary">Batal</button>
                        <button type="submit" class="btn btn-primary"
                            style="background-color: var(--primary, #3b82f6); border-color: var(--primary, #3b82f6);"><i class="fas fa-save"></i> Simpan
                            Update</button>
                    </div>
                </form>
            </div>
        </div>
        @include('dashboard.teknisi._partials.modal-import', [
        'modalId' => 'modalImportWO',
        'title' => 'Import Work Order',
        'templateRoute' => route('dashboard.teknisi.work-order.template'),
        'actionRoute' => route('dashboard.teknisi.work-order.import'),
        'hint' => 'Satu baris = satu work order. Data hasil impor menjadi milik akun Anda.',
    ])
@endsection

@push('scripts')
    <script
        src="{{ asset('js/teknisi-work-order.js') }}?v={{ file_exists(public_path('js/teknisi-work-order.js')) ? filemtime(public_path('js/teknisi-work-order.js')) : time() }}">
    </script>
    <script
        src="{{ asset('js/teknisi-bulk.js') }}?v={{ file_exists(public_path('js/teknisi-bulk.js')) ? filemtime(public_path('js/teknisi-bulk.js')) : time() }}">
    </script>
    @include('dashboard.teknisi._partials.scripts')
@endpush
