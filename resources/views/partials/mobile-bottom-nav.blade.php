@php
    $user = session('user');
    $role = is_array($user) ? $user['role'] ?? 'peserta_didik' : $user->role ?? 'peserta_didik';
    $role = str_replace('-', '_', $role);

    $href = fn($route, $fallback = '#') => \Illuminate\Support\Facades\Route::has($route) ? route($route) : $fallback;

    $menus = [
        'admin' => [
            [
                'label' => 'Home',
                'icon' => 'fa-house',
                'href' => $href('dashboard.admin'),
                'permission' => 'menu_dashboard',
                'active' => request()->routeIs('dashboard.admin'),
            ],
            [
                'label' => 'User',
                'icon' => 'fa-users-gear',
                'href' => $href('dashboard.pengguna.index'),
                'permission' => 'menu_pengguna',
                'active' => request()->routeIs('dashboard.pengguna.*'),
            ],
            [
                'label' => 'Presensi',
                'icon' => 'fa-fingerprint',
                'href' => $href('dashboard.presensi.index'),
                'permission' => 'menu_rfid',
                'active' => request()->routeIs('dashboard.presensi.*'),
                'prominent' => true,
            ],
            [
                'label' => 'Info',
                'icon' => 'fa-bullhorn',
                'href' => $href('dashboard.pengumuman.index'),
                'permission' => 'menu_pengumuman',
                'active' => request()->routeIs('dashboard.pengumuman.*'),
            ],
            [
                'label' => 'Profil',
                'icon' => 'fa-user-shield',
                'href' => $href('dashboard.profile'),
                'active' => request()->routeIs('dashboard.profile'),
            ],
        ],
        'guru' => [
            [
                'label' => 'Home',
                'icon' => 'fa-house',
                'href' => $href('dashboard.guru'),
                'permission' => 'menu_dashboard',
                'active' => request()->routeIs('dashboard.guru'),
            ],
            [
                'label' => 'Agenda',
                'icon' => 'fa-book-open',
                'href' => $href('dashboard.agenda-kbm.index'),
                'permission' => 'menu_agenda_kbm',
                'active' => request()->routeIs('dashboard.agenda-kbm.*'),
            ],
            [
                'label' => 'Mengajar',
                'icon' => 'fa-calendar-check',
                'href' => $href('dashboard.presensi-mengajar.index'),
                'permission' => 'menu_presensi_mengajar',
                'active' => request()->routeIs('dashboard.presensi-mengajar.*'),
                'prominent' => true,
            ],
            [
                'label' => 'Kelas',
                'icon' => 'fa-clipboard-check',
                'href' => $href('dashboard.presensi.kelas'),
                'permission' => 'menu_presensi_peserta_didik',
                'active' => request()->routeIs('dashboard.presensi.kelas'),
            ],
            [
                'label' => 'Profil',
                'icon' => 'fa-user',
                'href' => $href('dashboard.profile'),
                'active' => request()->routeIs('dashboard.profile'),
            ],
        ],
        'tendik' => [
            [
                'label' => 'Home',
                'icon' => 'fa-house',
                'href' => $href('dashboard.tendik'),
                'permission' => 'menu_dashboard',
                'active' => request()->routeIs('dashboard.tendik'),
            ],
            [
                'label' => 'Info',
                'icon' => 'fa-bullhorn',
                'href' => $href('dashboard.informasi.index'),
                'active' => request()->routeIs('dashboard.informasi.*'),
            ],
            [
                'label' => 'Aktivitas',
                'icon' => 'fa-clipboard-check',
                'href' => $href('dashboard.tendik.aktivitas.index'),
                'permission' => 'menu_aktivitas_tendik',
                'active' => request()->routeIs('dashboard.tendik.aktivitas.*'),
                'prominent' => true,
            ],
            [
                'label' => 'Laporan',
                'icon' => 'fa-file-lines',
                'href' => $href('dashboard.tendik.laporan.index'),
                'permission' => 'menu_laporan_tendik',
                'active' => request()->routeIs('dashboard.tendik.laporan.*'),
            ],
            [
                'label' => 'Profil',
                'icon' => 'fa-user',
                'href' => $href('dashboard.profile'),
                'active' => request()->routeIs('dashboard.profile'),
            ],
        ],
        'peserta_didik' => [
            [
                'label' => 'Home',
                'icon' => 'fa-house',
                'href' => $href('dashboard.peserta-didik'),
                'permission' => 'menu_dashboard',
                'active' =>
                    request()->routeIs('dashboard.peserta-didik') || request()->routeIs('dashboard.peserta_didik'),
            ],
            [
                'label' => 'Identitas',
                'icon' => 'fa-id-card-clip',
                'href' => $href('dashboard.peserta-didik.identitas'),
                'permission' => 'menu_identitas_siswa',
                'active' => request()->routeIs('dashboard.peserta-didik.identitas*'),
            ],
            [
                'label' => 'Berkas',
                'icon' => 'fa-folder-open',
                'href' => $href('dashboard.berkas.index'),
                'permission' => 'menu_validasi_berkas',
                'active' => request()->routeIs('dashboard.berkas*') || request('tab') === 'berkas',
                'prominent' => true,
            ],
            [
                'label' => 'Presensi',
                'icon' => 'fa-chart-column',
                'href' => $href('dashboard.peserta-didik.presensi.index'),
                'permission' => 'menu_riwayat_rfid',
                'active' => request()->routeIs('dashboard.peserta-didik.presensi.*'),
            ],
            [
                'label' => 'FAQ',
                'icon' => 'fa-circle-question',
                'href' => '?tab=faq',
                'permission' => 'menu_dashboard',
                'active' => request('tab') === 'faq',
            ],
        ],
        'orang_tua' => [
            [
                'label' => 'Home',
                'icon' => 'fa-house',
                'href' => $href('dashboard.orang-tua'),
                'permission' => 'menu_dashboard',
                'active' => request()->routeIs('dashboard.orang-tua') && !request()->routeIs('dashboard.orang-tua.*'),
            ],
            [
                'label' => 'Kehadiran',
                'icon' => 'fa-calendar-check',
                'href' => $href('dashboard.orang-tua.kehadiran'),
                'permission' => 'menu_riwayat_rfid',
                'active' => request()->routeIs('dashboard.orang-tua.kehadiran*'),
            ],
            [
                'label' => 'Jadwal',
                'icon' => 'fa-calendar-days',
                'href' => $href('dashboard.jadwal-pelajaran.index'),
                'permission' => 'menu_jadwal_pelajaran',
                'active' => request()->routeIs('dashboard.jadwal-pelajaran*'),
                'prominent' => true,
            ],
            [
                'label' => 'e-Izin',
                'icon' => 'fa-ticket-alt',
                'href' => $href('dashboard.orang-tua.izin'),
                'permission' => 'menu_surat_izin_pd',
                'active' => request()->routeIs('dashboard.orang-tua.izin*'),
            ],
            [
                'label' => 'Identitas',
                'icon' => 'fa-id-card-clip',
                'href' => $href('dashboard.peserta-didik.identitas'),
                'permission' => 'menu_identitas_siswa',
                'active' => request()->routeIs('dashboard.peserta-didik.identitas*'),
            ],
        ],
    ];

    $items = $menus[$role] ?? $menus['peserta_didik'];
    $can = fn($key) => empty($key) || \App\Models\RolePermission::canAccess($user ?: $role, $key);
    $items = array_filter($items, function ($item) use ($can) {
        return empty($item['permission']) || $can($item['permission']);
    });
@endphp

@if (!empty($items) && $can('menu_dashboard'))
    @php
        // 4 pintasan utama + ikon ke-5 untuk membuka sidebar.
        $navShortcuts = array_slice(array_values($items), 0, 4);
    @endphp
    <nav class="mobile-bottom-nav" aria-label="Navigasi utama">
        @foreach ($navShortcuts as $item)
            <a href="{{ $item['href'] }}"
                class="mobile-nav-item {{ !empty($item['prominent']) ? 'item-prominent' : '' }} {{ !empty($item['active']) ? 'active' : '' }}">
                <div class="{{ !empty($item['prominent']) ? 'prominent-btn' : 'mobile-nav-icon' }}">
                    <i class="fas {{ $item['icon'] }}"></i>
                </div>
                <span class="mobile-nav-label">{{ $item['label'] }}</span>
            </a>
        @endforeach
        <button type="button" class="mobile-nav-item mobile-nav-toggle" data-sidebar-toggle
            aria-label="Buka Menu Sidebar" title="Buka Menu" aria-controls="dashSidebar" aria-expanded="false">
            <span class="mobile-nav-icon">
                <i class="fas fa-bars-staggered"></i>
            </span>
            <span class="mobile-nav-label">Menu</span>
        </button>
    </nav>
@endif
