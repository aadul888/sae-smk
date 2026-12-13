@extends('layouts.dashboard')

@section('title', 'Analisis Pembelajaran — SAE')
@section('dash_title', 'Analisis Pembelajaran')

@section('content')
    @php
        $tabUrl = fn(string $t, array $extra = []) => route(
            'dashboard.analisis-pembelajaran.index',
            array_merge(['tab' => $t], $extra)
        );
    @endphp

    <div class="dash-banner">
        <div>
            <h2 style="font-size: var(--text-2xl); font-weight: 800; color: var(--text-color); margin-bottom: 4px;">
                <i class="fas fa-calculator text-primary me-2"></i> Analisis Pembelajaran
            </h2>
            <p style="color: var(--text-muted); font-size: var(--text-base);">
                Rencana pembagian jam mengajar per rombel. Mapel dan kelompok diatur manual di tab Referensi; struktur kurikulum dan jam per kelas di tabnya.
            </p>
        </div>
        <div class="dash-banner-actions">
            @if ($canCreate && $tab === 'input')
                <button type="button" id="btnTambahAnalisis" class="btn btn-primary"
                    style="width: 38px; height: 38px; padding: 0; display: inline-flex; align-items: center; justify-content: center;"
                    title="Tambah baris analisis" aria-label="Tambah baris analisis">
                    <i class="fas fa-plus"></i>
                </button>
            @endif
        </div>
    </div>

    @if ($tab === 'dashboard')
        <div class="dash-stat-grid analisis-stat-grid" style="margin-bottom: 20px;">
            @php
                $cards = [
                    ['Guru Terlibat', number_format($stats['guru'], 0, ',', '.'), 'fa-chalkboard-user', 'var(--primary)', 'rgba(99,102,241,0.15)'],
                    ['Total Jam / Minggu', number_format($stats['jp'], 0, ',', '.') . ' JP', 'fa-clock', 'var(--warning)', 'rgba(245,158,11,0.15)'],
                    ['Guru Kelebihan (>40 JP)', number_format($stats['guru_lebih'], 0, ',', '.'), 'fa-arrow-trend-up', 'var(--danger)', 'rgba(239,68,68,0.15)'],
                    ['Guru Kekurangan (<24 JP)', number_format($stats['guru_kurang'], 0, ',', '.'), 'fa-arrow-trend-down', 'var(--warning)', 'rgba(245,158,11,0.15)'],
                    ['Penunjukan Tidak Linier', number_format($stats['guru_tidak_linier'], 0, ',', '.'), 'fa-triangle-exclamation', 'var(--purple)', 'rgba(139,92,246,0.15)'],
                    ['Pelanggaran Batas Mapel', number_format($stats['pelanggaran_max'], 0, ',', '.'), 'fa-scale-unbalanced', 'var(--danger)', 'rgba(239,68,68,0.15)'],
                    ['Rombel Terisi', $stats['rombel_terisi'] . ' / ' . $stats['rombel_total'], 'fa-school', 'var(--success)', 'rgba(16,185,129,0.15)'],
                    ['Mapel Belum Ada Guru', number_format($stats['belum_ditugaskan'], 0, ',', '.'), 'fa-user-slash', 'var(--accent)', 'rgba(6,182,212,0.15)'],
                ];
            @endphp
            @foreach ($cards as [$label, $value, $icon, $color, $bg])
                <div class="dash-stat-card">
                    <div class="dash-stat-icon" style="background: {{ $bg }}; color: {{ $color }};">
                        <i class="fas {{ $icon }}"></i>
                    </div>
                    <div class="dash-stat-info">
                        <div class="dash-stat-value" style="font-size: var(--text-xl);">{{ $value }}</div>
                        <div class="dash-stat-label">{{ $label }}</div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    <div class="periode-nav-wrapper" style="margin-bottom: 20px;">
        <div class="periode-nav-desktop">
            <a href="{{ $tabUrl('dashboard') }}" class="periode-nav-tab {{ $tab === 'dashboard' ? 'active' : '' }}">
                <i class="fas fa-gauge-high"></i> Ringkasan Analisis
            </a>
            <a href="{{ $tabUrl('referensi') }}" class="periode-nav-tab {{ $tab === 'referensi' ? 'active' : '' }}">
                <i class="fas fa-list-check"></i> Referensi
            </a>
            <a href="{{ $tabUrl('struktur') }}" class="periode-nav-tab {{ $tab === 'struktur' ? 'active' : '' }}">
                <i class="fas fa-sitemap"></i> Struktur Kurikulum
            </a>
            <a href="{{ $tabUrl('input') }}" class="periode-nav-tab {{ $tab === 'input' ? 'active' : '' }}">
                <i class="fas fa-table-cells"></i> Input Analisis
            </a>
        </div>
        <div class="periode-nav-mobile">
            <div class="periode-mobile-select-box" style="margin-bottom: 0;">
                <label><i class="fas fa-filter text-primary me-1"></i> Pilih Tab:</label>
                <select id="tabAnalisisMobile" class="periode-mobile-select form-select">
                    <option value="{{ $tabUrl('dashboard') }}" @selected($tab === 'dashboard')>Ringkasan Analisis</option>
                    <option value="{{ $tabUrl('referensi') }}" @selected($tab === 'referensi')>Referensi</option>
                    <option value="{{ $tabUrl('struktur') }}" @selected($tab === 'struktur')>Struktur Kurikulum</option>
                    <option value="{{ $tabUrl('input') }}" @selected($tab === 'input')>Input Analisis</option>
                </select>
            </div>
        </div>
    </div>

    @if ($tab === 'dashboard')
        <div class="card" style="padding: 0; margin-bottom: 20px; overflow: hidden;">
            <div style="padding: 14px 18px; border-bottom: 1px solid var(--border-color);">
                <h3 style="font-size: var(--text-lg); font-weight: 700; color: var(--text-color); margin: 0;">
                    <i class="fas fa-chalkboard-user text-primary me-2"></i> Beban Jam &amp; Linieritas Guru
                </h3>
            </div>
            <div style="overflow-x: auto;">
                <table class="table table-pd" style="width: 100%; border-collapse: collapse; margin: 0;">
                    <thead>
                        <tr style="border-bottom: 1px solid var(--border-color);">
                            @foreach (['Guru', 'Mapel', 'Rombel', 'Total JP', 'Status', 'Linieritas'] as $th)
                                <th style="padding: 10px 14px; text-align: left; font-size: var(--text-sm); font-weight: 700; color: var(--text-muted); text-transform: uppercase;">
                                    {{ $th }}
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($guruRows as $guru)
                            <tr style="border-bottom: 1px solid var(--border-color);">
                                <td style="padding: 10px 14px; font-weight: 600; color: var(--text-color);">{{ $guru['nama_guru'] }}</td>
                                <td style="padding: 10px 14px; text-align: center;">{{ $guru['jumlah_mapel'] }}</td>
                                <td style="padding: 10px 14px; text-align: center;">{{ $guru['jumlah_rombel'] }}</td>
                                <td style="padding: 10px 14px; text-align: center; font-weight: 700;">{{ $guru['total_jp'] }} JP</td>
                                <td style="padding: 10px 14px;">
                                    <span class="badge {{ $guru['status'] === 'lebih' ? 'badge-danger' : ($guru['status'] === 'kurang' ? 'badge-warning' : 'badge-success') }}">
                                        {{ $guru['status'] === 'lebih' ? 'Kelebihan' : ($guru['status'] === 'kurang' ? 'Kekurangan' : 'Ideal') }}
                                    </span>
                                </td>
                                <td style="padding: 10px 14px;">
                                    @if ($guru['linier'])
                                        <span class="badge badge-success">Linier</span>
                                    @else
                                        <span class="badge badge-danger" title="{{ implode(', ', $guru['mapel_tidak_linier']) }}">
                                            {{ count($guru['mapel_tidak_linier']) }} mapel tidak linier
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" style="padding: 28px; text-align: center; color: var(--text-muted);">
                                    Belum ada data analisis. Tambah baris lewat tab Input Analisis.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card" style="padding: 0; margin-bottom: 20px; overflow: hidden;">
            <div style="padding: 14px 18px; border-bottom: 1px solid var(--border-color);">
                <h3 style="font-size: var(--text-lg); font-weight: 700; color: var(--text-color); margin: 0;">
                    <i class="fas fa-scale-unbalanced text-danger me-2"></i> Pelanggaran Batas Jam Maksimal
                </h3>
            </div>
            <div style="overflow-x: auto;">
                <table class="table table-pd" style="width: 100%; border-collapse: collapse; margin: 0;">
                    <thead>
                        <tr style="border-bottom: 1px solid var(--border-color);">
                            @foreach (['Tingkat', 'Rombel', 'Mata Pelajaran', 'Jam Terpakai', 'Maksimal', 'Kelebihan'] as $th)
                                <th style="padding: 10px 14px; text-align: left; font-size: var(--text-sm); font-weight: 700; color: var(--text-muted); text-transform: uppercase;">
                                    {{ $th }}
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($pelanggaran as $row)
                            <tr style="border-bottom: 1px solid var(--border-color);">
                                <td style="padding: 10px 14px;">{{ $row['tingkat'] }}</td>
                                <td style="padding: 10px 14px;">{{ $row['nama_rombel'] }}</td>
                                <td style="padding: 10px 14px;">{{ $row['nama_mata_pelajaran'] }}</td>
                                <td style="padding: 10px 14px; text-align: center;">{{ $row['jam'] }} JP</td>
                                <td style="padding: 10px 14px; text-align: center;">{{ $row['max'] }} JP</td>
                                <td style="padding: 10px 14px; text-align: center;">
                                    <span class="badge badge-danger">+{{ $row['selisih'] }} JP</span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" style="padding: 28px; text-align: center; color: var(--text-muted);">
                                    Tidak ada pelanggaran batas. Batas diambil dari Struktur Kurikulum (jam tertinggi per semester).
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card" style="padding: 0; overflow: hidden;">
            <div style="padding: 14px 18px; border-bottom: 1px solid var(--border-color);">
                <h3 style="font-size: var(--text-lg); font-weight: 700; color: var(--text-color); margin: 0;">
                    <i class="fas fa-triangle-exclamation text-warning me-2"></i> Penunjukan Mapel Tidak Linier
                </h3>
            </div>
            <div style="overflow-x: auto;">
                <table class="table table-pd" style="width: 100%; border-collapse: collapse; margin: 0;">
                    <thead>
                        <tr style="border-bottom: 1px solid var(--border-color);">
                            @foreach (['Guru', 'Mata Pelajaran Diajar', 'Bidang Studi Guru'] as $th)
                                <th style="padding: 10px 14px; text-align: left; font-size: var(--text-sm); font-weight: 700; color: var(--text-muted); text-transform: uppercase;">
                                    {{ $th }}
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($tidakLinier as $row)
                            <tr style="border-bottom: 1px solid var(--border-color);">
                                <td style="padding: 10px 14px; font-weight: 600;">{{ $row['nama_guru'] }}</td>
                                <td style="padding: 10px 14px;">{{ $row['nama_mata_pelajaran'] }}</td>
                                <td style="padding: 10px 14px; color: var(--text-muted);">{{ $row['bidang'] ?: '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" style="padding: 28px; text-align: center; color: var(--text-muted);">
                                    Semua penunjukan terdeteksi linier atau bidang studi guru belum diisi pada data GTK.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    @if ($tab === 'struktur')
        <div class="card datatable-card-wrapper" style="padding: 0; overflow: hidden;">
            <div class="datatable-toolbar" style="gap: 12px; flex-wrap: wrap; align-items: flex-end;">
                <div style="flex: 1 1 260px; min-width: 220px;">
                    <strong style="color: var(--text-color);">Struktur Kurikulum</strong>
                    <div style="font-size: var(--text-sm); color: var(--text-muted);">
                        Jam per minggu, tiap kelas &amp; semester, dipisah per jurusan.
                        Klik sel lalu ketik angka; perubahan tersimpan otomatis.
                        Kosongkan / isi 0 bila mapel tidak diajarkan.
                    </div>
                </div>
                @if ($jurusanList->isNotEmpty())
                    <form method="GET" action="{{ route('dashboard.analisis-pembelajaran.index') }}"
                        style="display: flex; align-items: flex-end; gap: 8px; flex-wrap: wrap;">
                        <input type="hidden" name="tab" value="struktur">
                        <div>
                            <label for="jurusanStruktur"
                                style="display: block; font-size: var(--text-xs); font-weight: 700; color: var(--text-muted); text-transform: uppercase; margin-bottom: 4px;">
                                Jurusan
                            </label>
                            <select id="jurusanStruktur" name="jurusan" class="toolbar-filter-select"
                                style="min-width: 240px; max-width: 320px;">
                                @foreach ($jurusanList as $j)
                                    <option value="{{ $j['id'] }}" @selected($j['id'] === $jurusan)>
                                        {{ $j['nama'] }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </form>
                @endif
            </div>

            @if ($jurusanList->isEmpty())
                <div style="padding: 16px 18px; border-bottom: 1px solid var(--border-color); color: var(--text-muted); font-size: var(--text-sm);">
                    <i class="fas fa-circle-info me-1"></i>
                    Belum ada jurusan pada data rombel. Struktur ini memakai jam global (tanpa jurusan).
                </div>
            @endif

            <div class="analisis-grid-wrap struktur-grid-wrap" data-jurusan="{{ $jurusan }}">
                <table class="analisis-grid struktur-grid">
                    <thead>
                        <tr>
                            <th class="ag-sticky" rowspan="2" style="text-align: left;">Mata Pelajaran</th>
                            @foreach ($strukturColumns as $col)
                                <th colspan="{{ count($col['fields']) }}" style="text-align: center;">{{ $col['label'] }}</th>
                            @endforeach
                        </tr>
                        <tr>
                            @foreach ($strukturColumns as $col)
                                @foreach ($col['fields'] as $field)
                                    <th class="sk-sem" style="text-align: center;">{{ $loop->iteration }}</th>
                                @endforeach
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($strukturLines as $line)
                            @if ($line['type'] === 'group')
                                <tr class="sk-group">
                                    <td class="ag-sticky">{{ $line['kode'] }}. {{ $line['nama'] }}</td>
                                    <td colspan="6"></td>
                                </tr>
                            @elseif ($line['type'] === 'subtotal')
                                <tr class="sk-subtotal">
                                    <td class="ag-sticky">Jumlah {{ $line['kode'] }}</td>
                                    @foreach ($strukturColumns as $col)
                                        @foreach ($col['fields'] as $field)
                                            <td data-subtotal-cell="{{ $line['id'] }}" data-field="{{ $field }}"
                                                style="text-align: center;">
                                                {{ $strukturSubtotals[$line['id']][$field] ?? 0 }}
                                            </td>
                                        @endforeach
                                    @endforeach
                                </tr>
                            @else
                                <tr>
                                    <td class="ag-sticky">
                                        <div style="font-weight: 600; color: var(--text-color);">{{ $line['row']->nama }}</div>
                                        <div style="font-size: var(--text-xs); color: var(--text-muted);">
                                            {{ $line['row']->mata_pelajaran_id ?: 'Tanpa kode' }}
                                        </div>
                                    </td>
                                    @foreach ($strukturColumns as $col)
                                        @foreach ($col['fields'] as $field)
                                            <td style="text-align: center; padding: 2px 3px;">
                                                <input type="number" class="ag-cell sk-cell"
                                                    min="0" max="60" step="1"
                                                    inputmode="numeric"
                                                    value="{{ $line['jam'][$field] }}"
                                                    placeholder="·"
                                                    title="Jam per minggu"
                                                    data-mapel="{{ $line['row']->id }}"
                                                    data-field="{{ $field }}"
                                                    data-subtotal="{{ $line['bucket'] }}">
                                            </td>
                                        @endforeach
                                    @endforeach
                                </tr>
                            @endif
                        @empty
                            <tr>
                                <td colspan="7" style="padding: 30px; text-align: center; color: var(--text-muted);">
                                    Belum ada kelompok/mapel. Tambahkan di tab Referensi.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr class="sk-grand">
                            <th class="ag-sticky" style="text-align: left;">Total</th>
                            @foreach ($strukturColumns as $col)
                                @foreach ($col['fields'] as $field)
                                    <th data-grand="{{ $field }}" style="text-align: center;">{{ $strukturGrand[$field] ?? 0 }}</th>
                                @endforeach
                            @endforeach
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    @endif

    @if ($tab === 'input')
        <div class="card datatable-card-wrapper" style="padding: 0; overflow: hidden;">
            <div class="datatable-toolbar">
                <div>
                    <strong style="color: var(--text-color);">
                        Matriks jam mengajar — Semua Tingkat
                    </strong>
                    <div style="font-size: var(--text-sm); color: var(--text-muted);">
                        Isi jam per sel (rombel × mapel). Kosongkan / isi 0 untuk menghapus.
                    </div>
                </div>
            </div>

            <div class="analisis-grid-wrap">
                <table class="analisis-grid">
                    <thead>
                        <tr>
                            <th class="ag-sticky" rowspan="2" style="text-align: left;">Guru &amp; Mata Pelajaran</th>
                            @foreach ($columnGroups as $group)
                                <th colspan="{{ $group['rombel']->count() }}" style="text-align: center;">
                                    {{ $group['nama'] }}
                                </th>
                            @endforeach
                            <th rowspan="2" style="text-align: center;">JML</th>
                        </tr>
                        <tr>
                            @foreach ($columns as $col)
                                <th style="text-align: center; white-space: nowrap;" data-rombel="{{ $col->rombongan_belajar_id }}">{{ $col->nama }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($gridRows as $row)
                            <tr>
                                <td class="ag-sticky">
                                    <div style="font-weight: 600; color: var(--text-color);">{{ $row['nama_guru'] }}</div>
                                    <div style="font-size: var(--text-xs); color: var(--text-muted);">{{ $row['nama_mata_pelajaran'] }}</div>
                                </td>
                                @foreach ($columns as $col)
                                    @php
                                        $jam = $row['cells'][$col->rombongan_belajar_id] ?? null;
                                        $over = isset($row['over'][$col->rombongan_belajar_id]);
                                    @endphp
                                    <td style="text-align: center; padding: 2px 3px;">
                                        <input type="number" class="ag-cell {{ $over ? 'over' : '' }}"
                                            min="0" max="40" step="1"
                                            inputmode="numeric"
                                            value="{{ $jam }}"
                                            placeholder="·"
                                            title="{{ $over ? 'Melebihi batas maksimal' : '' }}"
                                            data-rombel="{{ $col->rombongan_belajar_id }}"
                                            data-mapel="{{ $row['mata_pelajaran_id'] }}"
                                            data-nama-mapel="{{ $row['nama_mata_pelajaran'] }}"
                                            data-ptk="{{ $row['ptk_id'] }}"
                                            data-guru="{{ $row['nama_guru'] }}"
                                            data-jml-target="jml-{{ $loop->parent->index }}">
                                    </td>
                                @endforeach
                                <td class="ag-total" id="jml-{{ $loop->index }}">{{ $row['total'] }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $columns->count() + 2 }}" style="padding: 30px; text-align: center; color: var(--text-muted);">
                                    Belum ada baris analisis untuk tingkat ini. Klik ikon tambah.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr>
                            <th class="ag-sticky" style="text-align: left;">Jumlah Jam per Kelas</th>
                            @foreach ($columns as $col)
                                <th class="ag-total" data-rombel="{{ $col->rombongan_belajar_id }}">{{ $columnTotals[$col->rombongan_belajar_id] ?? 0 }}</th>
                            @endforeach
                            <th class="ag-total" id="gridGrandTotal">{{ $grandTotal }}</th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    @endif

    @if ($tab === 'referensi')
        <div class="card datatable-card-wrapper" style="padding: 0; margin-bottom: 20px; overflow: hidden;">
            <div class="datatable-toolbar" style="display: flex; flex-wrap: wrap; gap: 12px; justify-content: space-between; align-items: center;">
                <div>
                    <strong style="color: var(--text-color);">Kelompok Mapel</strong>
                </div>
                @if ($canCreate)
                    <button type="button" id="btnTambahKelompok" class="btn btn-primary"
                        style="width: 38px; height: 38px; padding: 0; display: inline-flex; align-items: center; justify-content: center;"
                        title="Tambah kelompok mapel" aria-label="Tambah kelompok mapel">
                        <i class="fas fa-plus"></i>
                    </button>
                @endif
            </div>

            <div style="overflow-x: auto;">
                <table class="table table-pd" style="width: 100%; border-collapse: collapse; margin: 0;">
                    <thead>
                        <tr style="border-bottom: 1px solid var(--border-color);">
                            @foreach (['Urutan', 'Kode', 'Nama Kelompok', 'Aksi'] as $th)
                                <th style="padding: 12px 16px; text-align: left; font-size: var(--text-sm); font-weight: 700; color: var(--text-muted); text-transform: uppercase;">
                                    {{ $th }}
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($kelompokList as $k)
                            <tr style="border-bottom: 1px solid var(--border-color);">
                                <td style="padding: 12px 16px; text-align: center;">{{ $k['urutan'] }}</td>
                                <td style="padding: 12px 16px; font-weight: 700;">{{ $k['kode'] }}</td>
                                <td style="padding: 12px 16px;">{{ $k['nama'] }}</td>
                                <td style="padding: 12px 16px;">
                                    <div class="table-actions">
                                        <button type="button" class="btn-icon" title="Ubah kelompok"
                                            aria-label="Ubah kelompok"
                                            data-kelompok-edit
                                            data-id="{{ $k['id'] }}"
                                            data-kode="{{ $k['kode'] }}"
                                            data-nama="{{ $k['nama'] }}"
                                            data-urutan="{{ $k['urutan'] }}">
                                            <i class="fas fa-pen-to-square"></i>
                                        </button>
                                        @if ($canDelete)
                                            <button type="button" class="btn-icon danger" title="Hapus kelompok"
                                                aria-label="Hapus kelompok"
                                                data-kelompok-hapus data-id="{{ $k['id'] }}" data-nama="{{ $k['nama'] }}">
                                                <i class="fas fa-trash-can"></i>
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" style="padding: 30px; text-align: center; color: var(--text-muted);">
                                    Belum ada kelompok mapel. Klik ikon tambah.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card datatable-card-wrapper" style="padding: 0; overflow: hidden;">
            <div class="datatable-toolbar" style="display: flex; flex-wrap: wrap; gap: 12px; justify-content: space-between; align-items: center;">
                <div>
                    <strong style="color: var(--text-color);">Mata Pelajaran</strong>
                    <div style="font-size: var(--text-sm); color: var(--text-muted);">
                        Nama mapel pada struktur kurikulum. Kode opsional untuk mencocokkan dengan jadwal.
                    </div>
                </div>
                @if ($canCreate)
                    <button type="button" id="btnTambahMapelRef" class="btn btn-primary"
                        style="width: 38px; height: 38px; padding: 0; display: inline-flex; align-items: center; justify-content: center;"
                        title="Tambah mata pelajaran" aria-label="Tambah mata pelajaran">
                        <i class="fas fa-plus"></i>
                    </button>
                @endif
            </div>

            <div style="overflow-x: auto;">
                <table class="table table-pd" style="width: 100%; border-collapse: collapse; margin: 0;">
                    <thead>
                        <tr style="border-bottom: 1px solid var(--border-color);">
                            @foreach (['Urutan', 'Kode', 'Nama Mata Pelajaran', 'Kelompok', 'Aksi'] as $th)
                                <th style="padding: 12px 16px; text-align: left; font-size: var(--text-sm); font-weight: 700; color: var(--text-muted); text-transform: uppercase;">
                                    {{ $th }}
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($mapelRefList as $m)
                            <tr style="border-bottom: 1px solid var(--border-color);">
                                <td style="padding: 12px 16px; text-align: center;">{{ $m['urutan'] }}</td>
                                <td style="padding: 12px 16px;">{{ $m['mata_pelajaran_id'] ?: '-' }}</td>
                                <td style="padding: 12px 16px; font-weight: 600;">{{ $m['nama'] }}</td>
                                <td style="padding: 12px 16px; color: var(--text-muted);">{{ $m['kelompok'] }}</td>
                                <td style="padding: 12px 16px;">
                                    <div class="table-actions">
                                        <button type="button" class="btn-icon" title="Ubah mata pelajaran"
                                            aria-label="Ubah mata pelajaran"
                                            data-mapel-ref-edit
                                            data-id="{{ $m['id'] }}"
                                            data-kelompok="{{ $m['kelompok_id'] }}"
                                            data-nama="{{ $m['nama'] }}"
                                            data-urutan="{{ $m['urutan'] }}">
                                            <i class="fas fa-pen-to-square"></i>
                                        </button>
                                        @if ($canDelete)
                                            <button type="button" class="btn-icon danger" title="Hapus mata pelajaran"
                                                aria-label="Hapus mata pelajaran"
                                                data-mapel-ref-hapus data-id="{{ $m['id'] }}" data-nama="{{ $m['nama'] }}">
                                                <i class="fas fa-trash-can"></i>
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" style="padding: 30px; text-align: center; color: var(--text-muted);">
                                    Belum ada mata pelajaran. Tambahkan kelompok dulu, lalu klik ikon tambah.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div id="modalKelompok" class="modal-backdrop"
            style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.6); z-index: 99999 !important; align-items: center; justify-content: center; backdrop-filter: blur(4px);">
            <div class="card" style="max-width: 520px; width: 92%; margin: 0; border-radius: var(--radius-xl); padding: 22px;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px; padding-bottom: 12px; border-bottom: 1px solid var(--border-color);">
                    <h3 style="font-size: var(--text-lg); font-weight: 700; color: var(--text-color); margin: 0;">
                        Kelompok Mapel
                    </h3>
                    <button type="button" data-kelompok-close
                        style="background: none; border: none; color: var(--text-muted); cursor: pointer; font-size: var(--text-lg);"
                        aria-label="Tutup">
                        <i class="fas fa-times"></i>
                    </button>
                </div>

                <form id="formKelompok">
                    <input type="hidden" id="kelompokId" name="id">
                    <div class="form-group" style="margin-bottom: 14px;">
                        <label for="kelompokKode" style="display: block; font-size: var(--text-base); font-weight: 700; margin-bottom: 6px; color: var(--text-color);">
                            Kode <span style="color: var(--danger);">*</span>
                        </label>
                        <input type="text" id="kelompokKode" name="kode" class="form-control" maxlength="20" required
                            placeholder="A / C1"
                            style="width: 100%; padding: 9px 12px; border: 1px solid var(--border-color); border-radius: var(--radius-sm); background: var(--bg-card); color: var(--text-color);">
                    </div>
                    <div class="form-group" style="margin-bottom: 14px;">
                        <label for="kelompokNama" style="display: block; font-size: var(--text-base); font-weight: 700; margin-bottom: 6px; color: var(--text-color);">
                            Nama Kelompok <span style="color: var(--danger);">*</span>
                        </label>
                        <input type="text" id="kelompokNama" name="nama" class="form-control" maxlength="150" required
                            placeholder="Muatan Nasional"
                            style="width: 100%; padding: 9px 12px; border: 1px solid var(--border-color); border-radius: var(--radius-sm); background: var(--bg-card); color: var(--text-color);">
                    </div>
                    <div class="form-group" id="kelompokUrutanWrap" style="margin-bottom: 16px; display: none;">
                        <label for="kelompokUrutan" style="display: block; font-size: var(--text-base); font-weight: 700; margin-bottom: 6px; color: var(--text-color);">
                            Urutan
                        </label>
                        <input type="number" id="kelompokUrutan" name="urutan" class="form-control"
                            min="1" max="999" step="1" value=""
                            style="width: 100%; padding: 9px 12px; border: 1px solid var(--border-color); border-radius: var(--radius-sm); background: var(--bg-card); color: var(--text-color);">
                        <div style="font-size: var(--text-xs); color: var(--text-muted); margin-top: 4px;">
                            Kosongkan bila tidak menggeser posisi.
                        </div>
                    </div>
                    <div style="display: flex; justify-content: flex-end; gap: 8px; padding-top: 12px; border-top: 1px solid var(--border-color);">
                        <button type="button" class="btn btn-outline" data-kelompok-close style="padding: 7px 16px;">Batal</button>
                        <button type="submit" class="btn btn-primary" style="padding: 7px 16px;">Simpan</button>
                    </div>
                </form>
            </div>
        </div>

        <div id="modalMapelRef" class="modal-backdrop"
            style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.6); z-index: 99999 !important; align-items: center; justify-content: center; backdrop-filter: blur(4px);">
            <div class="card" style="max-width: 520px; width: 92%; margin: 0; border-radius: var(--radius-xl); padding: 22px;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px; padding-bottom: 12px; border-bottom: 1px solid var(--border-color);">
                    <h3 style="font-size: var(--text-lg); font-weight: 700; color: var(--text-color); margin: 0;">
                        Mata Pelajaran
                    </h3>
                    <button type="button" data-mapel-ref-close
                        style="background: none; border: none; color: var(--text-muted); cursor: pointer; font-size: var(--text-lg);"
                        aria-label="Tutup">
                        <i class="fas fa-times"></i>
                    </button>
                </div>

                <form id="formMapelRef">
                    <input type="hidden" id="mapelRefId" name="id">
                    <div class="form-group" style="margin-bottom: 14px;">
                        <label for="mapelRefKelompok" style="display: block; font-size: var(--text-base); font-weight: 700; margin-bottom: 6px; color: var(--text-color);">
                            Kelompok <span style="color: var(--danger);">*</span>
                        </label>
                        <select id="mapelRefKelompok" name="kelompok_id" class="form-control" required
                            style="width: 100%; padding: 9px 12px; border: 1px solid var(--border-color); border-radius: var(--radius-sm); background: var(--bg-card); color: var(--text-color);">
                            <option value="">— Pilih Kelompok —</option>
                            @foreach ($kelompokList as $k)
                                <option value="{{ $k['id'] }}">{{ $k['kode'] }} — {{ $k['nama'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group" style="margin-bottom: 14px;">
                        <label for="mapelRefNama" style="display: block; font-size: var(--text-base); font-weight: 700; margin-bottom: 6px; color: var(--text-color);">
                            Nama Mata Pelajaran <span style="color: var(--danger);">*</span>
                        </label>
                        <input type="text" id="mapelRefNama" name="nama" class="form-control" maxlength="200" required
                            placeholder="Pendidikan Agama dan Budi Pekerti"
                            style="width: 100%; padding: 9px 12px; border: 1px solid var(--border-color); border-radius: var(--radius-sm); background: var(--bg-card); color: var(--text-color);">
                        <div style="font-size: var(--text-xs); color: var(--text-muted); margin-top: 4px;">
                            Kode singkatan dibuat otomatis dari nama, mis. Pendidikan Agama dan Budi Pekerti → PABP.
                        </div>
                    </div>
                    <div class="form-group" id="mapelRefUrutanWrap" style="margin-bottom: 16px; display: none;">
                        <label for="mapelRefUrutan" style="display: block; font-size: var(--text-base); font-weight: 700; margin-bottom: 6px; color: var(--text-color);">
                            Urutan
                        </label>
                        <input type="number" id="mapelRefUrutan" name="urutan" class="form-control"
                            min="1" max="999" step="1" value=""
                            style="width: 100%; padding: 9px 12px; border: 1px solid var(--border-color); border-radius: var(--radius-sm); background: var(--bg-card); color: var(--text-color);">
                        <div style="font-size: var(--text-xs); color: var(--text-muted); margin-top: 4px;">
                            Kosongkan bila tidak menggeser posisi.
                        </div>
                    </div>
                    <div style="display: flex; justify-content: flex-end; gap: 8px; padding-top: 12px; border-top: 1px solid var(--border-color);">
                        <button type="button" class="btn btn-outline" data-mapel-ref-close style="padding: 7px 16px;">Batal</button>
                        <button type="submit" class="btn btn-primary" style="padding: 7px 16px;">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Modal tambah baris analisis --}}
    <div id="modalAnalisis" class="modal-backdrop"
        style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.6); z-index: 99999 !important; align-items: center; justify-content: center; backdrop-filter: blur(4px);">
        <div class="card" style="max-width: 520px; width: 92%; max-height: 90vh; overflow-y: auto; margin: 0; border-radius: var(--radius-xl); padding: 22px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px; padding-bottom: 12px; border-bottom: 1px solid var(--border-color);">
                <h3 style="font-size: var(--text-lg); font-weight: 700; color: var(--text-color); margin: 0;">
                    Tambah Baris Analisis
                </h3>
                <button type="button" data-analisis-close
                    style="background: none; border: none; color: var(--text-muted); cursor: pointer; font-size: var(--text-lg);"
                    aria-label="Tutup">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <form id="formAnalisis">
                <div class="form-group" style="margin-bottom: 14px;">
                    <label for="analisisRombel"
                        style="display: block; font-size: var(--text-base); font-weight: 700; margin-bottom: 6px; color: var(--text-color);">
                        Rombel <span style="color: var(--danger);">*</span>
                    </label>
                    <select id="analisisRombel" name="rombongan_belajar_id" class="form-control" required
                        style="width: 100%; padding: 9px 12px; border: 1px solid var(--border-color); border-radius: var(--radius-sm); background: var(--bg-card); color: var(--text-color);">
                        <option value="">-- Pilih Rombel --</option>
                        @foreach ($rombelList as $r)
                            <option value="{{ $r->rombongan_belajar_id }}">{{ $r->nama }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group" style="margin-bottom: 14px;">
                    <label for="analisisMapel"
                        style="display: block; font-size: var(--text-base); font-weight: 700; margin-bottom: 6px; color: var(--text-color);">
                        Mata Pelajaran <span style="color: var(--danger);">*</span>
                    </label>
                    <select id="analisisMapel" name="mata_pelajaran_id" class="form-control" required disabled
                        style="width: 100%; padding: 9px 12px; border: 1px solid var(--border-color); border-radius: var(--radius-sm); background: var(--bg-card); color: var(--text-color);">
                        <option value="">-- Pilih Mata Pelajaran --</option>
                    </select>
                </div>

                <div class="form-group" style="margin-bottom: 14px;">
                    <label for="analisisGuru"
                        style="display: block; font-size: var(--text-base); font-weight: 700; margin-bottom: 6px; color: var(--text-color);">
                        Guru Pengampu
                    </label>
                    <select id="analisisGuru" name="ptk_id" class="form-control" disabled
                        style="width: 100%; padding: 9px 12px; border: 1px solid var(--border-color); border-radius: var(--radius-sm); background: var(--bg-card); color: var(--text-color);">
                        <option value="">Memuat daftar guru...</option>
                    </select>
                </div>

                <div class="form-group" style="margin-bottom: 16px;">
                    <label for="analisisJam"
                        style="display: block; font-size: var(--text-base); font-weight: 700; margin-bottom: 6px; color: var(--text-color);">
                        Jam / Minggu <span style="color: var(--danger);">*</span>
                    </label>
                    <input type="number" id="analisisJam" name="jam_mengajar_per_minggu" class="form-control"
                        min="0" max="40" step="1" value="2" required
                        style="width: 100%; padding: 9px 12px; border: 1px solid var(--border-color); border-radius: var(--radius-sm); background: var(--bg-card); color: var(--text-color);">
                </div>

                <div style="display: flex; justify-content: flex-end; gap: 8px; padding-top: 12px; border-top: 1px solid var(--border-color);">
                    <button type="button" class="btn btn-outline" data-analisis-close style="padding: 7px 16px;">Batal</button>
                    <button type="submit" class="btn btn-primary" style="padding: 7px 16px;">Simpan</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script
        src="{{ asset('js/analisis-pembelajaran.js') }}?v={{ file_exists(public_path('js/analisis-pembelajaran.js')) ? filemtime(public_path('js/analisis-pembelajaran.js')) : time() }}">
    </script>
@endpush
