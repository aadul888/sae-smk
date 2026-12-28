@php
    $user = session('user');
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
                        request()->routeIs('dashboard.ekskul.*') ||
                        request()->routeIs('dashboard.ekskul') ||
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

        @include('partials.dash-sidebar-layanan-guru')

        @include('partials.dash-sidebar-kepala-tas')

        @include('partials.dash-sidebar-tendik-bidang')

        @include('partials.dash-sidebar-peserta-didik')

        @include('partials.dash-sidebar-portal-pimpinan')

        @include('partials.dash-sidebar-digital')
    {{-- Halaman peran (Guru/Tendik/Peserta Didik/Orang Tua) tidak lagi diakses dari
         sidebar admin. Admin masuk ke halaman peran lewat menu Pengguna → "Masuk sebagai". --}}

        @include('partials.dash-sidebar-sistem')
    </div>

    @include('partials.dash-sidebar-footer')
</aside>
<div class="dash-backdrop" id="dashBackdrop"></div>
