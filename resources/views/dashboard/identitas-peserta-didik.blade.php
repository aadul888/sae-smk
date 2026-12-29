@extends('layouts.dashboard')

@section('title', 'Identitas Lengkap Peserta Didik — SAE')
@section('dash_title', 'Identitas Peserta Didik')

@section('content')
    @php
        $photoUrl = $studentPhoto ?? ($pd->foto_url ?? null);
        $statusKonfirmasi = $identitas->status_konfirmasi ?? 'belum_konfirmasi';
    @endphp

    <!-- Alert Notifikasi Flash -->
    @if (session('success'))
        <div class="alert alert-success"
            style="padding: 12px 16px; border-radius: var(--radius-lg, 12px); margin-bottom: 20px; background: #dcfce7; color: #166534; border: 1px solid #bbf7d0; display: flex; align-items: center; gap: 10px;">
            <i class="fas fa-circle-check" style="font-size: var(--text-lg, 1.125rem);"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger"
            style="padding: 12px 16px; border-radius: var(--radius-lg, 12px); margin-bottom: 20px; background: #fee2e2; color: #991b1b; border: 1px solid #fecaca; display: flex; align-items: center; gap: 10px;">
            <i class="fas fa-circle-exclamation" style="font-size: var(--text-lg, 1.125rem);"></i>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    @if (session('warning'))
        <div class="alert alert-warning"
            style="padding: 12px 16px; border-radius: var(--radius-lg, 12px); margin-bottom: 20px; background: #fef3c7; color: #92400e; border: 1px solid #fde68a; display: flex; align-items: center; gap: 10px;">
            <i class="fas fa-triangle-exclamation" style="font-size: var(--text-lg, 1.125rem);"></i>
            <span>{{ session('warning') }}</span>
        </div>
    @endif

    @if ($pd)
        <!-- 1. Header Banner Profil Siswa -->
        <div class="dash-banner">
            <div style="display: flex; align-items: center; gap: 14px; min-width: 0;">
                @if ($photoUrl)
                    <div
                        style="flex-shrink: 0; width: 52px; height: 68px; border-radius: var(--radius-md, 8px); overflow: hidden;">
                        <img src="{{ $photoUrl }}" alt="{{ $pd->nama }}"
                            style="width: 100%; height: 100%; object-fit: cover;"
                            onerror="this.style.display='none'; this.parentElement.style.display='none';">
                    </div>
                @else
                    <div
                        style="flex-shrink: 0; width: 52px; height: 52px; border-radius: var(--radius-lg, 12px); background: rgba(99,102,241,0.15); color: var(--primary); display: flex; align-items: center; justify-content: center; font-size: var(--text-xl, 1.25rem); font-weight: 800;">
                        {{ mb_substr($identitas->nama ?: ($pd->nama ?? 'S'), 0, 1) }}
                    </div>
                @endif

                <div style="flex: 1; min-width: 0;">
                    <h2 style="font-size: var(--text-xl, 1.25rem); font-weight: 800; color: var(--text-color); margin: 0;">
                        Identitas Peserta Didik
                    </h2>
                    <p style="margin: 2px 0 0 0; font-size: var(--text-sm, 0.8125rem); color: var(--text-muted);">
                        {{ $identitas->nama ?: $pd->nama }} &bull; {{ $pd->nama_rombel ?: '-' }}
                    </p>
                    <div style="display: flex; align-items: center; gap: 6px; flex-wrap: wrap; margin-top: 6px;">
                        <span class="badge badge-primary">NISN {{ $identitas->nisn ?: ($pd->nisn ?: '-') }}</span>
                        <span class="badge badge-outline">NIK {{ $identitas->nik ?: ($pd->nik ?: '-') }}</span>
                        @if ($waliKelas)
                            <span class="badge badge-outline">Wali: {{ $waliKelas['nama'] }}</span>
                        @endif
                        <span class="badge badge-success">Aktif</span>
                        <span class="badge badge-primary">Data Aman</span>
                    </div>
                </div>
            </div>

            <div class="dash-banner-actions" style="display: flex; gap: 8px; align-items: center; flex-wrap: wrap;">
                @if ($userRole === 'orang_tua')
                    <a href="{{ route('dashboard.orang-tua') }}" class="btn btn-outline"
                        style="width: 38px; height: 38px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: var(--radius-md, 8px); font-size: var(--text-md, 1rem); text-decoration: none;"
                        title="Beranda Orang Tua" aria-label="Beranda Orang Tua">
                        <i class="fas fa-house"></i>
                    </a>
                @elseif ($userRole === 'peserta_didik')
                    <a href="{{ route('dashboard.peserta-didik') }}" class="btn btn-outline"
                        style="width: 38px; height: 38px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: var(--radius-md, 8px); font-size: var(--text-md, 1rem); text-decoration: none;"
                        title="Beranda Siswa" aria-label="Beranda Siswa">
                        <i class="fas fa-house"></i>
                    </a>
                @elseif ($userRole === 'admin')
                    <a href="{{ route('dashboard.verval-pd.perubahan') }}"
                        class="btn btn-outline"
                        style="width: 38px; height: 38px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: var(--radius-md, 8px); font-size: var(--text-md, 1rem); text-decoration: none;"
                        title="Review Verval PD" aria-label="Review Verval PD">
                        <i class="fas fa-file-pen text-primary"></i>
                    </a>
                @endif

                @if (!empty($pd->nisn))
                    <button type="button" class="btn btn-primary" onclick="openKartuPelajarModal('{{ $pd->nisn }}')"
                        style="width: 38px; height: 38px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: var(--radius-md, 8px); font-size: var(--text-md, 1rem);"
                        title="Kartu Pelajar Digital" aria-label="Kartu Pelajar Digital">
                        <i class="fas fa-qrcode"></i>
                    </button>
                @endif
            </div>
        </div>

        {{-- Banner Hasil Verifikasi Usulan (ditujukan ke peserta didik / orang tua) --}}
        @php
            $latestDitolak = $usulanList->where('status', 'ditolak')->first();
            $latestDapodik = $usulanList->where('status', 'sudah_ke_dapodik')->first();
        @endphp

        @if ($hasPendingUsulan)
            <div class="card"
                style="margin-bottom: 24px; padding: 16px 20px; border-radius: var(--radius-xl, 16px); border: 1.5px solid rgba(245,158,11,0.35); background: rgba(245,158,11,0.08); display: flex; gap: 12px; align-items: flex-start;">
                <i class="fas fa-hourglass-half" style="color: var(--warning, #f59e0b); font-size: var(--text-xl, 1.25rem); margin-top: 2px;"></i>
                <div>
                    <div style="font-weight: 800; color: var(--text-color); margin-bottom: 2px;">Usulan Perubahan Sedang Direview</div>
                    <div style="font-size: var(--text-sm, 0.8125rem); color: var(--text-muted); line-height: 1.5;">
                        Terdapat <strong>{{ $pendingUsulanCount }} butir</strong> usulan perubahan data Anda yang sedang menunggu verifikasi
                        Tim Kesiswaan. Formulir dikunci sementara sampai proses review selesai. Anda akan menerima notifikasi setelah
                        usulan disetujui atau ditolak.
                    </div>
                </div>
            </div>
        @elseif ($statusKonfirmasi === 'disinkronkan_dapodik' && $latestDapodik)
            <div class="card"
                style="margin-bottom: 24px; padding: 16px 20px; border-radius: var(--radius-xl, 16px); border: 1.5px solid rgba(16,185,129,0.35); background: rgba(16,185,129,0.08); display: flex; gap: 12px; align-items: flex-start;">
                <i class="fas fa-cloud-arrow-up" style="color: var(--success, #10b981); font-size: var(--text-xl, 1.25rem); margin-top: 2px;"></i>
                <div>
                    <div style="font-weight: 800; color: var(--text-color); margin-bottom: 2px;">Usulan Diterima &amp; Data Diperbarui</div>
                    <div style="font-size: var(--text-sm, 0.8125rem); color: var(--text-muted); line-height: 1.5;">
                        Usulan perubahan data Anda telah <strong>diterima</strong> oleh Tim Kesiswaan dan datanya telah
                        disesuaikan serta diperbarui ke aplikasi Dapodik sesuai usulan yang diterima.
                    </div>
                </div>
            </div>
        @elseif ($statusKonfirmasi === 'perlu_perbaikan' && $latestDitolak)
            <div class="card"
                style="margin-bottom: 24px; padding: 16px 20px; border-radius: var(--radius-xl, 16px); border: 1.5px solid rgba(239,68,68,0.35); background: rgba(239,68,68,0.08); display: flex; gap: 12px; align-items: flex-start;">
                <i class="fas fa-circle-xmark" style="color: var(--danger, #ef4444); font-size: var(--text-xl, 1.25rem); margin-top: 2px;"></i>
                <div>
                    <div style="font-weight: 800; color: var(--text-color); margin-bottom: 2px;">Usulan Perubahan Ditolak</div>
                    <div style="font-size: var(--text-sm, 0.8125rem); color: var(--text-muted); line-height: 1.5;">
                        Usulan perubahan data Anda <strong>ditolak</strong> oleh Tim Kesiswaan.
                        @if ($latestDitolak->catatan_verifikasi)
                            Alasan: <strong>{{ $latestDitolak->catatan_verifikasi }}</strong>.
                        @endif
                        Usulan <strong>dapat diajukan kembali</strong>.
                        @if ($berkasPrereq['is_valid'])
                            Formulir telah terbuka kembali — perbaiki data lalu kirim ulang.
                        @else
                            Formulir terbuka setelah dokumen Kartu Keluarga &amp; Ijazah SMP berstatus Valid.
                        @endif
                    </div>
                </div>
            </div>
        @endif

        <!-- TAB UTAMA: Identitas | Riwayat -->
        <div class="identitas-page-tabs" style="margin-bottom: 16px;">
                <button type="button" class="btn btn-primary identitas-page-tab active" data-ptab="identitas"
                    style="padding: 9px 18px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; border-radius: var(--radius-md, 8px);">
                    <i class="fas fa-id-card me-1"></i> Identitas
                </button>
                <button type="button" class="btn btn-outline identitas-page-tab" data-ptab="riwayat"
                    style="padding: 9px 18px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; border-radius: var(--radius-md, 8px);">
                    <i class="fas fa-clock-rotate-left me-1"></i> Riwayat
                </button>
        </div>

        <!-- 2. Progress Stepper Progres Usulan Perubahan Data -->
        @php
            $step1Done = $statusKonfirmasi !== 'belum_konfirmasi';
            $step2Done = $berkasPrereq['is_valid'];
            $pendingUsulanCount = $usulanList->where('status', 'menunggu')->count();
            $approvedUsulanCount = $usulanList->where('status', 'disetujui')->count();
            $dapodikUsulanCount = $usulanList->where('status', 'sudah_ke_dapodik')->count();
            $step3Done = $usulanList->isNotEmpty() || $statusKonfirmasi === 'sesuai';
            $step4Done =
                ($usulanList->isNotEmpty() && $pendingUsulanCount === 0) ||
                in_array($statusKonfirmasi, ['sesuai', 'diverifikasi', 'disinkronkan_dapodik'], true);
            $step5Done = $statusKonfirmasi === 'disinkronkan_dapodik' || $dapodikUsulanCount > 0;
        @endphp

        <div class="card identitas-panel-identitas" style="margin-bottom: 16px; padding: 14px 16px; border-radius: var(--radius-xl, 16px);">
            <div
                style="font-size: var(--text-sm, 0.8125rem); font-weight: 800; color: var(--text-color); margin-bottom: 10px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 6px;">
                <div style="display: flex; align-items: center; gap: 8px;">
                    <i class="fas fa-diagram-project text-primary"></i> Progres Usulan &amp; Verifikasi Data Siswa
                </div>
                <span style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted); font-weight: normal;">
                    Pantau alur verifikasi data dan status update ke aplikasi Dapodik
                </span>
            </div>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 8px;">
                <!-- Step 1 -->
                <div
                    style="background: var(--bg-hover); padding: 9px 11px; border-radius: var(--radius-lg, 12px); border: 1.5px solid {{ $step1Done ? 'var(--success, #10b981)' : '#f59e0b' }}; display: flex; flex-direction: column; justify-content: space-between;">
                    <div>
                        <div
                            style="font-size: var(--text-xs, 0.75rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase;">
                            Tahap 1</div>
                        <div style="font-size: var(--text-base, 0.875rem); font-weight: 800; color: var(--text-color); margin: 3px 0;">
                            Konfirmasi Data</div>
                    </div>
                    <div style="margin-top: 8px;">
                        @if ($statusKonfirmasi === 'sesuai')
                            <span class="badge badge-success" style="font-size: var(--text-xs, 0.75rem); padding: 3px 8px;"><i
                                    class="fas fa-check me-1"></i> Data Sesuai</span>
                        @elseif ($statusKonfirmasi === 'perlu_perbaikan')
                            <span class="badge badge-warning" style="font-size: var(--text-xs, 0.75rem); padding: 3px 8px;"><i
                                    class="fas fa-check me-1"></i> Ada Perubahan</span>
                        @else
                            <span class="badge badge-outline"
                                style="font-size: var(--text-xs, 0.75rem); padding: 3px 8px; color: var(--warning, #f59e0b);"><i
                                    class="fas fa-clock me-1"></i> Belum Konfirmasi</span>
                        @endif
                    </div>
                </div>

                <!-- Step 2 -->
                <div
                    style="background: var(--bg-hover); padding: 9px 11px; border-radius: var(--radius-lg, 12px); border: 1.5px solid {{ $step2Done ? '#10b981' : ($statusKonfirmasi === 'sesuai' ? 'var(--border-color)' : '#ef4444') }}; display: flex; flex-direction: column; justify-content: space-between;">
                    <div>
                        <div
                            style="font-size: var(--text-xs, 0.75rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase;">
                            Tahap 2</div>
                        <div style="font-size: var(--text-base, 0.875rem); font-weight: 800; color: var(--text-color); margin: 3px 0;">Berkas
                            KK &amp; Ijazah</div>
                    </div>
                    <div style="margin-top: 8px;">
                        @if ($step2Done)
                            <span class="badge badge-success" style="font-size: var(--text-xs, 0.75rem); padding: 3px 8px;"><i
                                    class="fas fa-shield-halved me-1"></i> Lengkap &amp; Valid</span>
                        @elseif ($statusKonfirmasi === 'sesuai')
                            <span class="badge badge-outline" style="font-size: var(--text-xs, 0.75rem); padding: 3px 8px;"><i
                                    class="fas fa-minus me-1"></i> Tidak Diperlukan</span>
                        @else
                            <span class="badge badge-danger" style="font-size: var(--text-xs, 0.75rem); padding: 3px 8px;"><i
                                    class="fas fa-triangle-exclamation me-1"></i> Wajib Valid</span>
                        @endif
                    </div>
                </div>

                <!-- Step 3 -->
                <div
                    style="background: var(--bg-hover); padding: 9px 11px; border-radius: var(--radius-lg, 12px); border: 1.5px solid {{ $step3Done ? '#10b981' : ($isFormEditable ? '#f59e0b' : 'var(--border-color)') }}; display: flex; flex-direction: column; justify-content: space-between;">
                    <div>
                        <div
                            style="font-size: var(--text-xs, 0.75rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase;">
                            Tahap 3</div>
                        <div style="font-size: var(--text-base, 0.875rem); font-weight: 800; color: var(--text-color); margin: 3px 0;">Usulan
                            Perubahan</div>
                    </div>
                    <div style="margin-top: 8px;">
                        @if ($statusKonfirmasi === 'sesuai')
                            <span class="badge badge-success" style="font-size: var(--text-xs, 0.75rem); padding: 3px 8px;"><i
                                    class="fas fa-check me-1"></i> Data Sah Sesuai</span>
                        @elseif ($usulanList->isNotEmpty())
                            <span class="badge badge-primary" style="font-size: var(--text-xs, 0.75rem); padding: 3px 8px;"><i
                                    class="fas fa-paper-plane me-1"></i> {{ $usulanList->count() }} Terkirim</span>
                        @elseif ($isFormEditable)
                            <span class="badge badge-warning" style="font-size: var(--text-xs, 0.75rem); padding: 3px 8px;"><i
                                    class="fas fa-lock-open me-1"></i> Form Terbuka</span>
                        @else
                            <span class="badge badge-outline" style="font-size: var(--text-xs, 0.75rem); padding: 3px 8px;"><i
                                    class="fas fa-lock me-1"></i> Form Terkunci</span>
                        @endif
                    </div>
                </div>

                <!-- Step 4 -->
                <div
                    style="background: var(--bg-hover); padding: 9px 11px; border-radius: var(--radius-lg, 12px); border: 1.5px solid {{ $step4Done ? '#10b981' : ($pendingUsulanCount > 0 ? '#f59e0b' : 'var(--border-color)') }}; display: flex; flex-direction: column; justify-content: space-between;">
                    <div>
                        <div
                            style="font-size: var(--text-xs, 0.75rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase;">
                            Tahap 4</div>
                        <div style="font-size: var(--text-base, 0.875rem); font-weight: 800; color: var(--text-color); margin: 3px 0;">Review
                            Kesiswaan</div>
                    </div>
                    <div style="margin-top: 8px;">
                        @if ($statusKonfirmasi === 'sesuai')
                            <span class="badge badge-success" style="font-size: var(--text-xs, 0.75rem); padding: 3px 8px;"><i
                                    class="fas fa-check me-1"></i> Terverifikasi</span>
                        @elseif ($pendingUsulanCount > 0)
                            <span class="badge badge-warning" style="font-size: var(--text-xs, 0.75rem); padding: 3px 8px;"><i
                                    class="fas fa-clock me-1"></i> Menunggu ({{ $pendingUsulanCount }})</span>
                        @elseif ($approvedUsulanCount > 0)
                            <span class="badge badge-success" style="font-size: var(--text-xs, 0.75rem); padding: 3px 8px;"><i
                                    class="fas fa-check me-1"></i> Disetujui</span>
                        @else
                            <span class="badge badge-outline" style="font-size: var(--text-xs, 0.75rem); padding: 3px 8px;"><i
                                    class="fas fa-minus me-1"></i> Menunggu Usulan</span>
                        @endif
                    </div>
                </div>

                <!-- Step 5 -->
                <div
                    style="background: var(--bg-hover); padding: 9px 11px; border-radius: var(--radius-lg, 12px); border: 1.5px solid {{ $step5Done ? '#10b981' : ($approvedUsulanCount > 0 ? 'var(--primary)' : 'var(--border-color)') }}; display: flex; flex-direction: column; justify-content: space-between;">
                    <div>
                        <div
                            style="font-size: var(--text-xs, 0.75rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase;">
                            Tahap 5</div>
                        <div style="font-size: var(--text-base, 0.875rem); font-weight: 800; color: var(--text-color); margin: 3px 0;">Update
                            ke Dapodik</div>
                    </div>
                    <div style="margin-top: 8px;">
                        @if ($step5Done)
                            <span class="badge badge-success" style="font-size: var(--text-xs, 0.75rem); padding: 3px 8px;"><i
                                    class="fas fa-cloud-arrow-up me-1"></i> Selesai Di-update</span>
                        @elseif ($approvedUsulanCount > 0)
                            <span class="badge badge-primary" style="font-size: var(--text-xs, 0.75rem); padding: 3px 8px;"><i
                                    class="fas fa-hourglass-half me-1"></i> Siap Input Dapodik</span>
                        @elseif ($statusKonfirmasi === 'sesuai')
                            <span class="badge badge-success" style="font-size: var(--text-xs, 0.75rem); padding: 3px 8px;"><i
                                    class="fas fa-circle-check me-1"></i> Sah di Dapodik</span>
                        @else
                            <span class="badge badge-outline" style="font-size: var(--text-xs, 0.75rem); padding: 3px 8px;"><i
                                    class="fas fa-cloud me-1"></i> Belum Di-update</span>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- 3. Status Konfirmasi Siswa & Quick Action Card -->
        @php
            $statusAccent = $statusKonfirmasi === 'sesuai'
                ? '#10b981'
                : ($statusKonfirmasi === 'disinkronkan_dapodik'
                    ? '#6366f1'
                    : ($statusKonfirmasi === 'perlu_perbaikan'
                        ? ($hasUnfinishedUsulan ? '#f59e0b' : ($berkasPrereq['is_valid'] ? '#6366f1' : '#ef4444'))
                        : '#f59e0b'));
        @endphp
        <div class="card identitas-panel-identitas identitas-status-card"
            style="margin-bottom: 16px; padding: 16px 18px; border-radius: var(--radius-xl, 16px); border: 1.5px solid {{ $statusAccent }}33; border-left: 5px solid {{ $statusAccent }}; background: linear-gradient(135deg, {{ $statusAccent }}12 0%, var(--card-bg) 55%); box-shadow: 0 6px 22px {{ $statusAccent }}1f;">
            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
                <div style="flex: 1; min-width: 280px;">
                    <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 6px; flex-wrap: wrap;">
                        <h3 style="font-size: var(--text-lg, 1.125rem); font-weight: 800; color: var(--text-color); margin: 0;">
                            Status Verifikasi &amp; Konfirmasi Identitas
                        </h3>
                        @if ($statusKonfirmasi === 'sesuai')
                            <span class="badge badge-success" style="font-size: var(--text-xs, 0.75rem); padding: 4px 10px;">
                                <i class="fas fa-circle-check me-1"></i> Data Telah Sesuai (Terkonfirmasi &amp; Terkunci)
                            </span>
                        @elseif ($statusKonfirmasi === 'diverifikasi')
                            <span class="badge"
                                style="background: rgba(99,102,241,0.15); color: var(--primary); font-size: var(--text-xs, 0.75rem); padding: 4px 10px; border: 1px solid rgba(99,102,241,0.3);">
                                <i class="fas fa-badge-check me-1"></i> Terverifikasi oleh Tim Kesiswaan
                            </span>
                        @elseif ($statusKonfirmasi === 'disinkronkan_dapodik')
                            <span class="badge badge-success" style="font-size: var(--text-xs, 0.75rem); padding: 4px 10px;">
                                <i class="fas fa-cloud-arrow-up me-1"></i> Selesai Di-update ke Dapodik
                            </span>
                        @elseif ($statusKonfirmasi === 'perlu_perbaikan')
                            @if ($hasUnfinishedUsulan)
                                <span class="badge badge-warning" style="font-size: var(--text-xs, 0.75rem); padding: 4px 10px;">
                                    <i class="fas fa-hourglass-half me-1"></i> Menunggu Usulan Selesai ({{ $unfinishedUsulanCount }})
                                </span>
                            @elseif ($berkasPrereq['is_valid'])
                                <span class="badge badge-warning" style="font-size: var(--text-xs, 0.75rem); padding: 4px 10px;">
                                    <i class="fas fa-lock-open me-1"></i> Formulir Terbuka: Mode Usulan Perubahan
                                </span>
                            @else
                                <span class="badge badge-danger" style="font-size: var(--text-xs, 0.75rem); padding: 4px 10px;">
                                    <i class="fas fa-lock me-1"></i> Formulir Terkunci: Wajib KK &amp; Ijazah Valid
                                </span>
                            @endif
                        @else
                            <span class="badge"
                                style="background: rgba(245,158,11,0.15); color: var(--warning, #f59e0b); font-size: var(--text-xs, 0.75rem); padding: 4px 10px; border: 1px solid rgba(245,158,11,0.3);">
                                <i class="fas fa-lock me-1"></i> Belum Dikonfirmasi (Formulir Terkunci)
                            </span>
                        @endif
                    </div>
                    <p style="font-size: var(--text-sm, 0.8125rem); color: var(--text-muted); margin: 0; line-height: 1.5;">
                        @if ($statusKonfirmasi === 'sesuai')
                            Dikonfirmasi pada
                            {{ $identitas->dikonfirmasi_pada ? $identitas->dikonfirmasi_pada->translatedFormat('d F Y, H:i') : '-' }}
                            WIB oleh {{ $identitas->dikonfirmasi_oleh ?: 'Siswa' }}. Seluruh data terkunci aman.
                        @elseif ($statusKonfirmasi === 'perlu_perbaikan')
                            @if ($hasUnfinishedUsulan)
                                Usulan perubahan data Anda <strong>belum selesai</strong> (menunggu review Kesiswaan
                                dan/atau sudah disetujui namun belum masuk Dapodik). Formulir dan pilihan konfirmasi
                                <strong>dikunci sementara</strong> hingga proses selesai.
                            @elseif ($berkasPrereq['is_valid'])
                                Berkas Kartu Keluarga dan Ijazah SMP telah berstatus <strong>Valid / Sesuai</strong>.
                                Formulir sekarang <strong>terbuka</strong>. Silakan periksa dan perbaiki kolom data di
                                bawah, lalu klik <strong>"Simpan &amp; Ajukan Usulan Perubahan Data"</strong>.
                            @else
                                Anda menyatakan terdapat ketidaksesuaian data identitas. Namun pengisian usulan perubahan
                                <strong>hanya terbuka jika dokumen Kartu Keluarga dan Ijazah SMP telah divalidasi
                                    Valid</strong> oleh Tim Kesiswaan.
                            @endif
                        @elseif ($statusKonfirmasi === 'disinkronkan_dapodik')
                            Seluruh usulan perubahan data Anda telah diverifikasi oleh tim kesiswaan dan berhasil
                            disinkronkan ke aplikasi Dapodik Kemendikbudristek.
                        @else
                            Secara default, formulir identitas ini <strong>terkunci</strong> untuk mencegah manipulasi data.
                            Peserta didik <strong>diwajibkan melakukan konfirmasi terlebih dahulu</strong> dengan memilih
                            apakah data saat ini sudah sesuai atau memerlukan perbaikan.
                        @endif
                    </p>
                </div>

                <div style="display: flex; gap: 8px; flex-wrap: wrap; align-items: center;">
                    @if (!$isReadOnlyView && !$berkasPrereq['is_valid'] && $statusKonfirmasi === 'perlu_perbaikan')
                        <a href="{{ route('dashboard.berkas.index') }}" class="btn btn-primary"
                            style="padding: 9px 18px; font-size: var(--text-base, 0.875rem); font-weight: 700; border-radius: var(--radius-md, 8px); display: inline-flex; align-items: center; gap: 6px;">
                            <i class="fas fa-folder-open"></i> Upload Berkas (KK &amp; Ijazah)
                        </a>
                    @endif

                    @if (!$isReadOnlyView)
                        <button type="button"
                            class="btn {{ $statusKonfirmasi === 'belum_konfirmasi' ? 'btn-primary' : 'btn-outline' }} btn-konfirmasi-dialog"
                            @if ($hasUnfinishedUsulan) disabled aria-disabled="true" title="Pilihan konfirmasi dikunci: masih ada usulan yang belum selesai (menunggu review / belum masuk Dapodik)." @endif
                            style="padding: 9px 18px; font-size: var(--text-base, 0.875rem); font-weight: 700; border-radius: var(--radius-md, 8px); display: inline-flex; align-items: center; gap: 6px; {{ $hasUnfinishedUsulan ? 'opacity: .55; cursor: not-allowed;' : '' }}">
                            <i class="fas {{ $hasUnfinishedUsulan ? 'fa-lock' : 'fa-clipboard-check' }}"></i>
                            {{ $hasUnfinishedUsulan ? 'Pilihan Konfirmasi Terkunci' : ($statusKonfirmasi === 'belum_konfirmasi' ? 'Konfirmasi Data Siswa' : 'Ubah Pilihan Konfirmasi') }}
                        </button>
                    @else
                        <span class="badge badge-outline"
                            style="font-size: var(--text-sm, 0.8125rem); padding: 8px 14px; font-weight: 700; display: inline-flex; align-items: center; gap: 6px;">
                            <i class="fas fa-eye"></i> Mode Lihat (Read-Only)
                        </span>
                    @endif
                </div>
            </div>
        </div>

        <!-- Form Konfirmasi Tersembunyi (Disubmit via SweetAlert Dialog) -->
        <form id="formActionKonfirmasi" action="{{ route('dashboard.identitas.konfirmasi') }}" method="POST"
            style="display: none;">
            @csrf
            <input type="hidden" name="peserta_didik_id" value="{{ $pd->peserta_didik_id }}">
            <input type="hidden" name="status" id="inputStatusKonfirmasi" value="sesuai">
            <input type="hidden" name="catatan_siswa" id="inputCatatanKonfirmasi" value="">
        </form>

        <!-- 4. Navigation Tabs Filter Seksi Formulir -->
        <div class="periode-nav-wrapper identitas-panel-identitas" style="margin-bottom: 16px;">
            <div class="periode-nav-desktop" style="display: flex; gap: 8px; flex-wrap: wrap;">
                <button type="button" class="btn btn-primary identitas-tab-btn active" data-target="all"
                    style="padding: 8px 14px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; border-radius: var(--radius-md, 8px);">
                    <i class="fas fa-list me-1"></i> Tampilkan Semua Bagian
                </button>
                <button type="button" class="btn btn-outline identitas-tab-btn" data-target="pribadi_alamat"
                    style="padding: 8px 14px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; border-radius: var(--radius-md, 8px);">
                    <i class="fas fa-user me-1"></i> Data Pribadi &amp; Domisili
                </button>
                <button type="button" class="btn btn-outline identitas-tab-btn" data-target="orang_tua"
                    style="padding: 8px 14px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; border-radius: var(--radius-md, 8px);">
                    <i class="fas fa-people-roof me-1"></i> Orang Tua &amp; Wali
                </button>
                <button type="button" class="btn btn-outline identitas-tab-btn" data-target="registrasi_kesejahteraan"
                    style="padding: 8px 14px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; border-radius: var(--radius-md, 8px);">
                    <i class="fas fa-address-book me-1"></i> Kontak, Pendaftaran &amp; Kesejahteraan
                </button>
                <button type="button" class="btn btn-outline identitas-tab-btn" data-target="prestasi_minat"
                    style="padding: 8px 14px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; border-radius: var(--radius-md, 8px);">
                    <i class="fas fa-trophy me-1"></i> Prestasi
                </button>
                <button type="button" class="btn btn-outline identitas-tab-btn" data-target="periodik"
                    style="padding: 8px 14px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; border-radius: var(--radius-md, 8px);">
                    <i class="fas fa-ruler-combined me-1"></i> Data Periodik
                </button>
            </div>
        </div>

        <!-- 5. FORMULIR IDENTITAS LENGKAP PESERTA DIDIK -->
        <form action="{{ route('dashboard.identitas.update') }}" method="POST" id="formIdentitasPesertaDidik"
            class="identitas-panel-identitas">
            @csrf
            <input type="hidden" name="peserta_didik_id" value="{{ $pd->peserta_didik_id }}">

            <fieldset {{ $isFormLocked ? 'disabled' : '' }}
                style="border: none; padding: 0; margin: 0; min-inline-size: auto;">

                @include('dashboard.identitas-peserta-didik.partials.section-pribadi-alamat')
                @include('dashboard.identitas-peserta-didik.partials.section-orang-tua-wali')
                @include('dashboard.identitas-peserta-didik.partials.section-registrasi-kesejahteraan')
                @include('dashboard.identitas-peserta-didik.partials.section-prestasi-periodik')
            <!-- ========================================== -->
            <!-- CATATAN USULAN & SUBMIT BUTTON -->
            <!-- ========================================== -->
            <div class="card"
                style="margin-bottom: 24px; padding: 22px 24px; border-radius: var(--radius-xl, 16px); background: var(--card-bg); border: 1.5px solid var(--border-color);">
                <div style="margin-bottom: 16px;">
                    <label class="form-label" style="font-size: var(--text-base, 0.875rem); font-weight: 700; color: var(--text-color);">
                        <i class="fas fa-message me-1 text-primary"></i> Catatan Tambahan atau Alasan Perubahan (Opsional)
                    </label>
                    <textarea name="catatan_siswa" class="form-control" rows="2" {{ $isFormLocked ? 'disabled' : '' }}
                        placeholder="Tuliskan keterangan singkat jika ada data yang diperbaiki..." style="font-size: var(--text-base, 0.875rem);">{{ old('catatan_siswa', $identitas->catatan_siswa) }}</textarea>
                </div>

                <div
                    style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; border-top: 1px solid var(--border-color); padding-top: 16px;">
                    <div style="font-size: var(--text-sm, 0.8125rem); color: var(--text-muted);">
                        @if ($isReadOnlyView)
                            <i class="fas fa-eye" style="color: var(--primary); margin-right: 4px;"></i> Mode lihat saja. Hanya
                            peserta didik / orang tua yang dapat mengonfirmasi &amp; mengajukan perubahan data.
                        @elseif ($isFormLocked)
                            <i class="fas fa-lock text-warning me-1"></i> Formulir dalam kondisi terkunci. Klik tombol
                            konfirmasi untuk membuka pengajuan usulan.
                        @else
                            <i class="fas fa-lock-open text-success me-1"></i> Formulir terbuka. Perubahan data akan
                            diteruskan ke Tim Kesiswaan untuk diverifikasi.
                        @endif
                    </div>
                    <div style="display: flex; gap: 10px; align-items: center;">
                        @if ($isReadOnlyView)
                            {{-- Mode lihat: tidak ada aksi tulis --}}
                        @elseif ($isFormLocked)
                            <button type="button" class="btn btn-outline btn-konfirmasi-dialog"
                                @if ($hasUnfinishedUsulan) disabled aria-disabled="true" title="Pilihan konfirmasi dikunci: masih ada usulan yang belum selesai (menunggu review / belum masuk Dapodik)." @endif
                                style="padding: 10px 20px; font-weight: 700; font-size: var(--text-base, 0.875rem); border-radius: var(--radius-md, 8px); display: inline-flex; align-items: center; gap: 8px; color: var(--warning, #f59e0b); border-color: rgba(245,158,11,0.4); {{ $hasUnfinishedUsulan ? 'opacity: .55; cursor: not-allowed;' : '' }}">
                                <i class="fas fa-lock"></i> {{ $hasUnfinishedUsulan ? 'Menunggu Proses Usulan Selesai' : 'Formulir Terkunci (Buka / Konfirmasi)' }}
                            </button>
                        @else
                            <button type="submit" class="btn btn-primary"
                                style="padding: 10px 22px; font-weight: 700; font-size: var(--text-base, 0.875rem); border-radius: var(--radius-md, 8px); display: inline-flex; align-items: center; gap: 8px;">
                                <i class="fas fa-floppy-disk"></i> Simpan &amp; Ajukan Usulan Perubahan Data
                            </button>
                        @endif
                    </div>
                </div>
            </div>
        </form>

        <div class="card"
            style="margin-bottom: 16px; padding: 16px 18px; border-radius: var(--radius-xl, 16px); background: var(--card-bg); border: 1.5px solid var(--border-color);">
            <div style="font-size: var(--text-base, 0.875rem); font-weight: 800; color: var(--text-color); margin-bottom: 10px;">
                <i class="fas fa-people-group text-primary me-1"></i> Ekstrakurikuler
            </div>
            @php $ekskulSaya = $ekskulList ?? []; @endphp
            @if (count($ekskulSaya) > 0)
                @foreach ($ekskulSaya as $e)
                    <div style="display: flex; justify-content: space-between; gap: 10px; padding: 6px 0; border-bottom: 1px solid var(--border-color); font-size: var(--text-sm, 0.8125rem);">
                        <div>
                            <strong style="color: var(--text-color);">{{ $e['nama_ekskul'] }}</strong>
                            <span style="color: var(--text-muted);"> · {{ $e['pembina_nama'] ?: 'Pembina belum ditetapkan' }}</span>
                        </div>
                        <span class="badge badge-success">{{ $e['status'] }}</span>
                    </div>
                @endforeach
            @else
                <div style="font-size: var(--text-sm, 0.8125rem); color: var(--text-muted);">Belum terdaftar pada ekstrakurikuler.</div>
            @endif
        </div>

        <!-- 5. Riwayat Usulan Perubahan Siswa (Tab Progress) - PER TRANSAKSI / PENGAJUAN -->
        {{-- Datatable selalu dirender walau belum ada usulan, agar kerangka tabel (header + pencarian) tetap terlihat. --}}
            @php
                $fmtUsulanVal = function ($val) {
                    if ($val === null) return '-';
                    $s = trim((string) $val);
                    if ($s === '' || in_array($s, ['(Kosong)', '(Belum Terisi / Kosong)'], true)) return '-';
                    if (preg_match('/^(\d{4}-\d{2}-\d{2})[T ](\d{2}:\d{2})/', $s, $m)) return $m[1];
                    return $s;
                };
                $statusBadge = function ($status) {
                    return match ($status) {
                        'disetujui' => ['badge-success', 'fa-check', 'DISETUJUI'],
                        'ditolak' => ['badge-danger', 'fa-xmark', 'DITOLAK'],
                        'sudah_ke_dapodik' => ['badge-primary', 'fa-cloud-arrow-up', 'DAPODIK'],
                        default => ['badge-warning', 'fa-clock', 'MENUNGGU'],
                    };
                };
            @endphp
            <div class="card datatable-card-wrapper identitas-panel-riwayat" id="riwayatTableContainer"
                style="margin-bottom: 16px; padding: 0;">
                <div class="datatable-toolbar">
                    <div style="display: flex; flex-wrap: wrap; gap: 12px; justify-content: space-between; align-items: center;">
                        <div style="display: flex; flex-wrap: wrap; gap: 10px; align-items: center;">
                            <h3
                                style="font-size: var(--text-sm, 0.8125rem); font-weight: 800; color: var(--text-color); margin: 0; display: flex; align-items: center; gap: 8px;">
                                <i class="fas fa-clock-rotate-left text-primary"></i> Riwayat Pengajuan Usulan Revisi Data
                            </h3>
                            <span class="badge badge-outline" style="font-size: var(--text-xs, 0.75rem);">{{ $riwayatBatches->count() }}
                                Pengajuan</span>
                        </div>

                        <div style="display: flex; flex-wrap: wrap; gap: 10px; align-items: center;">
                            <div class="toolbar-entries">
                                <label for="riwayatPerPage" style="margin: 0;">Tampilkan</label>
                                <select id="riwayatPerPage" data-no-live-search class="per-page-select" style="height: 38px;">
                                    @foreach ([10, 25, 50] as $n)
                                        <option value="{{ $n }}" {{ $n === 10 ? 'selected' : '' }}>{{ $n }}</option>
                                    @endforeach
                                    <option value="0">Semua</option>
                                </select>
                                <span>entri</span>
                            </div>

                            <div class="live-search-wrap" style="height: 38px;">
                                <i class="fas fa-search search-icon"></i>
                                <input type="text" id="riwayatSearch" placeholder="Cari status / catatan..."
                                    autocomplete="off" data-no-live-search>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="table-responsive-stack" style="overflow-x: auto; width: 100%;">
                    <table class="table table-pd mb-0"
                        style="width: 100%; border-collapse: collapse; font-size: var(--text-xs, 0.75rem);">
                        <thead>
                            <tr style="background: var(--bg-hover); border-bottom: 1px solid var(--border-color);">
                                <th style="padding: 8px 12px; font-size: var(--text-xs, 0.75rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase;">Waktu Usulan</th>
                                <th style="padding: 8px 12px; font-size: var(--text-xs, 0.75rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; text-align: center;">Usulan</th>
                                <th style="padding: 8px 12px; font-size: var(--text-xs, 0.75rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; text-align: center;">Status</th>
                                <th style="padding: 8px 12px; font-size: var(--text-xs, 0.75rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase;">Catatan</th>
                                <th style="padding: 8px 12px; font-size: var(--text-xs, 0.75rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase;">Diverifikasi</th>
                                <th style="padding: 8px 12px; font-size: var(--text-xs, 0.75rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; text-align: right;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="riwayatTableBody">
                            @forelse ($riwayatBatches as $i => $batch)
                                @php ($sb = $statusBadge($batch['status']))
                                <tr style="border-bottom: 1px solid var(--border-color);">
                                    <td data-label="Waktu Usulan" style="padding: 8px 12px; color: var(--text-muted); white-space: nowrap;">
                                        {{ $batch['waktu'] ? $batch['waktu']->translatedFormat('d M Y, H:i') : '-' }}</td>
                                    <td data-label="Usulan" style="padding: 8px 12px; text-align: center;">
                                        <span class="badge badge-outline" style="font-size: var(--text-xs, 0.75rem); padding: 2px 7px;">{{ $batch['jumlah'] }} Data</span>
                                    </td>
                                    <td data-label="Status" style="padding: 8px 12px; text-align: center;">
                                        <span class="badge {{ $sb[0] }}" style="font-size: var(--text-xs, 0.75rem); padding: 2px 7px;"><i class="fas {{ $sb[1] }} me-1"></i>{{ $sb[2] }}</span>
                                    </td>
                                    <td data-label="Catatan" style="padding: 8px 12px; color: var(--text-muted); word-break: break-word; max-width: 260px;">
                                        {{ $batch['catatan'] ?: '-' }}
                                    </td>
                                    <td data-label="Diverifikasi" style="padding: 8px 12px; color: var(--text-muted); white-space: nowrap;">
                                        @if ($batch['verified_at'])
                                            <i class="fas fa-circle-check text-success me-1"></i>{{ $batch['verified_at']->translatedFormat('d M Y, H:i') }}
                                            @if ($batch['verified_by'])
                                                <div style="font-size: var(--text-xs, 0.7rem); opacity: 0.75;">oleh {{ $batch['verified_by'] }}</div>
                                            @endif
                                        @else
                                            <span style="opacity: 0.6;">-</span>
                                        @endif
                                    </td>
                                    <td data-label="Aksi" style="padding: 8px 12px; text-align: right; white-space: nowrap;">
                                        <button type="button" class="btn-icon btn-riwayat-detail" data-tpl="riwayatTpl{{ $i }}"
                                            title="Lihat rincian data usulan"
                                            style="width: 28px; height: 28px; border-radius: var(--radius-sm, 6px); display: inline-flex; align-items: center; justify-content: center; background: rgba(99,102,241,0.12); color: var(--primary); border: 1px solid rgba(99,102,241,0.25); cursor: pointer;">
                                            <i class="fas fa-magnifying-glass" style="font-size: var(--text-xs, 0.75rem);"></i>
                                        </button>
                                        @if ($batch['ditolak_count'] > 0 && $isFormEditable)
                                            <button type="button" class="btn-icon btn-riwayat-ulang"
                                                data-kolom="{{ implode(',', $batch['kolom_ditolak']) }}"
                                                title="Perbaiki & ajukan ulang data yang ditolak"
                                                style="width: 28px; height: 28px; border-radius: var(--radius-sm, 6px); display: inline-flex; align-items: center; justify-content: center; background: rgba(239,68,68,0.12); color: #ef4444; border: 1px solid rgba(239,68,68,0.25); cursor: pointer;">
                                                <i class="fas fa-pen-to-square" style="font-size: var(--text-xs, 0.75rem);"></i>
                                            </button>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" style="padding: 22px 16px; text-align: center; color: var(--text-muted);">
                                        <i class="fas fa-inbox" style="display: block; font-size: var(--text-2xl, 1.5rem); opacity: .35; margin-bottom: 6px;"></i>
                                        Belum ada riwayat pengajuan usulan perubahan data.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="datatable-footer" id="riwayatTableFooter"
                    style="padding: 10px 16px; border-top: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center; gap: 10px; flex-wrap: wrap; font-size: var(--text-xs, 0.75rem); color: var(--text-muted);"></div>
            </div>

            {{-- Template rincian per transaksi (dibaca oleh modal) --}}
            <div style="display: none;">
                @foreach ($riwayatBatches as $i => $batch)
                    <template id="riwayatTpl{{ $i }}">
                        <div style="padding: 10px 12px; border-bottom: 1px solid var(--border-color); display: flex; justify-content: space-between; gap: 8px; flex-wrap: wrap; font-size: var(--text-xs, 0.75rem); color: var(--text-muted);">
                            <span><i class="fas fa-calendar-day me-1"></i>{{ $batch['waktu'] ? $batch['waktu']->translatedFormat('d F Y, H:i') : '-' }}</span>
                            <span>{{ $batch['jumlah'] }} data @if ($batch['ditolak_count'] > 0) • <span style="color:var(--danger, #ef4444);">{{ $batch['ditolak_count'] }} ditolak</span> @endif</span>
                        </div>
                        <div style="overflow-x: auto;">
                            <table class="table table-pd mb-0" style="width: 100%; border-collapse: collapse; font-size: var(--text-xs, 0.75rem);">
                                <thead>
                                    <tr style="background: var(--bg-hover); border-bottom: 1px solid var(--border-color);">
                                        <th style="padding: 8px 10px; font-weight: 700; color: var(--text-muted); text-transform: uppercase;">Data</th>
                                        <th style="padding: 8px 10px; font-weight: 700; color: var(--text-muted); text-transform: uppercase;">Data Awal</th>
                                        <th style="padding: 8px 10px; font-weight: 700; color: var(--text-muted); text-transform: uppercase;">Data Baru</th>
                                        <th style="padding: 8px 10px; font-weight: 700; color: var(--text-muted); text-transform: uppercase; text-align: center;">Status</th>
                                        <th style="padding: 8px 10px; font-weight: 700; color: var(--text-muted); text-transform: uppercase;">Catatan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($batch['items'] as $u)
                                        @php ($isb = $statusBadge($u->status))
                                        <tr style="border-bottom: 1px solid var(--border-color);" @class(['fw-bold' => $u->status === 'ditolak'])>
                                            <td style="padding: 8px 10px; color: var(--text-color);">{{ $u->kolom_label }}</td>
                                            <td style="padding: 8px 10px; color: var(--text-muted); word-break: break-word;">{{ $fmtUsulanVal($u->nilai_lama) }}</td>
                                            <td style="padding: 8px 10px; word-break: break-word;">
                                                @if ($fmtUsulanVal($u->nilai_baru) === '-')
                                                    -
                                                @else
                                                    <span class="copyable" data-copy="{{ $fmtUsulanVal($u->nilai_baru) }}" data-label="{{ $u->kolom_label }}" title="Klik untuk salin" style="font-weight: 700; color: var(--success, #10b981); cursor: pointer;">{{ $fmtUsulanVal($u->nilai_baru) }}</span>
                                                @endif
                                            </td>
                                            <td style="padding: 8px 10px; text-align: center;">
                                                <span class="badge {{ $isb[0] }}" style="font-size: var(--text-xs, 0.75rem); padding: 2px 7px;"><i class="fas {{ $isb[1] }} me-1"></i>{{ $isb[2] }}</span>
                                            </td>
                                            <td style="padding: 8px 10px; color: var(--text-muted); word-break: break-word; max-width: 240px;">{{ $u->catatan_verifikasi ?: '-' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </template>
                @endforeach
            </div>

            <!-- Modal Rincian Riwayat Usulan per Transaksi -->
            <div id="modalRiwayatUsulan" class="modal-backdrop"
                style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.65); z-index: 99999 !important; align-items: center; justify-content: center; backdrop-filter: blur(4px);">
                <div class="card"
                    style="max-width: 760px; width: 94%; max-height: 85vh; display: flex; flex-direction: column; margin: 0; border-radius: var(--radius-xl, 16px); padding: 20px;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px; padding-bottom: 10px; border-bottom: 1px solid var(--border-color);">
                        <h3 style="font-size: var(--text-md, 1rem); font-weight: 800; color: var(--text-color); margin: 0; display: flex; align-items: center; gap: 8px;">
                            <i class="fas fa-clock-rotate-left text-primary"></i> Rincian Usulan
                        </h3>
                        <button type="button" class="close-modal" data-target="#modalRiwayatUsulan"
                            style="background: none; border: none; color: var(--text-muted); cursor: pointer; font-size: var(--text-lg, 1.125rem); padding: 4px;" aria-label="Tutup">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                    <div id="modalRiwayatUsulanBody" style="overflow-y: auto; border: 1px solid var(--border-color); border-radius: var(--radius-lg, 12px);"></div>
                </div>
            </div>
    @else
        <div style="padding: 40px 16px; text-align: center; color: var(--text-muted);">
            <i class="fas fa-user-xmark mb-2" style="font-size: var(--text-3xl, 1.875rem); opacity: 0.4; display: block;"></i>
            <div>Data peserta didik tidak ditemukan atau Anda belum login sebagai peserta didik / wali murid.</div>
        </div>
    @endif

    <!-- MODAL KONFIRMASI KEBENARAN DATA IDENTITAS (THEME MATCHED & ICON DRIVEN) -->
    <div id="modalKonfirmasiData" class="modal-backdrop"
        style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.72); z-index: 99999 !important; align-items: center; justify-content: center; backdrop-filter: blur(5px);">
        <div class="card"
            style="max-width: 440px; width: 92%; border-radius: var(--radius-xl, 16px); padding: 22px; margin: 0; box-shadow: 0 10px 30px rgba(0,0,0,0.4); border: 1.5px solid var(--border-color); background: var(--card-bg);">
            <div
                style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; padding-bottom: 12px; border-bottom: 1px solid var(--border-color);">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <div
                        style="width: 36px; height: 36px; border-radius: var(--radius-lg, 12px); background: rgba(99,102,241,0.14); color: var(--primary); display: flex; align-items: center; justify-content: center; font-size: var(--text-xl, 1.25rem);">
                        <i class="fas fa-clipboard-check"></i>
                    </div>
                    <div>
                        <h3 style="font-size: var(--text-md, 1rem); font-weight: 800; color: var(--text-color); margin: 0;">Konfirmasi
                            Identitas</h3>
                        <div style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted); margin-top: 2px;">Pilih status kebenaran
                            data saat ini</div>
                    </div>
                </div>
                <button type="button" class="close-modal" data-target="#modalKonfirmasiData"
                    style="background: none; border: none; color: var(--text-muted); cursor: pointer; font-size: var(--text-xl, 1.25rem); padding: 4px; display: inline-flex; align-items: center; justify-content: center; transition: color 0.2s ease;" aria-label="Tutup">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <!-- Pilihan 2 Tombol Tile Berukuran Besar dengan Icon Utama -->
            @php ($prereqValid = $berkasPrereq['is_valid'] ?? true)
            @php ($sesuaiDisabled = !$prereqValid || $hasUnfinishedUsulan)
            @if (!$prereqValid)
                <div
                    style="margin-bottom: 14px; padding: 10px 12px; border-radius: var(--radius-md, 8px); background: rgba(245,158,11,0.10); border: 1px solid rgba(245,158,11,0.35); font-size: var(--text-xs, 0.75rem); color: var(--text-color); line-height: 1.45;">
                    <i class="fas fa-circle-info me-1" style="color: var(--warning, #f59e0b);"></i>
                    Pilihan <strong>"Data Sesuai"</strong> baru aktif setelah berkas
                    <strong>Kartu Keluarga (KK)</strong> dan <strong>Ijazah SMP</strong> berstatus
                    <strong>Valid</strong>.
                </div>
            @endif
            @if ($hasUnfinishedUsulan)
                <div
                    style="margin-bottom: 14px; padding: 10px 12px; border-radius: var(--radius-md, 8px); background: rgba(245,158,11,0.10); border: 1px solid rgba(245,158,11,0.35); font-size: var(--text-xs, 0.75rem); color: var(--text-color); line-height: 1.45;">
                    <i class="fas fa-lock me-1" style="color: var(--warning, #f59e0b);"></i>
                    Pilihan konfirmasi <strong>dikunci</strong> karena masih ada usulan perubahan yang belum selesai
                    (menunggu review / belum masuk Dapodik).
                </div>
            @endif
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 16px;">
                <!-- Opsi 1: Data Sesuai -->
                <button type="button" class="btn btn-tile-konfirmasi" data-status="sesuai"
                    @if ($sesuaiDisabled) disabled aria-disabled="true" @endif
                    title="{{ $hasUnfinishedUsulan ? 'Pilihan konfirmasi dikunci: masih ada usulan belum selesai' : (!$prereqValid ? 'Lengkapi berkas KK & Ijazah Valid terlebih dahulu' : 'Tandai data sudah sesuai') }}"
                    style="background: rgba(16, 185, 129, 0.08); border: 2px solid rgba(16, 185, 129, 0.35); border-radius: var(--radius-lg, 12px); padding: 18px 12px; text-align: center; cursor: {{ $sesuaiDisabled ? 'not-allowed' : 'pointer' }}; transition: all 0.2s ease; display: flex; flex-direction: column; align-items: center; gap: 8px; {{ $sesuaiDisabled ? 'opacity: 0.5; filter: grayscale(0.4);' : '' }}">
                    <div
                        style="width: 46px; height: 46px; border-radius: 50%; background: rgba(16, 185, 129, 0.15); color: var(--success, #10b981); display: flex; align-items: center; justify-content: center; font-size: var(--text-2xl, 1.5rem);">
                        <i class="fas fa-circle-check"></i>
                    </div>
                    <div style="font-size: var(--text-base, 0.875rem); font-weight: 800; color: var(--success, #10b981);">Data Sesuai</div>
                    <div style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted); line-height: 1.3;">Data benar &amp; terkunci
                    </div>
                </button>

                <!-- Opsi 2: Belum Sesuai -->
                <button type="button" class="btn btn-tile-konfirmasi" data-status="perlu_perbaikan"
                    @if ($hasUnfinishedUsulan) disabled aria-disabled="true" title="Pilihan konfirmasi dikunci: masih ada usulan belum selesai" @endif
                    style="background: rgba(245, 158, 11, 0.08); border: 2px solid rgba(245, 158, 11, 0.35); border-radius: var(--radius-lg, 12px); padding: 18px 12px; text-align: center; cursor: {{ $hasUnfinishedUsulan ? 'not-allowed' : 'pointer' }}; transition: all 0.2s ease; display: flex; flex-direction: column; align-items: center; gap: 8px; {{ $hasUnfinishedUsulan ? 'opacity: 0.5; filter: grayscale(0.4);' : '' }}">
                    <div
                        style="width: 46px; height: 46px; border-radius: 50%; background: rgba(245, 158, 11, 0.15); color: var(--warning, #f59e0b); display: flex; align-items: center; justify-content: center; font-size: var(--text-2xl, 1.5rem);">
                        <i class="fas fa-pen-to-square"></i>
                    </div>
                    <div style="font-size: var(--text-base, 0.875rem); font-weight: 800; color: var(--warning, #f59e0b);">Perlu Perbaikan</div>
                    <div style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted); line-height: 1.3;">Buka usulan perubahan
                    </div>
                </button>
            </div>

            <!-- Input Catatan Ringkas -->
            <div style="margin-bottom: 16px;">
                <label
                    style="font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); display: block; margin-bottom: 4px;">
                    <i class="fas fa-message me-1"></i> Catatan (Opsional):
                </label>
                <input type="text" id="inputCatatanKonfirmasiModal" class="form-control form-control-sm"
                    placeholder="Tuliskan keterangan jika ada..."
                    style="font-size: var(--text-sm, 0.8125rem); height: 36px; border-radius: var(--radius-md, 8px); width: 100%;">
            </div>

            <div style="display: flex; justify-content: flex-end;">
                <button type="button" class="btn btn-outline close-modal" data-target="#modalKonfirmasiData"
                    style="padding: 6px 16px; font-size: var(--text-sm, 0.8125rem); border-radius: var(--radius-md, 8px);">
                    <i class="fas fa-times me-1"></i> Batal
                </button>
            </div>
        </div>
    </div>

    <!-- Modal Pratinjau Kartu Pelajar Digital (Layar Penuh, Bisa Digeser) -->
    @include('kartu-pelajar.modal-fullscreen')
@endsection

@push('styles')
    <style>
        .identitas-page-tabs {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
            padding: 6px;
            background: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: var(--radius-xl, 16px);
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            scrollbar-width: none;
        }
        .identitas-page-tabs::-webkit-scrollbar { display: none; }
        .identitas-page-tabs .btn { flex: 0 0 auto; white-space: nowrap; }

        .identitas-section-header { cursor: pointer; user-select: none; }
        .identitas-section-chevron { margin-left: 8px; transition: transform .2s ease; font-size: var(--text-sm, .8rem); opacity: .7; }
        .identitas-form-section.is-collapsed .identitas-section-chevron { transform: rotate(-90deg); }
        .identitas-form-section.is-collapsed .identitas-section-body { display: none; }

        /* Header kartu: judul + tombol aksi tidak meluber di layar sempit */
        .identitas-form-section > div:first-child { flex-wrap: wrap; gap: 8px; }

        /* Grid isian identitas: proporsional, seragam, dan tidak meluber di layar sempit */
        .sae-field-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(min(100%, 320px), 1fr));
            gap: 14px 16px;
            align-items: start;
        }
        .sae-field-grid--tight { gap: 12px 14px; }
        /* Kalahkan `.card select.form-select { width:auto; height:38px }` (dashboard.css) yang membuat dropdown menyusut */
        .identitas-form-section .sae-field-grid select.form-select,
        .identitas-form-section .sae-field-grid input.form-control {
            width: 100% !important;
            max-width: 100% !important;
            min-width: 0 !important;
            height: 38px !important;
            padding-top: 0;
            padding-bottom: 0;
            box-sizing: border-box;
        }
        .sae-field-grid > .sae-col-full { grid-column: 1 / -1; }

        /* Tabel isian (prestasi/kesejahteraan): geser horizontal, jangan digepengkan */
        .sae-table-scroll { overflow-x: auto; -webkit-overflow-scrolling: touch; }
        .sae-table-scroll > table { min-width: 640px; }

        @media (max-width: 768px) {
            .identitas-form-section { padding: 14px 16px !important; margin-bottom: 14px !important; }
            .identitas-panel-progress .card, .identitas-panel-progress.card,
            .identitas-panel-riwayat .card, .identitas-panel-riwayat.card { margin-bottom: 12px !important; }
        }

        @media (max-width: 560px) {
            .sae-field-grid { grid-template-columns: 1fr; gap: 12px; }
        }
    </style>
@endpush

@push('scripts')
    <script
        src="{{ asset('js/identitas-peserta-didik.js') }}?v={{ file_exists(public_path('js/identitas-peserta-didik.js')) ? filemtime(public_path('js/identitas-peserta-didik.js')) : time() }}">
    </script>
@endpush
