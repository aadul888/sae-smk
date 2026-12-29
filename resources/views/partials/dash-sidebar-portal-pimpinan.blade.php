    {{-- Portal Dashboard Waka & Kaprog (Tugas Tambahan, bukan role baru) --}}
    @php
        $wakaDutyMap = [
            'WAKA_KURIKULUM' => ['label' => 'Waka Kurikulum', 'icon' => 'fa-book-open', 'slug' => 'waka-kurikulum'],
            'STAF_WAKA_KURIKULUM' => ['label' => 'Staf Waka Kurikulum', 'icon' => 'fa-book-open', 'slug' => 'staf-waka-kurikulum', 'base' => 'WAKA_KURIKULUM'],
            'WAKA_KESISWAAN' => ['label' => 'Waka Kesiswaan', 'icon' => 'fa-user-graduate', 'slug' => 'waka-kesiswaan'],
            'STAF_WAKA_KESISWAAN' => ['label' => 'Staf Waka Kesiswaan', 'icon' => 'fa-user-graduate', 'slug' => 'staf-waka-kesiswaan', 'base' => 'WAKA_KESISWAAN'],
            'WAKA_HUBIN'     => ['label' => 'Waka Hubin', 'icon' => 'fa-handshake', 'slug' => 'waka-hubin'],
            'STAF_WAKA_HUBIN' => ['label' => 'Staf Waka Hubin', 'icon' => 'fa-handshake', 'slug' => 'staf-waka-hubin', 'base' => 'WAKA_HUBIN'],
            'WAKA_SARPRAS'   => ['label' => 'Waka Sarpras', 'icon' => 'fa-boxes-stacked', 'slug' => 'waka-sarpras'],
            'STAF_WAKA_SARPRAS' => ['label' => 'Staf Waka Sarpras', 'icon' => 'fa-boxes-stacked', 'slug' => 'staf-waka-sarpras', 'base' => 'WAKA_SARPRAS'],
            'KAPROG'         => ['label' => 'Kepala Program Keahlian', 'icon' => 'fa-laptop-code', 'slug' => 'kaprog'],
            'GURU_BK'        => ['label' => 'Guru BK (BP/BK)', 'icon' => 'fa-hand-holding-heart', 'slug' => 'guru-bk'],
        ];
        // Pintasan modul per bidang (hanya tampil bila izin menu aktif). [route, label, icon, permission, routeIs-pattern, segera?]
        $wakaSubLinks = [
            'WAKA_KURIKULUM' => [
                ['dashboard.kalender-pendidikan.index', 'Kalender Pendidikan', 'fa-calendar-days', 'menu_kalender_pendidikan', 'dashboard.kalender-pendidikan.*'],
                ['dashboard.rombel.index', 'Rombel', 'fa-chalkboard-user', 'menu_rombel', 'dashboard.rombel.*'],
                ['dashboard.pembelajaran.index', 'Pembelajaran', 'fa-book-bookmark', 'menu_pembelajaran', 'dashboard.pembelajaran.*'],
                ['dashboard.analisis-pembelajaran.index', 'Analisis Pembelajaran', 'fa-calculator', 'menu_analisis_pembelajaran', 'dashboard.analisis-pembelajaran.*'],
                ['dashboard.jadwal-kbm.index', 'Jadwal KBM', 'fa-calendar-alt', 'menu_jadwal_kbm', 'dashboard.jadwal-kbm.*'],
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
            'GURU_BK' => [
                ['dashboard.kesiswaan.peserta-didik.index', 'Peserta Didik', 'fa-user-graduate', 'menu_kesiswaan_peserta_didik', 'dashboard.kesiswaan.peserta-didik*'],
                ['dashboard.kesiswaan.kedisiplinan.index', 'Kedisiplinan & Konseling', 'fa-shield-halved', 'menu_kesiswaan_kedisiplinan', 'dashboard.kesiswaan.kedisiplinan*'],
                ['dashboard.kesiswaan.aduan.index', 'Aduan Bullying', 'fa-bullhorn', 'menu_kesiswaan_kedisiplinan', 'dashboard.kesiswaan.aduan.*'],
                ['dashboard.kesiswaan.kegiatan.index', 'Kegiatan & Ekskul', 'fa-futbol', 'menu_kesiswaan_kegiatan', 'dashboard.kesiswaan.kegiatan*'],
                ['dashboard.presensi.index', 'Presensi Peserta Didik', 'fa-clipboard-user', 'menu_presensi_peserta_didik', 'dashboard.presensi.index'],
                ['dashboard.e-izin.index', 'e-Izin Peserta Didik', 'fa-file-signature', 'menu_e_izin', 'dashboard.e-izin.*'],
                ['dashboard.berkas.index', 'Berkas Peserta Didik', 'fa-folder-open', 'menu_berkas_peserta_didik', 'dashboard.berkas.*'],
                [null, 'Bimbingan Konseling & Home Visit', 'fa-hand-holding-heart', null, null, true],
            ],
        ];
    @endphp
    @foreach ($wakaDutyMap as $wakaKode => $wakaMeta)
        @php
            $hasWakaDuty = collect($userDuties)->contains('kode', $wakaKode);
            $wakaBase = $wakaMeta['base'] ?? $wakaKode;
            $isWakaActive =
                (request()->routeIs('dashboard.tugas-tambahan.show') &&
                    request()->route('kode') === $wakaMeta['slug'])
                || collect($wakaSubLinks[$wakaBase] ?? [])->contains(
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
                    @foreach (($wakaSubLinks[$wakaBase] ?? []) as $sub)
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

