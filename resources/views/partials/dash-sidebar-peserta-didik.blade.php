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
                    <a href="{{ route('dashboard.aduan-bullying.index') }}"
                        class="dash-nav-sublink {{ request()->routeIs('dashboard.aduan-bullying*') ? 'active' : '' }}">
                        <span class="nav-icon sub-icon"><i class="fas fa-fw fa-bullhorn"></i></span>
                        <span class="nav-label">Aduan Bullying</span>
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

