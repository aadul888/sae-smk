@extends('layouts.dashboard')

@section('title', 'Guru Dashboard — Sistem Aplikasi Edukasi (SAE)')
@section('dash_title', 'Portal Guru')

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
            ? $sessionUser['name'] ?? ($sessionUser['nama'] ?? 'Guru')
            : $sessionUser->name ?? ($sessionUser->nama ?? 'Guru');

        $mapelUtama = $mapelUtama ?? null;
        if (empty($mapelUtama)) {
            if (!empty($gtk?->ptk_id)) {
                $topM = \DB::table('pembelajaran')
                    ->where('ptk_id', $gtk->ptk_id)
                    ->select('nama_mata_pelajaran', \DB::raw('SUM(jam_mengajar_per_minggu) as total_jam'))
                    ->groupBy('nama_mata_pelajaran')
                    ->orderByDesc('total_jam')
                    ->first();
                $mapelUtama = $topM?->nama_mata_pelajaran;
            }
            $mapelUtama = $mapelUtama ?: $gtk?->bidang_studi_terakhir ?? session('user.mapel', 'Mata Pelajaran');
        }
    @endphp

    @php
        $isViewingAsSuperadmin = in_array($userRole ?? session('user.role'), ['admin', 'tendik'], true);
    @endphp

    @if ($isViewingAsSuperadmin)
        <!-- Banner Mode Superadmin / Tendik: Pemantauan Dashboard Guru -->
        <div class="dash-banner superadmin-banner"
            style="margin-bottom: 16px; padding: 12px 20px; background: linear-gradient(135deg, rgba(99, 102, 241, 0.12) 0%, rgba(16, 185, 129, 0.08) 100%); border: 1px solid rgba(99, 102, 241, 0.3); border-radius: var(--radius-lg, 12px); display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px;">
            <div style="display: flex; align-items: center; gap: 10px;">
                <span class="badge badge-primary" style="font-size: var(--text-xs, 0.75rem); padding: 4px 10px; font-weight: 700;">
                    <i
                        class="fas {{ ($userRole ?? session('user.role')) === 'admin' ? 'fa-crown' : 'fa-id-badge' }} me-1"></i>
                    Mode {{ ($userRole ?? session('user.role')) === 'admin' ? 'Superadmin' : 'Tendik' }}
                </span>
                <span style="font-size: var(--text-base, 0.875rem); color: var(--text-color); font-weight: 600;">
                    Memantau Dashboard Guru: <strong class="text-primary">{{ $userName }}</strong>
                </span>
            </div>
            <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                @if (isset($allGtkList) && $allGtkList->isNotEmpty())
                    <form method="GET" action="{{ route('dashboard.guru') }}"
                        style="margin: 0; display: flex; align-items: center; gap: 8px;">
                        <label for="selectGtkPreview" style="font-size: var(--text-sm, 0.8125rem); color: var(--text-muted); margin: 0;">Pilih
                            Guru:</label>
                        <select id="selectGtkPreview" name="ptk_id" onchange="this.form.submit()" class="per-page-select"
                            style="font-size: var(--text-sm, 0.8125rem); min-width: 220px; padding: 5px 10px; border-radius: var(--radius-md, 8px); background: var(--card-bg, #1e293b); color: var(--text-color); border: 1px solid var(--border-color);">
                            @foreach ($allGtkList as $g)
                                <option value="{{ $g->ptk_id }}" {{ ($ptkId ?? null) === $g->ptk_id ? 'selected' : '' }}>
                                    {{ $g->nama }} {{ $g->nip ? '(' . $g->nip . ')' : '' }}
                                </option>
                            @endforeach
                        </select>
                    </form>
                @endif
                <a href="{{ route('dashboard.' . ($userRole ?? session('user.role', 'admin'))) }}" class="btn btn-outline"
                    style="padding: 6px 14px; font-size: var(--text-sm, 0.8125rem); border-radius: var(--radius-md, 8px);">
                    <i class="fas fa-arrow-left me-1"></i> Kembali ke Dashboard
                    {{ ucfirst($userRole ?? session('user.role', 'admin')) }}
                </a>
            </div>
        </div>
    @endif

    <!-- Welcome Banner (slider: sapaan + kartu ID + informasi sekolah) -->
    @php
        $kartuPegawaiId = $ptkId ?: ($gtk?->ptk_id ?? (session('user.ptk_id') ?: (session('user.pengguna_id') ?: session('user.username'))));
    @endphp
    <div class="dash-banner dash-banner-slider" data-dash-slider>
        <div class="dash-slider-track">
            <div class="dash-slide dash-slide-welcome is-active" data-slide>
                <div>
                    <span class="dash-banner-greeting">{{ $greeting }}</span>
                    <h2 class="dash-banner-name">
                        {{ $userName }}@if (!empty($mapelUtama) && $mapelUtama !== '-')<span class="dash-banner-meta"> &bull; {{ $mapelUtama }}</span>@endif
                    </h2>
                    <p class="dash-banner-desc">
                        Ringkasan jadwal mengajar, presensi kelas, dan aktivitas guru.
                    </p>
                    <div style="display: flex; align-items: center; gap: 6px; flex-wrap: wrap; margin-top: 6px;">
                        @if (!empty(session('user.nip', $gtk?->nip ?? null)))
                            <span class="badge badge-warning">NIP {{ session('user.nip', $gtk?->nip) }}</span>
                        @endif
                        @if (!empty($gtk?->status_kepegawaian_id_str))
                            <span class="badge badge-info">{{ $gtk?->status_kepegawaian_id_str }}</span>
                        @endif
                        <span class="badge badge-success">TA. {{ \App\Support\SemesterHelper::getActiveSemesterLabel() }}</span>
                    </div>
                </div>
                <div class="dash-banner-actions">
                    <a href="{{ route('dashboard.jadwal-pelajaran.index') }}" class="btn btn-outline"
                        style="width: 38px; height: 38px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: var(--radius-md, 8px); font-size: var(--text-md, 1rem); text-decoration: none;"
                        title="Jadwal Mengajar" aria-label="Jadwal Mengajar">
                        <i class="fas fa-calendar-days text-primary"></i>
                    </a>
                    @if (\App\Models\RolePermission::canAccess('guru', 'menu_presensi_mengajar'))
                        <a href="{{ route('dashboard.presensi-mengajar.index') }}" class="btn btn-primary"
                            style="width: 38px; height: 38px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: var(--radius-md, 8px); font-size: var(--text-md, 1rem); text-decoration: none;"
                            title="Catat Presensi Mengajar" aria-label="Catat Presensi Mengajar">
                            <i class="fas fa-calendar-check"></i>
                        </a>
                    @endif
                </div>
            </div>
            @if ($kartuPegawaiId)
                @include('partials.dash-slide-id', ['cardType' => 'pegawai', 'cardId' => $kartuPegawaiId])
            @endif
            @include('partials.dash-slide-info', ['infoRole' => $userRole ?? 'guru'])
        </div>
    </div>

    <!-- Stats Counter -->
    <div class="dash-stat-grid" style="grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));">
        <div class="dash-stat-card">
            <div class="dash-stat-icon" style="background: rgba(16,185,129,0.15); color: var(--success, #10b981);">
                <i class="fas fa-calendar-days"></i>
            </div>
            <div class="dash-stat-info">
                <div class="dash-stat-value" style="color: var(--success, #10b981);">{{ $stats['hari_efektif_bulan_ini'] ?? 0 }} Hari
                </div>
                <div class="dash-stat-label">HEB Bulan Ini (Jalan: {{ $stats['hari_efektif_berjalan'] ?? 0 }})</div>
            </div>
        </div>

        <div class="dash-stat-card">
            <div class="dash-stat-icon" style="background: rgba(99,102,241,0.15); color: var(--primary);">
                <i class="fas fa-clock"></i>
            </div>
            <div class="dash-stat-info">
                <div class="dash-stat-value">{{ $stats['total_jam_ajar'] }} JP</div>
                <div class="dash-stat-label">Beban Ajar Mingguan</div>
            </div>
        </div>

        <div class="dash-stat-card">
            <div class="dash-stat-icon" style="background: rgba(14,165,233,0.15); color: #0ea5e9;">
                <i class="fas fa-chalkboard"></i>
            </div>
            <div class="dash-stat-info">
                <div class="dash-stat-value">{{ $stats['kelas_diampu'] }} Kelas</div>
                <div class="dash-stat-label">Rombel Diampu</div>
            </div>
        </div>

        <div class="dash-stat-card">
            <div class="dash-stat-icon" style="background: rgba(6,182,212,0.15); color: var(--accent);">
                <i class="fas fa-users-viewfinder"></i>
            </div>
            <div class="dash-stat-info">
                <div class="dash-stat-value">{{ $stats['total_peserta_didik'] }}</div>
                <div class="dash-stat-label">Peserta Didik Terdaftar</div>
            </div>
        </div>
    </div>





    {{-- Nomor Surat Masuk & Keluar Terakhir + Akses Pengajuan Surat --}}
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 14px; margin-bottom: 20px;">
        <div class="card" style="padding: 14px 18px; border-radius: var(--radius-lg, 12px); display: flex; align-items: center; gap: 12px;">
            <div style="width: 42px; height: 42px; border-radius: var(--radius-lg, 12px); background: rgba(59,130,246,0.15); color: #2563eb; display: flex; align-items: center; justify-content: center; font-size: var(--text-xl, 1.25rem); flex-shrink: 0;">
                <i class="fas fa-inbox"></i>
            </div>
            <div style="min-width: 0;">
                <div style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted); font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px;">
                    No. Surat Masuk Terakhir
                </div>
                <div style="font-size: var(--text-md, 1rem); font-weight: 800; color: var(--primary-hover, #2563eb); font-family: monospace; overflow-wrap: anywhere;">
                    {{ $stats['no_surat_masuk_terakhir'] ?? '-' }}
                </div>
            </div>
        </div>
        <div class="card" style="padding: 14px 18px; border-radius: var(--radius-lg, 12px); display: flex; align-items: center; gap: 12px;">
            <div style="width: 42px; height: 42px; border-radius: var(--radius-lg, 12px); background: rgba(16,185,129,0.15); color: var(--success, #10b981); display: flex; align-items: center; justify-content: center; font-size: var(--text-xl, 1.25rem); flex-shrink: 0;">
                <i class="fas fa-paper-plane"></i>
            </div>
            <div style="min-width: 0;">
                <div style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted); font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px;">
                    No. Surat Keluar Terakhir
                </div>
                <div style="font-size: var(--text-md, 1rem); font-weight: 800; color: var(--success, #10b981); font-family: monospace; overflow-wrap: anywhere;">
                    {{ $stats['no_surat_keluar_terakhir'] ?? '-' }}
                </div>
            </div>
        </div>
        <a href="{{ route('dashboard.persuratan.pengajuan.index') }}" class="card"
            style="padding: 14px 18px; border-radius: var(--radius-lg, 12px); display: flex; align-items: center; gap: 12px; text-decoration: none;">
            <div style="width: 42px; height: 42px; border-radius: var(--radius-lg, 12px); background: rgba(99,102,241,0.15); color: var(--primary); display: flex; align-items: center; justify-content: center; font-size: var(--text-xl, 1.25rem); flex-shrink: 0;">
                <i class="fas fa-file-circle-plus"></i>
            </div>
            <div style="min-width: 0;">
                <div style="font-size: var(--text-md, 1rem); font-weight: 700; color: var(--text-color);">Pengajuan Pembuatan Surat</div>
                <div style="font-size: var(--text-sm, 0.8125rem); color: var(--text-muted);">Ajukan permintaan surat ke administrasi persuratan</div>
            </div>
        </a>
    </div>

    @php
        $isLiburHariIni = ($statusHariIni['is_libur'] ?? false) || ($statusHariIni['libur_gtk'] ?? false);
    @endphp
    @if ($isLiburHariIni || !empty($agendaHariIni))
        <!-- Banner Peringatan / Info Kalender Pendidikan Hari Ini -->
        <div class="card"
            style="padding: 12px 18px; margin-bottom: 20px; border-radius: var(--radius-lg, 12px); border: 1px solid {{ $isLiburHariIni ? 'rgba(239,68,68,0.3)' : 'rgba(99,102,241,0.3)' }}; background: {{ $isLiburHariIni ? 'rgba(239,68,68,0.06)' : 'rgba(99,102,241,0.06)' }}; display: flex; align-items: center; justify-content: space-between; gap: 14px; flex-wrap: wrap;">
            <div style="display: flex; align-items: center; gap: 12px;">
                <div
                    style="width: 38px; height: 38px; border-radius: var(--radius-lg, 12px); background: {{ $isLiburHariIni ? 'rgba(239,68,68,0.15)' : 'rgba(99,102,241,0.15)' }}; color: {{ $isLiburHariIni ? '#ef4444' : 'var(--primary)' }}; display: flex; align-items: center; justify-content: center; font-size: var(--text-lg, 1.125rem); flex-shrink: 0;">
                    <i class="fas {{ $isLiburHariIni ? 'fa-umbrella-beach' : 'fa-calendar-star' }}"></i>
                </div>
                <div>
                    <div style="font-size: var(--text-base, 0.875rem); font-weight: 700; color: var(--text-color);">
                        @if ($isLiburHariIni)
                            <span style="color: var(--danger, #ef4444);">Perhatian: Hari Ini Libur Sekolah</span>
                            <span class="badge"
                                style="background: var(--danger, #ef4444); color: #fff; font-size: var(--text-xs, 0.75rem); padding: 2px 7px; margin-left: 6px;">KBM
                                Off</span>
                        @else
                            <span style="color: var(--primary);">Agenda Khusus Kalender Pendidikan</span>
                        @endif
                    </div>
                    <div style="font-size: var(--text-sm, 0.8125rem); color: var(--text-muted); margin-top: 2px;">
                        @if (!empty($agendaHariIni))
                            <strong>{{ $agendaHariIni->nama_agenda }}</strong>
                            @if ($agendaHariIni->keterangan)
                                &mdash; {{ $agendaHariIni->keterangan }}
                            @endif
                        @else
                            {{ $statusHariIni['keterangan'] ?? 'Kegiatan KBM reguler disesuaikan dengan kalender pendidikan.' }}
                        @endif
                    </div>
                </div>
            </div>
            <div>
                <a href="{{ route('dashboard.kalender-pendidikan.index') }}" class="btn btn-outline"
                    style="padding: 6px 12px; font-size: var(--text-sm, 0.8125rem);">
                    <i class="fas fa-calendar-alt me-1"></i> Detail Kalender
                </a>
            </div>
        </div>
    @endif

    <!-- Schedule Today -->
    <div class="card">
        <div
            style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 10px;">
            <h3 style="font-size: var(--text-lg, 1.125rem); font-weight: 700; color: var(--text-color); margin: 0;">
                <i class="fas fa-calendar-day text-success"></i> Jadwal Mengajar Hari Ini
            </h3>
            <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                <span style="font-size: var(--text-sm, 0.8125rem); color: var(--text-muted);"><i class="fas fa-calendar"></i>
                    {{ date('l, d F Y') }}</span>
                <a href="{{ route('dashboard.jadwal-pelajaran.index') }}" class="btn btn-outline"
                    style="padding: 5px 12px; font-size: var(--text-sm, 0.8125rem); text-decoration: none; border-radius: var(--radius-md, 8px);">
                    <i class="fas fa-calendar-days me-1"></i> Semua Jadwal
                </a>
            </div>
        </div>

        @if (empty($isJadwalDiberlakukan))
            <div
                style="text-align: center; padding: 26px 16px; background: rgba(245,158,11,0.06); border: 1.5px dashed rgba(245,158,11,0.3); border-radius: var(--radius-lg, 12px); margin-bottom: 12px;">
                <i class="fas fa-clock"
                    style="font-size: var(--text-3xl, 1.875rem); color: var(--warning, #f59e0b); margin-bottom: 8px; display: block; opacity: 0.85;"></i>
                <h4 style="font-size: var(--text-md, 1rem); font-weight: 700; color: var(--warning, #f59e0b); margin-bottom: 4px;">Jadwal KBM Masih
                    Berstatus Draft</h4>
                <p
                    style="color: var(--text-muted); font-size: var(--text-sm, 0.8125rem); margin: 0; max-width: 520px; display: inline-block;">
                    Jadwal KBM semester ini sedang dalam tahap penyusunan dan finalisasi oleh Tim Kurikulum. Jadwal mengajar
                    harian Anda akan tampil otomatis di sini setelah resmi diberlakukan.
                </p>
            </div>
        @elseif (empty($jadwal_hari_ini) || count($jadwal_hari_ini) === 0)
            <div
                style="text-align: center; padding: 30px 16px; background: rgba(255,255,255,0.02); border: 1px dashed var(--border-color); border-radius: var(--radius-lg, 12px); margin-bottom: 12px;">
                <i class="fas fa-mug-hot"
                    style="font-size: var(--text-3xl, 1.875rem); color: var(--primary); margin-bottom: 8px; display: block; opacity: 0.85;"></i>
                <h4 style="font-size: var(--text-md, 1rem); font-weight: 700; color: var(--text-color); margin-bottom: 4px;">Tidak Ada
                    Jadwal Mengajar Hari Ini</h4>
                <p
                    style="color: var(--text-muted); font-size: var(--text-sm, 0.8125rem); margin: 0; max-width: 540px; display: inline-block;">
                    Anda tidak memiliki jadwal tatap muka/mengajar di kelas pada hari {{ $hariIni ?? 'ini' }}. Manfaatkan
                    waktu untuk evaluasi pembelajaran, pembuatan perangkat ajar, atau kegiatan tugas tambahan.
                </p>
            </div>
        @else
            <!-- Desktop Table View -->
            <div class="d-none d-md-block" style="overflow-x: auto;">
                <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: var(--text-base, 0.875rem);">
                    <thead>
                        <tr style="border-bottom: 1px solid var(--border-color); color: var(--text-muted);">
                            <th style="padding: 12px 14px;">Waktu</th>
                            <th style="padding: 12px 14px;">Rombel / Kelas</th>
                            <th style="padding: 12px 14px;">Materi / Mapel</th>
                            <th style="padding: 12px 14px;">Ruangan</th>
                            <th style="padding: 12px 14px;">Status</th>
                            <th style="padding: 12px 14px; text-align: right;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($jadwal_hari_ini as $j)
                            <tr style="border-bottom: 1px solid rgba(255,255,255,0.04);">
                                <td
                                    style="padding: 14px; font-weight: 700; color: var(--text-color); white-space: nowrap;">
                                    {{ $j['jam'] }}</td>
                                <td style="padding: 14px;"><span
                                        style="background: rgba(99,102,241,0.1); color: var(--primary); padding: 4px 10px; border-radius: var(--radius-sm, 6px); font-weight: 600;">{{ $j['kelas'] }}</span>
                                </td>
                                <td style="padding: 14px; color: var(--text-color);">{{ $j['mapel'] }}</td>
                                <td style="padding: 14px; color: var(--text-muted);"><i class="fas fa-location-dot"></i>
                                    {{ $j['ruang'] }}</td>
                                <td style="padding: 14px;">
                                    @if ($j['status'] === 'Berlangsung')
                                        <span
                                            style="background: rgba(16,185,129,0.15); color: var(--success, #10b981); padding: 4px 10px; border-radius: var(--radius-sm, 6px); font-weight: 600; font-size: var(--text-sm, 0.8125rem);">
                                            <i class="fas fa-spinner fa-spin"></i> {{ $j['status'] }}
                                        </span>
                                    @elseif ($j['status'] === 'Selesai')
                                        <span
                                            style="background: rgba(100,116,139,0.15); color: var(--text-muted, #94a3b8); padding: 4px 10px; border-radius: var(--radius-sm, 6px); font-size: var(--text-sm, 0.8125rem);">
                                            <i class="fas fa-check"></i> {{ $j['status'] }}
                                        </span>
                                    @else
                                        <span
                                            style="background: rgba(255,255,255,0.05); color: var(--text-muted); padding: 4px 10px; border-radius: var(--radius-sm, 6px); font-size: var(--text-sm, 0.8125rem);">
                                            {{ $j['status'] }}
                                        </span>
                                    @endif
                                </td>
                                <td style="padding: 14px; text-align: right; white-space: nowrap;">
                                    <div style="display: inline-flex; gap: 6px;">
                                        @if (\App\Models\RolePermission::canAccess('guru', 'menu_presensi_mengajar'))
                                            <a href="{{ route('dashboard.presensi-mengajar.index') }}"
                                                class="btn btn-primary" style="padding: 6px 10px; font-size: var(--text-sm, 0.8125rem);"
                                                title="Presensi Mengajar">
                                                <i class="fas fa-clipboard-user"></i> Presensi
                                            </a>
                                        @endif
                                        @if (\App\Models\RolePermission::canAccess('guru', 'menu_agenda_kbm'))
                                            <a href="{{ route('dashboard.agenda-kbm.index') }}" class="btn btn-outline"
                                                style="padding: 6px 10px; font-size: var(--text-sm, 0.8125rem);" title="Jurnal KBM">
                                                <i class="fas fa-pen-to-square"></i> Jurnal
                                            </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <!-- Mobile Card List View -->
            <div class="d-md-none" style="display: flex; flex-direction: column; gap: 12px;">
                @foreach ($jadwal_hari_ini as $j)
                    <div
                        style="background: rgba(255,255,255,0.02); border: 1px solid var(--border-color); border-radius: var(--radius-lg, 12px); padding: 14px; display: flex; flex-direction: column; gap: 10px;">
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <span style="font-weight: 700; color: var(--text-color); font-size: var(--text-base, 0.875rem);">
                                <i class="fas fa-clock text-primary"></i> {{ $j['jam'] }}
                            </span>
                            @if ($j['status'] === 'Berlangsung')
                                <span
                                    style="background: rgba(16,185,129,0.15); color: var(--success, #10b981); padding: 3px 8px; border-radius: var(--radius-sm, 6px); font-weight: 600; font-size: var(--text-xs, 0.75rem);">
                                    <i class="fas fa-spinner fa-spin"></i> {{ $j['status'] }}
                                </span>
                            @elseif ($j['status'] === 'Selesai')
                                <span
                                    style="background: rgba(100,116,139,0.15); color: var(--text-muted, #94a3b8); padding: 3px 8px; border-radius: var(--radius-sm, 6px); font-size: var(--text-xs, 0.75rem);">
                                    <i class="fas fa-check"></i> {{ $j['status'] }}
                                </span>
                            @else
                                <span
                                    style="background: rgba(255,255,255,0.05); color: var(--text-muted); padding: 3px 8px; border-radius: var(--radius-sm, 6px); font-size: var(--text-xs, 0.75rem);">
                                    {{ $j['status'] }}
                                </span>
                            @endif
                        </div>

                        <div>
                            <div style="font-weight: 700; color: var(--text-color); font-size: var(--text-md, 1rem);">
                                {{ $j['mapel'] }}
                            </div>
                            <div
                                style="display: flex; align-items: center; gap: 10px; margin-top: 4px; font-size: var(--text-sm, 0.8125rem); color: var(--text-muted);">
                                <span
                                    style="background: rgba(99,102,241,0.1); color: var(--primary); padding: 2px 6px; border-radius: var(--radius-xs, 4px); font-weight: 600;">{{ $j['kelas'] }}</span>
                                <span><i class="fas fa-location-dot"></i> {{ $j['ruang'] }}</span>
                            </div>
                        </div>

                        <div style="display: flex; gap: 8px; margin-top: 2px;">
                            @if (\App\Models\RolePermission::canAccess('guru', 'menu_presensi_mengajar'))
                                <a href="{{ route('dashboard.presensi-mengajar.index') }}" class="btn btn-primary"
                                    style="flex: 1; justify-content: center; padding: 8px 10px; font-size: var(--text-sm, 0.8125rem);">
                                    <i class="fas fa-clipboard-user"></i> Presensi
                                </a>
                            @endif
                            @if (\App\Models\RolePermission::canAccess('guru', 'menu_agenda_kbm'))
                                <a href="{{ route('dashboard.agenda-kbm.index') }}" class="btn btn-outline"
                                    style="flex: 1; justify-content: center; padding: 8px 10px; font-size: var(--text-sm, 0.8125rem);">
                                    <i class="fas fa-pen-to-square"></i> Jurnal KBM
                                </a>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
    <!-- Modal Pratinjau Kartu Pegawai Digital (Layar Penuh, Swipeable) -->
    @include('kartu-pegawai.modal-fullscreen')
@endsection
