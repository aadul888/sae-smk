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
            <h2 style="font-size: var(--text-xl, 1.25rem); font-weight: 800; color: var(--text-color); margin: 0;">
                Analisis Pembelajaran
            </h2>
            <p style="margin: 2px 0 0 0; font-size: var(--text-sm, 0.8125rem); color: var(--text-muted);">
                Beban jam mengajar, kelebihan/kekurangan guru, dan rencana pembagian jam.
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
                    <option value="{{ $tabUrl('input') }}" @selected($tab === 'input')>Input Analisis</option>
                </select>
            </div>
        </div>
    </div>

    @if ($tab === 'dashboard')
        @if ($stats['baris'] > 0)
            <div class="analisis-chart-grid">
                <div class="card analisis-chart-card is-wide">
                    <div class="analisis-chart-head">
                        <i class="fas fa-chart-column text-primary"></i> Beban Jam per Guru (JP/minggu, 12 teratas)
                    </div>
                    <div class="analisis-chart-body">
                        <canvas id="chartBebanGuru"></canvas>
                    </div>
                </div>
                <div class="card analisis-chart-card">
                    <div class="analisis-chart-head">
                        <i class="fas fa-chart-pie text-warning"></i> Status Beban Guru
                    </div>
                    <div class="analisis-chart-body">
                        <canvas id="chartStatusGuru"></canvas>
                    </div>
                </div>
                <div class="card analisis-chart-card">
                    <div class="analisis-chart-head">
                        <i class="fas fa-chart-pie text-purple"></i> Linieritas Penunjukan Mapel
                    </div>
                    <div class="analisis-chart-body">
                        <canvas id="chartLinier"></canvas>
                    </div>
                </div>
                <div class="card analisis-chart-card">
                    <div class="analisis-chart-head">
                        <i class="fas fa-chart-line text-success"></i> Total Jam per Kelas
                    </div>
                    <div class="analisis-chart-body">
                        <canvas id="chartJamTingkat"></canvas>
                    </div>
                </div>
                <div class="card analisis-chart-card is-wide">
                    <div class="analisis-chart-head">
                        <i class="fas fa-chart-bar text-accent"></i> Mapel dengan Jam Terbanyak (10 teratas)
                    </div>
                    <div class="analisis-chart-body">
                        <canvas id="chartTopMapel"></canvas>
                    </div>
                </div>
            </div>
            <script type="application/json" id="analisisChartPayload">@json($chartData)</script>
        @else
            <div class="card" style="padding: 30px; margin-bottom: 20px; text-align: center; color: var(--text-muted);">
                <i class="fas fa-chart-simple" style="font-size: 1.5rem; margin-bottom: 8px; display: block;"></i>
                Belum ada data grafik. Isi jam mengajar di tab Input Analisis.
            </div>
        @endif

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
                                    Tidak ada pelanggaran batas.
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

    @if ($tab === 'input')
        <div class="card datatable-card-wrapper" style="padding: 0; overflow: hidden;">
            <div class="datatable-toolbar">
                <div>
                    <strong style="color: var(--text-color);">
                        Matriks jam mengajar — Semua Tingkat
                    </strong>
                    <div style="font-size: var(--text-sm); color: var(--text-muted);">
                        Semua guru tampil otomatis sesuai urutan DUK. Pilih mapel per guru (boleh dikosongkan dulu),
                        lalu isi jam per sel (rombel × mapel). Kosongkan / isi 0 untuk menghapus jam.
                        Total jam per rombel dan mapel divalidasi terhadap batas maksimal bila diatur; kelebihan ditandai merah.
                    </div>
                </div>
            </div>

            @if (!empty($pelanggaranGrid))
                <div class="ag-validasi-box">
                    <strong><i class="fas fa-triangle-exclamation me-1"></i> Validasi jam melebihi ketentuan ({{ count($pelanggaranGrid) }})</strong>
                    <ul>
                        @foreach ($pelanggaranGrid as $v)
                            <li>
                                {{ $v['nama_rombel'] }} — {{ $v['nama_mata_pelajaran'] }}:
                                {{ $v['jam'] }} JP (ketentuan {{ $v['max'] }} JP, lebih {{ $v['selisih'] }} JP)
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @php
                $tingkatPalette = ['ag-tingkat-0', 'ag-tingkat-1', 'ag-tingkat-2'];
                $groupTingkat = [];
                $colTingkat = [];
                foreach ($columnGroups as $gi => $grp) {
                    $cls = $tingkatPalette[$gi % count($tingkatPalette)];
                    $groupTingkat[$gi] = $cls;
                    foreach ($grp['rombel']->values() as $ri => $rc) {
                        $colTingkat[$rc->rombongan_belajar_id] = ['cls' => $cls, 'first' => $ri === 0];
                    }
                }
            @endphp
            <div class="analisis-grid-wrap">
                <table class="analisis-grid">
                    <thead>
                        <tr>
                            <th rowspan="2" class="ag-col-no">No</th>
                            <th class="ag-sticky" rowspan="2" style="text-align: left;">Guru</th>
                            <th rowspan="2" style="text-align: left; min-width: 220px;">Mata Pelajaran</th>
                            <th rowspan="2" class="ag-col-kode">Kode Mapel</th>
                            @foreach ($columnGroups as $group)
                                <th colspan="{{ $group['rombel']->count() }}" class="ag-group-head {{ $groupTingkat[$loop->index] }}" style="text-align: center;">
                                    {{ $group['nama'] }}
                                </th>
                            @endforeach
                            <th rowspan="2" class="ag-col-jml">JML</th>
                        </tr>
                        <tr>
                            @foreach ($columns as $col)
                                @php $ct = $colTingkat[$col->rombongan_belajar_id]; @endphp
                                <th class="ag-col-rombel {{ $ct['cls'] }} {{ $ct['first'] ? 'ag-tingkat-start' : '' }}" style="text-align: center; white-space: nowrap;" data-rombel="{{ $col->rombongan_belajar_id }}">{{ $col->nama }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($gridRows as $row)
                            @php
                                $mapelSaatIni = $row['mata_pelajaran_id'] ?? '';
                                $mapelAdaDiRef = $mapelOptions->contains(
                                    fn($m) => ($m->mata_pelajaran_id ?: 'REF-' . $m->id) === $mapelSaatIni
                                );
                                $isGuruFirst = $row['is_first'] ?? true;
                                $rowAlt = is_numeric($row['no'] ?? null) && ((int) $row['no'] % 2 === 0);
                            @endphp
                            <tr class="{{ $isGuruFirst ? 'ag-guru-first' : '' }} {{ $rowAlt ? 'ag-row-alt' : '' }}">
                                @if ($isGuruFirst)
                                    <td rowspan="{{ $row['rowspan'] ?? 1 }}" class="ag-col-no ag-no">{{ $row['no'] }}</td>
                                    <td rowspan="{{ $row['rowspan'] ?? 1 }}" class="ag-sticky ag-guru">
                                        <div class="ag-guru-nama">{{ $row['nama_guru'] }}</div>
                                        <div class="ag-guru-nip">NIP: {{ $row['nip'] ?: '-' }}</div>
                                    </td>
                                @endif
                                <td class="ag-mapel-td">
                                    <div class="ag-mapel-cell">
                                        <select class="ag-mapel-select"
                                            data-no-live-search
                                            aria-label="Mata pelajaran {{ $row['nama_guru'] }}"
                                            data-ptk="{{ $row['ptk_id'] ?? '' }}"
                                            data-old-mapel="{{ $mapelSaatIni }}"
                                            data-plan-id="{{ $row['plan_id'] ?? '' }}">
                                            <option value="" data-nama="">— Mapel belum diisi —</option>
                                            @foreach ($mapelOptions as $m)
                                                @php $mid = $m->mata_pelajaran_id ?: 'REF-' . $m->id; @endphp
                                                <option value="{{ $mid }}" data-nama="{{ $m->nama }}" @selected($mid === $mapelSaatIni)>
                                                    {{ $m->nama }}
                                                </option>
                                            @endforeach
                                            @if (filled($mapelSaatIni) && !$mapelAdaDiRef)
                                                <option value="{{ $mapelSaatIni }}" data-nama="{{ $row['nama_mata_pelajaran'] }}" selected>
                                                    {{ $row['nama_mata_pelajaran'] ?: $mapelSaatIni }}
                                                </option>
                                            @endif
                                        </select>
                                        @if ($isGuruFirst && ($canUpdate || $canCreate))
                                            <button type="button" class="ag-mapel-add ag-ico-btn is-add"
                                                data-ptk="{{ $row['ptk_id'] ?? '' }}"
                                                title="Tambah mata pelajaran untuk guru ini"
                                                aria-label="Tambah mata pelajaran">
                                                <i class="fas fa-plus"></i>
                                            </button>
                                        @endif
                                        @if ($canUpdate || $canDelete)
                                            <button type="button" class="ag-mapel-delete ag-ico-btn is-del"
                                                data-ptk="{{ $row['ptk_id'] ?? '' }}"
                                                data-mapel="{{ $mapelSaatIni }}"
                                                data-plan-id="{{ $row['plan_id'] ?? '' }}"
                                                title="Hapus mata pelajaran ini"
                                                aria-label="Hapus mata pelajaran">
                                                <i class="fas fa-trash-can"></i>
                                            </button>
                                        @endif
                                    </div>
                                </td>
                                <td class="ag-col-kode ag-kode">{{ $row['kode_mapel'] ?? '-' }}</td>
                                @foreach ($columns as $col)
                                    @php
                                        $jam = $row['cells'][$col->rombongan_belajar_id] ?? null;
                                        $over = isset($row['over'][$col->rombongan_belajar_id]);
                                        $ct = $colTingkat[$col->rombongan_belajar_id];
                                    @endphp
                                    <td class="ag-jam-td {{ $ct['cls'] }} {{ $ct['first'] ? 'ag-tingkat-start' : '' }}">
                                        <input type="number" class="ag-cell {{ $over ? 'over' : '' }} {{ $jam !== null && (int) $jam === 0 ? 'is-zero' : '' }}"
                                            min="0" max="40" step="1"
                                            inputmode="numeric"
                                            value="{{ $jam }}"
                                            placeholder="·"
                                            title="{{ $over ? 'Melebihi batas maksimal' : '' }}"
                                            data-rombel="{{ $col->rombongan_belajar_id }}"
                                            data-mapel="{{ $mapelSaatIni }}"
                                            data-nama-mapel="{{ $row['nama_mata_pelajaran'] }}"
                                            data-ptk="{{ $row['ptk_id'] }}"
                                            data-guru="{{ $row['nama_guru'] }}"
                                            data-jml-target="jml-{{ $loop->parent->index }}">
                                    </td>
                                @endforeach
                                <td class="ag-total ag-col-jml" id="jml-{{ $loop->index }}">{{ $row['total'] }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $columns->count() + 5 }}" style="padding: 30px; text-align: center; color: var(--text-muted);">
                                    Belum ada baris analisis untuk tingkat ini. Klik ikon tambah.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr>
                            <th colspan="4" class="ag-sticky" style="text-align: left;">Jumlah Jam per Kelas</th>
                            @foreach ($columns as $col)
                                @php $ct = $colTingkat[$col->rombongan_belajar_id]; @endphp
                                <th class="ag-total ag-foot-rombel {{ $ct['cls'] }} {{ $ct['first'] ? 'ag-tingkat-start' : '' }}" data-rombel="{{ $col->rombongan_belajar_id }}">{{ $columnTotals[$col->rombongan_belajar_id] ?? 0 }}</th>
                            @endforeach
                            <th class="ag-total ag-foot-jml" id="gridGrandTotal">{{ $grandTotal }}</th>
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
                        Daftar mata pelajaran yang dipakai di Input Analisis. Kode dibuat otomatis dari nama mapel.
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
                            @foreach (['Urutan', 'Kode', 'Nama Mata Pelajaran', 'Nama Mapel Lokal', 'Kelompok', 'Aksi'] as $th)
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
                                <td style="padding: 12px 16px; color: var(--text-muted);">{{ $m['nama_lokal'] ?: '-' }}</td>
                                <td style="padding: 12px 16px; color: var(--text-muted);">{{ $m['kelompok'] }}</td>
                                <td style="padding: 12px 16px;">
                                    <div class="table-actions">
                                        <button type="button" class="btn-icon" title="Ubah mata pelajaran"
                                            aria-label="Ubah mata pelajaran"
                                            data-mapel-ref-edit
                                            data-id="{{ $m['id'] }}"
                                            data-kelompok="{{ $m['kelompok_id'] }}"
                                            data-nama="{{ $m['nama'] }}"
                                            data-lokal="{{ $m['nama_lokal'] }}"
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
                                <td colspan="6" style="padding: 30px; text-align: center; color: var(--text-muted);">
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
                    <div class="form-group" style="margin-bottom: 14px;">
                        <label for="mapelRefLokal" style="display: block; font-size: var(--text-base); font-weight: 700; margin-bottom: 6px; color: var(--text-color);">
                            Nama Mapel Lokal <span style="font-weight: 400; color: var(--text-muted);">(opsional)</span>
                        </label>
                        <input type="text" id="mapelRefLokal" name="nama_lokal" class="form-control" maxlength="200"
                            placeholder="Bahasa Sunda / Seni Tari"
                            style="width: 100%; padding: 9px 12px; border: 1px solid var(--border-color); border-radius: var(--radius-sm); background: var(--bg-card); color: var(--text-color);">
                        <div style="font-size: var(--text-xs); color: var(--text-muted); margin-top: 4px;">
                            Dipakai di Input Analisis sebagai nama mapel; kosongkan untuk memakai nama mata pelajaran.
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
                        Mata Pelajaran <span style="font-weight: 400; color: var(--text-muted);">(opsional)</span>
                    </label>
                    <select id="analisisMapel" name="mata_pelajaran_id" class="form-control" disabled
                        style="width: 100%; padding: 9px 12px; border: 1px solid var(--border-color); border-radius: var(--radius-sm); background: var(--bg-card); color: var(--text-color);">
                        <option value="">— Mapel belum diisi —</option>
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
