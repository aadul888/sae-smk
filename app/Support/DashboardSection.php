<?php

namespace App\Support;

/**
 * Pemetaan rute dashboard ke label seksi untuk bar konteks di header.
 *
 * Header dashboard TIDAK mengulang judul halaman (judul ada di banner).
 * Header menampilkan seksi/modul tempat halaman berada sehingga pengguna
 * tahu posisinya dalam navigasi tanpa duplikasi label (standar §5 no. 8).
 */
class DashboardSection
{
    /**
     * Urutan penting: pola paling spesifik lebih dulu.
     *
     * @var array<string, array{0: string, 1: string}> [prefix rute => [label, ikon FontAwesome]]
     */
    private const MAP = [
        'dashboard.kalender-pendidikan' => ['Master Data', 'fa-calendar-days'],
        'dashboard.jadwal-kbm' => ['Master Data', 'fa-table-cells-large'],
        'dashboard.kompetensi-keahlian' => ['Master Data', 'fa-diagram-project'],
        'dashboard.analisis-pembelajaran' => ['Master Data', 'fa-chart-line'],
        'dashboard.pembelajaran' => ['Master Data', 'fa-book-open-reader'],
        'dashboard.rombel' => ['Master Data', 'fa-users-rectangle'],
        'dashboard.ekskul' => ['Master Data', 'fa-flag'],
        'dashboard.sarpras.peta' => ['Master Data', 'fa-map-location-dot'],

        'dashboard.verval-pd' => ['Verval PD', 'fa-clipboard-check'],
        'dashboard.peserta-didik-aktif' => ['Manajemen Data', 'fa-user-graduate'],
        'dashboard.peserta-didik-tidak-aktif' => ['Manajemen Data', 'fa-user-graduate'],
        'dashboard.guru-aktif' => ['Manajemen Data', 'fa-chalkboard-user'],
        'dashboard.guru-tidak-aktif' => ['Manajemen Data', 'fa-chalkboard-user'],
        'dashboard.tendik-aktif' => ['Manajemen Data', 'fa-user-tie'],
        'dashboard.tendik-tidak-aktif' => ['Manajemen Data', 'fa-user-tie'],
        'dashboard.gtk-non-asn' => ['Manajemen Data', 'fa-id-card-clip'],
        'dashboard.berkas-peserta-didik' => ['Manajemen Data', 'fa-folder-open'],
        'dashboard.perubahan-data' => ['Manajemen Data', 'fa-pen-to-square'],

        'dashboard.presensi-mengajar' => ['Presensi', 'fa-user-check'],
        'dashboard.presensi' => ['Presensi', 'fa-clipboard-user'],
        'dashboard.rfid' => ['Presensi', 'fa-id-card'],
        'dashboard.jadwal-pelajaran' => ['Jadwal Mengajar', 'fa-calendar-week'],
        'dashboard.agenda-kbm' => ['Agenda KBM', 'fa-book'],
        'dashboard.e-izin' => ['e-Izin', 'fa-envelope-open-text'],
        'dashboard.kartu-pelajar' => ['Kartu Pelajar', 'fa-address-card'],
        'dashboard.pip' => ['PIP', 'fa-hand-holding-dollar'],
        'dashboard.kebutuhan-mbg' => ['MBG', 'fa-utensils'],
        'dashboard.pengumuman' => ['Pengumuman', 'fa-bullhorn'],
        'dashboard.informasi' => ['Informasi', 'fa-circle-info'],
        'dashboard.formulir' => ['Formulir', 'fa-file-lines'],
        'dashboard.sertifikat-akreditasi' => ['Akreditasi', 'fa-certificate'],
        'dashboard.elearning' => ['E-Learning', 'fa-laptop-file'],
        'dashboard.cbt' => ['CBT', 'fa-laptop-code'],

        'dashboard.persuratan' => ['Persuratan', 'fa-envelopes-bulk'],
        'dashboard.kesiswaan' => ['Kesiswaan', 'fa-user-graduate'],
        'dashboard.kepegawaian' => ['Kepegawaian', 'fa-users-gear'],
        'dashboard.keamanan' => ['Keamanan', 'fa-shield-halved'],
        'dashboard.laboran' => ['Laboran', 'fa-flask'],
        'dashboard.perpustakaan' => ['Perpustakaan', 'fa-book-bookmark'],
        'dashboard.teknisi' => ['Teknisi', 'fa-screwdriver-wrench'],
        'dashboard.piket' => ['Piket', 'fa-calendar-check'],
        'dashboard.penjaga' => ['Kebersihan', 'fa-broom'],
        'dashboard.sarpras' => ['Sarana Prasarana', 'fa-warehouse'],
        'dashboard.wali-kelas' => ['Wali Kelas', 'fa-user-shield'],

        'dashboard.pengguna' => ['Sistem', 'fa-users'],
        'dashboard.hak-akses' => ['Sistem', 'fa-key'],
        'dashboard.identitas-sekolah' => ['Sistem', 'fa-building-columns'],
        'dashboard.aktivitas-database' => ['Sistem', 'fa-database'],
        'dashboard.update' => ['Sistem', 'fa-arrows-rotate'],
        'dashboard.maintenance' => ['Sistem', 'fa-screwdriver-wrench'],
        'dashboard.profile' => ['Profil', 'fa-user'],
        'dashboard.profil' => ['Profil', 'fa-user'],

        'dashboard.berkas' => ['Berkas', 'fa-folder-tree'],
        'dashboard.dapodik' => ['Dapodik', 'fa-cloud-arrow-down'],
        'dashboard.pip-siswa' => ['PIP', 'fa-hand-holding-dollar'],
        'dashboard.identitas' => ['Verifikasi Identitas', 'fa-id-badge'],
        'dashboard.orang_tua' => ['Portal Orang Tua', 'fa-people-roof'],
        'dashboard.orang-tua' => ['Portal Orang Tua', 'fa-people-roof'],
        'dashboard.peserta_didik' => ['Portal Siswa', 'fa-user-graduate'],
        'dashboard.admin' => ['Dashboard', 'fa-gauge-high'],
        'dashboard.guru' => ['Portal Guru', 'fa-chalkboard-user'],
        'dashboard.tendik' => ['Portal TAS', 'fa-user-tie'],
        'dashboard.peserta-didik' => ['Portal Siswa', 'fa-user-graduate'],
        'dashboard.orang-tua' => ['Portal Orang Tua', 'fa-people-roof'],
    ];

    /**
     * Ambil label seksi dari nama rute aktif.
     *
     * @return array{label: string, icon: string}
     */
    public static function fromRouteName(?string $routeName): array
    {
        $routeName = (string) $routeName;

        foreach (self::MAP as $prefix => [$label, $icon]) {
            if ($routeName === $prefix || str_starts_with($routeName, $prefix . '.')) {
                return ['label' => $label, 'icon' => $icon];
            }
        }

        return ['label' => 'Dashboard', 'icon' => 'fa-layer-group'];
    }
}
