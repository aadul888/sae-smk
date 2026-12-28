@extends('layouts.dashboard')

@section('title', 'Kepala TAS — SAE')
@section('dash_title', 'Kepala TAS')

@section('content')
    <!-- Banner Header Kepala TAS -->
    <div class="dash-banner">
        <div>
            <div style="display: flex; align-items: center; gap: 6px; flex-wrap: wrap; margin-bottom: 4px;">
                <span class="badge badge-primary">Kepala TAS</span>
                <span class="badge badge-outline">TA. {{ \App\Support\SemesterHelper::getActiveSemesterLabel() }}</span>
            </div>
            <h2 style="font-size: var(--text-2xl, 1.5rem); font-weight: 800; color: var(--text-color); margin: 0 0 4px 0;">
                Kepala TAS
            </h2>
            <p style="color: var(--text-muted); font-size: var(--text-base, 0.875rem); margin: 0;">
                Supervisi staf tata usaha, persuratan, dan sarpras.
            </p>
        </div>

        <div class="dash-banner-actions" style="display: flex; gap: 8px; align-items: center; flex-wrap: wrap;">
            <a href="{{ route('dashboard.tendik') }}" class="btn btn-outline"
                style="width: 38px; height: 38px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: var(--radius-md, 8px); font-size: var(--text-md, 1rem); text-decoration: none;"
                title="Dashboard Pokok Tendik" aria-label="Dashboard Pokok Tendik">
                <i class="fas fa-arrow-left"></i>
            </a>
            <a href="{{ route('dashboard.tendik.laporan.index') }}" class="btn btn-primary"
                style="width: 38px; height: 38px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: var(--radius-md, 8px); font-size: var(--text-md, 1rem); background: var(--success, #10b981); border-color: var(--success, #10b981); text-decoration: none;"
                title="Rekap Kinerja Tendik" aria-label="Rekap Kinerja Tendik">
                <i class="fas fa-file-signature"></i>
            </a>
        </div>
    </div>

    <!-- Stat Cards TAS -->
    <div class="dash-stat-grid" style="grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); margin-bottom: 24px;">
        <div class="dash-stat-card">
            <div class="dash-stat-icon" style="background: rgba(16, 185, 129, 0.15); color: var(--success, #10b981);">
                <i class="fas fa-id-badge"></i>
            </div>
            <div class="dash-stat-info">
                <div class="dash-stat-value" style="color: var(--success, #10b981);">{{ $totalTendik }}</div>
                <div class="dash-stat-label">Total Tenaga Kependidikan</div>
            </div>
        </div>

        <div class="dash-stat-card">
            <div class="dash-stat-icon" style="background: rgba(59, 130, 246, 0.15); color: var(--primary, #3b82f6);">
                <i class="fas fa-inbox"></i>
            </div>
            <div class="dash-stat-info">
                <div class="dash-stat-value">{{ $totalSuratMasuk }}</div>
                <div class="dash-stat-label">Surat Masuk</div>
            </div>
        </div>

        <div class="dash-stat-card">
            <div class="dash-stat-icon" style="background: rgba(139, 92, 246, 0.15); color: var(--purple, #8b5cf6);">
                <i class="fas fa-paper-plane"></i>
            </div>
            <div class="dash-stat-info">
                <div class="dash-stat-value">{{ $totalSuratKeluar }}</div>
                <div class="dash-stat-label">Surat Keluar</div>
            </div>
        </div>
    </div>

    <!-- Akses Bidang di Bawah Koordinasi TAS -->
    <div style="margin-bottom: 16px;">
        <h3 style="font-size: var(--text-lg, 1.125rem); font-weight: 800; color: var(--text-color); margin: 0 0 4px 0;">
            Unit Kerja Tata Usaha
        </h3>
        <p style="color: var(--text-muted); font-size: var(--text-sm, 0.8125rem); margin: 0;">
            Akses langsung ke setiap divisi operasional tendik sekolah.
        </p>
    </div>

    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 16px; margin-bottom: 30px;">
        <a href="{{ route('dashboard.tendik', ['bidang' => 'persuratan']) }}" class="card" style="padding: 16px 20px; border-radius: var(--radius-lg, 12px); margin: 0; text-decoration: none; color: inherit; border: 1px solid var(--border-color); display: flex; align-items: center; gap: 14px; transition: all 0.2s ease;">
            <div style="width: 42px; height: 42px; border-radius: var(--radius-lg, 12px); background: rgba(20, 184, 166, 0.15); color: #14b8a6; display: flex; align-items: center; justify-content: center; font-size: var(--text-xl, 1.25rem);">
                <i class="fas fa-envelope-open-text"></i>
            </div>
            <div>
                <div style="font-weight: 700; font-size: var(--text-base, 0.875rem); color: var(--text-color);">Persuratan &amp; Kearsipan</div>
                <div style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted);">Agenda surat &amp; penomoran</div>
            </div>
        </a>

        <a href="{{ route('dashboard.tendik', ['bidang' => 'kepegawaian']) }}" class="card" style="padding: 16px 20px; border-radius: var(--radius-lg, 12px); margin: 0; text-decoration: none; color: inherit; border: 1px solid var(--border-color); display: flex; align-items: center; gap: 14px; transition: all 0.2s ease;">
            <div style="width: 42px; height: 42px; border-radius: var(--radius-lg, 12px); background: rgba(139, 92, 246, 0.15); color: var(--purple, #8b5cf6); display: flex; align-items: center; justify-content: center; font-size: var(--text-xl, 1.25rem);">
                <i class="fas fa-id-card-alt"></i>
            </div>
            <div>
                <div style="font-weight: 700; font-size: var(--text-base, 0.875rem); color: var(--text-color);">Kepegawaian</div>
                <div style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted);">KGB, cuti, dan arsip PTK</div>
            </div>
        </a>

        <a href="{{ route('dashboard.tendik', ['bidang' => 'sarpras']) }}" class="card" style="padding: 16px 20px; border-radius: var(--radius-lg, 12px); margin: 0; text-decoration: none; color: inherit; border: 1px solid var(--border-color); display: flex; align-items: center; gap: 14px; transition: all 0.2s ease;">
            <div style="width: 42px; height: 42px; border-radius: var(--radius-lg, 12px); background: rgba(245, 158, 11, 0.15); color: var(--warning, #f59e0b); display: flex; align-items: center; justify-content: center; font-size: var(--text-xl, 1.25rem);">
                <i class="fas fa-building"></i>
            </div>
            <div>
                <div style="font-weight: 700; font-size: var(--text-base, 0.875rem); color: var(--text-color);">Sarana Prasarana</div>
                <div style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted);">Inventaris &amp; aset sekolah</div>
            </div>
        </a>

        <a href="{{ route('dashboard.tendik', ['bidang' => 'kesiswaan']) }}" class="card" style="padding: 16px 20px; border-radius: var(--radius-lg, 12px); margin: 0; text-decoration: none; color: inherit; border: 1px solid var(--border-color); display: flex; align-items: center; gap: 14px; transition: all 0.2s ease;">
            <div style="width: 42px; height: 42px; border-radius: var(--radius-lg, 12px); background: rgba(59, 130, 246, 0.15); color: var(--primary, #3b82f6); display: flex; align-items: center; justify-content: center; font-size: var(--text-xl, 1.25rem);">
                <i class="fas fa-user-graduate"></i>
            </div>
            <div>
                <div style="font-weight: 700; font-size: var(--text-base, 0.875rem); color: var(--text-color);">Kesiswaan</div>
                <div style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted);">Administrasi buku induk siswa</div>
            </div>
        </a>
    </div>
@endsection
