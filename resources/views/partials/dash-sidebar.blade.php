@php
    $user = session('user');
    $userName = is_array($user)
        ? $user['name'] ?? ($user['nama'] ?? 'Pengguna')
        : $user->name ?? ($user->nama ?? 'Pengguna');
    $rawRole = is_array($user)
        ? $user['role'] ?? ($user['peran_id_str'] ?? 'peserta_didik')
        : $user->role ?? ($user->peran_id_str ?? 'peserta_didik');
    $role = match (strtolower(trim($rawRole))) {
        'admin', 'administrator', 'operator' => 'admin',
        'guru', 'ptk' => 'guru',
        'tendik', 'tenaga kependidikan', 'tata usaha', 'pegawai' => 'tendik',
        'orang tua', 'orang_tua', 'wali murid', 'wali_murid' => 'orang_tua',
        default => 'peserta_didik',
    };

    $dashHomeRoute = match ($role) {
        'admin' => 'dashboard.admin',
        'guru' => 'dashboard.guru',
        'tendik' => 'dashboard.tendik',
        'orang_tua' => 'dashboard.orang-tua',
        default => 'dashboard.peserta-didik',
    };

    // Evaluasi gabungan: hak role dasar + tugas tambahan aktif pengguna
    $can = fn(string $key, string $action = 'read') => \App\Models\RolePermission::canAccess(
        $user ?: $role,
        $key,
        $action,
    );

    // Safe route helper
    $href = fn(string $routeName, string $fallback = '#') => \Illuminate\Support\Facades\Route::has($routeName)
        ? route($routeName)
        : $fallback;

    // Badge notifikasi sidebar: cocokkan halaman tujuan secara persis (path + tab).
    // Badge tidak diwariskan dari submenu ke grup induk agar tidak dobel.
    // Sumber tunggal: SystemNotificationService::badgeCount().
    $notifBadge = function (?string $url, bool $matchAnyTab = true) use ($user): int {
        try {
            return \App\Services\SystemNotificationService::badgeCount($user, $url, $matchAnyTab);
        } catch (\Throwable $e) {
            // Sidebar tetap tampil walau notifikasi gagal dimuat
            return 0;
        }
    };

    // Ambil daftar tugas tambahan aktif pengguna saat ini untuk badge/info sidebar
    $userDuties = [];
    if (in_array($role, ['guru', 'tendik'])) {
        $uId = is_array($user)
            ? $user['id'] ?? ($user['pengguna_id'] ?? null)
            : $user->id ?? ($user->pengguna_id ?? null);
        $pId = is_array($user) ? $user['ptk_id'] ?? null : $user->ptk_id ?? null;
        if (
            ($uId || $pId) &&
            \Illuminate\Support\Facades\Schema::hasTable('ptk_tugas_tambahan') &&
            \Illuminate\Support\Facades\Schema::hasTable('ref_tugas_tambahan')
        ) {
            $userDuties = \DB::table('ptk_tugas_tambahan as ptt')
                ->join('ref_tugas_tambahan as rtt', 'ptt.tugas_tambahan_id', '=', 'rtt.id')
                ->where('ptt.is_active', true)
                ->where('rtt.is_active', true)
                ->where(function ($q) use ($uId, $pId) {
                    if ($uId) {
                        $q->where('ptt.user_id', $uId);
                    }
                    if ($pId) {
                        $q->orWhere('ptt.ptk_id', $pId);
                    }
                })
                ->select('rtt.kode', 'rtt.nama', 'rtt.bidang', 'rtt.ekuivalensi_jam', 'ptt.rombel_id')
                ->get();
        }
    }

    // Izin tingkat peran dasar (Master/Manajemen data hanya tampil di grup utama jika diizinkan di level role)
    $canRoleCache = [];
    $canRole = function (string $key) use ($role, $can, &$canRoleCache) {
        if (array_key_exists($key, $canRoleCache)) {
            return $canRoleCache[$key];
        }
        if ($role === 'admin') {
            return $canRoleCache[$key] = !\App\Models\RolePermission::isForbiddenForRole('admin', $key);
        }
        if (!\Illuminate\Support\Facades\Schema::hasTable('role_permissions')) {
            return $canRoleCache[$key] = false;
        }
        $row = \App\Models\RolePermission::where('role', $role)->where('permission_key', $key)->first();
        return $canRoleCache[$key] = ($row ? (bool) ($row->is_allowed && $row->can_read) : false);
    };

    // Ekstrakurikuler: admin lewat Master Data, pembina lewat menu grup sendiri
    $hasEkskulAdmin = $role === 'admin' && $can('menu_ekskul');
    $hasEkskulPembina = $role !== 'admin' && $can('menu_ekskul');

    // Master Data Submenus (Hanya jika diizinkan di tingkat role dasar atau admin)
    $hasMasterData =
        $canRole('menu_kompetensi_keahlian') ||
        $canRole('menu_rombel') ||
        $hasEkskulAdmin ||
        $canRole('menu_pembelajaran') ||
        $canRole('menu_analisis_pembelajaran') ||
        $canRole('menu_jadwal_kbm') ||
        $canRole('menu_kalender_pendidikan') ||
        $canRole('menu_peta_sekolah');

    // Manajemen Data Submenus (Hanya jika diizinkan di tingkat role dasar atau admin)
    $hasPesertaDidik = $canRole('menu_peserta_didik_aktif') || $canRole('menu_peserta_didik_tidak_aktif');
    $hasGuru = $canRole('menu_guru_aktif') || $canRole('menu_guru_tidak_aktif');
    $hasTendik = $canRole('menu_tendik_aktif') || $canRole('menu_tendik_tidak_aktif');
    $hasManajemenData = $hasPesertaDidik || $hasGuru || $hasTendik || $canRole('menu_gtk_non_asn');

    // Section: Utama
    $hasUtama = $can('menu_dashboard') || $can('menu_dapodik') || $hasMasterData || $hasManajemenData || $can('menu_aktivitas_database') || $role === 'admin';

    // Section: Layanan Digital
    $hasLayananDigital =
        !in_array($role, ['orang_tua', 'peserta_didik'], true) &&
        ($canRole('menu_formulir') ||
            $canRole('menu_sertifikat_akreditasi') ||
            $canRole('menu_pengumuman') ||
            $canRole('menu_rfid') ||
            $canRole('menu_kartu_pelajar') ||
            $canRole('menu_pip') ||
            $canRole('menu_e_izin') ||
            $canRole('menu_kebutuhan_mbg'));

    // Section: Akademik Digital (E-Learning & CBT)
    $hasAkademikDigital =
        !in_array($role, ['orang_tua'], true) &&
        ($canRole('menu_elearning') || $canRole('menu_cbt'));

    // Section: Sistem
    $hasPengaturan =
        $can('menu_pengguna') || $can('menu_hak_akses') || $can('menu_pengaturan') || $can('menu_maintenance');
    $hasSistem = $hasPengaturan || $can('menu_update');

    // Section: Akademik Guru
    $hasAkademikGuru = $can('menu_presensi_mengajar') || $can('menu_agenda_kbm') || $can('menu_presensi_peserta_didik');

    // Section: Portal Peserta Didik (Khusus Peserta Didik)
    $hasPortalPesertaDidik = $role === 'peserta_didik';

    // Section: Wali Kelas (Khusus Guru dengan Tugas Tambahan Wali Kelas atau Siswa Koordinator)
    $hasWaliKelasDuty = collect($userDuties)->contains('kode', 'WALI_KELAS');
    $hasWaliKelas =
        ($hasWaliKelasDuty || ($role === 'peserta_didik' && \App\Models\RolePermission::isKoordinator($user))) &&
        ($can('menu_wali_kelas') ||
            $can('menu_wali_kelas_aktif') ||
            $can('menu_wali_kelas_tidak_aktif') ||
            $can('menu_wali_kelas_jadwal') ||
            $can('menu_wali_kelas_presensi') ||
            $can('menu_wali_kelas_agenda') ||
            $can('menu_wali_kelas_pip') ||
            $can('menu_wali_kelas_validasi'));
    $waliKelasRombelName = in_array($role, ['guru', 'peserta_didik'], true)
        ? \App\Models\RolePermission::getWaliKelasRombel($user)
        : null;

    // Kumpulkan modul sistem tambahan yang aktif tapi belum ter-render pada template bawaan
    $allKnownModules = \App\Models\RolePermission::getAllSystemModules();
    $renderedMenuKeys = [
        'menu_dashboard',
        'menu_dapodik',
        'menu_kompetensi_keahlian',
        'menu_rombel',
        'menu_ekskul',
        'menu_pembelajaran',
        'menu_analisis_pembelajaran',
        'menu_kalender_pendidikan',
        'menu_peserta_didik_aktif',
        'menu_peserta_didik_tidak_aktif',
        'menu_wali_kelas',
        'menu_wali_kelas_aktif',
        'menu_wali_kelas_tidak_aktif',
        'menu_wali_kelas_jadwal',
        'menu_wali_kelas_presensi',
        'menu_wali_kelas_agenda',
        'menu_wali_kelas_pip',
        'menu_wali_kelas_validasi',
        'menu_guru_aktif',
        'menu_guru_tidak_aktif',
        'menu_tendik_aktif',
        'menu_tendik_tidak_aktif',
        'menu_berkas_peserta_didik',
        'menu_perubahan_data',
        'menu_verval_pd',
        'menu_presensi_mengajar',
        'menu_agenda_kbm',
        'menu_presensi_peserta_didik',
        'menu_persuratan',
        'menu_kesiswaan',
        'menu_kepegawaian',
        'menu_aktivitas_tendik',
        'menu_laporan_tendik',
        'menu_inventaris',
        'menu_surat_izin_pd',
        'menu_riwayat_rfid',
        'menu_jadwal_pelajaran',
        'menu_validasi_berkas',
        'menu_formulir',
        'menu_sertifikat_akreditasi',
        'menu_pengumuman',
        'menu_rfid',
        'menu_e_izin',
        'menu_poin',
        'menu_kelulusan',
        'menu_pengguna',
        'menu_hak_akses',
        'menu_pengaturan',
        'menu_maintenance',
        'menu_update',
        'menu_elearning',
        'menu_cbt',
    ];
    $extraModules = [];
    foreach ($allKnownModules as $mKey => $mMeta) {
        if (!in_array($mKey, $renderedMenuKeys, true) && $can($mKey)) {
            $extraModules[] = $mMeta;
        }
    }
@endphp

<aside class="dash-sidebar" id="dashSidebar">
    @include('partials.dash-sidebar-brand')

    @php
        $userFoto = is_array($user) ? $user['foto_url'] ?? null : $user->foto_url ?? null;
    @endphp
    @include('partials.dash-sidebar-user')

    <!-- Navigation List -->
    <div class="dash-sidebar-nav">
        @if ($hasUtama)
            <span class="nav-section-label">Utama</span>

            @php
                $primaryTendikDuty = null;
                $tendikBidangParam = null;
                if ($role === 'tendik') {
                    $dutyMap = [
                        'STAF_PERSURATAN' => 'persuratan',
                        'STAF_KESISWAAN' => 'kesiswaan',
                        'STAF_KEPEGAWAIAN' => 'kepegawaian',
                        'STAF_SARPRAS' => 'sarpras',
                        'LABORAN' => 'laboran',
                        'PUSTAKAWAN' => 'perpustakaan',
                        'TEKNISI_IT' => 'teknisi',
                        'SATPAM' => 'keamanan',
                        'PENJAGA_SEKOLAH' => 'penjaga',
                        'GURU_PIKET' => 'piket',
                        'KEPALA_TAS' => 'kepala-tas',
                    ];
                    $primaryTendikDuty = collect($userDuties)->first(fn($d) => isset($dutyMap[$d->kode]));
                    if ($primaryTendikDuty) {
                        $tendikBidangParam = $dutyMap[$primaryTendikDuty->kode] ?? null;
                    }
                }

                $dashRoute = match ($role) {
                    'admin' => route('dashboard.admin'),
                    'guru' => route('dashboard.guru'),
                    'tendik' => route('dashboard.tendik'),
                    'peserta_didik' => route('dashboard.peserta-didik'),
                    'orang_tua' => route('dashboard.orang-tua'),
                    default => route('dashboard.admin'),
                };
                $dashLabel = match ($role) {
                    'admin' => 'Dashboard Utama',
                    'guru' => 'Dashboard Guru',
                    'tendik' => 'Dashboard Tendik',
                    'peserta_didik' => 'Dashboard Peserta Didik',
                    'orang_tua' => 'Portal Orang Tua',
                    default => 'Dashboard',
                };
                $dashActive =
                    ($role === 'tendik'
                        ? request()->routeIs('dashboard.tendik')
                        : request()->routeIs('dashboard.' . $role)) ||
                    ($role === 'peserta_didik' &&
                        (request()->routeIs('dashboard.peserta-didik') ||
                            request()->routeIs('dashboard.peserta_didik'))) ||
                    ($role === 'orang_tua' &&
                        (request()->routeIs('dashboard.orang-tua') || request()->routeIs('dashboard.orang_tua')));
            @endphp

            @if ($can('menu_dashboard'))
                <a href="{{ $dashRoute }}" class="dash-nav-link {{ $dashActive ? 'active' : '' }}">
                    <span class="nav-icon"><i class="fas fa-fw fa-gauge-high"></i></span>
                    <span class="nav-label">{{ $dashLabel }}</span>
                </a>
            @endif

            {{-- Pengumuman Sekolah Khusus Orang Tua di Menu Utama --}}
            @if ($role === 'orang_tua')
                <a href="{{ route('dashboard.informasi.index') }}"
                    class="dash-nav-link {{ request()->routeIs('dashboard.informasi*') ? 'active' : '' }}">
                    <span class="nav-icon"><i class="fas fa-fw fa-bullhorn text-accent"></i></span>
                    <span class="nav-label">Pengumuman Sekolah</span>
                </a>
            @endif

            {{-- Target & Capaian, Input Aktivitas, dan Laporan Kinerja Khusus Tendik --}}
            @if ($role === 'tendik')
                @if ($can('menu_target_capaian'))
                    <a href="{{ route('dashboard.tendik.target.index') }}"
                        class="dash-nav-link {{ request()->routeIs('dashboard.tendik.target*') ? 'active' : '' }}">
                        <span class="nav-icon"><i class="fas fa-fw fa-bullseye"></i></span>
                        <span class="nav-label">Target &amp; Capaian</span>
                    </a>
                @endif
                @if ($can('menu_aktivitas_tendik'))
                    <a href="{{ route('dashboard.tendik.aktivitas.index') }}"
                        class="dash-nav-link {{ request()->routeIs('dashboard.tendik.aktivitas*') ? 'active' : '' }}">
                        <span class="nav-icon"><i class="fas fa-fw fa-clipboard-check"></i></span>
                        <span class="nav-label">Input Aktivitas</span>
                    </a>
                @endif
                @if ($can('menu_laporan_tendik'))
                    <a href="{{ route('dashboard.tendik.laporan.index') }}"
                        class="dash-nav-link {{ request()->routeIs('dashboard.tendik.laporan*') ? 'active' : '' }}">
                        <span class="nav-icon"><i class="fas fa-fw fa-file-lines"></i></span>
                        <span class="nav-label">Laporan Kinerja</span>
                    </a>
                @endif
            @endif

            @if ($can('menu_dapodik'))
                <a href="{{ route('dashboard.dapodik') }}"
                    class="dash-nav-link {{ request()->routeIs('dashboard.dapodik*') ? 'active' : '' }}">
                    <span class="nav-icon"><i class="fas fa-fw fa-cloud-arrow-down"></i></span>
                    <span class="nav-label">Tarik Data Dapodik</span>
                </a>
            @endif

            {{-- Master Data (Collapsible) - Posisi di atas Manajemen Data --}}
            @if ($hasMasterData)
                @php
                    $isMasterDataActive =
                        request()->routeIs('dashboard.kompetensi-keahlian.*') ||
                        request()->routeIs('dashboard.kompetensi-keahlian') ||
                        request()->routeIs('dashboard.rombel.*') ||
                        request()->routeIs('dashboard.rombel') ||
                        request()->routeIs('dashboard.pembelajaran.*') ||
                        request()->routeIs('dashboard.pembelajaran') ||
                        request()->routeIs('dashboard.analisis-pembelajaran.*') ||
                        (request()->routeIs('dashboard.jadwal-kbm.*') && !request()->routeIs('dashboard.jadwal-kbm.manual*')) ||
                        (request()->routeIs('dashboard.jadwal-kbm') && !request()->routeIs('dashboard.jadwal-kbm.manual*')) ||
                        request()->routeIs('dashboard.kalender-pendidikan.*') ||
                        request()->routeIs('dashboard.kalender-pendidikan') ||
                        request()->routeIs('dashboard.sarpras.peta.*') ||
                        request()->routeIs('dashboard.sarpras.peta');
                @endphp
                <div class="dash-nav-group {{ $isMasterDataActive ? 'open active-group' : '' }}">
                    <button type="button" class="dash-nav-toggle">
                        <div class="dash-nav-toggle-main">
                            <span class="nav-icon"><i class="fas fa-fw fa-cubes"></i></span>
                            <span class="nav-label">Master Data</span>
                        </div>
                        <i class="fas fa-chevron-right arrow-icon"></i>
                    </button>
                    <div class="dash-nav-submenu">
                        @if ($can('menu_kompetensi_keahlian'))
                            <a href="{{ route('dashboard.kompetensi-keahlian.index') }}"
                                class="dash-nav-sublink {{ request()->routeIs('dashboard.kompetensi-keahlian*') ? 'active' : '' }}">
                                <span class="nav-icon sub-icon"><i class="fas fa-fw fa-laptop-code"></i></span>
                                <span class="nav-label">Keahlian</span>
                            </a>
                        @endif

                        {{-- Rombel (Direct Sublink dengan Tab di Halaman) --}}
                        @if ($can('menu_rombel'))
                            <a href="{{ route('dashboard.rombel.reguler') }}"
                                class="dash-nav-sublink {{ request()->routeIs('dashboard.rombel*') ? 'active' : '' }}">
                                <span class="nav-icon sub-icon"><i class="fas fa-fw fa-school"></i></span>
                                <span class="nav-label">Rombel</span>
                            </a>
                        @endif

                        {{-- Ekstrakurikuler (admin; berisi tab Ekstrakurikuler & Anggota) --}}
                        @if ($hasEkskulAdmin)
                            <a href="{{ route('dashboard.ekskul.index') }}"
                                class="dash-nav-sublink {{ request()->routeIs('dashboard.ekskul*') ? 'active' : '' }}">
                                <span class="nav-icon sub-icon"><i class="fas fa-fw fa-futbol"></i></span>
                                <span class="nav-label">Ekstrakurikuler</span>
                            </a>
                        @endif

                        {{-- Analisis Pembelajaran (submenu Master Data, sebelum Pembelajaran) --}}
                        @if ($can('menu_analisis_pembelajaran'))
                            <a href="{{ route('dashboard.analisis-pembelajaran.index') }}"
                                class="dash-nav-sublink {{ request()->routeIs('dashboard.analisis-pembelajaran*') ? 'active' : '' }}">
                                <span class="nav-icon sub-icon"><i class="fas fa-fw fa-calculator"></i></span>
                                <span class="nav-label">Analisis Pembelajaran</span>
                            </a>
                        @endif

                        @if ($can('menu_pembelajaran'))
                            <a href="{{ route('dashboard.pembelajaran.index') }}"
                                class="dash-nav-sublink {{ request()->routeIs('dashboard.pembelajaran*') ? 'active' : '' }}">
                                <span class="nav-icon sub-icon"><i class="fas fa-fw fa-book-bookmark"></i></span>
                                <span class="nav-label">Pembelajaran</span>
                            </a>
                        @endif

                        {{-- Jadwal KBM (Direct Sublink dengan Tab di Halaman) --}}
                        @if ($can('menu_jadwal_kbm'))
                            <a href="{{ route('dashboard.jadwal-kbm.index') }}"
                                class="dash-nav-sublink {{ request()->routeIs('dashboard.jadwal-kbm*') && !request()->routeIs('dashboard.jadwal-kbm.manual*') ? 'active' : '' }}">
                                <span class="nav-icon sub-icon"><i class="fas fa-fw fa-calendar-alt"></i></span>
                                <span class="nav-label">Jadwal KBM</span>
                            </a>
                        @endif

                        @if ($can('menu_kalender_pendidikan'))
                            <a href="{{ route('dashboard.kalender-pendidikan.index') }}"
                                class="dash-nav-sublink {{ request()->routeIs('dashboard.kalender-pendidikan*') ? 'active' : '' }}">
                                <span class="nav-icon sub-icon"><i class="fas fa-fw fa-calendar-days"></i></span>
                                <span class="nav-label">Kalender Pendidikan</span>
                                @if (($n = $notifBadge(route('dashboard.kalender-pendidikan.index'))) > 0)
                                    <span class="dash-nav-count">{{ $n }}</span>
                                @endif
                            </a>
                        @endif

                        @if ($can('menu_peta_sekolah'))
                            <a href="{{ route('dashboard.sarpras.peta.index') }}"
                                class="dash-nav-sublink {{ request()->routeIs('dashboard.sarpras.peta*') ? 'active' : '' }}">
                                <span class="nav-icon sub-icon"><i class="fas fa-fw fa-map-location-dot"></i></span>
                                <span class="nav-label">Peta Sekolah</span>
                            </a>
                        @endif
                    </div>
                </div>
            @endif

            {{-- Manajemen Data (Collapsible) --}}
            @if ($hasManajemenData)
                @php
                    $isPesertaDidikActive =
                        request()->routeIs('dashboard.peserta-didik-aktif*') ||
                        request()->routeIs('dashboard.peserta-didik-tidak-aktif*');
                    $isGuruActive =
                        request()->routeIs('dashboard.guru-aktif*') ||
                        request()->routeIs('dashboard.guru-tidak-aktif*');
                    $isTendikActive =
                        request()->routeIs('dashboard.tendik-aktif*') ||
                        request()->routeIs('dashboard.tendik-tidak-aktif*');
                    $isManajemenDataActive =
                        $isPesertaDidikActive ||
                        $isGuruActive ||
                        $isTendikActive ||
                        request()->routeIs('dashboard.gtk-non-asn*') ||
                        request()->routeIs('dashboard.berkas-peserta-didik*') ||
                        request()->routeIs('dashboard.perubahan-data*');
                @endphp
                <div class="dash-nav-group {{ $isManajemenDataActive ? 'open active-group' : '' }}">
                    <button type="button" class="dash-nav-toggle">
                        <div class="dash-nav-toggle-main">
                            <span class="nav-icon"><i class="fas fa-fw fa-folder-tree"></i></span>
                            <span class="nav-label">Manajemen Data</span>
                        </div>
                        <i class="fas fa-chevron-right arrow-icon"></i>
                    </button>
                    <div class="dash-nav-submenu">
                        {{-- Sub menu langsung: Peserta Didik (Aktif / Tidak Aktif jadi tab di halaman) --}}
                        @if ($hasPesertaDidik)
                            <a href="{{ route('dashboard.peserta-didik-aktif.index') }}"
                                class="dash-nav-sublink {{ $isPesertaDidikActive ? 'active' : '' }}">
                                <span class="nav-icon sub-icon"><i class="fas fa-fw fa-user-graduate"></i></span>
                                <span class="nav-label">Peserta Didik</span>
                            </a>
                        @endif

                        {{-- Sub menu langsung: GTK (Guru & Tendik jadi tab di halaman) --}}
                        @if ($hasGuru || $hasTendik)
                            <a href="{{ route('dashboard.guru-aktif.index', ['tab' => 'guru']) }}"
                                class="dash-nav-sublink {{ $isGuruActive ? 'active' : '' }}">
                                <span class="nav-icon sub-icon"><i class="fas fa-fw fa-chalkboard-user"></i></span>
                                <span class="nav-label">Guru</span>
                            </a>
                            <a href="{{ route('dashboard.tendik-aktif.index', ['tab' => 'tendik']) }}"
                                class="dash-nav-sublink {{ $isTendikActive ? 'active' : '' }}">
                                <span class="nav-icon sub-icon"><i class="fas fa-fw fa-id-badge"></i></span>
                                <span class="nav-label">Tendik</span>
                            </a>
                        @endif

                        {{-- Sub menu langsung: GTK Non-ASN (input lokal, di luar Dapodik) --}}
                        @if ($can('menu_gtk_non_asn'))
                            <a href="{{ route('dashboard.gtk-non-asn.index') }}"
                                class="dash-nav-sublink {{ request()->routeIs('dashboard.gtk-non-asn*') ? 'active' : '' }}">
                                <span class="nav-icon sub-icon"><i class="fas fa-fw fa-user-clock"></i></span>
                                <span class="nav-label">GTK Non-ASN</span>
                            </a>
                        @endif
                    </div>
                </div>
            @endif

            {{-- Verval PD (Collapsible, khusus admin) --}}
            @if ($can('menu_verval_pd'))
                @php
                    $isVervalPdMutasiActive =
                        request()->routeIs('dashboard.kesiswaan.administrasi.*') &&
                        request()->query('tab') === 'mutasi';
                    $isVervalPdActive =
                        request()->routeIs('dashboard.verval-pd*') || $isVervalPdMutasiActive;
                @endphp
                <div class="dash-nav-group {{ $isVervalPdActive ? 'open active-group' : '' }}">
                    <button type="button" class="dash-nav-toggle">
                        <div class="dash-nav-toggle-main">
                            <span class="nav-icon"><i class="fas fa-fw fa-user-shield"></i></span>
                            <span class="nav-label">Verval PD</span>
                        </div>
                        <i class="fas fa-chevron-right arrow-icon"></i>
                    </button>
                    <div class="dash-nav-submenu">
                        <a href="{{ route('dashboard.verval-pd.residu') }}"
                            class="dash-nav-sublink {{ request()->routeIs('dashboard.verval-pd.residu*') ? 'active' : '' }}">
                            <span class="nav-icon sub-icon"><i class="fas fa-fw fa-file-circle-exclamation"></i></span>
                            <span class="nav-label">Residu</span>
                            @if (($n = $notifBadge(route('dashboard.verval-pd.residu'))) > 0)
                                <span class="dash-nav-count">{{ $n }}</span>
                            @endif
                        </a>
                        <a href="{{ route('dashboard.verval-pd.berkas') }}"
                            class="dash-nav-sublink {{ request()->routeIs('dashboard.verval-pd.berkas*') ? 'active' : '' }}">
                            <span class="nav-icon sub-icon"><i class="fas fa-fw fa-folder-open"></i></span>
                            <span class="nav-label">Data &amp; Berkas</span>
                            @if (($n = $notifBadge(route('dashboard.verval-pd.berkas'))) > 0)
                                <span class="dash-nav-count">{{ $n }}</span>
                            @endif
                        </a>
                        <a href="{{ route('dashboard.verval-pd.perubahan') }}"
                            class="dash-nav-sublink {{ request()->routeIs('dashboard.verval-pd.perubahan*') ? 'active' : '' }}">
                            <span class="nav-icon sub-icon"><i class="fas fa-fw fa-file-pen"></i></span>
                            <span class="nav-label">Perubahan</span>
                            @if (($n = $notifBadge(route('dashboard.verval-pd.perubahan'))) > 0)
                                <span class="dash-nav-count">{{ $n }}</span>
                            @endif
                        </a>
                        <a href="{{ route('dashboard.kesiswaan.administrasi.index', ['tab' => 'mutasi', 'ctx' => 'verval-pd']) }}"
                            class="dash-nav-sublink {{ $isVervalPdMutasiActive ? 'active' : '' }}">
                            <span class="nav-icon sub-icon"><i class="fas fa-fw fa-arrow-right-arrow-left"></i></span>
                            <span class="nav-label">Mutasi</span>
                            @if (($n = $notifBadge(route('dashboard.kesiswaan.administrasi.index', ['tab' => 'mutasi']))) > 0)
                                <span class="dash-nav-count">{{ $n }}</span>
                            @endif
                        </a>
                    </div>
                </div>
            @endif

            {{-- Monitoring (Posisi di bawah Manajemen Data) --}}
            @if ($role === 'admin' || $can('menu_aktivitas_database'))
                <a href="{{ route('dashboard.aktivitas-database.index') }}"
                    class="dash-nav-link {{ request()->routeIs('dashboard.aktivitas-database*') ? 'active' : '' }}">
                    <span class="nav-icon"><i class="fas fa-fw fa-database"></i></span>
                    <span class="nav-label">Monitoring</span>
                </a>
            @endif
        @endif

        {{-- Layanan Guru (Tugas Pokok Guru) --}}
        @php
            $hasAkademik =
                $role === 'guru' &&
                ($can('menu_jadwal_pelajaran') ||
                    $can('menu_jadwal_kbm') ||
                    $can('menu_presensi_mengajar') ||
                    $can('menu_agenda_kbm') ||
                    $can('menu_presensi_peserta_didik') ||
                    $can('menu_peserta_didik_aktif') ||
                    $can('menu_wali_kelas_aktif'));
            $isJadwalGuruActive =
                request()->routeIs('dashboard.jadwal-pelajaran*') &&
                ($role === 'guru' ||
                    request('view') === 'guru' ||
                    (!request('view') && $role !== 'peserta_didik' && $role !== 'orang_tua'));
            $isAkademikActive =
                request()->routeIs('dashboard.guru') ||
                request()->routeIs('dashboard.peserta-didik-aktif*') ||
                request()->routeIs('dashboard.presensi-mengajar.*') ||
                request()->routeIs('dashboard.presensi-mengajar') ||
                request()->routeIs('dashboard.agenda-kbm.*') ||
                request()->routeIs('dashboard.agenda-kbm') ||
                request()->routeIs('dashboard.presensi.kelas*') ||
                $isJadwalGuruActive;
        @endphp
        @if ($hasAkademik)
            <div class="dash-nav-group {{ $isAkademikActive ? 'open active-group' : '' }}">
                <button type="button" class="dash-nav-toggle">
                    <div class="dash-nav-toggle-main">
                        <span class="nav-icon"><i class="fas fa-fw fa-chalkboard-user"></i></span>
                        <span class="nav-label">Guru</span>
                    </div>
                    <i class="fas fa-chevron-right arrow-icon"></i>
                </button>
                <div class="dash-nav-submenu">

                    @if ($can('menu_presensi_peserta_didik') || $can('menu_peserta_didik_aktif') || $can('menu_wali_kelas_aktif'))
                        <a href="{{ route('dashboard.peserta-didik-aktif.index') }}"
                            class="dash-nav-sublink {{ request()->routeIs('dashboard.peserta-didik-aktif*') ? 'active' : '' }}">
                            <span class="nav-icon sub-icon"><i class="fas fa-fw fa-address-book"></i></span>
                            <span class="nav-label">Peserta Didik</span>
                        </a>
                    @endif

                    @if ($can('menu_jadwal_pelajaran') || $can('menu_jadwal_kbm'))
                        <a href="{{ route('dashboard.jadwal-pelajaran.index', ['view' => 'guru']) }}"
                            class="dash-nav-sublink {{ $isJadwalGuruActive ? 'active' : '' }}">
                            <span class="nav-icon sub-icon"><i class="fas fa-fw fa-calendar-days"></i></span>
                            <span class="nav-label">Jadwal Mengajar</span>
                        </a>
                    @endif

                    @if ($can('menu_presensi_mengajar'))
                        <a href="{{ route('dashboard.presensi-mengajar.index') }}"
                            class="dash-nav-sublink {{ request()->routeIs('dashboard.presensi-mengajar*') && request('ref') !== 'piket' ? 'active' : '' }}">
                            <span class="nav-icon sub-icon"><i class="fas fa-fw fa-calendar-check"></i></span>
                            <span class="nav-label">Presensi Mengajar</span>
                            @if (($n = $notifBadge(route('dashboard.presensi-mengajar.index'))) > 0)
                                <span class="dash-nav-count">{{ $n }}</span>
                            @endif
                        </a>
                    @endif

                    @if ($can('menu_presensi_peserta_didik'))
                        <a href="{{ route('dashboard.presensi.kelas') }}"
                            class="dash-nav-sublink {{ request()->routeIs('dashboard.presensi.kelas*') && request('ref') !== 'piket' ? 'active' : '' }}">
                            <span class="nav-icon sub-icon"><i class="fas fa-fw fa-users-viewfinder"></i></span>
                            <span class="nav-label">Presensi Kelas</span>
                        </a>
                    @endif

                    @if ($can('menu_agenda_kbm'))
                        <a href="{{ route('dashboard.agenda-kbm.index') }}"
                            class="dash-nav-sublink {{ request()->routeIs('dashboard.agenda-kbm*') && request('ref') !== 'piket' ? 'active' : '' }}">
                            <span class="nav-icon sub-icon"><i class="fas fa-fw fa-book-open-reader"></i></span>
                            <span class="nav-label">Jurnal &amp; Agenda KBM</span>
                            @if (($n = $notifBadge(route('dashboard.agenda-kbm.index'))) > 0)
                                <span class="dash-nav-count">{{ $n }}</span>
                            @endif
                        </a>
                    @endif

                </div>
            </div>
        @endif

        {{-- Tugas Tambahan / Modul: Tendik (Superadmin) atau Kepala TAS (Guru/Tendik yang bertugas Koordinator) --}}
        @php
            $hasKepalaTasDuty = collect($userDuties)->contains('kode', 'KEPALA_TAS');
            $hasKepalaTas =
                $hasKepalaTasDuty &&
                ($can('menu_kepala_tas') ||
                    $can('menu_persuratan') ||
                    $can('menu_surat_masuk') ||
                    $can('menu_surat_keluar') ||
                    $can('menu_pengaturan_persuratan') ||
                    $can('menu_kesiswaan') ||
                    $can('menu_kepegawaian') ||
                    $can('menu_sarpras') ||
                    $can('menu_laboran') ||
                    $can('menu_perpustakaan') ||
                    $can('menu_teknisi') ||
                    $can('menu_keamanan') ||
                    $can('menu_penjaga') ||
                    $can('menu_piket') ||
                    $can('menu_aktivitas_tendik') ||
                    $can('menu_target_capaian') ||
                    $can('menu_laporan_tendik'));

            $isPersuratanActive =
                (request()->routeIs('dashboard.tendik') && request()->query('bidang') === 'persuratan') ||
                request()->routeIs('dashboard.persuratan.*') ||
                request()->routeIs('dashboard.persuratan');
            $isKesiswaanActive =
                (request()->routeIs('dashboard.tendik') && request()->query('bidang') === 'kesiswaan') ||
                request()->routeIs('dashboard.kesiswaan.*') ||
                request()->routeIs('dashboard.kesiswaan');
            $isKepegawaianActive =
                (request()->routeIs('dashboard.tendik') && request()->query('bidang') === 'kepegawaian') ||
                request()->routeIs('dashboard.kepegawaian.*') ||
                request()->routeIs('dashboard.kepegawaian');
            $isSarprasDuty = collect($userDuties)->contains('kode', 'STAF_SARPRAS');
            $isLaboranDuty = collect($userDuties)->contains('kode', 'LABORAN');
            $isTeknisiDuty = collect($userDuties)->contains('kode', 'TEKNISI_IT');

            // Halaman yang dipakai bersama antar bidang
            $isBhpPage = request()->routeIs('dashboard.laboran.bhp*');
            $isAsetPage = request()->routeIs('dashboard.sarpras.aset*');
            $isPeminjamanPage = request()->routeIs('dashboard.sarpras.peminjaman*');
            $isSarprasMasterPage = request()->routeIs('dashboard.sarpras.ruang*') || $isAsetPage;

            // Prioritas pemilik halaman bersama: Sarpras > Laboran > Teknisi
            $teknisiOwnsPage =
                $isTeknisiDuty && !$isSarprasDuty && !$isLaboranDuty &&
                ($isSarprasMasterPage || $isBhpPage);
            $laboranOwnsPage =
                $isLaboranDuty && !$isSarprasDuty && !$isTeknisiDuty &&
                ($isAsetPage || $isPeminjamanPage || $isBhpPage);

            $isSarprasActive =
                (request()->routeIs('dashboard.tendik') && request()->query('bidang') === 'sarpras') ||
                // Semua halaman inti Sarpras, kecuali yang dimiliki Teknisi/Laboran
                (request()->routeIs('dashboard.sarpras.*') && !$teknisiOwnsPage && !$laboranOwnsPage) ||
                // BHP yang dititipkan di grup Sarpras (hanya saat tidak ada modul Laboran/Teknisi)
                ($isBhpPage && $can('menu_sarpras') && !$can('menu_laboran') && !$isTeknisiDuty) ||
                // Work Order & kebersihan yang dititipkan di grup Sarpras
                ($can('menu_teknisi') && !$isTeknisiDuty && request()->routeIs('dashboard.teknisi.work-order*')) ||
                ($can('menu_penjaga') && !collect($userDuties)->contains('kode', 'PENJAGA_SEKOLAH') && request()->routeIs('dashboard.penjaga.kebersihan*'));

            $isLaboranActive =
                (request()->routeIs('dashboard.tendik') && request()->query('bidang') === 'laboran') ||
                (request()->routeIs('dashboard.laboran.*') && !$isBhpPage) ||
                $laboranOwnsPage;

            $isPerpustakaanActive =
                (request()->routeIs('dashboard.tendik') && request()->query('bidang') === 'perpustakaan') ||
                request()->routeIs('dashboard.perpustakaan.*') ||
                request()->routeIs('dashboard.perpustakaan');

            $isTeknisiActive =
                (request()->routeIs('dashboard.tendik') && request()->query('bidang') === 'teknisi') ||
                request()->routeIs('dashboard.teknisi.*') ||
                request()->routeIs('dashboard.teknisi') ||
                $teknisiOwnsPage;
            $isKeamananActive =
                (request()->routeIs('dashboard.tendik') && request()->query('bidang') === 'keamanan') ||
                request()->routeIs('dashboard.keamanan.*');
            $isPenjagaActive =
                (request()->routeIs('dashboard.tendik') && request()->query('bidang') === 'penjaga') ||
                request()->routeIs('dashboard.penjaga.*');
            $isPiketActive =
                (request()->routeIs('dashboard.tendik') && request()->query('bidang') === 'piket') ||
                request()->routeIs('dashboard.piket.*');

            $isKepalaTasActive =
                $isPersuratanActive ||
                $isKesiswaanActive ||
                $isKepegawaianActive ||
                $isSarprasActive ||
                $isLaboranActive ||
                $isPerpustakaanActive ||
                $isTeknisiActive ||
                $isKeamananActive ||
                $isPenjagaActive ||
                $isPiketActive;
        @endphp
        @if ($hasKepalaTas)
            <div class="dash-nav-group {{ $isKepalaTasActive ? 'open active-group' : '' }}">
                <button type="button" class="dash-nav-toggle">
                    <div class="dash-nav-toggle-main">
                        <span class="nav-icon"><i
                                class="fas fa-fw {{ $role === 'admin' ? 'fa-id-badge' : 'fa-user-tie' }}"></i></span>
                        <span class="nav-label">{{ $role === 'admin' ? 'Tendik' : 'Kepala TAS' }}</span>
                        @if ($role !== 'admin')
                            <span class="badge badge-primary"
                                style="font-size: var(--text-2xs, 0.6875rem); padding: 2px 6px; margin-left: 6px; border-radius: var(--radius-xs, 4px); font-weight: 700;">
                                Koordinator
                            </span>
                        @endif
                    </div>
                    <i class="fas fa-chevron-right arrow-icon"></i>
                </button>
                <div class="dash-nav-submenu">
                    @if ($can('menu_kepala_tas'))
                        <a href="{{ $role === 'admin' ? route('dashboard.tendik') : route('dashboard.tendik', ['bidang' => 'kepala-tas']) }}"
                            class="dash-nav-sublink {{ request()->routeIs('dashboard.tendik') && ($role === 'admin' ? !request()->has('bidang') || request()->query('bidang') === 'umum' || request()->query('bidang') === 'kepala-tas' : request()->query('bidang') === 'kepala-tas') ? 'active' : '' }}">
                            <span class="nav-icon sub-icon"><i class="fas fa-fw fa-gauge-high"></i></span>
                            <span
                                class="nav-label">{{ $role === 'admin' ? 'Dashboard' : 'Dashboard Kepala TAS' }}</span>
                        </a>
                    @endif

                    @include('partials.dash-sidebar-persuratan')

                    @include('partials.dash-sidebar-kesiswaan')

                    @include('partials.dash-sidebar-kepegawaian')

                    @include('partials.dash-sidebar-sarpras')

                    @include('partials.dash-sidebar-laboran')

                    @include('partials.dash-sidebar-perpustakaan')

                    @include('partials.dash-sidebar-teknisi')

                    @include('partials.dash-sidebar-keamanan')

                    @include('partials.dash-sidebar-fasilitas')
    </div>
    </div>
    @endif

    {{-- Layanan Tendik (Per-Bidang Langsung: Kepegawaian, Persuratan, Kesiswaan, dsb.) --}}
    @php
        $isTendikRole = $role === 'tendik';
        $tendikDutyList = collect($userDuties)->filter(function ($d) {
            return in_array($d->kode, [
                'STAF_PERSURATAN',
                'STAF_KESISWAAN',
                'STAF_KEPEGAWAIAN',
                'STAF_SARPRAS',
                'LABORAN',
                'PUSTAKAWAN',
                'TEKNISI_IT',
                'SATPAM',
                'PENJAGA_SEKOLAH',
            ]);
        });
        $isOnlyPiketTendik =
            $isTendikRole && $tendikDutyList->isEmpty() && collect($userDuties)->contains('kode', 'GURU_PIKET');
    @endphp

    {{-- Bidang Kepegawaian --}}
    @if (
        $isTendikRole &&
            !$hasKepalaTas &&
            $tendikDutyList->contains('kode', 'STAF_KEPEGAWAIAN') &&
            $can('menu_kepegawaian'))
        <div class="dash-nav-group {{ $isKepegawaianActive ? 'open active-group' : '' }}">
            <button type="button" class="dash-nav-toggle">
                <div class="dash-nav-toggle-main">
                    <span class="nav-icon"><i class="fas fa-fw fa-id-card-alt"></i></span>
                    <span class="nav-label">Kepegawaian</span>
                </div>
                <i class="fas fa-chevron-right arrow-icon"></i>
            </button>
            <div class="dash-nav-submenu">
                <a href="{{ route('dashboard.tendik', ['bidang' => 'kepegawaian']) }}"
                    class="dash-nav-sublink {{ request()->routeIs('dashboard.tendik') && request()->query('bidang') === 'kepegawaian' ? 'active' : '' }}">
                    <span class="nav-icon sub-icon"><i class="fas fa-fw fa-gauge-high"></i></span>
                    <span class="nav-label">Dashboard Kepegawaian</span>
                </a>
                <a href="{{ route('dashboard.kepegawaian.index', ['tab' => 'pegawai']) }}"
                    class="dash-nav-sublink {{ request()->routeIs('dashboard.kepegawaian.*') && (request()->query('tab') === 'pegawai' || request()->query('tab') === 'guru' || (!request()->query('tab') && !request()->routeIs('dashboard.tendik'))) ? 'active' : '' }}">
                    <span class="nav-icon sub-icon"><i class="fas fa-fw fa-users"></i></span>
                    <span class="nav-label">Pegawai</span>
                    @if (($n = $notifBadge(route('dashboard.kepegawaian.index', ['tab' => 'pegawai']))) > 0)
                        <span class="dash-nav-count">{{ $n }}</span>
                    @endif
                </a>
                <a href="{{ route('dashboard.kepegawaian.index', ['tab' => 'berkas']) }}"
                    class="dash-nav-sublink {{ request()->routeIs('dashboard.kepegawaian.*') && (request()->query('tab') === 'berkas' || request()->query('tab') === 'tendik') ? 'active' : '' }}">
                    <span class="nav-icon sub-icon"><i class="fas fa-fw fa-folder-open"></i></span>
                    <span class="nav-label">Berkas Pegawai</span>
                    @if (($n = $notifBadge(route('dashboard.kepegawaian.index', ['tab' => 'berkas']))) > 0)
                        <span class="dash-nav-count">{{ $n }}</span>
                    @endif
                </a>
                <a href="{{ route('dashboard.kepegawaian.index', ['tab' => 'kgb']) }}"
                    class="dash-nav-sublink {{ request()->routeIs('dashboard.kepegawaian.*') && request()->query('tab') === 'kgb' ? 'active' : '' }}">
                    <span class="nav-icon sub-icon"><i class="fas fa-fw fa-business-time"></i></span>
                    <span class="nav-label">KGB Tracker</span>
                    @if (($n = $notifBadge(route('dashboard.kepegawaian.index', ['tab' => 'kgb']))) > 0)
                        <span class="dash-nav-count">{{ $n }}</span>
                    @endif
                </a>
                <a href="{{ route('dashboard.kepegawaian.index', ['tab' => 'cuti']) }}"
                    class="dash-nav-sublink {{ request()->routeIs('dashboard.kepegawaian.*') && request()->query('tab') === 'cuti' ? 'active' : '' }}">
                    <span class="nav-icon sub-icon"><i class="fas fa-fw fa-plane-departure"></i></span>
                    <span class="nav-label">Cuti &amp; Izin</span>
                    @if (($n = $notifBadge(route('dashboard.kepegawaian.index', ['tab' => 'cuti']))) > 0)
                        <span class="dash-nav-count">{{ $n }}</span>
                    @endif
                </a>
            </div>
        </div>
    @endif

    {{-- Bidang Persuratan --}}
    @if (
        $isTendikRole &&
            !$hasKepalaTas &&
            $tendikDutyList->contains('kode', 'STAF_PERSURATAN') &&
            ($can('menu_persuratan') ||
                $can('menu_surat_masuk') ||
                $can('menu_surat_keluar') ||
                $can('menu_pengaturan_persuratan')))
        <div class="dash-nav-group {{ $isPersuratanActive ? 'open active-group' : '' }}">
            <button type="button" class="dash-nav-toggle">
                <div class="dash-nav-toggle-main">
                    <span class="nav-icon"><i class="fas fa-fw fa-envelope-open-text"></i></span>
                    <span class="nav-label">Persuratan</span>
                </div>
                <i class="fas fa-chevron-right arrow-icon"></i>
            </button>
            <div class="dash-nav-submenu">
                @if ($can('menu_persuratan'))
                    <a href="{{ route('dashboard.tendik', ['bidang' => 'persuratan']) }}"
                        class="dash-nav-sublink {{ request()->routeIs('dashboard.tendik') && request()->query('bidang') === 'persuratan' ? 'active' : '' }}">
                        <span class="nav-icon sub-icon"><i class="fas fa-fw fa-gauge-high"></i></span>
                        <span class="nav-label">Dashboard Persuratan</span>
                        @if (($n = $notifBadge(route('dashboard.persuratan.index'))) > 0)
                            <span class="dash-nav-count">{{ $n }}</span>
                        @endif
                    </a>
                @endif
                @if ($can('menu_surat_keluar') || $can('menu_persuratan'))
                    <a href="{{ route('dashboard.persuratan.keluar.index', ['tab' => 'template']) }}"
                        class="dash-nav-sublink {{ request()->routeIs('dashboard.persuratan.keluar*') && (request('tab') === 'template' || request('tab') === 'autocrat') ? 'active' : '' }}">
                        <span class="nav-icon sub-icon"><i class="fas fa-fw fa-wand-magic-sparkles"></i></span>
                        <span class="nav-label">Buat Surat</span>
                        @if (($n = $notifBadge(route('dashboard.persuratan.keluar.index', ['tab' => 'template']))) > 0)
                            <span class="dash-nav-count">{{ $n }}</span>
                        @endif
                    </a>
                @endif
                @if ($can('menu_surat_masuk') || $can('menu_persuratan'))
                    <a href="{{ route('dashboard.persuratan.masuk.index') }}"
                        class="dash-nav-sublink {{ request()->routeIs('dashboard.persuratan.masuk*') ? 'active' : '' }}">
                        <span class="nav-icon sub-icon"><i class="fas fa-fw fa-inbox"></i></span>
                        <span class="nav-label">Surat Masuk</span>
                        @if (($n = $notifBadge(route('dashboard.persuratan.masuk.index'))) > 0)
                            <span class="dash-nav-count">{{ $n }}</span>
                        @endif
                    </a>
                @endif
                @if ($can('menu_surat_keluar') || $can('menu_persuratan'))
                    <a href="{{ route('dashboard.persuratan.keluar.index') }}"
                        class="dash-nav-sublink {{ request()->routeIs('dashboard.persuratan.keluar*') && request('tab') !== 'ekspedisi' && request('tab') !== 'template' && request('tab') !== 'autocrat' ? 'active' : '' }}">
                        <span class="nav-icon sub-icon"><i class="fas fa-fw fa-paper-plane"></i></span>
                        <span class="nav-label">Surat Keluar</span>
                        @if (($n = $notifBadge(route('dashboard.persuratan.keluar.index'), false)) > 0)
                            <span class="dash-nav-count">{{ $n }}</span>
                        @endif
                    </a>
                    <a href="{{ route('dashboard.persuratan.keluar.index', ['tab' => 'ekspedisi']) }}"
                        class="dash-nav-sublink {{ request()->routeIs('dashboard.persuratan.keluar*') && request('tab') === 'ekspedisi' ? 'active' : '' }}">
                        <span class="nav-icon sub-icon"><i class="fas fa-fw fa-truck-fast"></i></span>
                        <span class="nav-label">Buku Ekspedisi</span>
                        @if (($n = $notifBadge(route('dashboard.persuratan.keluar.index', ['tab' => 'ekspedisi']))) > 0)
                            <span class="dash-nav-count">{{ $n }}</span>
                        @endif
                    </a>
                @endif
                @if ($can('menu_pengaturan_persuratan') || $can('menu_persuratan'))
                    <a href="{{ route('dashboard.persuratan.pengaturan.index') }}"
                        class="dash-nav-sublink {{ request()->routeIs('dashboard.persuratan.pengaturan*') ? 'active' : '' }}">
                        <span class="nav-icon sub-icon"><i class="fas fa-fw fa-sliders"></i></span>
                        <span class="nav-label">Pengaturan &amp; Arsip HDD</span>
                        @if (($n = $notifBadge(route('dashboard.persuratan.pengaturan.index'))) > 0)
                            <span class="dash-nav-count">{{ $n }}</span>
                        @endif
                    </a>
                @endif
            </div>
        </div>
    @endif

    {{-- Bidang Kesiswaan --}}
    @if (
        $isTendikRole &&
            !$hasKepalaTas &&
            $tendikDutyList->contains('kode', 'STAF_KESISWAAN') &&
            ($can('menu_kesiswaan') ||
                $can('menu_kesiswaan_peserta_didik') ||
                $can('menu_kesiswaan_administrasi') ||
                $can('menu_buku_induk') ||
                $can('menu_kesiswaan_kedisiplinan') ||
                $can('menu_kesiswaan_kegiatan') ||
                $can('menu_kesiswaan_prestasi')))
        <div class="dash-nav-group {{ $isKesiswaanActive ? 'open active-group' : '' }}">
            <button type="button" class="dash-nav-toggle">
                <div class="dash-nav-toggle-main">
                    <span class="nav-icon"><i class="fas fa-fw fa-user-graduate"></i></span>
                    <span class="nav-label">Kesiswaan</span>
                </div>
                <i class="fas fa-chevron-right arrow-icon"></i>
            </button>
            <div class="dash-nav-submenu">
                @if ($can('menu_kesiswaan'))
                    <a href="{{ route('dashboard.tendik', ['bidang' => 'kesiswaan']) }}"
                        class="dash-nav-sublink {{ request()->routeIs('dashboard.tendik') && request()->query('bidang') === 'kesiswaan' ? 'active' : '' }}">
                        <span class="nav-icon sub-icon"><i class="fas fa-fw fa-gauge-high"></i></span>
                        <span class="nav-label">Dashboard Kesiswaan</span>
                    </a>
                @endif
                @if ($can('menu_kesiswaan_peserta_didik') || $can('menu_kesiswaan'))
                    <a href="{{ route('dashboard.kesiswaan.peserta-didik.index') }}"
                        class="dash-nav-sublink {{ request()->routeIs('dashboard.kesiswaan.peserta-didik.*') ? 'active' : '' }}">
                        <span class="nav-icon sub-icon"><i class="fas fa-fw fa-users"></i></span>
                        <span class="nav-label">Peserta Didik</span>
                        @if (($n = $notifBadge(route('dashboard.kesiswaan.peserta-didik.index'))) > 0)
                            <span class="dash-nav-count">{{ $n }}</span>
                        @endif
                    </a>
                @endif
                @if ($can('menu_buku_induk') || $can('menu_kesiswaan'))
                    <a href="{{ route('dashboard.kesiswaan.buku-induk.index') }}"
                        class="dash-nav-sublink {{ request()->routeIs('dashboard.kesiswaan.buku-induk.*') ? 'active' : '' }}">
                        <span class="nav-icon sub-icon"><i class="fas fa-fw fa-address-book"></i></span>
                        <span class="nav-label">Buku Induk</span>
                        @if (($n = $notifBadge(route('dashboard.kesiswaan.buku-induk.index'))) > 0)
                            <span class="dash-nav-count">{{ $n }}</span>
                        @endif
                    </a>
                @endif
                @if ($can('menu_kesiswaan_administrasi') || $can('menu_kesiswaan'))
                    <a href="{{ route('dashboard.kesiswaan.administrasi.index') }}"
                        class="dash-nav-sublink {{ request()->routeIs('dashboard.kesiswaan.administrasi.*') ? 'active' : '' }}">
                        <span class="nav-icon sub-icon"><i class="fas fa-fw fa-book-bookmark"></i></span>
                        <span class="nav-label">Administrasi</span>
                        @if (($n = $notifBadge(route('dashboard.kesiswaan.administrasi.index'))) > 0)
                            <span class="dash-nav-count">{{ $n }}</span>
                        @endif
                    </a>
                @endif
                @if ($can('menu_kesiswaan_kedisiplinan') || $can('menu_kesiswaan'))
                    <a href="{{ route('dashboard.kesiswaan.kedisiplinan.index') }}"
                        class="dash-nav-sublink {{ request()->routeIs('dashboard.kesiswaan.kedisiplinan.*') ? 'active' : '' }}">
                        <span class="nav-icon sub-icon"><i class="fas fa-fw fa-shield-halved"></i></span>
                        <span class="nav-label">Kedisiplinan</span>
                        @if (($n = $notifBadge(route('dashboard.kesiswaan.kedisiplinan.index'))) > 0)
                            <span class="dash-nav-count">{{ $n }}</span>
                        @endif
                    </a>
                @endif
                @if ($can('menu_kesiswaan_kegiatan') || $can('menu_kesiswaan'))
                    <a href="{{ route('dashboard.kesiswaan.kegiatan.index') }}"
                        class="dash-nav-sublink {{ request()->routeIs('dashboard.kesiswaan.kegiatan.*') ? 'active' : '' }}">
                        <span class="nav-icon sub-icon"><i class="fas fa-fw fa-people-group"></i></span>
                        <span class="nav-label">Kegiatan Siswa</span>
                        @if (($n = $notifBadge(route('dashboard.kesiswaan.kegiatan.index'))) > 0)
                            <span class="dash-nav-count">{{ $n }}</span>
                        @endif
                    </a>
                @endif
                @if ($can('menu_kesiswaan_prestasi') || $can('menu_kesiswaan'))
                    <a href="{{ route('dashboard.kesiswaan.prestasi.index') }}"
                        class="dash-nav-sublink {{ request()->routeIs('dashboard.kesiswaan.prestasi.*') ? 'active' : '' }}">
                        <span class="nav-icon sub-icon"><i class="fas fa-fw fa-trophy"></i></span>
                        <span class="nav-label">Prestasi</span>
                        @if (($n = $notifBadge(route('dashboard.kesiswaan.prestasi.index'))) > 0)
                            <span class="dash-nav-count">{{ $n }}</span>
                        @endif
                    </a>
                @endif
            </div>
        </div>
    @endif

    {{-- Bidang Sarana & Prasarana (induk seluruh urusan sarpras) --}}
    {{-- Catatan: tugas tambahan STAF_SARPRAS dapat dipegang GTK ber-peran dasar
         `tendik` maupun `guru` (peran Dapodik "PTK"), sehingga gerbang menu
         memakai kode tugas tambahan, bukan hanya $isTendikRole. --}}
    @if (!$hasKepalaTas && $tendikDutyList->contains('kode', 'STAF_SARPRAS') && $can('menu_sarpras'))
        <div class="dash-nav-group {{ $isSarprasActive ? 'open active-group' : '' }}">
            <button type="button" class="dash-nav-toggle">
                <div class="dash-nav-toggle-main">
                    <span class="nav-icon"><i class="fas fa-fw fa-building"></i></span>
                    <span class="nav-label">Sarana &amp; Prasarana</span>
                </div>
                <i class="fas fa-chevron-right arrow-icon"></i>
            </button>
            <div class="dash-nav-submenu">
                <a href="{{ route('dashboard.tendik', ['bidang' => 'sarpras']) }}"
                    class="dash-nav-sublink {{ request()->routeIs('dashboard.tendik') && request()->query('bidang') === 'sarpras' ? 'active' : '' }}">
                    <span class="nav-icon sub-icon"><i class="fas fa-fw fa-gauge-high"></i></span>
                    <span class="nav-label">Dashboard Sarpras</span>
                </a>
                <a href="{{ route('dashboard.sarpras.ruang.index') }}"
                    class="dash-nav-sublink {{ request()->routeIs('dashboard.sarpras.ruang*') ? 'active' : '' }}">
                    <span class="nav-icon sub-icon"><i class="fas fa-fw fa-door-open"></i></span>
                    <span class="nav-label">Ruang &amp; Gedung</span>
                </a>
                <a href="{{ route('dashboard.sarpras.kir.index') }}"
                    class="dash-nav-sublink {{ request()->routeIs('dashboard.sarpras.kir*') ? 'active' : '' }}">
                    <span class="nav-icon sub-icon"><i class="fas fa-fw fa-clipboard-check"></i></span>
                    <span class="nav-label">Kartu Inventaris Ruang</span>
                </a>
                <a href="{{ route('dashboard.sarpras.kib.index') }}"
                    class="dash-nav-sublink {{ request()->routeIs('dashboard.sarpras.kib*') ? 'active' : '' }}">
                    <span class="nav-icon sub-icon"><i class="fas fa-fw fa-box-archive"></i></span>
                    <span class="nav-label">Kartu Inventaris Barang</span>
                </a>
                <a href="{{ route('dashboard.sarpras.aset.index') }}"
                    class="dash-nav-sublink {{ request()->routeIs('dashboard.sarpras.aset*') ? 'active' : '' }}">
                    <span class="nav-icon sub-icon"><i class="fas fa-fw fa-boxes-stacked"></i></span>
                    <span class="nav-label">Inventaris &amp; Aset</span>
                </a>
                @if ($can('menu_sarpras') && !$can('menu_laboran'))
                    <a href="{{ route('dashboard.laboran.bhp.index') }}"
                        class="dash-nav-sublink {{ request()->routeIs('dashboard.laboran.bhp*') ? 'active' : '' }}">
                        <span class="nav-icon sub-icon"><i class="fas fa-fw fa-vials"></i></span>
                        <span class="nav-label">Bahan Habis Pakai</span>
                    </a>
                @endif
                <a href="{{ route('dashboard.sarpras.persediaan.index') }}"
                    class="dash-nav-sublink {{ request()->routeIs('dashboard.sarpras.persediaan*') ? 'active' : '' }}">
                    <span class="nav-icon sub-icon"><i class="fas fa-fw fa-boxes-packing"></i></span>
                    <span class="nav-label">Barang Habis Pakai</span>
                </a>
                <a href="{{ route('dashboard.sarpras.peminjaman.index') }}"
                    class="dash-nav-sublink {{ request()->routeIs('dashboard.sarpras.peminjaman*') || request()->routeIs('dashboard.laboran.peminjaman-alat*') ? 'active' : '' }}">
                    <span class="nav-icon sub-icon"><i class="fas fa-fw fa-hand-holding"></i></span>
                    <span class="nav-label">Peminjaman Sarpras</span>
                </a>
                <a href="{{ route('dashboard.sarpras.laporan.index') }}"
                    class="dash-nav-sublink {{ request()->routeIs('dashboard.sarpras.laporan*') ? 'active' : '' }}">
                    <span class="nav-icon sub-icon"><i class="fas fa-fw fa-book-bookmark"></i></span>
                    <span class="nav-label">Buku Induk &amp; Laporan</span>
                </a>
                @if ($can('menu_teknisi') && !$can('menu_kepala_tas') && !collect($userDuties ?? [])->contains('kode', 'TEKNISI_IT'))
                    <a href="{{ route('dashboard.teknisi.work-order') }}"
                        class="dash-nav-sublink {{ request()->routeIs('dashboard.teknisi.work-order*') ? 'active' : '' }}">
                        <span class="nav-icon sub-icon"><i class="fas fa-fw fa-screwdriver-wrench"></i></span>
                        <span class="nav-label">Perbaikan &amp; Work Order</span>
                    </a>
                @endif
                @if ($can('menu_penjaga') && !$can('menu_kepala_tas') && !$tendikDutyList->contains('kode', 'PENJAGA_SEKOLAH'))
                    <a href="{{ route('dashboard.penjaga.kebersihan.index') }}"
                        class="dash-nav-sublink {{ request()->routeIs('dashboard.penjaga.kebersihan*') ? 'active' : '' }}">
                        <span class="nav-icon sub-icon"><i class="fas fa-fw fa-broom"></i></span>
                        <span class="nav-label">Kebersihan Fasilitas</span>
                    </a>
                @endif
            </div>
        </div>
    @endif

    {{-- Bidang Perpustakaan --}}
    @if ($isTendikRole && !$hasKepalaTas && $tendikDutyList->contains('kode', 'PUSTAKAWAN') && $can('menu_perpustakaan'))
        <div class="dash-nav-group {{ $isPerpustakaanActive ? 'open active-group' : '' }}">
            <button type="button" class="dash-nav-toggle">
                <div class="dash-nav-toggle-main">
                    <span class="nav-icon"><i class="fas fa-fw fa-book-open"></i></span>
                    <span class="nav-label">Perpustakaan</span>
                </div>
                <i class="fas fa-chevron-right arrow-icon"></i>
            </button>
            <div class="dash-nav-submenu">
                <a href="{{ route('dashboard.tendik', ['bidang' => 'perpustakaan']) }}"
                    class="dash-nav-sublink {{ request()->routeIs('dashboard.tendik') && request()->query('bidang') === 'perpustakaan' ? 'active' : '' }}">
                    <span class="nav-icon sub-icon"><i class="fas fa-fw fa-gauge-high"></i></span>
                    <span class="nav-label">Dashboard Perpustakaan</span>
                </a>
                <a href="{{ route('dashboard.perpustakaan.koleksi.index') }}"
                    class="dash-nav-sublink {{ request()->routeIs('dashboard.perpustakaan.koleksi*') ? 'active' : '' }}">
                    <span class="nav-icon sub-icon"><i class="fas fa-fw fa-book"></i></span>
                    <span class="nav-label">Katalog &amp; Koleksi Buku</span>
                </a>
                <a href="{{ route('dashboard.perpustakaan.import.form') }}"
                    class="dash-nav-sublink {{ request()->routeIs('dashboard.perpustakaan.import*') ? 'active' : '' }}">
                    <span class="nav-icon sub-icon"><i class="fas fa-fw fa-file-import"></i></span>
                    <span class="nav-label">Import &amp; Scan Barcode</span>
                </a>
                <a href="{{ route('dashboard.perpustakaan.anggota.index') }}"
                    class="dash-nav-sublink {{ request()->routeIs('dashboard.perpustakaan.anggota*') ? 'active' : '' }}">
                    <span class="nav-icon sub-icon"><i class="fas fa-fw fa-id-card"></i></span>
                    <span class="nav-label">Anggota &amp; Kartu Digital</span>
                </a>
                <a href="{{ route('dashboard.perpustakaan.sirkulasi') }}"
                    class="dash-nav-sublink {{ request()->routeIs('dashboard.perpustakaan.sirkulasi*') ? 'active' : '' }}">
                    <span class="nav-icon sub-icon"><i class="fas fa-fw fa-exchange-alt"></i></span>
                    <span class="nav-label">Sirkulasi &amp; Denda</span>
                </a>
                <a href="{{ route('dashboard.perpustakaan.kunjungan') }}"
                    class="dash-nav-sublink {{ request()->routeIs('dashboard.perpustakaan.kunjungan*') ? 'active' : '' }}">
                    <span class="nav-icon sub-icon"><i class="fas fa-fw fa-user-check"></i></span>
                    <span class="nav-label">Buku Kunjungan Harian</span>
                </a>
                <a href="{{ route('dashboard.perpustakaan.laporan.index') }}"
                    class="dash-nav-sublink {{ request()->routeIs('dashboard.perpustakaan.laporan.index') || request()->routeIs('dashboard.perpustakaan.laporan.cetak') ? 'active' : '' }}">
                    <span class="nav-icon sub-icon"><i class="fas fa-fw fa-file-lines"></i></span>
                    <span class="nav-label">Laporan &amp; Rekapitulasi</span>
                </a>
                <a href="{{ route('dashboard.perpustakaan.laporan.tahunan') }}"
                    class="dash-nav-sublink {{ request()->routeIs('dashboard.perpustakaan.laporan.tahunan*') ? 'active' : '' }}">
                    <span class="nav-icon sub-icon"><i class="fas fa-fw fa-chart-column"></i></span>
                    <span class="nav-label">Laporan Tahun Ajaran</span>
                </a>
                <a href="{{ route('perpustakaan.index') }}" target="_blank" class="dash-nav-sublink">
                    <span class="nav-icon sub-icon"><i class="fas fa-fw fa-globe"></i></span>
                    <span class="nav-label">Halaman Publik Perpus</span>
                </a>
            </div>
        </div>
    @endif

    {{-- Bidang Teknisi & IT --}}
    @if ($isTendikRole && !$hasKepalaTas && $tendikDutyList->contains('kode', 'TEKNISI_IT') && $can('menu_teknisi'))
        <div class="dash-nav-group {{ $isTeknisiActive ? 'open active-group' : '' }}">
            <button type="button" class="dash-nav-toggle">
                <div class="dash-nav-toggle-main">
                    <span class="nav-icon"><i class="fas fa-fw fa-tools"></i></span>
                    <span class="nav-label">Teknisi &amp; IT</span>
                </div>
                <i class="fas fa-chevron-right arrow-icon"></i>
            </button>
            <div class="dash-nav-submenu">
                @include('partials.dash-sidebar-teknisi-menu', [
                    'linkClass' => 'dash-nav-sublink',
                    'iconClass' => 'sub-icon',
                    'dashActive' => request()->routeIs('dashboard.tendik') && request()->query('bidang') === 'teknisi',
                ])
            </div>
        </div>
    @endif

    {{-- Bidang Laboratorium --}}
    @if ($isTendikRole && !$hasKepalaTas && $tendikDutyList->contains('kode', 'LABORAN') && $can('menu_laboran'))
        <div class="dash-nav-group {{ $isLaboranActive ? 'open active-group' : '' }}">
            <button type="button" class="dash-nav-toggle">
                <div class="dash-nav-toggle-main">
                    <span class="nav-icon"><i class="fas fa-fw fa-vials"></i></span>
                    <span class="nav-label">Laboratorium</span>
                </div>
                <i class="fas fa-chevron-right arrow-icon"></i>
            </button>
            <div class="dash-nav-submenu">
                <a href="{{ route('dashboard.laboran.dashboard') }}"
                    class="dash-nav-sublink {{ request()->routeIs('dashboard.laboran.dashboard') ? 'active' : '' }}">
                    <span class="nav-icon sub-icon"><i class="fas fa-fw fa-gauge-high"></i></span>
                    <span class="nav-label">Dashboard Laboratorium</span>
                </a>
                {{-- Kelompok: Administrasi & Perencanaan --}}
                <div
                    style="padding: 6px 14px 3px; font-size: var(--text-2xs, 0.6875rem); font-weight: 800; letter-spacing: 0.6px; text-transform: uppercase; color: var(--text-muted); opacity: 0.75;">
                    Administrasi &amp; Perencanaan
                </div>
                <a href="{{ route('dashboard.laboran.peserta-didik.index') }}"
                    class="dash-nav-sublink {{ request()->routeIs('dashboard.laboran.peserta-didik*') ? 'active' : '' }}"
                    title="Data peserta didik pada jurusan Anda">
                    <span class="nav-icon sub-icon"><i class="fas fa-fw fa-user-graduate"></i></span>
                    <span class="nav-label">Data Peserta Didik</span>
                </a>
                <a href="{{ route('dashboard.laboran.log-presensi') }}"
                    class="dash-nav-sublink {{ request()->routeIs('dashboard.laboran.log-presensi*') ? 'active' : '' }}"
                    title="Log presensi harian peserta didik jurusan Anda">
                    <span class="nav-icon sub-icon"><i class="fas fa-fw fa-list-check"></i></span>
                    <span class="nav-label">Log Presensi</span>
                </a>
                <a href="{{ route('dashboard.laboran.kebutuhan.index') }}"
                    class="dash-nav-sublink {{ request()->routeIs('dashboard.laboran.kebutuhan*') ? 'active' : '' }}"
                    title="Tupoksi #6 — Pendataan Kebutuhan">
                    <span class="nav-icon sub-icon"><i class="fas fa-fw fa-clipboard-list"></i></span>
                    <span class="nav-label">Analisis &amp; Kebutuhan</span>
                </a>
                <a href="{{ route('dashboard.laboran.pengadaan.index') }}"
                    class="dash-nav-sublink {{ request()->routeIs('dashboard.laboran.pengadaan*') ? 'active' : '' }}"
                    title="Tupoksi #6 — Daftar Usulan Pengadaan">
                    <span class="nav-icon sub-icon"><i class="fas fa-fw fa-file-invoice-dollar"></i></span>
                    <span class="nav-label">Usulan Pengadaan</span>
                </a>

                {{-- Kelompok: Layanan Praktik --}}
                <div
                    style="padding: 8px 14px 3px; font-size: var(--text-2xs, 0.6875rem); font-weight: 800; letter-spacing: 0.6px; text-transform: uppercase; color: var(--text-muted); opacity: 0.75;">
                    Layanan Praktik
                </div>
                <a href="{{ route('dashboard.laboran.jadwal.index') }}"
                    class="dash-nav-sublink {{ request()->routeIs('dashboard.laboran.jadwal*') ? 'active' : '' }}"
                    title="Tupoksi #1 — Jadwal Penggunaan Lab/Bengkel">
                    <span class="nav-icon sub-icon"><i class="fas fa-fw fa-calendar-days"></i></span>
                    <span class="nav-label">Jadwal &amp; Pemakaian Lokasi</span>
                </a>

                <a href="{{ route('dashboard.laboran.peminjaman-alat.index') }}"
                    class="dash-nav-sublink {{ request()->routeIs('dashboard.laboran.peminjaman-alat*') ? 'active' : '' }}"
                    title="Tupoksi #7 — Kartu Peminjaman Alat">
                    <span class="nav-icon sub-icon"><i class="fas fa-fw fa-hand-holding"></i></span>
                    <span class="nav-label">Peminjaman Alat</span>
                </a>

                {{-- Kelompok: Pemeliharaan & Inventaris --}}
                <div
                    style="padding: 8px 14px 3px; font-size: var(--text-2xs, 0.6875rem); font-weight: 800; letter-spacing: 0.6px; text-transform: uppercase; color: var(--text-muted); opacity: 0.75;">
                    Pemeliharaan &amp; Inventaris
                </div>
                <a href="{{ route('dashboard.laboran.inventaris.index') }}"
                    class="dash-nav-sublink {{ request()->routeIs('dashboard.laboran.inventaris*') ? 'active' : '' }}"
                    title="Tupoksi #4 - Buku Induk Inventaris Alat">
                    <span class="nav-icon sub-icon"><i class="fas fa-fw fa-microscope"></i></span>
                    <span class="nav-label">Inventaris Alat</span>
                </a>
                <a href="{{ route('dashboard.laboran.bhp.index') }}"
                    class="dash-nav-sublink {{ request()->routeIs('dashboard.laboran.bhp*') ? 'active' : '' }}"
                    title="Tupoksi #4 - Buku Bahan Habis Pakai">
                    <span class="nav-icon sub-icon"><i class="fas fa-fw fa-vials"></i></span>
                    <span class="nav-label">Bahan Habis Pakai</span>
                </a>
                <a href="{{ route('dashboard.laboran.perawatan.index') }}"
                    class="dash-nav-sublink {{ request()->routeIs('dashboard.laboran.perawatan*') ? 'active' : '' }}"
                    title="Tupoksi #3 — Kartu Perawatan &amp; K3">
                    <span class="nav-icon sub-icon"><i class="fas fa-fw fa-screwdriver-wrench"></i></span>
                    <span class="nav-label">Perawatan &amp; K3</span>
                </a>
                <a href="{{ route('dashboard.laboran.pemeriksaan.index') }}"
                    class="dash-nav-sublink {{ request()->routeIs('dashboard.laboran.pemeriksaan*') ? 'active' : '' }}"
                    title="Tupoksi #5 — Checklist Sebelum/Sesudah Pakai">
                    <span class="nav-icon sub-icon"><i class="fas fa-fw fa-list-check"></i></span>
                    <span class="nav-label">Pemeriksaan Ceklist</span>
                </a>
                <a href="{{ route('dashboard.laboran.kebersihan.index') }}"
                    class="dash-nav-sublink {{ request()->routeIs('dashboard.laboran.kebersihan*') ? 'active' : '' }}"
                    title="Tupoksi #9 — Dokumentasi Kebersihan">
                    <span class="nav-icon sub-icon"><i class="fas fa-fw fa-broom"></i></span>
                    <span class="nav-label">Kebersihan Jurusan</span>
                </a>

                {{-- Kelompok: Pelaporan & Arsip --}}
                <div
                    style="padding: 8px 14px 3px; font-size: var(--text-2xs, 0.6875rem); font-weight: 800; letter-spacing: 0.6px; text-transform: uppercase; color: var(--text-muted); opacity: 0.75;">
                    Pelaporan &amp; Arsip
                </div>
                <a href="{{ route('dashboard.laboran.kerusakan.index') }}"
                    class="dash-nav-sublink {{ request()->routeIs('dashboard.laboran.kerusakan*') ? 'active' : '' }}"
                    title="Tupoksi #7 — Ordner BA Kerusakan">
                    <span class="nav-icon sub-icon"><i class="fas fa-fw fa-triangle-exclamation"></i></span>
                    <span class="nav-label">Berita Acara Kerusakan</span>
                </a>
                <a href="{{ route('dashboard.laboran.jurnal.index') }}"
                    class="dash-nav-sublink {{ request()->routeIs('dashboard.laboran.jurnal*') ? 'active' : '' }}"
                    title="Tupoksi #8 — Jurnal Kegiatan">
                    <span class="nav-icon sub-icon"><i class="fas fa-fw fa-book"></i></span>
                    <span class="nav-label">Jurnal Kegiatan</span>
                </a>
                <a href="{{ route('dashboard.laboran.laporan-lengkap.index') }}"
                    class="dash-nav-sublink {{ request()->routeIs('dashboard.laboran.laporan-lengkap*') ? 'active' : '' }}"
                    title="Tupoksi #8 — Laporan Rekapitulasi">
                    <span class="nav-icon sub-icon"><i class="fas fa-fw fa-file-lines"></i></span>
                    <span class="nav-label">Laporan Lengkap</span>
                </a>
                <a href="{{ route('dashboard.laboran.arsip.index') }}"
                    class="dash-nav-sublink {{ request()->routeIs('dashboard.laboran.arsip*') ? 'active' : '' }}"
                    title="Tupoksi #7 — Arsip Dokumen (Ordner)">
                    <span class="nav-icon sub-icon"><i class="fas fa-fw fa-box-archive"></i></span>
                    <span class="nav-label">Arsip Dokumen</span>
                </a>
            </div>
        </div>
    @endif

    {{-- Bidang Keamanan & Fasilitas --}}
    @if (
        $isTendikRole &&
            !$hasKepalaTas &&
            ($tendikDutyList->contains('kode', 'SATPAM') || $tendikDutyList->contains('kode', 'PENJAGA_SEKOLAH')) &&
            ($can('menu_keamanan') || $can('menu_penjaga')))
        <div class="dash-nav-group {{ $isKeamananActive || $isPenjagaActive ? 'open active-group' : '' }}">
            <button type="button" class="dash-nav-toggle">
                <div class="dash-nav-toggle-main">
                    <span class="nav-icon"><i class="fas fa-fw fa-shield-halved"></i></span>
                    <span class="nav-label">Keamanan &amp; Fasilitas</span>
                </div>
                <i class="fas fa-chevron-right arrow-icon"></i>
            </button>
            <div class="dash-nav-submenu">
                @if ($tendikDutyList->contains('kode', 'SATPAM'))
                    <a href="{{ route('dashboard.tendik', ['bidang' => 'keamanan']) }}"
                        class="dash-nav-sublink {{ request()->routeIs('dashboard.tendik') && request()->query('bidang') === 'keamanan' ? 'active' : '' }}">
                        <span class="nav-icon sub-icon"><i class="fas fa-fw fa-gauge-high"></i></span>
                        <span class="nav-label">Dashboard Keamanan</span>
                    </a>
                @elseif ($tendikDutyList->contains('kode', 'PENJAGA_SEKOLAH'))
                    <a href="{{ route('dashboard.tendik', ['bidang' => 'penjaga']) }}"
                        class="dash-nav-sublink {{ request()->routeIs('dashboard.tendik') && request()->query('bidang') === 'penjaga' ? 'active' : '' }}">
                        <span class="nav-icon sub-icon"><i class="fas fa-fw fa-gauge-high"></i></span>
                        <span class="nav-label">Dashboard Penjaga</span>
                    </a>
                @endif
                @if ($can('menu_keamanan'))
                    <a href="{{ route('dashboard.keamanan.buku-tamu.index') }}"
                        class="dash-nav-sublink {{ request()->routeIs('dashboard.keamanan.buku-tamu*') ? 'active' : '' }}">
                        <span class="nav-icon sub-icon"><i class="fas fa-fw fa-book-open"></i></span>
                        <span class="nav-label">Buku Tamu</span>
                    </a>
                    <a href="{{ route('dashboard.keamanan.izin.index') }}"
                        class="dash-nav-sublink {{ request()->routeIs('dashboard.keamanan.izin*') ? 'active' : '' }}">
                        <span class="nav-icon sub-icon"><i class="fas fa-fw fa-door-open"></i></span>
                        <span class="nav-label">Verifikasi e-Izin</span>
                    </a>
                    <a href="{{ route('dashboard.keamanan.pelanggaran.index') }}"
                        class="dash-nav-sublink {{ request()->routeIs('dashboard.keamanan.pelanggaran*') ? 'active' : '' }}">
                        <span class="nav-icon sub-icon"><i class="fas fa-fw fa-triangle-exclamation"></i></span>
                        <span class="nav-label">Pelanggaran Siswa</span>
                    </a>
                    <a href="{{ route('dashboard.keamanan.patroli.index') }}"
                        class="dash-nav-sublink {{ request()->routeIs('dashboard.keamanan.patroli*') ? 'active' : '' }}">
                        <span class="nav-icon sub-icon"><i class="fas fa-fw fa-person-walking-dashed-line-arrow-right"></i></span>
                        <span class="nav-label">Patroli &amp; Insiden</span>
                    </a>
                @endif
                @if ($can('menu_penjaga'))
                    <a href="{{ route('dashboard.penjaga.kebersihan.index') }}"
                        class="dash-nav-sublink {{ request()->routeIs('dashboard.penjaga.kebersihan*') ? 'active' : '' }}">
                        <span class="nav-icon sub-icon"><i class="fas fa-fw fa-broom"></i></span>
                        <span class="nav-label">Checklist Kebersihan</span>
                    </a>
                    <a href="{{ route('dashboard.penjaga.ronda.index') }}"
                        class="dash-nav-sublink {{ request()->routeIs('dashboard.penjaga.ronda*') ? 'active' : '' }}">
                        <span class="nav-icon sub-icon"><i class="fas fa-fw fa-moon"></i></span>
                        <span class="nav-label">Buku Jaga &amp; Ronda</span>
                    </a>
                @endif
            </div>
        </div>
    @endif

    {{-- Tendik Umum (Belum Memiliki Tugas Tambahan Khusus) --}}
    @if ($isTendikRole && !$hasKepalaTas && !$isOnlyPiketTendik && $tendikDutyList->isEmpty() && $can('menu_tendik_aktif'))
        <a href="{{ $href('dashboard.tendik-aktif.index') }}"
            class="dash-nav-link {{ request()->routeIs('dashboard.tendik-aktif*') ? 'active' : '' }}">
            <span class="nav-icon"><i class="fas fa-fw fa-id-badge"></i></span>
            <span class="nav-label">Data Tendik</span>
        </a>
    @endif
    {{-- Tugas Tambahan: Guru Piket (Jika Guru bertugas Piket) --}}
    @php
        $hasGuruPiketDuty = collect($userDuties)->contains('kode', 'GURU_PIKET');
        $hasGuruPiket =
            $hasGuruPiketDuty &&
            ($can('menu_piket') ||
                $can('menu_presensi_mengajar') ||
                $can('menu_presensi_peserta_didik') ||
                $can('menu_agenda_kbm') ||
                $can('menu_e_izin') ||
                $can('menu_buku_tamu'));
        $isPiketActive =
            (((request()->routeIs('dashboard.presensi-mengajar.*') || request()->routeIs('dashboard.presensi.kelas*') || request()->routeIs('dashboard.agenda-kbm.*')) &&
                request('ref') === 'piket') &&
                $hasGuruPiket) ||
            (request()->routeIs('dashboard.e-izin*') && request('tab') === 'piket') ||
            request()->routeIs('dashboard.piket.*') ||
            request()->routeIs('dashboard.peserta-didik.izin.*');
    @endphp
    @if ($hasGuruPiket)
        <div class="dash-nav-group {{ $isPiketActive ? 'open active-group' : '' }}">
            <button type="button" class="dash-nav-toggle">
                <div class="dash-nav-toggle-main">
                    <span class="nav-icon"><i class="fas fa-fw fa-clipboard-user"></i></span>
                    <span class="nav-label">Guru Piket</span>
                    <span class="badge badge-primary"
                        style="font-size: var(--text-2xs, 0.6875rem); padding: 2px 6px; margin-left: 6px; border-radius: var(--radius-xs, 4px); font-weight: 700;">
                        Piket
                    </span>
                </div>
                <i class="fas fa-chevron-right arrow-icon"></i>
            </button>
            <div class="dash-nav-submenu">
                @if ($role === 'tendik' && $can('menu_piket'))
                    <a href="{{ route('dashboard.tendik', ['bidang' => 'piket']) }}"
                        class="dash-nav-sublink {{ request()->routeIs('dashboard.tendik') && request()->query('bidang') === 'piket' ? 'active' : '' }}">
                        <span class="nav-icon sub-icon"><i class="fas fa-fw fa-gauge-high"></i></span>
                        <span class="nav-label">Dashboard Guru Piket</span>
                    </a>
                @endif
                @if ($can('menu_presensi_mengajar') || $can('menu_piket'))
                    <a href="{{ route('dashboard.presensi-mengajar.index', ['ref' => 'piket']) }}"
                        class="dash-nav-sublink {{ request()->routeIs('dashboard.presensi-mengajar*') && request('ref') === 'piket' ? 'active' : '' }}">
                        <span class="nav-icon sub-icon"><i class="fas fa-fw fa-calendar-check"></i></span>
                        <span class="nav-label">Presensi Guru Mengajar</span>
                        @if (($n = $notifBadge(route('dashboard.presensi-mengajar.index'))) > 0)
                            <span class="dash-nav-count">{{ $n }}</span>
                        @endif
                    </a>
                @endif
                @if ($can('menu_presensi_peserta_didik') || $can('menu_piket'))
                    <a href="{{ route('dashboard.presensi.kelas', ['ref' => 'piket']) }}"
                        class="dash-nav-sublink {{ request()->routeIs('dashboard.presensi.kelas*') && request('ref') === 'piket' ? 'active' : '' }}">
                        <span class="nav-icon sub-icon"><i class="fas fa-fw fa-users-viewfinder"></i></span>
                        <span class="nav-label">Presensi Kelas</span>
                    </a>
                @endif
                @if ($can('menu_agenda_kbm') || $can('menu_piket'))
                    <a href="{{ route('dashboard.agenda-kbm.index', ['ref' => 'piket']) }}"
                        class="dash-nav-sublink {{ request()->routeIs('dashboard.agenda-kbm*') && request('ref') === 'piket' ? 'active' : '' }}">
                        <span class="nav-icon sub-icon"><i class="fas fa-fw fa-book-open-reader"></i></span>
                        <span class="nav-label">Jurnal &amp; Agenda KBM</span>
                        @if (($n = $notifBadge(route('dashboard.agenda-kbm.index'))) > 0)
                            <span class="dash-nav-count">{{ $n }}</span>
                        @endif
                    </a>
                @endif
                @if ($can('menu_e_izin') || $can('menu_piket'))
                    <a href="{{ route('dashboard.e-izin.index', ['tab' => 'piket']) }}"
                        class="dash-nav-sublink {{ (request()->routeIs('dashboard.e-izin*') && request('tab') === 'piket') || request()->routeIs('dashboard.piket.izin*') ? 'active' : '' }}">
                        <span class="nav-icon sub-icon"><i class="fas fa-fw fa-ticket-alt"></i></span>
                        <span class="nav-label">e-Izin Keluar Masuk Siswa</span>
                        @if (($n = $notifBadge(route('dashboard.e-izin.index', ['tab' => 'piket']))) > 0)
                            <span class="dash-nav-count">{{ $n }}</span>
                        @endif
                    </a>
                    <a href="{{ route('dashboard.piket.jurnal.index') }}"
                        class="dash-nav-sublink {{ request()->routeIs('dashboard.piket.jurnal*') ? 'active' : '' }}">
                        <span class="nav-icon sub-icon"><i class="fas fa-fw fa-clipboard-list"></i></span>
                        <span class="nav-label">Jurnal Guru Piket</span>
                    </a>
                @endif
                @if ($role === 'tendik')
                @endif
            </div>
        </div>
    @endif

    {{-- Layanan Peserta Didik (Collapsible - Di Atas Layanan Digital) --}}
    @if ($hasPortalPesertaDidik)
        @php
            $isJadwalPdActive =
                request()->routeIs('dashboard.jadwal-pelajaran*') &&
                ($role === 'peserta_didik' || request('view') === 'siswa');
            $isPortalPesertaDidikActive =
                request()->routeIs('dashboard.peserta-didik') ||
                request()->routeIs('dashboard.peserta_didik') ||
                request()->routeIs('dashboard.identitas.*') ||
                request()->routeIs('dashboard.identitas') ||
                request()->routeIs('dashboard.peserta-didik.identitas*') ||
                request()->routeIs('dashboard.peserta-didik.izin.*') ||
                request()->routeIs('dashboard.peserta-didik.izin') ||
                request()->routeIs('dashboard.peserta-didik.kartu-pelajar*') ||
                (request()->routeIs('dashboard.e-izin*') && (request('tab') === 'saya' || $role === 'peserta_didik')) ||
                request()->routeIs('dashboard.peserta-didik.presensi.*') ||
                request()->routeIs('dashboard.peserta-didik.presensi') ||
                request()->routeIs('dashboard.presensi.riwayat-saya*') ||
                request()->routeIs('dashboard.riwayat-rfid.*') ||
                request()->routeIs('dashboard.riwayat-rfid') ||
                $isJadwalPdActive ||
                request()->routeIs('dashboard.rapor.*') ||
                request()->routeIs('dashboard.rapor') ||
                request()->routeIs('dashboard.berkas.*') ||
                request()->routeIs('dashboard.berkas') ||
                request()->routeIs('dashboard.validasi-berkas.*') ||
                request()->routeIs('dashboard.validasi-berkas') ||
                request()->routeIs('dashboard.pip-siswa*');
        @endphp
        <div class="dash-nav-group {{ $isPortalPesertaDidikActive ? 'open active-group' : '' }}">
            <button type="button" class="dash-nav-toggle">
                <div class="dash-nav-toggle-main">
                    <span class="nav-icon"><i class="fas fa-fw fa-user-graduate"></i></span>
                    <span class="nav-label">Peserta Didik</span>
                </div>
                <i class="fas fa-chevron-right arrow-icon"></i>
            </button>
            <div class="dash-nav-submenu">

                @if ($can('menu_identitas_siswa'))
                    <a href="{{ route('dashboard.identitas.index') }}"
                        class="dash-nav-sublink {{ request()->routeIs('dashboard.identitas.*') || request()->routeIs('dashboard.identitas') || request()->routeIs('dashboard.peserta-didik.identitas*') ? 'active' : '' }}">
                        <span class="nav-icon sub-icon"><i class="fas fa-fw fa-id-card-clip"></i></span>
                        <span class="nav-label">Identitas Lengkap</span>
                        @if (($n = $notifBadge(route('dashboard.identitas.index'))) > 0)
                            <span class="dash-nav-count">{{ $n }}</span>
                        @endif
                    </a>
                @endif

                @if ($can('menu_validasi_berkas'))
                    <a href="{{ route('dashboard.berkas.index') }}"
                        class="dash-nav-sublink {{ request()->routeIs('dashboard.berkas.*') || request()->routeIs('dashboard.berkas') || request()->routeIs('dashboard.validasi-berkas*') ? 'active' : '' }}">
                        <span class="nav-icon sub-icon"><i class="fas fa-fw fa-folder-open"></i></span>
                        <span class="nav-label">Validasi Berkas</span>
                    </a>
                @endif

                @if ($can('menu_kartu_pelajar_pd'))
                    <a href="{{ route('dashboard.peserta-didik.kartu-pelajar.index') }}"
                        class="dash-nav-sublink {{ request()->routeIs('dashboard.peserta-didik.kartu-pelajar*') ? 'active' : '' }}">
                        <span class="nav-icon sub-icon"><i class="fas fa-fw fa-address-card"></i></span>
                        <span class="nav-label">Kartu Pelajar Digital</span>
                    </a>
                @endif

                @if ($can('menu_surat_izin_pd'))
                    <a href="{{ route('dashboard.peserta-didik.izin.index') }}"
                        class="dash-nav-sublink {{ request()->routeIs('dashboard.peserta-didik.izin*') ? 'active' : '' }}">
                        <span class="nav-icon sub-icon"><i class="fas fa-fw fa-envelope-open-text"></i></span>
                        <span class="nav-label">Surat Izin &amp; Sakit</span>
                        @if (($n = $notifBadge(route('dashboard.peserta-didik.izin.index'))) > 0)
                            <span class="dash-nav-count">{{ $n }}</span>
                        @endif
                    </a>
                @endif

                @if ($can('menu_e_izin'))
                    <a href="{{ route('dashboard.e-izin.index', ['tab' => 'saya']) }}"
                        class="dash-nav-sublink {{ request()->routeIs('dashboard.e-izin*') && (request('tab') === 'saya' || ($role === 'peserta_didik' && !request('tab'))) ? 'active' : '' }}">
                        <span class="nav-icon sub-icon"><i class="fas fa-fw fa-file-signature"></i></span>
                        <span class="nav-label">e-Izin Keluar &amp; Pulang</span>
                        @if (($n = $notifBadge(route('dashboard.e-izin.index', ['tab' => 'saya']))) > 0)
                            <span class="dash-nav-count">{{ $n }}</span>
                        @endif
                    </a>
                @endif

                @if ($can('menu_riwayat_rfid'))
                    <a href="{{ route('dashboard.peserta-didik.presensi.index') }}"
                        class="dash-nav-sublink {{ request()->routeIs('dashboard.peserta-didik.presensi*') || request()->routeIs('dashboard.presensi.riwayat-saya*') ? 'active' : '' }}">
                        <span class="nav-icon sub-icon"><i class="fas fa-fw fa-calendar-check"></i></span>
                        <span class="nav-label">Riwayat Presensi Harian</span>
                        @if (($n = $notifBadge(route('dashboard.peserta-didik.presensi.index'))) > 0)
                            <span class="dash-nav-count">{{ $n }}</span>
                        @endif
                    </a>
                @endif

                @if ($can('menu_jadwal_pelajaran') || $can('menu_jadwal_kbm'))
                    <a href="{{ route('dashboard.jadwal-pelajaran.index', ['view' => 'siswa']) }}"
                        class="dash-nav-sublink {{ $isJadwalPdActive ? 'active' : '' }}">
                        <span class="nav-icon sub-icon"><i class="fas fa-fw fa-calendar-days"></i></span>
                        <span class="nav-label">Jadwal Pelajaran</span>
                    </a>
                @endif

                @if ($role === 'peserta_didik')
                    <a href="{{ route('dashboard.pip-siswa.index') }}"
                        class="dash-nav-sublink {{ request()->routeIs('dashboard.pip-siswa*') ? 'active' : '' }}">
                        <span class="nav-icon sub-icon"><i class="fas fa-fw fa-hand-holding-dollar"></i></span>
                        <span class="nav-label">Riwayat PIP Saya</span>
                    </a>
                @endif
            </div>
        </div>
    @endif

    {{-- Menu Khusus: Portal Orang Tua / Wali Murid --}}
    @if ($role === 'orang_tua')
        <span class="nav-section-label">Portal Pemantauan Siswa</span>

        <a href="{{ route('dashboard.pip-siswa.index') }}"
            class="dash-nav-link {{ request()->routeIs('dashboard.pip-siswa*') ? 'active' : '' }}">
            <span class="nav-icon"><i class="fas fa-fw fa-hand-holding-dollar text-success"></i></span>
            <span class="nav-label">Riwayat &amp; Laporan PIP</span>
        </a>

        @if ($can('menu_riwayat_rfid'))
            <a href="{{ route('dashboard.orang-tua.kehadiran') }}"
                class="dash-nav-link {{ request()->routeIs('dashboard.orang-tua.kehadiran*') ? 'active' : '' }}">
                <span class="nav-icon"><i class="fas fa-fw fa-calendar-check text-success"></i></span>
                <span class="nav-label">Riwayat Kehadiran</span>
                @if (($n = $notifBadge(route('dashboard.orang-tua.kehadiran'))) > 0)
                    <span class="dash-nav-count">{{ $n }}</span>
                @endif
            </a>
        @endif

        @if ($can('menu_jadwal_pelajaran'))
            <a href="{{ route('dashboard.jadwal-pelajaran.index') }}"
                class="dash-nav-link {{ request()->routeIs('dashboard.jadwal-pelajaran*') ? 'active' : '' }}">
                <span class="nav-icon"><i class="fas fa-fw fa-calendar-days text-primary"></i></span>
                <span class="nav-label">Jadwal Pelajaran KBM</span>
            </a>
        @endif

        @if ($can('menu_surat_izin_pd'))
            <a href="{{ route('dashboard.orang-tua.izin') }}"
                class="dash-nav-link {{ request()->routeIs('dashboard.orang-tua.izin*') ? 'active' : '' }}">
                <span class="nav-icon"><i class="fas fa-fw fa-ticket-alt text-warning"></i></span>
                <span class="nav-label">e-Izin &amp; Surat Sakit</span>
                @if (($n = $notifBadge(route('dashboard.orang-tua.izin'))) > 0)
                    <span class="dash-nav-count">{{ $n }}</span>
                @endif
            </a>
        @endif

        @if ($can('menu_identitas_siswa'))
            <a href="{{ route('dashboard.identitas.index') }}"
                class="dash-nav-link {{ request()->routeIs('dashboard.identitas.*') || request()->routeIs('dashboard.identitas') || request()->routeIs('dashboard.peserta-didik.identitas*') ? 'active' : '' }}">
                <span class="nav-icon"><i class="fas fa-fw fa-id-card-clip text-info"></i></span>
                <span class="nav-label">Identitas Lengkap Siswa</span>
                @if (($n = $notifBadge(route('dashboard.identitas.index'))) > 0)
                    <span class="dash-nav-count">{{ $n }}</span>
                @endif
            </a>
        @endif
    @endif

    {{-- Modul Khusus: Wali Kelas / Koordinator (Hanya untuk Admin & Guru dengan Tugas Tambahan Wali Kelas atau Siswa Koordinator) --}}
    @if ($hasWaliKelas)
        @php
            $isWaliKelasActive =
                request()->routeIs('dashboard.wali-kelas.peserta-didik-aktif*') ||
                request()->routeIs('dashboard.wali-kelas.peserta-didik-tidak-aktif*') ||
                request()->routeIs('dashboard.wali-kelas.*') ||
                request()->routeIs('dashboard.wali-kelas') ||
                (request()->routeIs('dashboard.e-izin*') && request('tab') === 'wali') ||
                (request()->routeIs('dashboard.tugas-tambahan.show') && request()->route('kode') === 'wali-kelas');
        @endphp
        <div class="dash-nav-group {{ $isWaliKelasActive ? 'open active-group' : '' }}">
            <button type="button" class="dash-nav-toggle">
                <div class="dash-nav-toggle-main">
                    <span class="nav-icon"><i
                            class="fas fa-fw {{ $role === 'peserta_didik' ? 'fa-crown text-warning' : 'fa-chalkboard-user' }}"></i></span>
                    <span class="nav-label">{{ $role === 'peserta_didik' ? 'Koordinator' : 'Wali Kelas' }}</span>
                    @if ($waliKelasRombelName)
                        <span class="badge badge-primary"
                            style="font-size: var(--text-2xs, 0.6875rem); padding: 2px 6px; margin-left: 6px; border-radius: var(--radius-xs, 4px); font-weight: 700;">
                            {{ $waliKelasRombelName }}
                        </span>
                    @endif
                </div>
                <i class="fas fa-chevron-right arrow-icon"></i>
            </button>
            <div class="dash-nav-submenu">
                @if ($can('menu_wali_kelas'))
                    <a href="{{ route('dashboard.tugas-tambahan.show', ['kode' => 'wali-kelas']) }}"
                        class="dash-nav-sublink {{ request()->routeIs('dashboard.tugas-tambahan.show') && request()->route('kode') === 'wali-kelas' ? 'active' : '' }}">
                        <span class="nav-icon sub-icon"><i class="fas fa-fw fa-gauge-high"></i></span>
                        <span class="nav-label">Dashboard Wali Kelas</span>
                    </a>
                @endif
                @if ($can('menu_wali_kelas_aktif'))
                    <a href="{{ route('dashboard.wali-kelas.peserta-didik-aktif.index') }}"
                        class="dash-nav-sublink {{ request()->routeIs('dashboard.wali-kelas.peserta-didik-aktif*') ? 'active' : '' }}">
                        <span class="nav-icon sub-icon"><i class="fas fa-fw fa-circle-check"></i></span>
                        <span class="nav-label">Peserta Didik Aktif</span>
                    </a>
                @endif

                @if ($can('menu_wali_kelas_tidak_aktif'))
                    <a href="{{ route('dashboard.wali-kelas.peserta-didik-tidak-aktif.index') }}"
                        class="dash-nav-sublink {{ request()->routeIs('dashboard.wali-kelas.peserta-didik-tidak-aktif*') ? 'active' : '' }}">
                        <span class="nav-icon sub-icon"><i class="fas fa-fw fa-circle-xmark"></i></span>
                        <span class="nav-label">Peserta Didik Tidak Aktif</span>
                    </a>
                @endif

                @if ($can('menu_wali_kelas_jadwal'))
                    <a href="{{ route('dashboard.jadwal-kbm.manual.index') }}"
                        class="dash-nav-sublink {{ request()->routeIs('dashboard.jadwal-kbm.manual*') || request()->routeIs('dashboard.wali-kelas.jadwal*') ? 'active' : '' }}">
                        <span class="nav-icon sub-icon"><i class="fas fa-fw fa-calendar-plus"></i></span>
                        <span class="nav-label">Input Jadwal KBM</span>
                    </a>
                @endif

                @if ($can('menu_wali_kelas_presensi'))
                    <a href="{{ route('dashboard.wali-kelas.presensi.index') }}"
                        class="dash-nav-sublink {{ request()->routeIs('dashboard.wali-kelas.presensi*') ? 'active' : '' }}">
                        <span class="nav-icon sub-icon"><i class="fas fa-fw fa-clipboard-user"></i></span>
                        <span class="nav-label">Presensi Kelas</span>
                        @if (($n = $notifBadge(route('dashboard.wali-kelas.presensi.index'))) > 0)
                            <span class="dash-nav-count">{{ $n }}</span>
                        @endif
                    </a>
                @endif

                @if ($can('menu_wali_kelas_agenda') || $can('menu_wali_kelas'))
                    <a href="{{ route('dashboard.wali-kelas.agenda.index') }}"
                        class="dash-nav-sublink {{ request()->routeIs('dashboard.wali-kelas.agenda*') ? 'active' : '' }}">
                        <span class="nav-icon sub-icon"><i class="fas fa-fw fa-book-open-reader"></i></span>
                        <span class="nav-label">Agenda Kelas</span>
                    </a>
                @endif

                @if ($can('menu_wali_kelas_pip') || $can('menu_wali_kelas'))
                    <a href="{{ route('dashboard.wali-kelas.pip.index') }}"
                        class="dash-nav-sublink {{ request()->routeIs('dashboard.wali-kelas.pip*') ? 'active' : '' }}">
                        <span class="nav-icon sub-icon"><i class="fas fa-fw fa-hand-holding-dollar"></i></span>
                        <span class="nav-label">Usulan PIP</span>
                    </a>
                @endif

                @if ($can('menu_wali_kelas_validasi') || $can('menu_wali_kelas'))
                    <a href="{{ route('dashboard.wali-kelas.validasi.index') }}"
                        class="dash-nav-sublink {{ request()->routeIs('dashboard.wali-kelas.validasi*') ? 'active' : '' }}">
                        <span class="nav-icon sub-icon"><i class="fas fa-fw fa-user-check"></i></span>
                        <span class="nav-label">Validasi Data</span>
                    </a>
                @endif

                @if ($can('menu_wali_kelas') || $can('menu_wali_kelas_validasi'))
                    <a href="{{ route('dashboard.wali-kelas.kartu-pelajar.index') }}"
                        class="dash-nav-sublink {{ request()->routeIs('dashboard.wali-kelas.kartu-pelajar*') ? 'active' : '' }}">
                        <span class="nav-icon sub-icon"><i class="fas fa-fw fa-address-card"></i></span>
                        <span class="nav-label">Kartu Pelajar</span>
                    </a>
                @endif

                @if ($can('menu_e_izin') || $can('menu_wali_kelas'))
                    <a href="{{ route('dashboard.e-izin.index', ['tab' => 'wali']) }}"
                        class="dash-nav-sublink {{ request()->routeIs('dashboard.e-izin*') && request('tab') === 'wali' ? 'active' : '' }}">
                        <span class="nav-icon sub-icon"><i class="fas fa-fw fa-file-signature"></i></span>
                        <span class="nav-label">e-Izin Siswa</span>
                        @if (($n = $notifBadge(route('dashboard.e-izin.index', ['tab' => 'wali']))) > 0)
                            <span class="dash-nav-count">{{ $n }}</span>
                        @endif
                    </a>
                @endif
            </div>
        </div>
    @endif

    {{-- Modul Ekstrakurikuler (Pembina Ekskul) — grup menu seperti Wali Kelas --}}
    @if ($hasEkskulPembina)
        @php
            $isEkskulActive = request()->routeIs('dashboard.ekskul*');
        @endphp
        <div class="dash-nav-group {{ $isEkskulActive ? 'open active-group' : '' }}">
            <button type="button" class="dash-nav-toggle">
                <div class="dash-nav-toggle-main">
                    <span class="nav-icon"><i class="fas fa-fw fa-futbol"></i></span>
                    <span class="nav-label">Ekstrakurikuler</span>
                </div>
                <i class="fas fa-chevron-right arrow-icon"></i>
            </button>
            <div class="dash-nav-submenu">
                <a href="{{ route('dashboard.ekskul.index') }}"
                    class="dash-nav-sublink {{ request()->routeIs('dashboard.ekskul*') && !request()->routeIs('dashboard.ekskul.anggota*') ? 'active' : '' }}">
                    <span class="nav-icon sub-icon"><i class="fas fa-fw fa-futbol"></i></span>
                    <span class="nav-label">Ekstrakurikuler</span>
                </a>
                <a href="{{ route('dashboard.ekskul.anggota.index') }}"
                    class="dash-nav-sublink {{ request()->routeIs('dashboard.ekskul.anggota*') ? 'active' : '' }}">
                    <span class="nav-icon sub-icon"><i class="fas fa-fw fa-user-graduate"></i></span>
                    <span class="nav-label">Anggota</span>
                </a>
            </div>
        </div>
    @endif

    {{-- Portal Dashboard Waka & Kaprog (Tugas Tambahan, bukan role baru) --}}
    @php
        $wakaDutyMap = [
            'WAKA_KURIKULUM' => ['label' => 'Waka Kurikulum', 'icon' => 'fa-book-open', 'slug' => 'waka-kurikulum'],
            'WAKA_KESISWAAN' => ['label' => 'Waka Kesiswaan', 'icon' => 'fa-user-graduate', 'slug' => 'waka-kesiswaan'],
            'WAKA_HUBIN'     => ['label' => 'Waka Hubin', 'icon' => 'fa-handshake', 'slug' => 'waka-hubin'],
            'WAKA_SARPRAS'   => ['label' => 'Waka Sarpras', 'icon' => 'fa-boxes-stacked', 'slug' => 'waka-sarpras'],
            'KAPROG'         => ['label' => 'Kepala Program Keahlian', 'icon' => 'fa-laptop-code', 'slug' => 'kaprog'],
        ];
        // Pintasan modul per bidang (hanya tampil bila izin menu aktif). [route, label, icon, permission, routeIs-pattern, segera?]
        $wakaSubLinks = [
            'WAKA_KURIKULUM' => [
                ['dashboard.kalender-pendidikan.index', 'Kalender Pendidikan', 'fa-calendar-days', 'menu_kalender_pendidikan', 'dashboard.kalender-pendidikan.*'],
                ['dashboard.jadwal-kbm.index', 'Jadwal KBM', 'fa-calendar-alt', 'menu_jadwal_kbm', 'dashboard.jadwal-kbm.*'],
                ['dashboard.rombel.index', 'Rombel', 'fa-chalkboard-user', 'menu_rombel', 'dashboard.rombel.*'],
                ['dashboard.pembelajaran.index', 'Pembelajaran', 'fa-book-bookmark', 'menu_pembelajaran', 'dashboard.pembelajaran.*'],
                ['dashboard.analisis-pembelajaran.index', 'Analisis Pembelajaran', 'fa-calculator', 'menu_analisis_pembelajaran', 'dashboard.analisis-pembelajaran.*'],
                ['dashboard.presensi-mengajar.index', 'Presensi Guru Mengajar', 'fa-calendar-check', 'menu_presensi_mengajar', 'dashboard.presensi-mengajar.*'],
                ['dashboard.agenda-kbm.index', 'Jurnal & Agenda KBM', 'fa-book-open-reader', 'menu_agenda_kbm', 'dashboard.agenda-kbm.*'],
                [null, 'Supervisi / Observasi Kelas', 'fa-clipboard-check', null, null, true],
                [null, 'Analisis Hasil Belajar', 'fa-chart-line', null, null, true],
                [null, 'Verifikasi & Publish Jadwal', 'fa-check-double', null, null, true],
                [null, 'Monitoring Perangkat Ajar', 'fa-file-circle-check', null, null, true],
            ],
            'WAKA_KESISWAAN' => [
                ['dashboard.kalender-pendidikan.index', 'Kalender Pendidikan', 'fa-calendar-days', 'menu_kalender_pendidikan', 'dashboard.kalender-pendidikan.*'],
                ['dashboard.kesiswaan.peserta-didik.index', 'Peserta Didik', 'fa-user-graduate', 'menu_kesiswaan_peserta_didik', 'dashboard.kesiswaan.peserta-didik*'],
                ['dashboard.kesiswaan.kedisiplinan.index', 'Kedisiplinan', 'fa-shield-halved', 'menu_kesiswaan_kedisiplinan', 'dashboard.kesiswaan.kedisiplinan*'],
                ['dashboard.kesiswaan.kegiatan.index', 'Kegiatan & Ekskul', 'fa-futbol', 'menu_kesiswaan_kegiatan', 'dashboard.kesiswaan.kegiatan*'],
                ['dashboard.kesiswaan.prestasi.index', 'Prestasi', 'fa-trophy', 'menu_kesiswaan_prestasi', 'dashboard.kesiswaan.prestasi*'],
                ['dashboard.presensi.index', 'Presensi Peserta Didik', 'fa-clipboard-user', 'menu_presensi_peserta_didik', 'dashboard.presensi.index'],
                [null, 'Bimbingan Konseling & Home Visit', 'fa-hand-holding-heart', null, null, true],
                [null, 'Presensi & Nilai Ekskul', 'fa-star-half-stroke', null, null, true],
                [null, 'Tindak Lanjut Kedisiplinan', 'fa-scale-balanced', null, null, true],
                [null, 'Approval Beasiswa / PIP', 'fa-hand-holding-dollar', null, null, true],
                [null, 'Pra-SPMB', 'fa-user-plus', null, null, true],
            ],
            'WAKA_HUBIN' => [
                ['dashboard.kalender-pendidikan.index', 'Kalender Pendidikan', 'fa-calendar-days', 'menu_kalender_pendidikan', 'dashboard.kalender-pendidikan.*'],
                ['dashboard.keamanan.buku-tamu.index', 'Buku Tamu', 'fa-book-open-reader', 'menu_buku_tamu', 'dashboard.keamanan.buku-tamu*'],
                ['dashboard.pengumuman.index', 'Pengumuman & Broadcast', 'fa-bullhorn', 'menu_pengumuman', 'dashboard.pengumuman*'],
                [null, 'Master DUDI & Mitra Industri', 'fa-industry', null, null, true],
                [null, 'Manajemen PKL / Prakerin', 'fa-user-tie', null, null, true],
                [null, 'MoU / PKS Repository', 'fa-file-signature', null, null, true],
                [null, 'BKK & Tracer Study Alumni', 'fa-briefcase', null, null, true],
                [null, 'Kunjungan Industri', 'fa-bus', null, null, true],
                [null, 'Humas & Publikasi', 'fa-newspaper', null, null, true],
            ],
            'WAKA_SARPRAS' => [
                ['dashboard.kalender-pendidikan.index', 'Kalender Pendidikan', 'fa-calendar-days', 'menu_kalender_pendidikan', 'dashboard.kalender-pendidikan.*'],
                ['dashboard.sarpras.ruang.index', 'Ruang & Gedung', 'fa-building', 'menu_sarpras_ruang', 'dashboard.sarpras.ruang*'],
                ['dashboard.sarpras.aset.index', 'Inventaris & Aset', 'fa-boxes-stacked', 'menu_inventaris', 'dashboard.sarpras.aset*'],
                ['dashboard.sarpras.peminjaman.index', 'Peminjaman', 'fa-handshake-angle', 'menu_sarpras_peminjaman', ['dashboard.sarpras.peminjaman*', 'dashboard.laboran.peminjaman-alat*']],
                [null, 'Perencanaan & Usulan Pengadaan', 'fa-clipboard-list', null, null, true],
                [null, 'Penghapusan Aset (BA)', 'fa-file-circle-xmark', null, null, true],
                [null, 'Pemeliharaan Preventif Terjadwal', 'fa-screwdriver-wrench', null, null, true],
                [null, 'Stock Opname / Inventarisasi', 'fa-clipboard-check', null, null, true],
                [null, 'Penerimaan Barang (BAST)', 'fa-truck-ramp-box', null, null, true],
            ],
            'KAPROG' => [
                ['dashboard.kalender-pendidikan.index', 'Kalender Pendidikan', 'fa-calendar-days', 'menu_kalender_pendidikan', 'dashboard.kalender-pendidikan.*'],
                ['dashboard.rombel.index', 'Rombel', 'fa-layer-group', 'menu_rombel', 'dashboard.rombel.*'],
                ['dashboard.pembelajaran.index', 'Pembelajaran', 'fa-book-bookmark', 'menu_pembelajaran', 'dashboard.pembelajaran.*'],
                ['dashboard.peserta-didik-aktif.index', 'Peserta Didik Aktif', 'fa-user-graduate', 'menu_peserta_didik_aktif', 'dashboard.peserta-didik-aktif*'],
                ['dashboard.peserta-didik-tidak-aktif.index', 'Peserta Didik Tidak Aktif', 'fa-user-xmark', 'menu_peserta_didik_tidak_aktif', 'dashboard.peserta-didik-tidak-aktif*'],
                ['dashboard.presensi-mengajar.index', 'Presensi Guru Mengajar', 'fa-chalkboard-user', 'menu_presensi_mengajar', 'dashboard.presensi-mengajar.*'],
                ['dashboard.presensi.index', 'Presensi Peserta Didik', 'fa-clipboard-user', 'menu_presensi_peserta_didik', 'dashboard.presensi.index'],
                [null, 'Kalender & Beban Praktik Jurusan', 'fa-calendar-week', null, null, true],
                [null, 'UKK & Sertifikasi', 'fa-certificate', null, null, true],
                [null, 'Struktur Kurikulum Jurusan (KKSP)', 'fa-sitemap', null, null, true],
                [null, 'Penempatan PKL Jurusan', 'fa-user-tie', null, null, true],
                [null, 'Rekap Nilai & Kelulusan Jurusan', 'fa-chart-column', null, null, true],
                [null, 'Tracer Serapan Lulusan', 'fa-arrow-trend-up', null, null, true],
            ],
        ];
    @endphp
    @foreach ($wakaDutyMap as $wakaKode => $wakaMeta)
        @php
            $hasWakaDuty = collect($userDuties)->contains('kode', $wakaKode);
            $isWakaActive =
                (request()->routeIs('dashboard.tugas-tambahan.show') &&
                    request()->route('kode') === $wakaMeta['slug'])
                || collect($wakaSubLinks[$wakaKode] ?? [])->contains(
                    fn($sub) => !empty($sub[4]) && request()->routeIs($sub[4])
                );
        @endphp
        @if ($hasWakaDuty)
            <div class="dash-nav-group {{ $isWakaActive ? 'open active-group' : '' }}">
                <button type="button" class="dash-nav-toggle">
                    <div class="dash-nav-toggle-main">
                        <span class="nav-icon"><i class="fas fa-fw {{ $wakaMeta['icon'] }} text-primary"></i></span>
                        <span class="nav-label">{{ $wakaMeta['label'] }}</span>
                    </div>
                    <i class="fas fa-chevron-right arrow-icon"></i>
                </button>
                <div class="dash-nav-submenu">
                    <a href="{{ route('dashboard.tugas-tambahan.show', ['kode' => $wakaMeta['slug']]) }}"
                        class="dash-nav-sublink {{ $isWakaActive ? 'active' : '' }}">
                        <span class="nav-icon sub-icon"><i class="fas fa-fw fa-gauge-high"></i></span>
                        <span class="nav-label">Dashboard {{ $wakaMeta['label'] }}</span>
                    </a>
                    @foreach (($wakaSubLinks[$wakaKode] ?? []) as $sub)
                        @php
                            [$subRoute, $subLabel, $subIcon, $subPerm, $subMatch] = array_pad($sub, 6, null);
                            $subSegera = !empty($sub[5]);
                        @endphp
                        @if ($subSegera)
                            <span class="dash-nav-sublink" style="cursor: not-allowed; opacity: 0.65;" title="Fitur ini sedang dikembangkan">
                                <span class="nav-icon sub-icon"><i class="fas fa-fw {{ $subIcon }}"></i></span>
                                <span class="nav-label">{{ $subLabel }}</span>
                                <span class="dash-nav-count" style="background: var(--warning, #f59e0b);">Segera</span>
                            </span>
                        @elseif ($can($subPerm))
                            <a href="{{ $href($subRoute) }}"
                                class="dash-nav-sublink {{ request()->routeIs($subMatch) ? 'active' : '' }}">
                                <span class="nav-icon sub-icon"><i class="fas fa-fw {{ $subIcon }}"></i></span>
                                <span class="nav-label">{{ $subLabel }}</span>
                            </a>
                        @endif
                    @endforeach
                </div>
            </div>
        @endif
    @endforeach

    {{-- Akademik Digital (E-Learning & CBT) --}}
    @if ($hasAkademikDigital)
        @php
            $isAkademikDigitalActive =
                request()->routeIs('dashboard.elearning.*') ||
                request()->routeIs('dashboard.elearning') ||
                request()->routeIs('dashboard.cbt.*') ||
                request()->routeIs('dashboard.cbt');
        @endphp
        <span class="nav-section-label">Akademik Digital</span>
        <div class="dash-nav-group {{ $isAkademikDigitalActive ? 'open active-group' : '' }}">
            <button type="button" class="dash-nav-toggle">
                <div class="dash-nav-toggle-main">
                    <span class="nav-icon"><i class="fas fa-fw fa-laptop-code"></i></span>
                    <span class="nav-label">Akademik Digital</span>
                </div>
                <i class="fas fa-chevron-right arrow-icon"></i>
            </button>
            <div class="dash-nav-submenu">
                @if ($canRole('menu_elearning'))
                    <a href="{{ $href('dashboard.elearning.index') }}"
                        class="dash-nav-sublink {{ request()->routeIs('dashboard.elearning*') ? 'active' : '' }}">
                        <span class="nav-icon sub-icon"><i class="fas fa-fw fa-graduation-cap"></i></span>
                        <span class="nav-label">E-Learning</span>
                    </a>
                @endif

                @if ($canRole('menu_cbt'))
                    <a href="{{ $href('dashboard.cbt.index') }}"
                        class="dash-nav-sublink {{ request()->routeIs('dashboard.cbt*') ? 'active' : '' }}">
                        <span class="nav-icon sub-icon"><i class="fas fa-fw fa-file-pen"></i></span>
                        <span class="nav-label">CBT &amp; Asesmen</span>
                    </a>
                @endif
            </div>
        </div>
    @endif

    {{-- Layanan Digital (Collapsible) --}}
    @if ($hasLayananDigital && !in_array($role, ['orang_tua', 'peserta_didik'], true))
        <span class="nav-section-label">Layanan Digital</span>

        @php
            $isLayananDigitalActive =
                (request()->routeIs('dashboard.e-izin.*') && !in_array(request('tab'), ['saya', 'wali', 'security'], true)) ||
                request()->routeIs('dashboard.formulir.*') ||
                request()->routeIs('dashboard.formulir') ||
                request()->routeIs('dashboard.sertifikat-akreditasi.*') ||
                request()->routeIs('dashboard.sertifikat-akreditasi') ||
                request()->routeIs('dashboard.pengumuman.*') ||
                request()->routeIs('dashboard.pengumuman') ||
                request()->routeIs('dashboard.informasi.*') ||
                request()->routeIs('dashboard.informasi') ||
                (request()->routeIs('dashboard.presensi.*') &&
                    !request()->routeIs('dashboard.presensi.riwayat-saya*') &&
                    !request()->routeIs('dashboard.presensi.kelas*') &&
                    !request()->routeIs('dashboard.presensi-mengajar.*') &&
                    !request()->routeIs('dashboard.presensi-mengajar')) ||
                request()->routeIs('dashboard.rfid.*') ||
                request()->routeIs('dashboard.rfid') ||
                request()->routeIs('dashboard.kartu-pelajar.*') ||
                (request()->routeIs('dashboard.pip.*') && !request()->routeIs('dashboard.wali-kelas.pip*')) ||
                request()->routeIs('dashboard.kebutuhan-mbg.*') ||
                (request()->routeIs('dashboard.agenda.*') &&
                    !request()->routeIs('dashboard.agenda-kbm.*') &&
                    !request()->routeIs('dashboard.agenda-kbm')) ||
                request()->routeIs('dashboard.buku-tamu.*') ||
                request()->routeIs('dashboard.buku-tamu');
        @endphp
        <div class="dash-nav-group {{ $isLayananDigitalActive ? 'open active-group' : '' }}">
            <button type="button" class="dash-nav-toggle">
                <div class="dash-nav-toggle-main">
                    <span class="nav-icon"><i class="fas fa-fw fa-globe"></i></span>
                    <span class="nav-label">Layanan Digital</span>
                </div>
                <i class="fas fa-chevron-right arrow-icon"></i>
            </button>
            <div class="dash-nav-submenu">
                @if ($canRole('menu_formulir'))
                    <a href="{{ route('dashboard.formulir.index') }}"
                        class="dash-nav-sublink {{ request()->routeIs('dashboard.formulir*') ? 'active' : '' }}">
                        <span class="nav-icon sub-icon"><i class="fas fa-fw fa-clipboard-list"></i></span>
                        <span class="nav-label">Formulir &amp; Survei</span>
                    </a>
                @endif

                @if ($canRole('menu_sertifikat_akreditasi'))
                    <a href="{{ route('dashboard.sertifikat-akreditasi.index') }}"
                        class="dash-nav-sublink {{ request()->routeIs('dashboard.sertifikat-akreditasi*') ? 'active' : '' }}">
                        <span class="nav-icon sub-icon"><i class="fas fa-fw fa-certificate"></i></span>
                        <span class="nav-label">Sertifikat Akreditasi</span>
                    </a>
                @endif

                @if ($canRole('menu_pengumuman'))
                    @if ($role === 'admin' || \App\Models\RolePermission::can($role, 'menu_pengumuman', 'create'))
                        <a href="{{ route('dashboard.pengumuman.index') }}"
                            class="dash-nav-sublink {{ request()->routeIs('dashboard.pengumuman*') ? 'active' : '' }}">
                            <span class="nav-icon sub-icon"><i class="fas fa-fw fa-bullhorn"></i></span>
                            <span class="nav-label">Pengumuman &amp; Berita</span>
                        </a>
                    @else
                        <a href="{{ route('dashboard.informasi.index') }}"
                            class="dash-nav-sublink {{ request()->routeIs('dashboard.informasi*') ? 'active' : '' }}">
                            <span class="nav-icon sub-icon"><i class="fas fa-fw fa-bullhorn"></i></span>
                            <span class="nav-label">Pengumuman &amp; Informasi</span>
                        </a>
                    @endif
                @endif

                @if ($canRole('menu_rfid'))
                    <a href="{{ route('dashboard.presensi.index') }}"
                        class="dash-nav-sublink {{ request()->routeIs('dashboard.presensi.*') && !request()->routeIs('dashboard.presensi.kelas*') && !request()->routeIs('dashboard.presensi.riwayat-saya*') && !request()->routeIs('dashboard.presensi-mengajar.*') ? 'active' : '' }}">
                        <span class="nav-icon sub-icon"><i class="fas fa-fw fa-id-card"></i></span>
                        <span class="nav-label">RFID &amp; Presensi</span>
                        @if (($n = $notifBadge(route('dashboard.presensi.index'))) > 0)
                            <span class="dash-nav-count">{{ $n }}</span>
                        @endif
                    </a>
                @endif

                @if ($canRole('menu_kartu_pelajar'))
                    <a href="{{ route('dashboard.kartu-pelajar.index') }}"
                        class="dash-nav-sublink {{ request()->routeIs('dashboard.kartu-pelajar.*') ? 'active' : '' }}">
                        <span class="nav-icon sub-icon"><i class="fas fa-fw fa-address-card"></i></span>
                        <span class="nav-label">Kartu Pelajar</span>
                    </a>
                @endif

                @if ($canRole('menu_pip'))
                    <a href="{{ route('dashboard.pip.index') }}"
                        class="dash-nav-sublink {{ request()->routeIs('dashboard.pip.*') && !request()->routeIs('dashboard.wali-kelas.pip*') ? 'active' : '' }}">
                        <span class="nav-icon sub-icon"><i class="fas fa-fw fa-hand-holding-dollar"></i></span>
                        <span class="nav-label">Usulan &amp; Riwayat PIP</span>
                    </a>
                @endif

                @if ($canRole('menu_e_izin'))
                    <a href="{{ route('dashboard.e-izin.index') }}"
                        class="dash-nav-sublink {{ request()->routeIs('dashboard.e-izin*') && !in_array(request('tab'), ['saya', 'wali', 'security'], true) ? 'active' : '' }}">
                        <span class="nav-icon sub-icon"><i class="fas fa-fw fa-file-signature"></i></span>
                        <span class="nav-label">e-Izin Siswa</span>
                        @if (($n = $notifBadge(route('dashboard.e-izin.index'))) > 0)
                            <span class="dash-nav-count">{{ $n }}</span>
                        @endif
                    </a>
                @endif

                @if ($canRole('menu_kebutuhan_mbg'))
                    <a href="{{ route('dashboard.kebutuhan-mbg.index') }}"
                        class="dash-nav-sublink {{ request()->routeIs('dashboard.kebutuhan-mbg*') ? 'active' : '' }}">
                        <span class="nav-icon sub-icon"><i class="fas fa-fw fa-utensils"></i></span>
                        <span class="nav-label">Data Kebutuhan MBG</span>
                    </a>
                @endif
            </div>
        </div>
    @endif

    {{-- Halaman peran (Guru/Tendik/Peserta Didik/Orang Tua) tidak lagi diakses dari
         sidebar admin. Admin masuk ke halaman peran lewat menu Pengguna → "Masuk sebagai". --}}

    {{-- Konfigurasi & Pengaturan Sistem (Collapsible) --}}
    @if ($hasSistem)
        <span class="nav-section-label">Sistem</span>

        @if ($hasPengaturan)
            @php
                $isSistemGroupActive =
                    request()->routeIs('dashboard.pengguna.*') ||
                    request()->routeIs('dashboard.pengguna') ||
                    request()->routeIs('dashboard.hak-akses.*') ||
                    request()->routeIs('dashboard.hak-akses') ||
                    request()->routeIs('dashboard.identitas-sekolah.*') ||
                    request()->routeIs('dashboard.identitas-sekolah') ||
                    request()->routeIs('dashboard.maintenance.*') ||
                    request()->routeIs('dashboard.maintenance');
            @endphp
            <div class="dash-nav-group {{ $isSistemGroupActive ? 'open active-group' : '' }}">
                <button type="button" class="dash-nav-toggle">
                    <div class="dash-nav-toggle-main">
                        <span class="nav-icon"><i class="fas fa-fw fa-sliders"></i></span>
                        <span class="nav-label">Pengaturan</span>
                    </div>
                    <i class="fas fa-chevron-right arrow-icon"></i>
                </button>
                <div class="dash-nav-submenu">
                    @if ($can('menu_pengguna'))
                        <a href="{{ route('dashboard.pengguna.index') }}"
                            class="dash-nav-sublink {{ request()->routeIs('dashboard.pengguna*') ? 'active' : '' }}">
                            <span class="nav-icon sub-icon"><i class="fas fa-fw fa-users-gear"></i></span>
                            <span class="nav-label">Pengguna</span>
                        </a>
                    @endif

                    @if ($can('menu_hak_akses'))
                        <a href="{{ route('dashboard.hak-akses.index') }}"
                            class="dash-nav-sublink {{ request()->routeIs('dashboard.hak-akses*') ? 'active' : '' }}">
                            <span class="nav-icon sub-icon"><i class="fas fa-fw fa-shield-halved"></i></span>
                            <span class="nav-label">Hak Akses</span>
                        </a>
                    @endif

                    @if ($can('menu_pengaturan'))
                        <a href="{{ route('dashboard.identitas-sekolah.index') }}"
                            class="dash-nav-sublink {{ request()->routeIs('dashboard.identitas-sekolah*') ? 'active' : '' }}">
                            <span class="nav-icon sub-icon"><i class="fas fa-fw fa-school"></i></span>
                            <span class="nav-label">Identitas Sekolah</span>
                        </a>
                    @endif

                    @if ($can('menu_maintenance'))
                        <a href="{{ route('dashboard.maintenance.index') }}"
                            class="dash-nav-sublink {{ request()->routeIs('dashboard.maintenance*') ? 'active' : '' }}">
                            <span class="nav-icon sub-icon"><i class="fas fa-fw fa-server"></i></span>
                            <span class="nav-label">Arsip & Maintenance</span>
                        </a>
                    @endif
                </div>
            </div>
        @endif

        @if ($can('menu_update'))
            <a href="{{ route('dashboard.update') }}"
                class="dash-nav-link {{ request()->routeIs('dashboard.update*') ? 'active' : '' }}">
                <span class="nav-icon"><i class="fas fa-fw fa-arrows-rotate"></i></span>
                <span class="nav-label">Update Sistem</span>
                {{-- Badge "Baru": server memakai cache hasil cek terakhir (tanpa
                     git fetch); public/js/update-badge.js menyegarkan bila kosong. --}}
                @php($updatePending = \App\Services\UpdateService::cachedPendingUpdate())
                <span class="dash-nav-count" id="saeNavUpdateBadge" @if (!$updatePending) hidden @endif
                    title="Pembaruan tersedia"
                    data-check-url="{{ route('dashboard.update.check') }}">Baru</span>
            </a>
        @endif

        <a href="{{ route('about') }}"
            class="dash-nav-link {{ request()->routeIs('about') ? 'active' : '' }}">
            <span class="nav-icon"><i class="fas fa-fw fa-circle-info"></i></span>
            <span class="nav-label">Tentang Aplikasi</span>
        </a>

        @if ($role === 'admin')
            <a href="https://t.me/+CLDfb8uBIqQwNzg1" target="_blank" rel="noopener"
                class="dash-nav-link">
                <span class="nav-icon"><i class="fas fa-fw fa-paper-plane"></i></span>
                <span class="nav-label">Gabung Grup Telegram</span>
            </a>
        @endif
    @endif
    </div>

    @include('partials.dash-sidebar-footer')
</aside>
<div class="dash-backdrop" id="dashBackdrop"></div>
