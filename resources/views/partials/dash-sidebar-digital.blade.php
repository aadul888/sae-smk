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

