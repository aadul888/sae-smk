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
        @if ($role === 'guru')
            <a href="{{ route('dashboard.sarpras.pengajuan.index') }}"
                class="dash-nav-link {{ request()->routeIs('dashboard.sarpras.pengajuan*') ? 'active' : '' }}">
                <span class="nav-icon"><i class="fas fa-fw fa-clipboard-list"></i></span>
                <span class="nav-label">Pengajuan Barang</span>
                @if (($n = $notifBadge(route('dashboard.sarpras.pengajuan.index'))) > 0)
                    <span class="dash-nav-count">{{ $n }}</span>
                @endif
            </a>
            <a href="{{ route('dashboard.persuratan.pengajuan.index') }}"
                class="dash-nav-link {{ request()->routeIs('dashboard.persuratan.pengajuan*') ? 'active' : '' }}">
                <span class="nav-icon"><i class="fas fa-fw fa-file-circle-plus"></i></span>
                <span class="nav-label">Pengajuan Surat</span>
            </a>
            <a href="{{ route('dashboard.aduan-bullying.index') }}"
                class="dash-nav-link {{ request()->routeIs('dashboard.aduan-bullying*') ? 'active' : '' }}">
                <span class="nav-icon"><i class="fas fa-fw fa-bullhorn"></i></span>
                <span class="nav-label">Aduan Bullying</span>
            </a>
            @unless ($can('menu_laboran') || $can('menu_sarpras') || $can('menu_teknisi'))
                <a href="{{ route('dashboard.laboran.peminjaman-alat.index') }}"
                    class="dash-nav-link {{ request()->routeIs('dashboard.laboran.peminjaman-alat*') ? 'active' : '' }}">
                    <span class="nav-icon"><i class="fas fa-fw fa-hand-holding"></i></span>
                    <span class="nav-label">Peminjaman Alat &amp; Ruang</span>
                </a>
            @endunless
        @endif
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

