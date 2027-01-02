    {{-- Layanan Tendik (Per-Bidang Langsung: Kepegawaian, Persuratan, Kesiswaan, dsb.) --}}
    @if ($role === 'tendik' && !$hasKepalaTas)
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
    @endif
    @if ($role === 'tendik' && !($can('menu_laboran') || $can('menu_sarpras') || $can('menu_teknisi')))
        <a href="{{ route('dashboard.laboran.peminjaman-alat.index') }}"
            class="dash-nav-link {{ request()->routeIs('dashboard.laboran.peminjaman-alat*') ? 'active' : '' }}">
            <span class="nav-icon"><i class="fas fa-fw fa-hand-holding"></i></span>
            <span class="nav-label">Peminjaman Alat &amp; Ruang</span>
        </a>
    @endif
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
                <a href="{{ route('dashboard.kepegawaian.index', ['tab' => 'duk']) }}"
                    class="dash-nav-sublink {{ request()->routeIs('dashboard.kepegawaian.*') && request()->query('tab') === 'duk' ? 'active' : '' }}">
                    <span class="nav-icon sub-icon"><i class="fas fa-fw fa-layer-group"></i></span>
                    <span class="nav-label">DUK</span>
                </a>
                <a href="{{ route('dashboard.kepegawaian.index', ['tab' => 'dso']) }}"
                    class="dash-nav-sublink {{ request()->routeIs('dashboard.kepegawaian.*') && request()->query('tab') === 'dso' ? 'active' : '' }}">
                    <span class="nav-icon sub-icon"><i class="fas fa-fw fa-chart-pie"></i></span>
                    <span class="nav-label">DSO</span>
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
                <a href="{{ route('dashboard.persuratan.pengajuan.index') }}"
                    class="dash-nav-sublink {{ request()->routeIs('dashboard.persuratan.pengajuan*') ? 'active' : '' }}">
                    <span class="nav-icon sub-icon"><i class="fas fa-fw fa-file-circle-plus"></i></span>
                    <span class="nav-label">Pengajuan Surat</span>
                </a>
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

