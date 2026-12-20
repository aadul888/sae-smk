@extends('layouts.dashboard')

@section('title', 'Kartu Pelajar Digital — SAE')
@section('dash_title', 'Kartu Pelajar Digital')

@push('styles')
    <link rel="stylesheet"
        href="{{ asset('css/kartu-pelajar-peserta-didik.css') }}?v={{ file_exists(public_path('css/kartu-pelajar-peserta-didik.css')) ? filemtime(public_path('css/kartu-pelajar-peserta-didik.css')) : time() }}">
@endpush

@section('content')
    @php
        $tab = request('tab', 'status');
        if (!in_array($tab, ['status', 'riwayat', 'garansi', 'panduan'], true)) {
            $tab = 'status';
        }

        $verifLabel =
            [
                'belum_upload' => 'Belum Upload Bukti',
                'menunggu' => 'Menunggu Verifikasi',
                'disetujui' => 'Disetujui (Lunas)',
                'ditolak' => 'Bukti Ditolak',
            ][$statusVerifikasi] ?? 'Belum Upload Bukti';

        $verifBadge =
            [
                'belum_upload' => 'badge-outline',
                'menunggu' => 'badge-warning',
                'disetujui' => 'badge-success',
                'ditolak' => 'badge-danger',
            ][$statusVerifikasi] ?? 'badge-outline';

        $metodeTersedia = $metodeTersedia ?? [];
        $metodeLabels = !empty($metodeTersedia)
            ? implode(' / ', array_values($metodeTersedia))
            : 'Belum ada metode pembayaran';
        $adaQris = array_key_exists('qris', $metodeTersedia);
        $adaTransfer = array_key_exists('transfer', $metodeTersedia);

        $alasanTidakBoleh = '';
        if (!$bolehAjukan) {
            if ($statusVerifikasi === 'menunggu') {
                $alasanTidakBoleh = 'Bukti pembayaran sedang menunggu verifikasi admin.';
            } elseif ($requestAktif) {
                $alasanTidakBoleh = 'Masih ada pengajuan yang sedang diproses admin.';
            } elseif (empty($metodeTersedia)) {
                $alasanTidakBoleh = 'Belum ada metode pembayaran yang tersedia. Hubungi admin sekolah.';
            }
        }

        $metodeLabel = $metodePembayaran
            ? \App\Models\KartuPelajarRequest::METODE_PEMBAYARAN[$metodePembayaran] ?? strtoupper($metodePembayaran)
            : '-';
    @endphp

    <!-- 1. Header Banner -->
    <div class="dash-banner">
        <div>
            <h2 style="font-size: var(--text-2xl, 1.5rem); font-weight: 800; color: var(--text-color); margin-bottom: 4px;">
                <i class="fas fa-address-card text-primary me-2"></i> Kartu Pelajar Digital
            </h2>
            <p style="color: var(--text-muted); font-size: var(--text-base, 0.875rem); margin: 0;">
                {{ $siswa->nama ?? '-' }} &bull; NISN {{ $siswa->nisn ?: '-' }} &bull; {{ $siswa->nama_rombel ?: '-' }}
            </p>
        </div>
        <div class="dash-banner-actions" style="display: flex; gap: 8px; align-items: center; flex-wrap: wrap;">
            <a href="{{ route('dashboard.peserta-didik.presensi.index') }}" class="btn btn-outline"
                style="width: 38px; height: 38px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: var(--radius-md, 8px); font-size: var(--text-md, 1rem); text-decoration: none;"
                title="Lihat Riwayat Presensi" aria-label="Lihat Riwayat Presensi">
                <i class="fas fa-calendar-check text-primary"></i>
            </a>
            <button type="button" id="btnBukaModalRequestKartu"
                class="btn btn-primary js-open-request-kartu"
                style="width: 38px; height: 38px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: var(--radius-md, 8px); font-size: var(--text-md, 1rem);"
                title="{{ $bolehAjukan ? 'Ajukan Request Cetak Kartu Pelajar' : $alasanTidakBoleh }}"
                aria-label="Ajukan Request Cetak Kartu Pelajar"
                @if (!$bolehAjukan) disabled @endif>
                <i class="fas fa-plus"></i>
            </button>
        </div>
    </div>

    <!-- 2. Statistik Ringkas -->
    <div class="dash-stat-grid" style="grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); margin-bottom: 20px;">
        <div class="dash-stat-card">
            <div class="dash-stat-icon" style="background: rgba(2,132,199,0.15); color: var(--accent, #0284c7);">
                <i class="fas fa-id-card"></i>
            </div>
            <div class="dash-stat-info">
                <div class="dash-stat-value" style="font-size: var(--text-xl, 1.25rem);">
                    {{ $statusCetak === 'sudah_cetak' ? 'Sudah Dicetak' : 'Belum Dicetak' }}
                </div>
                <div class="dash-stat-label">Status Kartu Pelajar</div>
            </div>
        </div>

        <div class="dash-stat-card">
            <div class="dash-stat-icon" style="background: rgba(16,185,129,0.15); color: var(--success, #10b981);">
                <i class="fas fa-money-bill-wave"></i>
            </div>
            <div class="dash-stat-info">
                <div class="dash-stat-value" style="font-size: var(--text-xl, 1.25rem);">
                    {{ $verifLabel }}
                </div>
                <div class="dash-stat-label">Status Pembayaran Portal</div>
            </div>
        </div>

        <div class="dash-stat-card">
            <div class="dash-stat-icon" style="background: rgba(139,92,246,0.15); color: var(--purple, #8b5cf6);">
                <i class="fas fa-shield-halved"></i>
            </div>
            <div class="dash-stat-info">
                <div class="dash-stat-value" style="font-size: var(--text-xl, 1.25rem);">
                    {{ $sisaFull }} / {{ $kuotaFull }} kali
                </div>
                <div class="dash-stat-label">Sisa Garansi Ganti Kartu Full</div>
            </div>
        </div>

        <div class="dash-stat-card">
            <div class="dash-stat-icon" style="background: rgba(245,158,11,0.15); color: var(--warning, #f59e0b);">
                <i class="fas fa-tags"></i>
            </div>
            <div class="dash-stat-info">
                <div class="dash-stat-value" style="font-size: var(--text-xl, 1.25rem);">
                    {{ $sisaStiker }} / {{ $kuotaStiker }} kali
                </div>
                <div class="dash-stat-label">Sisa Garansi Cetak Stiker</div>
            </div>
        </div>
    </div>

    <!-- 3. Navigasi Tab -->
    <div class="periode-nav-wrapper" style="margin-bottom: 16px;">
        <div class="periode-nav-desktop">
            <a href="{{ route('dashboard.peserta-didik.kartu-pelajar.index', ['tab' => 'status']) }}"
                class="periode-nav-tab {{ $tab === 'status' ? 'active' : '' }}">
                <i class="fas fa-circle-info"></i> Status &amp; Pengajuan
            </a>
            <a href="{{ route('dashboard.peserta-didik.kartu-pelajar.index', ['tab' => 'riwayat']) }}"
                class="periode-nav-tab {{ $tab === 'riwayat' ? 'active' : '' }}">
                <i class="fas fa-clock-rotate-left"></i> Riwayat Request
            </a>
            <a href="{{ route('dashboard.peserta-didik.kartu-pelajar.index', ['tab' => 'garansi']) }}"
                class="periode-nav-tab {{ $tab === 'garansi' ? 'active' : '' }}">
                <i class="fas fa-shield-halved"></i> Garansi
            </a>
            <a href="{{ route('dashboard.peserta-didik.kartu-pelajar.index', ['tab' => 'panduan']) }}"
                class="periode-nav-tab {{ $tab === 'panduan' ? 'active' : '' }}">
                <i class="fas fa-circle-question"></i> Panduan Pembayaran
            </a>
        </div>
        <div class="periode-nav-mobile">
            <div class="periode-mobile-select-box" style="margin-bottom: 0;">
                <label for="kpTabSelect"><i class="fas fa-address-card text-primary me-1"></i> Pilih Menu:</label>
                <select id="kpTabSelect" class="periode-mobile-select form-select">
                    <option value="{{ route('dashboard.peserta-didik.kartu-pelajar.index', ['tab' => 'status']) }}"
                        {{ $tab === 'status' ? 'selected' : '' }}>Status &amp; Pengajuan</option>
                    <option value="{{ route('dashboard.peserta-didik.kartu-pelajar.index', ['tab' => 'riwayat']) }}"
                        {{ $tab === 'riwayat' ? 'selected' : '' }}>Riwayat Request</option>
                    <option value="{{ route('dashboard.peserta-didik.kartu-pelajar.index', ['tab' => 'garansi']) }}"
                        {{ $tab === 'garansi' ? 'selected' : '' }}>Garansi</option>
                    <option value="{{ route('dashboard.peserta-didik.kartu-pelajar.index', ['tab' => 'panduan']) }}"
                        {{ $tab === 'panduan' ? 'selected' : '' }}>Panduan Pembayaran</option>
                </select>
            </div>
        </div>
    </div>

    <!-- 4. Kartu Konten / Datatable -->
    <div class="card datatable-card-wrapper" id="tableDataContainer">

        @if ($tab === 'status')
            <div class="datatable-toolbar">
                <div style="display: flex; flex-wrap: wrap; gap: 12px; justify-content: space-between; align-items: center;">
                    <div>
                        <h3 class="kp-section-title"><i class="fas fa-id-card text-primary"></i> Status Kartu Pelajar Saya</h3>
                        <div class="kp-subtext">Pantau status kartu, pembayaran, foto, dan pengajuan cetak Anda.</div>
                    </div>
                    <span class="badge {{ $verifBadge }}">{{ $verifLabel }}</span>
                </div>
            </div>

            @if ($requestAktif)
                <div class="kp-alert kp-alert-warning">
                    <i class="fas fa-hourglass-half mt-1"></i>
                    <div>
                        <strong>Pengajuan sedang diproses admin.</strong>
                        <div>Status request: {{ \App\Models\KartuPelajarRequest::STATUS[$requestAktif->status] ?? $requestAktif->status }}
                            &bull; Jenis: {{ \App\Models\KartuPelajarRequest::JENIS[$requestAktif->jenis_request] ?? $requestAktif->jenis_request }}
                        </div>
                    </div>
                </div>
            @endif

            @if ($statusVerifikasi === 'menunggu')
                <div class="kp-alert kp-alert-info">
                    <i class="fas fa-clock mt-1"></i>
                    <div>
                        <strong>Bukti pembayaran Anda sedang diverifikasi admin.</strong>
                        <div>Anda belum dapat mengajukan request baru sampai verifikasi pembayaran selesai.</div>
                        @if ($buktiPembayaranUrl)
                            <button type="button" class="kp-link js-preview-kartu mt-1"
                                data-url="{{ $buktiPembayaranUrl }}" data-title="Bukti Pembayaran Saya">
                                Lihat Bukti Pembayaran
                            </button>
                        @endif
                    </div>
                </div>
            @elseif ($statusVerifikasi === 'ditolak')
                <div class="kp-alert kp-alert-danger">
                    <i class="fas fa-circle-xmark mt-1"></i>
                    <div>
                        <strong>Bukti pembayaran ditolak admin.</strong>
                        @if (!empty($pembayaran?->catatan_verifikasi))
                            <div>Catatan: {{ $pembayaran->catatan_verifikasi }}</div>
                        @endif
                        <div>Silakan ajukan ulang dengan mengunggah bukti pembayaran QRIS / e-wallet yang benar.</div>
                    </div>
                </div>
            @elseif ($statusVerifikasi === 'disetujui' && $statusBayar === 'lunas')
                <div class="kp-alert kp-alert-success">
                    <i class="fas fa-circle-check mt-1"></i>
                    <div>
                        <strong>Pembayaran terverifikasi (LUNAS).</strong>
                        <div>Metode: {{ $metodeLabel }}{{ $metodeDetail ? ' — ' . $metodeDetail : '' }}.</div>
                    </div>
                </div>
            @endif

            <div class="kp-identity">
                @if ($fotoResmiUrl)
                    <img src="{{ $fotoResmiUrl }}" alt="Foto resmi {{ $siswa->nama ?? 'peserta didik' }}"
                        class="kp-photo">
                @else
                    <div class="kp-photo-placeholder" title="Foto resmi belum tersedia"
                        aria-label="Foto resmi belum tersedia">
                        <i class="fas fa-user-slash"></i>
                    </div>
                @endif
                <div style="flex: 1; min-width: 200px;">
                    <div class="kp-info-value">{{ $siswa->nama ?? '-' }}</div>
                    <div class="kp-subtext">NISN: {{ $siswa->nisn ?: '-' }} &bull; NIPD: {{ $siswa->nipd ?: '-' }}</div>
                    <div class="kp-subtext">
                        <i class="fas fa-graduation-cap me-1"></i>{{ $siswa->nama_rombel ?: '-' }}
                    </div>
                    <div class="kt-inline-meta kp-inline-meta">
                        @if ($punyaFotoResmi)
                            <span class="badge badge-success">Foto Resmi Tersedia</span>
                        @else
                            <span class="badge badge-warning">Foto Belum Ada — Wajib Unggah Saat Pengajuan</span>
                        @endif
                        @if ($fotoUsulanPending)
                            <span class="badge badge-warning">Foto Usulan Menunggu Verifikasi Admin</span>
                        @endif
                    </div>
                </div>
                @if ($fotoUsulanPendingUrl)
                    <button type="button" class="btn btn-outline btn-sm js-preview-kartu"
                        data-url="{{ $fotoUsulanPendingUrl }}" data-title="Foto Usulan (Menunggu Verifikasi)">
                        <i class="fas fa-image me-1"></i> Lihat Foto Usulan
                    </button>
                @endif
            </div>

            <div class="kp-info-grid">
                <div class="kp-info-box">
                    <div class="kp-info-label">Status Kartu Fisik</div>
                    <div class="kp-info-value">
                        <span class="badge {{ $statusCetak === 'sudah_cetak' ? 'badge-success' : 'badge-warning' }}">
                            {{ $statusCetak === 'sudah_cetak' ? 'Sudah Dicetak' : 'Belum Dicetak' }}
                        </span>
                    </div>
                    <div class="kp-info-desc">
                        @if ($tanggalCetak)
                            Dicetak: {{ \Carbon\Carbon::parse($tanggalCetak)->translatedFormat('d F Y H:i') }}
                        @else
                            Kartu fisik belum dicetak / masih menunggu antrean.
                        @endif
                    </div>
                </div>

                <div class="kp-info-box">
                    <div class="kp-info-label">Pembayaran</div>
                    <div class="kp-info-value">
                        {{ $statusBayar === 'lunas' ? 'Lunas' : 'Belum Bayar' }}
                        &mdash; Rp {{ number_format((int) ($pembayaran->nominal ?? $settings->biaya_standar), 0, ',', '.') }}
                    </div>
                    <div class="kp-info-desc">
                        Metode: {{ $metodeLabel }}{{ $metodeDetail ? ' (' . $metodeDetail . ')' : '' }}
                        @if ($tanggalBayar)
                            <br>Tanggal bayar: {{ \Carbon\Carbon::parse($tanggalBayar)->translatedFormat('d F Y') }}
                        @endif
                        @if (!empty($pembayaran?->catatan_verifikasi))
                            <br>Catatan verifikasi: {{ $pembayaran->catatan_verifikasi }}
                        @endif
                    </div>
                </div>

                <div class="kp-info-box">
                    <div class="kp-info-label">Garansi</div>
                    <div class="kp-info-value">
                        {{ $sisaFull }}x Ganti Kartu Full &bull; {{ $sisaStiker }}x Cetak Stiker
                    </div>
                    <div class="kp-info-desc">
                        Garansi hanya berlaku selama berstatus Peserta Didik Aktif dan kartu sudah dicetak.
                    </div>
                </div>

                <div class="kp-info-box">
                    <div class="kp-info-label">Pengajuan Cetak</div>
                    <div class="kp-info-value">
                        @if ($bolehAjukan)
                            Siap menerima pengajuan baru
                        @else
                            {{ $alasanTidakBoleh ?: 'Menunggu proses admin' }}
                        @endif
                    </div>
                    <div class="kp-info-desc">
                        Setiap pengajuan wajib melampirkan bukti pembayaran QRIS atau e-wallet (tanpa tunai).
                    </div>
                </div>
            </div>

            <div class="kp-actions-row">
                <button type="button" class="btn btn-primary js-open-request-kartu"
                    @if (!$bolehAjukan) disabled @endif
                    title="{{ $bolehAjukan ? 'Ajukan Request Cetak Kartu Pelajar' : $alasanTidakBoleh }}">
                    <i class="fas fa-plus-circle me-1"></i> Ajukan Request Cetak Kartu
                </button>
                <a href="{{ route('dashboard.peserta-didik.kartu-pelajar.index', ['tab' => 'panduan']) }}"
                    class="btn btn-outline">
                    <i class="fas fa-circle-question me-1"></i> Panduan Pembayaran
                </a>
            </div>
        @elseif ($tab === 'riwayat')
            <div class="datatable-toolbar">
                <div style="display: flex; flex-wrap: wrap; gap: 12px; justify-content: space-between; align-items: center;">
                    <div>
                        <h3 class="kp-section-title"><i class="fas fa-clock-rotate-left text-primary"></i> Riwayat Request Cetak</h3>
                        <div class="kp-subtext">Semua pengajuan cetak kartu pelajar Anda beserta status verifikasinya.</div>
                    </div>
                    <div class="live-search-wrap" style="height: 38px; max-width: 320px;">
                        <i class="fas fa-search search-icon"></i>
                        <input type="text" id="kpSearchRiwayat" placeholder="Cari jenis / status / alasan..."
                            aria-label="Cari riwayat request" autocomplete="off">
                    </div>
                </div>
            </div>

            <div class="table-responsive-stack kp-table-wrap">
                <table class="table table-pd" style="width: 100%; border-collapse: collapse; margin-bottom: 0;">
                    <thead>
                        <tr style="border-bottom: 1px solid var(--border-color);">
                            <th style="padding: 12px 14px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-align: center; width: 50px;">
                                No</th>
                            <th style="padding: 12px 14px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted);">
                                Tanggal</th>
                            <th style="padding: 12px 14px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted);">
                                Jenis &amp; Alasan</th>
                            <th style="padding: 12px 14px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted);">
                                Pembayaran</th>
                            <th style="padding: 12px 14px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted);">
                                Foto Usulan</th>
                            <th style="padding: 12px 14px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted);">
                                Status Request</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse (($requestList ?? []) as $ri => $item)
                            @php
                                $rqColor =
                                    [
                                        'menunggu' => 'badge-warning',
                                        'diproses' => 'badge-primary',
                                        'selesai' => 'badge-success',
                                        'ditolak' => 'badge-danger',
                                    ][$item->status] ?? 'badge-outline';
                                $fotoStatus = $item->foto_usulan_status ?? 'tidak_ada';
                                $fotoBadge =
                                    [
                                        'tidak_ada' => 'badge-outline',
                                        'menunggu' => 'badge-warning',
                                        'disetujui' => 'badge-success',
                                        'ditolak' => 'badge-danger',
                                    ][$fotoStatus] ?? 'badge-outline';
                                $sumberLabel = $item->sumber_request === 'portal' ? 'Portal Peserta Didik' : 'Admin';
                                $searchText = strtolower(
                                    ($item->jenis_request ?? '') .
                                        ' ' .
                                        ($item->status ?? '') .
                                        ' ' .
                                        ($item->alasan ?? '') .
                                        ' ' .
                                        ($sumberLabel ?? ''),
                                );
                            @endphp
                            <tr data-kp-search="{{ $searchText }}"
                                style="border-bottom: 1px solid var(--border-color);">
                                <td style="padding: 12px 14px; text-align: center; color: var(--text-muted);"
                                    data-label="No">{{ $requestList->firstItem() + $ri }}</td>
                                <td style="padding: 12px 14px;" data-label="Tanggal">
                                    <div class="kp-info-value" style="font-size: var(--text-sm, 0.8125rem);">
                                        {{ \Carbon\Carbon::parse($item->created_at)->translatedFormat('d M Y H:i') }}
                                    </div>
                                    <div class="kp-inline-meta">Sumber: {{ $sumberLabel }}</div>
                                </td>
                                <td style="padding: 12px 14px;" data-label="Jenis &amp; Alasan">
                                    <span class="badge badge-outline">
                                        {{ \App\Models\KartuPelajarRequest::JENIS[$item->jenis_request] ?? $item->jenis_request }}
                                    </span>
                                    @if ($item->alasan)
                                        <div class="kp-inline-meta">{{ $item->alasan }}</div>
                                    @endif
                                </td>
                                <td style="padding: 12px 14px;" data-label="Pembayaran">
                                    <span class="badge badge-outline">
                                        {{ \App\Models\KartuPelajarRequest::METODE_PEMBAYARAN[$item->metode_pembayaran] ?? strtoupper($item->metode_pembayaran ?: '-') }}
                                    </span>
                                </td>
                                <td style="padding: 12px 14px;" data-label="Foto Usulan">
                                    <span class="badge {{ $fotoBadge }}">
                                        {{ \App\Models\KartuPelajarRequest::FOTO_USULAN_STATUS[$fotoStatus] ?? $fotoStatus }}
                                    </span>
                                    @if ($item->foto_usulan_url)
                                        <div style="margin-top: 6px;">
                                            <button type="button" class="kp-link js-preview-kartu"
                                                data-url="{{ $item->foto_usulan_url }}"
                                                data-title="Foto Usulan Request #{{ $item->id }}">
                                                <i class="fas fa-image me-1"></i> Lihat Foto
                                            </button>
                                        </div>
                                    @endif
                                    @if (!empty($item->foto_usulan_catatan))
                                        <div class="kp-inline-meta">Catatan: {{ $item->foto_usulan_catatan }}</div>
                                    @endif
                                </td>
                                <td style="padding: 12px 14px;" data-label="Status Request">
                                    <span class="badge {{ $rqColor }}">
                                        {{ \App\Models\KartuPelajarRequest::STATUS[$item->status] ?? $item->status }}
                                    </span>
                                    @if (!empty($item->catatan_admin))
                                        <div class="kp-inline-meta">Catatan admin: {{ $item->catatan_admin }}</div>
                                    @endif
                                    @if ($item->selesai_at)
                                        <div class="kp-inline-meta">
                                            Selesai: {{ \Carbon\Carbon::parse($item->selesai_at)->translatedFormat('d M Y H:i') }}
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="kp-empty">
                                    <i class="fas fa-paper-plane mb-2" style="font-size: var(--text-2xl, 1.5rem); opacity: 0.4;"></i>
                                    <div>Belum ada riwayat pengajuan cetak kartu pelajar.</div>
                                </td>
                            </tr>
                        @endforelse
                        <tr id="kpRiwayatNoResult" class="kp-hidden">
                            <td colspan="6" class="kp-empty">Tidak ada riwayat yang cocok dengan pencarian.</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            @if (!empty($requestList) && method_exists($requestList, 'hasPages') && $requestList->hasPages())
                <div class="datatable-footer">
                    @include('partials.datatable-pagination', ['paginator' => $requestList])
                </div>
            @endif
        @elseif ($tab === 'garansi')
            <div class="datatable-toolbar">
                <div style="display: flex; flex-wrap: wrap; gap: 12px; justify-content: space-between; align-items: center;">
                    <div>
                        <h3 class="kp-section-title"><i class="fas fa-shield-halved text-primary"></i> Garansi Kartu Pelajar</h3>
                        <div class="kp-subtext">Kuota klaim garansi dan riwayat klaim yang tercatat oleh admin.</div>
                    </div>
                    <span class="badge {{ $statusCetak === 'sudah_cetak' ? 'badge-success' : 'badge-warning' }}">
                        {{ $statusCetak === 'sudah_cetak' ? 'Garansi Aktif' : 'Garansi Belum Aktif' }}
                    </span>
                </div>
            </div>

            <div class="kp-info-grid">
                <div class="kp-info-box">
                    <div class="kp-info-label">Garansi Ganti Kartu Full</div>
                    <div class="kp-info-value">{{ $sisaFull }} kali tersisa</div>
                    <div class="kp-info-desc">
                        Kuota {{ $kuotaFull }} kali &bull; Terpakai {{ $klaimFull }} kali
                    </div>
                </div>
                <div class="kp-info-box">
                    <div class="kp-info-label">Garansi Cetak Stiker</div>
                    <div class="kp-info-value">{{ $sisaStiker }} kali tersisa</div>
                    <div class="kp-info-desc">
                        Kuota {{ $kuotaStiker }} kali &bull; Terpakai {{ $klaimStiker }} kali
                    </div>
                </div>
            </div>

            <div class="kp-info-box" style="margin: 0 16px 16px;">
                <div class="kp-info-label">Ketentuan Garansi</div>
                <div class="kp-garansi-text">
                    {!! nl2br(e($settings->ketentuan_garansi ?: \App\Models\KartuPelajarPengaturan::getDefaultGaransiKetentuan())) !!}
                </div>
            </div>

            <div class="table-responsive-stack kp-table-wrap">
                <table class="table table-pd" style="width: 100%; border-collapse: collapse; margin-bottom: 0;">
                    <thead>
                        <tr style="border-bottom: 1px solid var(--border-color);">
                            <th style="padding: 12px 14px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted);">
                                Tanggal Klaim</th>
                            <th style="padding: 12px 14px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted);">
                                Jenis Klaim</th>
                            <th style="padding: 12px 14px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted);">
                                Alasan</th>
                            <th style="padding: 12px 14px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted);">
                                Petugas</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($garansiLogs as $log)
                            <tr style="border-bottom: 1px solid var(--border-color);">
                                <td style="padding: 12px 14px;" data-label="Tanggal Klaim">
                                    {{ \Carbon\Carbon::parse($log->tanggal_klaim)->translatedFormat('d M Y H:i') }}
                                </td>
                                <td style="padding: 12px 14px;" data-label="Jenis Klaim">
                                    <span class="badge badge-outline">
                                        {{ $log->jenis_klaim === 'ganti_kartu_full' ? 'Ganti Kartu Full' : 'Cetak Stiker' }}
                                    </span>
                                </td>
                                <td style="padding: 12px 14px;" data-label="Alasan">{{ $log->alasan ?: '-' }}</td>
                                <td style="padding: 12px 14px;" data-label="Petugas">{{ $log->petugas ?: '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="kp-empty">
                                    <i class="fas fa-shield-halved mb-2" style="font-size: var(--text-2xl, 1.5rem); opacity: 0.4;"></i>
                                    <div>Belum ada klaim garansi yang tercatat.</div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @else
            <div class="datatable-toolbar">
                <div style="display: flex; flex-wrap: wrap; gap: 12px; justify-content: space-between; align-items: center;">
                    <div>
                        <h3 class="kp-section-title"><i class="fas fa-circle-question text-primary"></i> Panduan Pembayaran &amp; Pengajuan</h3>
                        <div class="kp-subtext">Pembayaran kartu pelajar melalui portal dapat dilakukan via QRIS atau Transfer Bank / E-Wallet sesuai yang tersedia.</div>
                    </div>
                </div>
            </div>

            <div class="kp-info-grid">
                <div class="kp-info-box">
                    <div class="kp-info-label">Biaya Standar</div>
                    <div class="kp-info-value">
                        Rp {{ number_format((int) $settings->biaya_standar, 0, ',', '.') }}
                    </div>
                    <div class="kp-info-desc">Nominal dapat menyesuaikan pengaturan sekolah.</div>
                </div>
                <div class="kp-info-box">
                    <div class="kp-info-label">Metode Pembayaran Portal</div>
                    <div class="kp-info-value">{{ $metodeLabels }}</div>
                    <div class="kp-info-desc">Pilih salah satu metode yang tersedia. Tidak menerima pembayaran tunai melalui portal.</div>
                </div>
                @if ($adaTransfer)
                    <div class="kp-info-box">
                        <div class="kp-info-label">Transfer Bank / E-Wallet</div>
                        <div class="kp-info-value">{{ $settings->bank_nama ?: '-' }}</div>
                        <button type="button" class="kp-rekening-copy js-copy-rekening"
                            data-copy="{{ $settings->bank_rekening ?: '' }}"
                            title="Klik untuk menyalin nomor rekening"
                            aria-label="Salin nomor rekening {{ $settings->bank_nama ?: '' }}">
                            <span>{{ $settings->bank_rekening ?: '-' }}</span>
                            <i class="fas fa-copy"></i>
                        </button>
                        <div class="kp-info-desc">Atas nama: {{ $settings->bank_atas_nama ?: '-' }} &bull; Klik / sentuh nomor
                            rekening untuk menyalin.</div>
                    </div>
                @endif
                <div class="kp-info-box">
                    <div class="kp-info-label">Instruksi Pembayaran</div>
                    <div class="kp-info-desc" style="font-size: var(--text-sm, 0.8125rem);">
                        {{ $settings->instruksi_pembayaran ?: 'Silakan lakukan pembayaran melalui metode yang tersedia di portal.' }}
                    </div>
                    @if ($adaQris && $settings->qris_image_url)
                        <img src="{{ $settings->qris_image_url }}" alt="QRIS resmi sekolah" class="kp-qris-img">
                    @endif
                </div>
            </div>

            <div class="kp-info-box" style="margin: 0 16px 16px;">
                <div class="kp-info-label">Langkah Pengajuan</div>
                <ol class="kp-step-list">
                    <li>Pastikan data foto resmi sudah tersedia. Jika belum ada, unggah foto saat mengajukan request.</li>
                    <li>Pilih jenis pengajuan (cetak kartu baru / ganti kartu penuh / cetak ulang stiker).</li>
                    <li>Lakukan pembayaran melalui QRIS atau Transfer Bank / E-Wallet yang tersedia, lalu unggah bukti pembayaran (JPG, PNG, WEBP, PDF maks. 4 MB).</li>
                    <li>Admin akan memverifikasi bukti pembayaran dan foto usulan (bila ada) sebelum proses cetak.</li>
                    <li>Pantau status pada tab Status &amp; Pengajuan serta Riwayat Request.</li>
                </ol>
            </div>

            <div class="kp-actions-row">
                <button type="button" class="btn btn-primary js-open-request-kartu" @if (!$bolehAjukan) disabled @endif
                    title="{{ $bolehAjukan ? 'Ajukan Request Cetak Kartu Pelajar' : $alasanTidakBoleh }}">
                    <i class="fas fa-plus-circle me-1"></i> Ajukan Request Sekarang
                </button>
            </div>
        @endif
    </div>

    <!-- 5. Modal Ajukan Request Cetak -->
    <div id="modalRequestKartu" class="kp-modal-backdrop" role="dialog" aria-modal="true"
        aria-labelledby="kpModalRequestTitle">
        <div class="kp-modal-card">
            <div class="kp-modal-head">
                <h3 id="kpModalRequestTitle" class="kp-section-title">
                    <i class="fas fa-paper-plane text-primary"></i> Ajukan Request Cetak Kartu Pelajar
                </h3>
                <button type="button" class="kp-modal-close" id="btnTutupModalRequestKartu" aria-label="Tutup modal">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <form id="formRequestKartu" method="POST"
                action="{{ route('dashboard.peserta-didik.kartu-pelajar.store') }}" enctype="multipart/form-data">
                @csrf

                <div class="kp-payment-box">
                    <strong>Biaya: Rp {{ number_format((int) $settings->biaya_standar, 0, ',', '.') }}</strong>
                    @if (empty($metodeTersedia))
                        <div style="color: var(--danger, #ef4444); font-weight: 700; margin-top: 4px;">
                            Belum ada metode pembayaran yang tersedia. Silakan hubungi admin sekolah.
                        </div>
                    @else
                        <div>Pilih salah satu metode: <strong>{{ $metodeLabels }}</strong>. Tidak ada pembayaran tunai
                            melalui portal.</div>
                        @if ($adaQris && $settings->qris_image_url)
                            <div id="kpQrisBox">
                                <img src="{{ $settings->qris_image_url }}" alt="QRIS resmi sekolah" class="kp-qris-img">
                            </div>
                        @endif
                        @if ($adaTransfer)
                            <div id="kpBankBox" class="kp-hidden">
                                <div class="kp-info-desc" style="margin-top: 8px;">Transfer ke rekening / e-wallet:</div>
                                <div class="kp-info-value">{{ $settings->bank_nama ?: '-' }}</div>
                                <button type="button" class="kp-rekening-copy js-copy-rekening"
                                    data-copy="{{ $settings->bank_rekening ?: '' }}"
                                    title="Klik untuk menyalin nomor rekening"
                                    aria-label="Salin nomor rekening {{ $settings->bank_nama ?: '' }}">
                                    <span>{{ $settings->bank_rekening ?: '-' }}</span>
                                    <i class="fas fa-copy"></i>
                                </button>
                                <div class="kp-info-desc">Atas nama: {{ $settings->bank_atas_nama ?: '-' }}</div>
                                <div class="kp-info-desc">Klik / sentuh nomor rekening untuk menyalin, transfer sesuai
                                    nominal, lalu unggah bukti pembayaran.</div>
                            </div>
                        @endif
                    @endif
                </div>

                <div class="kp-form-row">
                    <div>
                        <label class="kp-label" for="kpJenisRequest">Jenis Pengajuan <span
                                class="kp-required">*</span></label>
                        <select name="jenis_request" id="kpJenisRequest" required class="kp-select">
                            @foreach (\App\Models\KartuPelajarRequest::JENIS as $jKey => $jLabel)
                                <option value="{{ $jKey }}"
                                    {{ old('jenis_request', $requestAktif?->jenis_request ?? 'cetak_baru') === $jKey ? 'selected' : '' }}>
                                    {{ $jLabel }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="kp-label" for="kpMetodePembayaran">Metode Pembayaran <span
                                class="kp-required">*</span></label>
                        <select name="metode_pembayaran" id="kpMetodePembayaran" required class="kp-select"
                            @if (empty($metodeTersedia)) disabled @endif>
                            @forelse ($metodeTersedia as $mKey => $mLabel)
                                <option value="{{ $mKey }}">{{ $mLabel }}</option>
                            @empty
                                <option value="">Belum ada metode pembayaran</option>
                            @endforelse
                        </select>
                    </div>
                </div>

                <div class="kp-form-field">
                    <label class="kp-label" for="kpMetodeDetail">Detail Metode Pembayaran</label>
                    <input type="text" name="metode_detail" id="kpMetodeDetail" maxlength="100"
                        class="kp-input" placeholder="Contoh: QRIS BJB / BNI a.n. sekolah">
                    <span class="kp-help">Opsional. Sebutkan jenis QRIS, bank, atau e-wallet yang digunakan.</span>
                </div>

                <div class="kp-form-field">
                    <label class="kp-label" for="kpAlasan">Alasan / Keterangan</label>
                    <textarea name="alasan" id="kpAlasan" rows="3" maxlength="500" class="kp-textarea"
                        placeholder="Tuliskan keperluan pengajuan cetak kartu pelajar..."></textarea>
                </div>

                <div class="kp-form-field">
                    <label class="kp-label" for="kpBuktiPembayaran">Bukti Pembayaran <span
                            class="kp-required">*</span></label>
                    <input type="file" name="bukti_pembayaran" id="kpBuktiPembayaran" required
                        accept=".jpg,.jpeg,.png,.webp,.pdf" class="kp-input">
                    <span class="kp-help">Format JPG, PNG, WEBP, atau PDF. Maksimal 4 MB.</span>
                </div>

                <div class="kp-form-field">
                    <label class="kp-label" for="kpFotoUsulan">
                        Foto Peserta Didik
                        @if (!$punyaFotoResmi)
                            <span class="kp-required">* (Wajib — foto resmi belum tersedia)</span>
                        @else
                            <span class="kp-help" style="display: inline;">(Opsional — usulan ganti foto)</span>
                        @endif
                    </label>
                    <input type="file" name="foto" id="kpFotoUsulan" accept=".jpg,.jpeg,.png,.webp"
                        class="kp-input" @if (!$punyaFotoResmi) required @endif>
                    <span class="kp-help">
                        Format JPG, PNG, atau WEBP, maksimal 4 MB.
                        @if (!$punyaFotoResmi)
                            Foto wajib diunggah dan akan diverifikasi admin sebelum dipakai pada kartu pelajar.
                        @else
                            Foto baru akan diverifikasi admin terlebih dahulu sebelum menggantikan foto resmi.
                        @endif
                    </span>
                </div>

                <div class="kp-modal-footer">
                    <button type="button" class="btn btn-outline" id="btnBatalModalRequestKartu">Batal</button>
                    <button type="submit" class="btn btn-primary" id="btnSubmitRequestKartu">
                        <i class="fas fa-paper-plane me-1"></i> Kirim Pengajuan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- 6. Modal Preview Bukti / Foto -->
    <div id="modalPreviewKartu" class="kp-modal-backdrop kp-modal-backdrop-preview" role="dialog"
        aria-modal="true" aria-labelledby="kpPreviewTitle">
        <div class="kp-modal-card kp-modal-card-wide">
            <div class="kp-modal-head">
                <h3 id="kpPreviewTitle" class="kp-section-title">
                    <i class="fas fa-image text-primary"></i> Pratinjau Berkas
                </h3>
                <button type="button" class="kp-modal-close" id="btnTutupModalPreviewKartu"
                    aria-label="Tutup pratinjau">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div id="kpPreviewBody" class="kp-preview-body"></div>
        </div>
    </div>
@endsection

@push('scripts')
    <script
        src="{{ asset('js/kartu-pelajar-peserta-didik.js') }}?v={{ file_exists(public_path('js/kartu-pelajar-peserta-didik.js')) ? filemtime(public_path('js/kartu-pelajar-peserta-didik.js')) : time() }}">
    </script>
@endpush
