@extends('layouts.dashboard')

@section('title', 'Portal Tendik — SAE')
@section('dash_title', $isKepalaTas ?? false ? 'Portal TAS' : 'Portal Tendik')

@section('content')
<div class="dash-content-inner">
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
            ? $sessionUser['name'] ?? ($sessionUser['nama'] ?? 'Tenaga Kependidikan')
            : $sessionUser->name ?? ($sessionUser->nama ?? 'Tenaga Kependidikan');

        $activeSection = $viewSection ?? 'umum';

        // Daftar semua bidang tugas untuk switcher Kepala TAS & Tendik Multi-Tugas
        $allDomains = [
            'umum' => ['label' => 'Portal Umum', 'icon' => 'fas fa-gauge-high', 'color' => '#3b82f6'],
            'kepala-tas' => ['label' => 'Ikhtisar Koordinator', 'icon' => 'fas fa-landmark', 'color' => '#10b981'],
            'piket' => ['label' => 'Guru Piket', 'icon' => 'fas fa-clipboard-user', 'color' => '#8b5cf6'],
            'kesiswaan' => ['label' => 'Kesiswaan', 'icon' => 'fas fa-user-graduate', 'color' => '#3b82f6'],
            'kepegawaian' => ['label' => 'Kepegawaian', 'icon' => 'fas fa-id-badge', 'color' => '#8b5cf6'],
            'sarpras' => ['label' => 'Sarpras & Aset', 'icon' => 'fas fa-building', 'color' => '#f59e0b'],
            'laboran' => ['label' => 'Laboratorium', 'icon' => 'fas fa-flask', 'color' => '#06b6d4'],
            'perpustakaan' => ['label' => 'Perpustakaan', 'icon' => 'fas fa-book-open', 'color' => '#ec4899'],
            'teknisi' => ['label' => 'Teknisi IT', 'icon' => 'fas fa-network-wired', 'color' => '#6366f1'],
            'keamanan' => ['label' => 'Keamanan & Tamu', 'icon' => 'fas fa-shield-halved', 'color' => '#ef4444'],
            'persuratan' => [
                'label' => 'Persuratan & Arsip',
                'icon' => 'fas fa-envelope-open-text',
                'color' => '#14b8a6',
            ],
            'penjaga' => ['label' => 'Fasilitas & Penjaga', 'icon' => 'fas fa-broom', 'color' => '#84cc16'],
        ];
    @endphp

    <!-- Welcome Banner -->
    <div class="dash-banner">
        <div>
            <span class="dash-banner-greeting">{{ $greeting }}</span>
            <h2 class="dash-banner-name">
                {{ $userName }}<span class="dash-banner-meta"> &bull; {{ $bagianTugas ?? 'Tenaga Administrasi Sekolah' }}</span>
            </h2>
            <p class="dash-banner-desc">
                Ringkasan tugas harian, presensi, dan aktivitas tenaga kependidikan.
            </p>
            <div style="display: flex; align-items: center; gap: 6px; flex-wrap: wrap; margin-top: 6px;">
                @if (!empty(session('user.nip', $gtk->nip ?? null)))
                    <span class="badge badge-warning">NIP {{ session('user.nip', $gtk->nip) }}</span>
                @endif
                @if (!empty($gtk->status_kepegawaian_id_str))
                    <span class="badge badge-info">{{ $gtk->status_kepegawaian_id_str }}</span>
                @endif
                <span class="badge badge-primary">TA. {{ \App\Support\SemesterHelper::getActiveSemesterLabel() }}</span>
                @if ($isKepalaTas ?? false)
                    <span class="badge badge-success">Kepala TAS</span>
                @endif
            </div>
        </div>
        @php
            $kartuPegawaiId = $gtk->ptk_id ?? (session('user.ptk_id') ?: (session('user.pengguna_id') ?: session('user.username')));
        @endphp
        @if ($kartuPegawaiId)
            <div class="dash-banner-actions">
                <button type="button" class="btn btn-outline" onclick="openKartuPegawaiModal('{{ $kartuPegawaiId }}')"
                    style="width: 38px; height: 38px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: var(--radius-md, 8px); font-size: var(--text-md, 1rem); border-color: var(--accent, #06b6d4); color: var(--accent, #06b6d4);"
                    title="Lihat / Cetak Kartu Pegawai Digital" aria-label="Lihat / Cetak Kartu Pegawai Digital">
                    <i class="fas fa-id-card"></i>
                </button>
            </div>
        @endif
    </div>

    <!-- Dynamic Section Content by Domain -->
    @include('dashboard.tendik.section-' . $activeSection)

    <!-- Modal Pratinjau Kartu Pegawai Digital (Layar Penuh, Swipeable) -->
    @include('kartu-pegawai.modal-fullscreen')
</div>
@endsection

@push('scripts')
    <script src="{{ asset('vendor/chartjs/chart.umd.js') }}"></script>
    <script
        src="{{ asset('js/tendik-dashboard.js') }}?v={{ file_exists(public_path('js/tendik-dashboard.js')) ? filemtime(public_path('js/tendik-dashboard.js')) : time() }}">
    </script>
    <script
        src="{{ asset('js/tendik-cluster-akademik.js') }}?v={{ file_exists(public_path('js/tendik-cluster-akademik.js')) ? filemtime(public_path('js/tendik-cluster-akademik.js')) : time() }}">
    </script>
    <script
        src="{{ asset('js/tendik-cluster-sarana.js') }}?v={{ file_exists(public_path('js/tendik-cluster-sarana.js')) ? filemtime(public_path('js/tendik-cluster-sarana.js')) : time() }}">
    </script>
    <script
        src="{{ asset('js/tendik-cluster-layanan.js') }}?v={{ file_exists(public_path('js/tendik-cluster-layanan.js')) ? filemtime(public_path('js/tendik-cluster-layanan.js')) : time() }}">
    </script>
@endpush
