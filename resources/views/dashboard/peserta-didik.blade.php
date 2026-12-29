@extends('layouts.dashboard')

@section('title', 'Peserta Didik Dashboard — Sistem Aplikasi Edukasi (SAE)')
@section('dash_title', 'Portal Peserta Didik')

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
    @endphp
    @php
        $isViewingAsSuperadmin = ($userRole ?? session('user.role')) === 'admin';
        $displayPdName = $pd->nama ?? ($userName ?? session('user.name', 'Peserta Didik'));
    @endphp

    @if ($isViewingAsSuperadmin)
        <!-- Banner Mode Superadmin: Pemantauan Dashboard Siswa -->
        <div class="dash-banner superadmin-banner"
            style="margin-bottom: 16px; padding: 12px 20px; background: linear-gradient(135deg, rgba(99, 102, 241, 0.12) 0%, rgba(6, 182, 212, 0.08) 100%); border: 1px solid rgba(99, 102, 241, 0.3); border-radius: var(--radius-lg, 12px); display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px;">
            <div style="display: flex; align-items: center; gap: 10px;">
                <span class="badge badge-primary" style="font-size: var(--text-xs, 0.75rem); padding: 4px 10px; font-weight: 700;">
                    <i class="fas fa-crown me-1"></i> Mode Superadmin
                </span>
                <span style="font-size: var(--text-base, 0.875rem); color: var(--text-color); font-weight: 600;">
                    Memantau Dashboard Siswa: <strong class="text-primary">{{ $displayPdName }}</strong>
                </span>
            </div>
            <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                @if (isset($allPdList) && $allPdList->isNotEmpty())
                    <form method="GET" action="{{ route('dashboard.peserta-didik') }}"
                        style="margin: 0; display: flex; align-items: center; gap: 8px;">
                        <label for="selectPdPreview" style="font-size: var(--text-sm, 0.8125rem); color: var(--text-muted); margin: 0;">Pilih
                            Siswa:</label>
                        <select id="selectPdPreview" name="peserta_didik_id" onchange="this.form.submit()"
                            class="per-page-select"
                            style="font-size: var(--text-sm, 0.8125rem); min-width: 220px; padding: 5px 10px; border-radius: var(--radius-md, 8px); background: var(--card-bg, #1e293b); color: var(--text-color); border: 1px solid var(--border-color);">
                            @foreach ($allPdList as $s)
                                <option value="{{ $s->peserta_didik_id }}"
                                    {{ ($pd->peserta_didik_id ?? null) === $s->peserta_didik_id ? 'selected' : '' }}>
                                    {{ $s->nama }} ({{ $s->nama_rombel ?: $s->nisn }})
                                </option>
                            @endforeach
                        </select>
                    </form>
                @endif
                <a href="{{ route('dashboard.admin') }}" class="btn btn-outline"
                    style="padding: 6px 14px; font-size: var(--text-sm, 0.8125rem); border-radius: var(--radius-md, 8px);">
                    <i class="fas fa-arrow-left me-1"></i> Kembali ke Dashboard Admin
                </a>
            </div>
        </div>
    @endif

    <!-- Welcome Banner (slider: sapaan + kartu pelajar + informasi sekolah) -->
    @php
        $currentNisn = $pd->nisn ?? session('user.nisn');
        $kelasSiswa = session('user.kelas', $pd->nama_rombel ?? 'XII RPL 1');
    @endphp
    <div class="dash-banner dash-banner-slider" data-dash-slider>
        <div class="dash-slider-track">
            <div class="dash-slide dash-slide-welcome is-active" data-slide>
                <div>
                    <span class="dash-banner-greeting">{{ $greeting }}</span>
                    <h2 class="dash-banner-name">
                        {{ $displayPdName }}@if ($kelasSiswa)<span class="dash-banner-meta"> &bull; {{ $kelasSiswa }}</span>@endif
                    </h2>
                    <p class="dash-banner-desc">
                        Ringkasan presensi, nilai, dan info akademik Anda.
                    </p>
                    <div style="display: flex; align-items: center; gap: 6px; flex-wrap: wrap; margin-top: 6px;">
                        @if ($currentNisn)
                            <button type="button" class="btn-copy-nisn badge badge-info" data-nisn="{{ $currentNisn }}"
                                title="NISN — klik untuk salin"
                                style="cursor: pointer; font-family: var(--font-family-mono, monospace); border-style: dashed;">
                                <span class="nisn-text">NISN {{ $currentNisn }}</span>
                            </button>
                        @endif
                        <span class="badge badge-success">Aktif</span>
                        <span class="badge badge-primary">TA. {{ \App\Support\SemesterHelper::getActiveSemesterLabel() }}</span>
                    </div>
                </div>
            </div>
            @if ($currentNisn)
                @include('partials.dash-slide-id', ['cardType' => 'pelajar', 'cardId' => $currentNisn])
            @endif
            @include('partials.dash-slide-info', ['infoRole' => $userRole ?? 'peserta_didik'])
        </div>
    </div>

    @if ($presensiWidget['berlakukanMandiri'])
    <!-- Kartu Utama: Presensi Mandiri (5 kondisi warna) -->
    <div class="pd-presensi-hero" id="pdPresensi" data-state="gray"
        data-aktif="{{ $presensiWidget['aktif'] ? '1' : '0' }}"
        data-libur="{{ $presensiWidget['libur'] ? '1' : '0' }}"
        data-alasan-libur="{{ $presensiWidget['alasanLibur'] }}"
        data-can-submit="{{ $presensiWidget['canSubmit'] ? '1' : '0' }}"
        data-require-camera="{{ $presensiWidget['requireCamera'] ? '1' : '0' }}"
        data-require-location="{{ $presensiWidget['requireLocation'] ? '1' : '0' }}"
        data-lat="{{ $presensiWidget['latitude'] ?? '' }}"
        data-lon="{{ $presensiWidget['longitude'] ?? '' }}"
        data-radius="{{ $presensiWidget['radius'] }}"
        data-jam-masuk-mulai="{{ $presensiWidget['jamMasukMulai'] }}"
        data-jam-masuk-selesai="{{ $presensiWidget['jamMasukSelesai'] }}"
        data-jam-pulang-mulai="{{ $presensiWidget['jamPulangMulai'] }}"
        data-toleransi="{{ $presensiWidget['toleransi'] }}"
        data-sudah-masuk="{{ $presensiWidget['sudahMasuk'] ?? '' }}"
        data-sudah-pulang="{{ $presensiWidget['sudahPulang'] ?? '' }}"
        data-store-url="{{ $presensiWidget['storeUrl'] }}">

        <div class="pd-presensi-head">
            <h3 class="pd-presensi-title"><i class="fas fa-clock-rotate-left me-1"></i> Presensi Mandiri</h3>
            <div class="pd-presensi-now">
                <span class="pd-presensi-clock" id="pdPresensiClock">--:--:--</span>
                <span class="pd-presensi-date" id="pdPresensiDate">--</span>
            </div>
        </div>

        <div class="pd-presensi-btn-wrap">
            <button type="button" class="pd-presensi-btn" id="pdPresensiBtn"
                aria-label="Presensi mandiri" title="Presensi mandiri">
                <i class="fas fa-bell" aria-hidden="true"></i>
            </button>
        </div>

        <p class="pd-presensi-state" id="pdPresensiState" aria-live="polite">Memuat status presensi...</p>
        <p class="pd-presensi-hint" id="pdPresensiHint">Mendeteksi waktu, izin, dan lokasi.</p>

        <div class="pd-presensi-meta">
            <span><i class="fas fa-door-open"></i> Masuk {{ $presensiWidget['jamMasukMulai'] }}–{{ $presensiWidget['jamMasukSelesai'] }}</span>
            <span><i class="fas fa-right-from-bracket"></i> Pulang {{ $presensiWidget['jamPulangMulai'] }}</span>
            @if ($presensiWidget['latitude'] !== null && $presensiWidget['longitude'] !== null)
                <span><i class="fas fa-location-dot"></i> Radius {{ $presensiWidget['radius'] }} m</span>
            @endif
            @if ($presensiWidget['sudahMasuk'])
                <span><i class="fas fa-circle-check"></i> Masuk {{ $presensiWidget['sudahMasuk'] }}</span>
            @endif
            @if ($presensiWidget['sudahPulang'])
                <span><i class="fas fa-circle-check"></i> Pulang {{ $presensiWidget['sudahPulang'] }}</span>
            @endif
        </div>
    </div>

    <!-- Modal Kamera Selfie Presensi -->
    <div class="pd-modal" id="pdPresensiModal" role="dialog" aria-modal="true"
        aria-labelledby="pdPresensiModalTitle" hidden>
        <div class="pd-modal-dialog">
            <div class="pd-modal-head">
                <h3 class="pd-modal-title" id="pdPresensiModalTitle">Presensi Mandiri</h3>
                <button type="button" class="pd-modal-close" id="pdPresensiClose" title="Tutup" aria-label="Tutup">
                    <i class="fas fa-xmark"></i>
                </button>
            </div>
            <div class="pd-modal-now">
                <span class="pd-modal-clock" id="pdPresensiModalClock">--:--:--</span>
                <span class="pd-modal-date" id="pdPresensiModalDate">--</span>
            </div>
            <div class="pd-modal-alert" id="pdPresensiAlert" role="alert"></div>
            <div class="pd-modal-lokasi" id="pdPresensiLokasi">Mendeteksi lokasi...</div>
            <div class="pd-modal-camera">
                <video id="pdPresensiVideo" autoplay playsinline muted></video>
                <img id="pdPresensiPreview" alt="Pratinjau foto presensi">
                <div class="pd-modal-placeholder" id="pdPresensiPlaceholder">
                    <i class="fas fa-camera"></i>
                    <span>Menyiapkan kamera...</span>
                </div>
            </div>
            <div class="pd-modal-actions">
                <button type="button" class="pd-modal-shutter" id="pdPresensiAmbil" style="display: none;"
                    aria-label="Ambil foto dan kirim presensi" title="Ambil foto &amp; kirim presensi">
                    <i class="fas fa-camera" aria-hidden="true"></i>
                </button>
            </div>
        </div>
    </div>
    @endif

    <!-- Stats Counter: Ring Chart -->
    <div class="dash-stat-grid pd-ring-grid">
        @foreach ($statRings as $ring)
            <div class="dash-stat-card pd-ring-card">
                <div class="pd-ring" style="--pd-pct: {{ $ring['pct'] }}; --pd-ring-color: {{ $ring['warna'] }};"
                    role="img" aria-label="{{ $ring['label'] }}: {{ $ring['nilai'] }}">
                    <span class="pd-ring-body">
                        <span class="pd-ring-value">{{ $ring['nilai'] }}</span>
                        @if ($ring['sub'] !== '')
                            <span class="pd-ring-sub">{{ $ring['sub'] }}</span>
                        @endif
                    </span>
                </div>
                <div class="pd-ring-label">{{ $ring['label'] }}</div>
            </div>
        @endforeach
    </div>

    @if (!empty($pipTerdaftar))
        <!-- Akses Cepat: Riwayat & Laporan Dana PIP -->
        <div class="card"
            style="margin-bottom: 20px; display: flex; align-items: center; justify-content: space-between; gap: 14px; flex-wrap: wrap; border-left: 4px solid var(--success, #10b981);">
            <div style="display: flex; align-items: center; gap: 12px; min-width: 0;">
                <div
                    style="width: 42px; height: 42px; border-radius: var(--radius-lg, 12px); background: rgba(16,185,129,0.15); color: var(--success, #10b981); display: flex; align-items: center; justify-content: center; font-size: var(--text-xl, 1.25rem); flex-shrink: 0;">
                    <i class="fas fa-hand-holding-dollar"></i>
                </div>
                <div style="min-width: 0;">
                    <div style="font-weight: 800; color: var(--text-color);">Riwayat PIP &amp; Laporan Penggunaan Dana</div>
                    <div style="font-size: var(--text-sm, 0.8125rem); color: var(--text-muted);">
                        Lihat SK PIP kamu dan laporkan penggunaan dana beserta buktinya.
                    </div>
                </div>
            </div>
            <a href="{{ route('dashboard.pip-siswa.index') }}" class="btn btn-primary">
                <i class="fas fa-arrow-right me-1"></i> Buka PIP Saya
            </a>
        </div>
    @endif

    <!-- 2 Columns: Attendance History & Schedule -->
    <div class="dash-grid-2">
        <!-- Recent Attendance -->
        @if (\App\Models\RolePermission::canAccess('peserta_didik', 'menu_riwayat_rfid'))
            <div class="card" style="margin-bottom: 0;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 18px;">
                    <h3 style="font-size: var(--text-lg, 1.125rem); font-weight: 700; color: var(--text-color);">
                        <i class="fas fa-id-card-clip text-accent"></i> Riwayat Tap Presensi Terakhir
                    </h3>
                    <span style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted);">RFID Live</span>
                </div>

                <div style="overflow-x: auto;">
                    <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: var(--text-base, 0.875rem);">
                        <thead>
                            <tr style="border-bottom: 1px solid var(--border-color); color: var(--text-muted);">
                                <th style="padding: 10px;">Tanggal</th>
                                <th style="padding: 10px;">Masuk</th>
                                <th style="padding: 10px;">Pulang</th>
                                <th style="padding: 10px;">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($presensi_terakhir as $p)
                                <tr style="border-bottom: 1px solid rgba(255,255,255,0.03);">
                                    <td style="padding: 10px; font-weight: 600; color: var(--text-color);">
                                        {{ $p['tanggal'] }}
                                    </td>
                                    <td style="padding: 10px; color: var(--success, #10b981); font-family: monospace; font-weight: 600;">
                                        {{ $p['jam_masuk'] }}</td>
                                    <td style="padding: 10px; color: var(--text-muted); font-family: monospace;">
                                        {{ $p['jam_pulang'] }}</td>
                                    <td style="padding: 10px;">
                                        <span
                                            style="background: {{ $p['badge_bg'] ?? 'rgba(16,185,129,0.15)' }}; color: {{ $p['badge_color'] ?? 'var(--success, #10b981)' }}; padding: 2px 8px; border-radius: var(--radius-sm, 6px); font-size: var(--text-xs, 0.75rem); font-weight: 700; display: inline-block;">
                                            {{ $p['status'] }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4"
                                        style="text-align: center; padding: 24px 10px; color: var(--text-muted); font-size: var(--text-sm, 0.8125rem);">
                                        <i class="fas fa-id-card mb-2"
                                            style="font-size: var(--text-2xl, 1.5rem); opacity: 0.35; display: block;"></i>
                                        Belum ada riwayat tap presensi tercatat.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        <!-- Today's Schedule -->
        @if (\App\Models\RolePermission::canAccess('peserta_didik', 'menu_jadwal_pelajaran'))
            <div class="card" style="margin-bottom: 0;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 18px;">
                    <h3 style="font-size: var(--text-lg, 1.125rem); font-weight: 700; color: var(--text-color);">
                        <i class="fas fa-book-bookmark text-primary"></i> Jadwal Pelajaran Hari Ini
                    </h3>
                    <span style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted);">{{ $pd->nama_rombel ?? 'Kelas' }}</span>
                </div>

                @if (empty($isJadwalDiberlakukan))
                    <div
                        style="text-align: center; padding: 24px 14px; background: rgba(245,158,11,0.06); border: 1.5px dashed rgba(245,158,11,0.3); border-radius: var(--radius-lg, 12px);">
                        <i class="fas fa-clock"
                            style="font-size: var(--text-3xl, 1.875rem); color: var(--warning, #f59e0b); margin-bottom: 6px; display: block; opacity: 0.85;"></i>
                        <h4 style="font-size: var(--text-base, 0.875rem); font-weight: 700; color: var(--warning, #f59e0b); margin-bottom: 4px;">Jadwal
                            Pelajaran Masih Draft</h4>
                        <p style="color: var(--text-muted); font-size: var(--text-sm, 0.8125rem); margin: 0;">
                            Jadwal KBM semester ini sedang disiapkan oleh pihak sekolah dan akan segera aktif.
                        </p>
                    </div>
                @elseif (empty($jadwal_pelajaran) || count($jadwal_pelajaran) === 0)
                    <div
                        style="text-align: center; padding: 26px 14px; background: rgba(255,255,255,0.02); border: 1px dashed var(--border-color); border-radius: var(--radius-lg, 12px);">
                        <i class="fas fa-calendar-check"
                            style="font-size: var(--text-3xl, 1.875rem); color: var(--primary); margin-bottom: 6px; display: block; opacity: 0.85;"></i>
                        <h4 style="font-size: var(--text-base, 0.875rem); font-weight: 700; color: var(--text-color); margin-bottom: 4px;">
                            Tidak Ada KBM Hari Ini</h4>
                        <p style="color: var(--text-muted); font-size: var(--text-sm, 0.8125rem); margin: 0;">
                            Tidak ada jadwal pelajaran tatap muka untuk kelas {{ $pd->nama_rombel ?? '' }} pada hari
                            {{ $hariIni ?? 'ini' }}.
                        </p>
                    </div>
                @else
                    <div style="display: flex; flex-direction: column; gap: 12px;">
                        @foreach ($jadwal_pelajaran as $jp)
                            <div
                                style="display: flex; align-items: flex-start; gap: 12px; padding: 12px; background: rgba(255,255,255,0.02); border: 1px solid var(--border-color); border-radius: var(--radius-lg, 12px);">
                                <div
                                    style="min-width: 90px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--accent); background: rgba(6,182,212,0.1); padding: 6px; border-radius: var(--radius-md, 8px); text-align: center;">
                                    {{ $jp['jam'] }}
                                </div>
                                <div style="flex: 1;">
                                    <div style="font-size: var(--text-base, 0.875rem); font-weight: 700; color: var(--text-color);">
                                        {{ $jp['mapel'] }}</div>
                                    <div style="font-size: var(--text-sm, 0.8125rem); color: var(--text-muted); margin-top: 2px;">
                                        <i class="fas fa-chalkboard-user"></i> {{ $jp['guru'] }} &bull; <i
                                            class="fas fa-location-dot"></i> {{ $jp['ruang'] }}
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        @endif
    </div>

    <!-- Modal Pratinjau Kartu Pelajar Digital Layar Penuh (Tanpa Frame Luar & Bisa Digeser) -->
    @include('kartu-pelajar.modal-fullscreen')
@endsection

@push('scripts')
    <script src="{{ asset('js/html2canvas.min.js') }}"></script>
    <script
        src="{{ asset('js/peserta-didik.js') }}?v={{ file_exists(public_path('js/peserta-didik.js')) ? filemtime(public_path('js/peserta-didik.js')) : time() }}">
    </script>
@endpush
