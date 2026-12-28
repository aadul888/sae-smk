<?php

namespace App\Http\Controllers;

use App\Models\AgendaKbm;
use App\Models\JadwalKbm;
use App\Models\KalenderPendidikan;
use App\Models\PresensiMengajar;
use App\Models\PresensiPengaturan;
use App\Models\RolePermission;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Concerns\ChecksAuthenticatedSession;


use App\Support\PresensiLocationGuard;
use App\Support\Table;

class PresensiMengajarController extends Controller
{
    use ChecksAuthenticatedSession;

    
    /**
     * Dapatkan nama hari bahasa Indonesia dari objek Carbon / date string
     */
    private function getIndoDayName($date = null): string
    {
        $c = $date ? Carbon::parse($date) : Carbon::now();
        return match ($c->dayOfWeekIso) {
            1 => 'Senin',
            2 => 'Selasa',
            3 => 'Rabu',
            4 => 'Kamis',
            5 => 'Jumat',
            6 => 'Sabtu',
            7 => 'Minggu',
        };
    }

    /**
     * Halaman Utama Presensi Mengajar
     */
    public function index(Request $request)
    {
        if ($res = $this->checkAuth()) return $res;

        $user = session('user');
        $role = is_array($user) ? ($user['role'] ?? '') : ($user->role ?? '');
        $isGuru = ($role === 'guru');
        $ptkId = is_array($user) ? ($user['ptk_id'] ?? null) : ($user->ptk_id ?? null);
        $isAdmin = ($role === 'admin');
        $isPiket = $isAdmin || RolePermission::canAccess($user, 'menu_piket') || RolePermission::canAccess($user, 'menu_piket_presensi_guru');
        // Kaprog memantau seluruh guru mengajar pada kelas di jurusannya (bukan hanya dirinya).
        $isKaprog = \App\Support\LaboranScope::resolve()['is_kaprog'];
        // Waka Kurikulum memantau seluruh guru mengajar lintas jurusan (bukan hanya dirinya).
        $isWakaKurikulum = \App\Support\LaboranScope::resolve()['is_waka_kurikulum'];
        // Mode pemantauan: guru melihat semua guru, bukan hanya catatannya sendiri.
        $isMonitoring = $isPiket || $isKaprog || $isWakaKurikulum;
        $isGuruViewOnly = $isGuru && !$isMonitoring;

        // Scope jurusan Kaprog: batasi ke kelas pada jurusannya.
        $kaprogJurusanIds = $isKaprog ? \App\Support\LaboranScope::scopedJurusanIds() : null;
        $kaprogRombelIds = $kaprogJurusanIds
            ? DB::table('rombongan_belajar')->whereIn('jurusan_id', $kaprogJurusanIds)->pluck('rombongan_belajar_id')->all()
            : null;

        // Evaluasi granular CRUD
        $canCreate = RolePermission::canAccess($user ?: $role, 'menu_presensi_mengajar', 'create');
        $canRead   = RolePermission::canAccess($user ?: $role, 'menu_presensi_mengajar', 'read');
        $canUpdate = RolePermission::canAccess($user ?: $role, 'menu_presensi_mengajar', 'update');
        $canDelete = RolePermission::canAccess($user ?: $role, 'menu_presensi_mengajar', 'delete');

        $hariIni = $this->getIndoDayName();
        $tanggalHariIni = Carbon::today()->toDateString();
        $statusHariIni = KalenderPendidikan::getStatusHari($tanggalHariIni, 'gtk');

        // Parameter filter yang dinormalisasi (mendukung format standar & datatable global)
        $filterPtkId = $request->input('filter_ptk_id', $request->input('ptk_id'));
        $filterRombelId = $request->input('rombongan_belajar_id', $request->input('rombel'));
        $perPage = (int) $request->input('per_page', $request->input('perPage', 15));
        $perPage = in_array($perPage, [10, 15, 25, 50, 100]) ? $perPage : 15;

        // 1. Ambil Jadwal Mengajar Hari Ini untuk Widget Cepat Guru / Guru Piket (Hanya mapel dengan guru, tanpa upacara, istirahat, pembiasaan)
        $isJadwalDiberlakukan = \App\Models\JadwalPengaturan::isDiberlakukan();
        $modeAktif = \App\Models\JadwalPengaturan::getModeAktif();
        $jadwalHariIniQuery = JadwalKbm::query()
            ->where('is_active', true)
            ->where('hari', $hariIni)
            ->excludePkl()
            ->hanyaMapelGuru()
            ->with('gtk');

        if ($modeAktif) {
            $jadwalHariIniQuery->where('sumber', $modeAktif);
        }

        if ($isGuruViewOnly && $ptkId) {
            $jadwalHariIniQuery->where('ptk_id', $ptkId);
        } elseif (!empty($filterPtkId)) {
            $jadwalHariIniQuery->where('ptk_id', $filterPtkId);
        }

        if ($kaprogRombelIds !== null) {
            $jadwalHariIniQuery->whereIn('rombongan_belajar_id', $kaprogRombelIds);
        }

        if (!empty($filterRombelId)) {
            $jadwalHariIniQuery->where('rombongan_belajar_id', $filterRombelId);
        }

        $isHariAktifHariIni = class_exists(\App\Models\JadwalPengaturan::class)
            ? \App\Models\JadwalPengaturan::isHariAktif(Carbon::today())
            : true;

        $jadwalHariIni = (($statusHariIni['mode'] ?? null) === 'libur' || ($statusHariIni['is_libur'] ?? false) || !$isHariAktifHariIni || !$isJadwalDiberlakukan || !$modeAktif)
            ? collect()
            : $jadwalHariIniQuery->orderBy('jam_ke_mulai', 'asc')->orderBy('rombongan_belajar_id', 'asc')->get();

        // Cari presensi yang sudah dicatat hari ini
        $presensiHariIniKeyed = PresensiMengajar::where('tanggal', $tanggalHariIni)
            ->when($isGuruViewOnly && $ptkId, fn($q) => $q->where('ptk_id', $ptkId))
            ->when($kaprogRombelIds !== null, fn($q) => $q->whereIn('rombongan_belajar_id', $kaprogRombelIds))
            ->get()
            ->keyBy(function ($item) {
                return $item->jadwal_kbm_id ? 'jadwal_' . $item->jadwal_kbm_id : 'rombel_' . $item->rombongan_belajar_id . '_' . $item->jam_ke_mulai;
            });

        // 2. Query Riwayat Presensi Mengajar dengan Filter & Sort
        $query = PresensiMengajar::query()->with('jadwal');

        if ($isGuruViewOnly && $ptkId) {
            $query->where('ptk_id', $ptkId);
        } elseif (!empty($filterPtkId)) {
            $query->where('ptk_id', $filterPtkId);
        }

        // Scope jurusan Kaprog pada riwayat presensi mengajar.
        if ($kaprogRombelIds !== null) {
            $query->whereIn('rombongan_belajar_id', $kaprogRombelIds);
        }

        // Filter tanggal
        if ($request->filled('tanggal_mulai')) {
            $query->whereDate('tanggal', '>=', $request->tanggal_mulai);
        }
        if ($request->filled('tanggal_selesai')) {
            $query->whereDate('tanggal', '<=', $request->tanggal_selesai);
        }

        // Filter Rombel
        if (!empty($filterRombelId)) {
            $query->where('rombongan_belajar_id', $filterRombelId);
        }

        // Filter Status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Pencarian Kata Kunci
        if ($request->filled('q')) {
            $q = trim($request->q);
            $query->where(function ($sub) use ($q) {
                $sub->where('nama_mata_pelajaran', 'like', "%{$q}%")
                    ->orWhere('keterangan', 'like', "%{$q}%")
                    ->orWhere('nama_guru_pengganti', 'like', "%{$q}%")
                    ->orWhereIn('rombongan_belajar_id', function ($rQuery) use ($q) {
                        $rQuery->select('rombongan_belajar_id')
                            ->from('rombongan_belajar')
                            ->where('nama', 'like', "%{$q}%");
                    });
            });
        }

        // Sorting
        $sort = $request->input('sort', 'tanggal');
        $sortDir = strtolower($request->input('sort_dir', 'desc')) === 'asc' ? 'asc' : 'desc';

        if (in_array($sort, ['tanggal', 'jam_ke_mulai', 'status', 'nama_mata_pelajaran', 'total_jp'])) {
            $query->orderBy($sort, $sortDir);
            if ($sort === 'tanggal') {
                $query->orderBy('jam_ke_mulai', 'asc');
            }
        } else {
            $query->orderBy('tanggal', 'desc')->orderBy('jam_ke_mulai', 'asc');
        }

        $perPage = (int) $request->input('per_page', 15);
        $perPage = in_array($perPage, [10, 15, 25, 50, 100]) ? $perPage : 15;
        $items = $query->paginate($perPage)->withQueryString();

        // Rekap Presensi per Mapel & Rombel (berdasarkan filter tanggal & ptk aktif)
        // Lampirkan rekap kehadiran peserta didik per baris presensi mengajar
        // (dari presensi_mapel: rombel + mapel + tanggal yang sama saat guru mengajar)
        foreach ($items as $item) {
            $siswaAgg = DB::table('presensi_mapel')
                ->where('rombongan_belajar_id', $item->rombongan_belajar_id)
                ->whereDate('tanggal', $item->tanggal)
                ->where(function ($q) use ($item) {
                    $q->where('nama_mata_pelajaran', $item->nama_mata_pelajaran)
                      ->orWhere('pembelajaran_id', $item->pembelajaran_id);
                })
                ->select(
                    DB::raw('COUNT(*) as total'),
                    DB::raw("SUM(CASE WHEN status = 'H' THEN 1 ELSE 0 END) as hadir")
                )
                ->first();
            $item->siswa_total   = (int) ($siswaAgg->total ?? 0);
            $item->siswa_hadir   = (int) ($siswaAgg->hadir ?? 0);
            $item->siswa_tidak_hadir = $item->siswa_total - $item->siswa_hadir;
        }

        // 3. Ringkasan Statistik & Hari Efektif Belajar Kalender Pendidikan
        $statsBaseQuery = PresensiMengajar::query();
        if ($isGuru && $ptkId && !$isMonitoring) {
            $statsBaseQuery->where('ptk_id', $ptkId);
        }
        if ($kaprogRombelIds !== null) {
            $statsBaseQuery->whereIn('rombongan_belajar_id', $kaprogRombelIds);
        }
        $currentMonth = Carbon::now()->month;
        $currentYear = Carbon::now()->year;
        $currentMonthStart = Carbon::now()->startOfMonth()->toDateString();
        $currentMonthEnd = Carbon::now()->endOfMonth()->toDateString();

        $hebBulanIni = KalenderPendidikan::hitungHariEfektif($currentMonthStart, $currentMonthEnd, 'gtk');
        $hebBulanBerjalan = KalenderPendidikan::hitungHariEfektifBerjalan($currentMonthStart, $currentMonthEnd, now()->toDateString(), 'gtk');

        $agendaHariIni = KalenderPendidikan::whereDate('tanggal_mulai', '<=', $tanggalHariIni)
            ->whereDate('tanggal_selesai', '>=', $tanggalHariIni)
            ->first();

        // Beban JP diampu guru (dari pembagian jam mengajar mingguan di pembelajaran / jadwal)
        $bebanJpGuru = 0;
        if ($ptkId && Table::exists('pembelajaran')) {
            $bebanJpGuru = (int) DB::table('pembelajaran')->where('ptk_id', $ptkId)->sum('jam_mengajar_per_minggu');
        }
        if ($bebanJpGuru === 0 && $ptkId && Table::exists('jadwal_kbm')) {
            $bebanJpGuru = (int) DB::table('jadwal_kbm')
                ->where('ptk_id', $ptkId)
                ->where('is_active', true)
                ->sum(DB::raw('GREATEST(1, jam_ke_selesai - jam_ke_mulai + 1)'));
        }
        if (!$isGuru || !$ptkId) {
            $bebanJpGuru = (int) (DB::table('pembelajaran')->sum('jam_mengajar_per_minggu') ?: 0);
        }

        $stats = [
            'total_sesi'           => (clone $statsBaseQuery)->whereMonth('tanggal', $currentMonth)->whereYear('tanggal', $currentYear)->count(),
            'total_hadir'          => (clone $statsBaseQuery)->whereMonth('tanggal', $currentMonth)->whereYear('tanggal', $currentYear)->where('status', 'H')->count(),
            'total_izin'           => (clone $statsBaseQuery)->whereMonth('tanggal', $currentMonth)->whereYear('tanggal', $currentYear)->whereIn('status', ['I', 'S'])->count(),
            'total_inval'          => (clone $statsBaseQuery)->whereMonth('tanggal', $currentMonth)->whereYear('tanggal', $currentYear)->whereIn('status', ['T', 'D'])->count(),
            'total_jp'             => $bebanJpGuru,
            'hari_efektif'         => $hebBulanIni,
            'hari_efektif_berjalan' => $hebBulanBerjalan,
        ];

        // 4. Data Master untuk Dropdown Modal & Filter (Hanya mode yang aktif & diberlakukan, kecualikan PKL & rutinitas tanpa guru)
        if (!$isJadwalDiberlakukan || !$modeAktif) {
            $jadwalList = collect();
        } else {
            $jadwalQuery = JadwalKbm::where('is_active', true)
                ->where('sumber', $modeAktif)
                ->excludePkl()
                ->hanyaMapelGuru()
                ->with('gtk');

            if ($isGuruViewOnly && $ptkId) {
                $jadwalQuery->where('ptk_id', $ptkId);
            }
            if ($kaprogRombelIds !== null) {
                $jadwalQuery->whereIn('rombongan_belajar_id', $kaprogRombelIds);
            }
            $jadwalList = $jadwalQuery->orderBy('hari')->orderBy('jam_ke_mulai')->get()->map(function ($j) {
                $rombelNama = DB::table('rombongan_belajar')->where('rombongan_belajar_id', $j->rombongan_belajar_id)->value('nama') ?? $j->rombongan_belajar_id;
                $guruNama = $j->gtk?->nama ?? '-';
                return [
                    'id' => $j->id,
                    'hari' => $j->hari,
                    'jam_ke_mulai' => $j->jam_ke_mulai,
                    'jam_ke_selesai' => $j->jam_ke_selesai,
                    'jam_mulai' => $j->jam_mulai,
                    'jam_selesai' => $j->jam_selesai,
                    'jam_waktu_range' => $j->jam_waktu_range,
                    'durasi_jp' => $j->durasi_jp,
                    'rombongan_belajar_id' => $j->rombongan_belajar_id,
                    'rombel_nama' => $rombelNama,
                    'nama_mata_pelajaran' => $j->nama_mata_pelajaran,
                    'pembelajaran_id' => $j->pembelajaran_id,
                    'mata_pelajaran_id' => $j->mata_pelajaran_id,
                    'ptk_id' => $j->ptk_id,
                    'guru_nama' => $guruNama,
                    'ruangan' => $j->ruangan,
                ];
            });
        }

        $rombelList = \App\Support\RombelScope::query()
            ->select('rombongan_belajar_id', 'nama', 'tingkat_pendidikan_id')
            ->when($kaprogRombelIds !== null, fn($q) => $q->whereIn('rombongan_belajar_id', $kaprogRombelIds ?: ['__none__']))
            ->orderBy('tingkat_pendidikan_id')
            ->orderBy('nama')
            ->get();

        $guruList = [];
        if (!$isGuruViewOnly) {
            $guruList = DB::table('gtk')
                ->select('ptk_id', 'nama', 'nip')
                ->orderBy('nama')
                ->get();
        }

        // Penentuan Tab Aktif: 'jadwal' (Jadwal Hari Ini) atau 'riwayat' (Riwayat Presensi Mengajar)
        $activeTab = $request->input('tab');
        if (!$activeTab) {
            $hasFilter = $request->filled('q') ||
                $request->filled('tanggal_mulai') ||
                $request->filled('tanggal_selesai') ||
                $request->filled('rombongan_belajar_id') ||
                $request->filled('rombel') ||
                $request->filled('status') ||
                $request->filled('filter_ptk_id') ||
                $request->filled('ptk_id') ||
                $request->filled('sort') ||
                $request->filled('page');
            $activeTab = $hasFilter ? 'riwayat' : 'jadwal';
        }

        // Konfigurasi geofence sekolah untuk presensi mengajar guru (anti fake GPS).
        $pengaturanPresensi = PresensiPengaturan::getPengaturan();
        $presensiGeo = [
            'lat' => $pengaturanPresensi->getEffectiveLatitude(),
            'lon' => $pengaturanPresensi->getEffectiveLongitude(),
            'radius' => $pengaturanPresensi->getEffectiveRadius(),
            'max_accuracy' => PresensiLocationGuard::maxAccuracy((float) $pengaturanPresensi->getEffectiveRadius()),
        ];

        return view('dashboard.presensi-mengajar', compact(
            'stats',
            'items',
            'jadwalHariIni',
            'presensiHariIniKeyed',
            'jadwalList',
            'rombelList',
            'guruList',
            'isGuru',
            'isGuruViewOnly',
            'isPiket',
            'isKaprog',
            'isWakaKurikulum',
            'isMonitoring',
            'ptkId',
            'hariIni',
            'tanggalHariIni',
            'statusHariIni',
            'agendaHariIni',
            'canCreate',
            'canRead',
            'canUpdate',
            'canDelete',
            'sort',
            'sortDir',
            'isJadwalDiberlakukan',
            'modeAktif',
            'activeTab',
            'presensiGeo'
        ));
    }

    /**
     * Cek Status Kalender Pendidikan Berdasarkan Tanggal (AJAX Helper)
     */
    public function cekKalenderTanggal(Request $request): JsonResponse
    {
        $tanggal = $request->input('tanggal', now()->toDateString());
        $status = KalenderPendidikan::getStatusHari($tanggal, 'gtk');
        $agenda = KalenderPendidikan::whereDate('tanggal_mulai', '<=', $tanggal)
            ->whereDate('tanggal_selesai', '>=', $tanggal)
            ->first();

        return response()->json([
            'status'        => 'success',
            'tanggal'       => $tanggal,
            'is_libur'      => (bool) ($status['is_libur'] ?? false),
            'nama_agenda'   => $status['nama_agenda'] ?? ($agenda->nama_agenda ?? null),
            'tipe'          => $agenda->tipe ?? (($status['is_weekend'] ?? false) ? 'libur_weekend' : null),
            'keterangan'    => $status['keterangan'] ?? ($agenda->keterangan ?? null),
            'mode_presensi' => $status['mode'] ?? 'normal',
        ]);
    }

    /**
     * Simpan Presensi Mengajar Baru (Create)
     */
    public function store(Request $request)
    {
        try {
            $user = session('user');
            $role = is_array($user) ? ($user['role'] ?? '') : ($user->role ?? '');
            $isGuru = ($role === 'guru');
            $sessionPtkId = is_array($user) ? ($user['ptk_id'] ?? null) : ($user->ptk_id ?? null);

            if (!RolePermission::canAccess($user ?: $role, 'menu_presensi_mengajar', 'create')) {
                if ($request->expectsJson()) {
                    return response()->json(['status' => 'error', 'message' => 'Anda tidak memiliki hak akses untuk mencatat presensi.'], 403);
                }
                return back()->with('error', 'Akses ditolak: Anda tidak memiliki hak akses untuk mencatat presensi.');
            }

            $validated = $request->validate([
                'jadwal_kbm_id'         => 'nullable|integer',
                'ptk_id'                => 'nullable|string|max:50',
                'rombongan_belajar_id'  => 'required|string|max:50',
                'nama_mata_pelajaran'   => 'required|string|max:150',
                'pembelajaran_id'       => 'nullable|string|max:50',
                'mata_pelajaran_id'     => 'nullable|string|max:50',
                'tanggal'               => 'required|date',
                'hari'                  => 'nullable|string|max:20',
                'jam_ke_mulai'          => 'required|integer|min:0|max:20',
                'jam_ke_selesai'        => 'required|integer|min:0|max:20',
                'status'                => 'required|string|in:H,I,S,T,D',
                'latitude'              => 'nullable|numeric|between:-90,90',
                'longitude'             => 'nullable|numeric|between:-180,180',
                'accuracy'              => 'nullable|numeric',
                'geo_samples'           => 'nullable|array|max:12',
                'jam_masuk'             => 'nullable|string',
                'jam_keluar'            => 'nullable|string',
                'jumlah_siswa_hadir'    => 'nullable|integer|min:0',
                'jumlah_siswa_tidak_hadir' => 'nullable|integer|min:0',
                'guru_pengganti_ptk_id' => 'nullable|string|max:50',
                'nama_guru_pengganti'   => 'nullable|string|max:150',
                'keterangan'            => 'nullable|string|max:500',
            ]);

            $finalPtkId = ($isGuru && $sessionPtkId) ? $sessionPtkId : ($validated['ptk_id'] ?? $sessionPtkId);
            if (!$finalPtkId) {
                if ($request->expectsJson()) {
                    return response()->json(['status' => 'error', 'message' => 'PTK / Guru pengampu KBM tidak valid atau belum terikat.'], 422);
                }
                return back()->with('error', 'PTK / Guru pengampu KBM tidak valid atau belum terikat.');
            }

            $statusKalender = KalenderPendidikan::getStatusHari($validated['tanggal'], 'gtk');
            $isHariAktif = class_exists(JadwalPengaturan::class)
                ? JadwalPengaturan::isHariAktif(\Carbon\Carbon::parse($validated['tanggal']))
                : true;

            if (($statusKalender['mode'] ?? null) === 'libur' || ($statusKalender['is_libur'] ?? false) || !$isHariAktif) {
                $namaAgenda = $statusKalender['nama_agenda'] ?? ($statusKalender['agenda']?->nama_kegiatan ?? 'Hari Libur / Non-Aktif Sekolah');
                $msg = "Tanggal {$validated['tanggal']} adalah {$namaAgenda}. Presensi mengajar tidak dapat dicatat.";
                if ($request->expectsJson()) {
                    return response()->json(['status' => 'error', 'message' => $msg], 422);
                }
                return back()->with('error', $msg);
            }

            // Validasi jadwal KBM jika jadwal_kbm_id disertakan
            if (!empty($validated['jadwal_kbm_id'])) {
                $jadwal = JadwalKbm::find($validated['jadwal_kbm_id']);
                if ($jadwal) {
                    // Validasi: belum saatnya KBM jika hari ini dan jam_mulai belum tercapai
                    if (!empty($jadwal->jam_mulai) && $validated['tanggal'] === Carbon::today()->toDateString()) {
                        $nowTime = Carbon::now()->format('H:i');
                        $jadwalMulai = substr($jadwal->jam_mulai, 0, 5);
                        if ($nowTime < $jadwalMulai) {
                            $msg = "Sesi KBM mata pelajaran ini belum dimulai (Jadwal: {$jadwalMulai}). Presensi dapat dicatat saat jam KBM dimulai.";
                            if ($request->expectsJson()) {
                                return response()->json(['status' => 'error', 'message' => $msg], 422);
                            }
                            return back()->with('error', $msg);
                        }
                    }

                    $validated['jam_ke_mulai'] = $jadwal->jam_ke_mulai;
                    $validated['jam_ke_selesai'] = $jadwal->jam_ke_selesai;
                    if (empty($validated['jam_masuk']) && $jadwal->jam_mulai) {
                        $validated['jam_masuk'] = $jadwal->jam_mulai;
                    }
                    if (empty($validated['jam_keluar']) && $jadwal->jam_selesai) {
                        $validated['jam_keluar'] = $jadwal->jam_selesai;
                    }
                }
            }

            // Normalisasi jam masuk & jam keluar (ubah titik ke titik dua, lengkapi detik, ubah empty ke null)
            $jamMasuk = !empty($validated['jam_masuk']) ? str_replace('.', ':', trim($validated['jam_masuk'])) : Carbon::now()->format('H:i:s');
            if (strlen($jamMasuk) === 5) {
                $jamMasuk .= ':00';
            }
            $jamKeluar = !empty($validated['jam_keluar']) ? str_replace('.', ':', trim($validated['jam_keluar'])) : null;
            if ($jamKeluar && strlen($jamKeluar) === 5) {
                $jamKeluar .= ':00';
            }

            // Otomatisasi jumlah peserta didik dari data rombel KBM
            $totalSiswaRombel = 0;
            if (Table::exists('anggota_rombel')) {
                $totalSiswaRombel = DB::table('anggota_rombel')
                    ->where('rombongan_belajar_id', $validated['rombongan_belajar_id'])
                    ->count();
            }
            if ($totalSiswaRombel === 0 && Table::exists('peserta_didik')) {
                $totalSiswaRombel = DB::table('peserta_didik')
                    ->where('rombongan_belajar_id', $validated['rombongan_belajar_id'])
                    ->count();
            }

            if (!isset($validated['jumlah_siswa_hadir']) || $validated['jumlah_siswa_hadir'] === null) {
                if ($validated['status'] === 'H') {
                    $validated['jumlah_siswa_hadir'] = $totalSiswaRombel;
                    $validated['jumlah_siswa_tidak_hadir'] = 0;
                } else {
                    $validated['jumlah_siswa_hadir'] = 0;
                    $validated['jumlah_siswa_tidak_hadir'] = $totalSiswaRombel;
                }
            }

            $hari = !empty($validated['hari']) ? $validated['hari'] : $this->getIndoDayName($validated['tanggal']);
            $totalJp = max(1, (int) $validated['jam_ke_selesai'] - (int) $validated['jam_ke_mulai'] + 1);

            // Cek duplikasi presensi untuk guru, rombel, tanggal, dan jam_ke_mulai yang sama
            $exists = PresensiMengajar::where('ptk_id', $finalPtkId)
                ->where('rombongan_belajar_id', $validated['rombongan_belajar_id'])
                ->where('tanggal', $validated['tanggal'])
                ->where('jam_ke_mulai', $validated['jam_ke_mulai'])
                ->first();

            if ($exists) {
                $msg = 'Presensi mengajar untuk kelas dan jam tersebut pada tanggal ini sudah pernah dicatat.';
                if ($request->expectsJson()) {
                    return response()->json(['status' => 'error', 'message' => $msg], 422);
                }
                return back()->with('error', $msg);
            }

            // Guru yang mencatat Hadir saat jam mengajar wajib lolos verifikasi GPS
            // (tanpa foto selfie). Piket/admin yang mencatat atas nama guru tidak diwajibkan.
            $geoLat = null;
            $geoLon = null;
            $geoDistance = null;
            $geoAccuracy = null;
            $isSelfTeacherToday = $isGuru
                && $validated['status'] === 'H'
                && Carbon::parse($validated['tanggal'])->toDateString() === Carbon::today()->toDateString();

            if ($isSelfTeacherToday) {
                $pengaturanPresensi = PresensiPengaturan::getPengaturan();
                $targetLat = $pengaturanPresensi->getEffectiveLatitude();
                $targetLon = $pengaturanPresensi->getEffectiveLongitude();
                $radius = $pengaturanPresensi->getEffectiveRadius();

                $geoGuard = PresensiLocationGuard::validate(
                    $request->input('geo_samples'),
                    $targetLat,
                    $targetLon,
                    $radius
                );

                if (!($geoGuard['ok'] ?? false)) {
                    $msg = $geoGuard['message'] ?? 'Lokasi GPS tidak dapat diverifikasi.';
                    if ($request->expectsJson()) {
                        return response()->json(['status' => 'error', 'message' => $msg], 422);
                    }
                    return back()->with('error', $msg);
                }

                if ($targetLat !== null && $targetLon !== null) {
                    $geoDistance = PresensiPengaturan::calculateDistance(
                        $targetLat,
                        $targetLon,
                        $geoGuard['lat'],
                        $geoGuard['lon']
                    );
                    if ($geoDistance !== null && $geoDistance > $radius) {
                        $msg = "Lokasi Anda berada di luar radius sekolah ({$geoDistance} m dari sekolah, batas maks {$radius} m).";
                        if ($request->expectsJson()) {
                            return response()->json(['status' => 'error', 'message' => $msg], 422);
                        }
                        return back()->with('error', $msg);
                    }
                }

                $geoLat = $geoGuard['lat'];
                $geoLon = $geoGuard['lon'];
                $geoAccuracy = $geoGuard['accuracy'];
            }

            // Deteksi agenda kalender pendidikan untuk auto-keterangan jika kosong
            $agendaTanggal = KalenderPendidikan::whereDate('tanggal_mulai', '<=', $validated['tanggal'])
                ->whereDate('tanggal_selesai', '>=', $validated['tanggal'])
                ->first();

            $keteranganAkhir = $validated['keterangan'] ?? null;
            if (empty($keteranganAkhir) && $agendaTanggal) {
                $namaKeg = $agendaTanggal->nama_kegiatan ?: ($agendaTanggal->nama_agenda ?: 'Agenda');
                $keteranganAkhir = "[Agenda: {$namaKeg}]" . ($agendaTanggal->keterangan ? " - {$agendaTanggal->keterangan}" : '');
            }

            $username = is_array($user) ? ($user['username'] ?? 'guru') : ($user->username ?? 'guru');

            $presensi = PresensiMengajar::create([
                'jadwal_kbm_id'         => $validated['jadwal_kbm_id'] ?? null,
                'ptk_id'                => $finalPtkId,
                'rombongan_belajar_id'  => $validated['rombongan_belajar_id'],
                'pembelajaran_id'       => $validated['pembelajaran_id'] ?? null,
                'mata_pelajaran_id'     => $validated['mata_pelajaran_id'] ?? null,
                'nama_mata_pelajaran'   => $validated['nama_mata_pelajaran'],
                'tanggal'               => $validated['tanggal'],
                'hari'                  => $hari,
                'jam_ke_mulai'          => $validated['jam_ke_mulai'],
                'jam_ke_selesai'        => $validated['jam_ke_selesai'],
                'total_jp'              => $totalJp,
                'status'                => $validated['status'],
                'jam_masuk'             => $jamMasuk,
                'jam_keluar'            => $jamKeluar,
                'jumlah_siswa_hadir'    => $validated['jumlah_siswa_hadir'],
                'jumlah_siswa_tidak_hadir' => $validated['jumlah_siswa_tidak_hadir'],
                'guru_pengganti_ptk_id' => $validated['guru_pengganti_ptk_id'] ?? null,
                'nama_guru_pengganti'   => $validated['nama_guru_pengganti'] ?? null,
                'keterangan'            => $keteranganAkhir,
                'latitude'              => $geoLat,
                'longitude'             => $geoLon,
                'jarak_meter'           => $geoDistance,
                'akurasi_meter'         => $geoAccuracy,
                'created_by'            => substr($username, 0, 50),
            ]);

            if ($request->expectsJson()) {
                return response()->json([
                    'status'  => 'success',
                    'message' => 'Presensi mengajar berhasil dicatat.',
                    'data'    => $presensi,
                ]);
            }

            return back()->with('success', 'Presensi mengajar berhasil disimpan.');
        } catch (\Illuminate\Validation\ValidationException $ve) {
            throw $ve;
        } catch (\Throwable $e) {
            Log::error('PresensiMengajar store error: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
                'request' => $request->all(),
            ]);
            if ($request->expectsJson()) {
                return response()->json([
                    'status'  => 'error',
                    'message' => 'Gagal menyimpan presensi: ' . $e->getMessage(),
                ], 500);
            }
            return back()->with('error', 'Gagal menyimpan presensi: ' . $e->getMessage());
        }
    }

    /**
     * Tampilkan Detail Presensi Mengajar (Modal Detail)
     */
    public function show(Request $request, $id)
    {
        $user = session('user');
        $role = is_array($user) ? ($user['role'] ?? '') : ($user->role ?? '');

        if (!RolePermission::canAccess($user ?: $role, 'menu_presensi_mengajar', 'read')) {
            return response()->json(['status' => 'error', 'message' => 'Akses ditolak.'], 403);
        }

        $presensi = PresensiMengajar::with(['jadwal', 'agenda'])->findOrFail($id);

        return response()->json([
            'status' => 'success',
            'data'   => [
                'id'                   => $presensi->id,
                'jadwal_kbm_id'        => $presensi->jadwal_kbm_id,
                'ptk_id'               => $presensi->ptk_id,
                'nama_guru'            => $presensi->nama_guru,
                'rombongan_belajar_id' => $presensi->rombongan_belajar_id,
                'nama_rombel'          => $presensi->nama_rombel,
                'nama_mata_pelajaran'  => $presensi->nama_mata_pelajaran,
                'pembelajaran_id'      => $presensi->pembelajaran_id,
                'tanggal'              => $presensi->tanggal ? $presensi->tanggal->format('Y-m-d') : null,
                'tanggal_formatted'    => $presensi->tanggal ? $presensi->tanggal->translatedFormat('d F Y') : '-',
                'hari'                 => $presensi->hari,
                'jam_ke_mulai'         => $presensi->jam_ke_mulai,
                'jam_ke_selesai'       => $presensi->jam_ke_selesai,
                'total_jp'             => $presensi->total_jp,
                'status'               => $presensi->status,
                'status_label'         => $presensi->status_label,
                'status_badge'         => $presensi->status_badge,
                'jam_masuk'            => $presensi->jam_masuk,
                'jam_keluar'           => $presensi->jam_keluar,
                'jumlah_siswa_hadir'   => $presensi->jumlah_siswa_hadir,
                'jumlah_siswa_tidak_hadir' => $presensi->jumlah_siswa_tidak_hadir,
                'nama_guru_pengganti'  => $presensi->nama_guru_pengganti,
                'keterangan'           => $presensi->keterangan,
                'agenda'               => $presensi->agenda ? [
                    'id'              => $presensi->agenda->id,
                    'pertemuan_ke'    => $presensi->agenda->pertemuan_ke,
                    'materi_pokok'    => $presensi->agenda->materi_pokok,
                    'status_kbm'      => $presensi->agenda->status_kbm,
                ] : null,
            ],
        ]);
    }

    /**
     * Update Presensi Mengajar
     */
    public function update(Request $request, $id)
    {
        try {
            $user = session('user');
            $role = is_array($user) ? ($user['role'] ?? '') : ($user->role ?? '');

            if (!RolePermission::canAccess($user ?: $role, 'menu_presensi_mengajar', 'update')) {
                if ($request->expectsJson()) {
                    return response()->json(['status' => 'error', 'message' => 'Akses ditolak.'], 403);
                }
                return back()->with('error', 'Akses ditolak.');
            }

            $presensi = PresensiMengajar::findOrFail($id);

            $validated = $request->validate([
                'status'                   => 'required|string|in:H,I,S,T,D',
                'jam_masuk'                => 'nullable|string',
                'jam_keluar'               => 'nullable|string',
                'jumlah_siswa_hadir'       => 'nullable|integer|min:0',
                'jumlah_siswa_tidak_hadir' => 'nullable|integer|min:0',
                'guru_pengganti_ptk_id'    => 'nullable|string|max:50',
                'nama_guru_pengganti'      => 'nullable|string|max:150',
                'keterangan'               => 'nullable|string|max:500',
            ]);

            if (array_key_exists('jam_masuk', $validated)) {
                $jamMasuk = !empty($validated['jam_masuk']) ? str_replace('.', ':', trim($validated['jam_masuk'])) : null;
                if ($jamMasuk && strlen($jamMasuk) === 5) {
                    $jamMasuk .= ':00';
                }
                $validated['jam_masuk'] = $jamMasuk ?: Carbon::now()->format('H:i:s');
            }
            if (array_key_exists('jam_keluar', $validated)) {
                $jamKeluar = !empty($validated['jam_keluar']) ? str_replace('.', ':', trim($validated['jam_keluar'])) : null;
                if ($jamKeluar && strlen($jamKeluar) === 5) {
                    $jamKeluar .= ':00';
                }
                $validated['jam_keluar'] = $jamKeluar;
            }

            if (!isset($validated['jumlah_siswa_hadir']) || $validated['jumlah_siswa_hadir'] === null) {
                $totalSiswaRombel = 0;
                if (Table::exists('anggota_rombel')) {
                    $totalSiswaRombel = DB::table('anggota_rombel')
                        ->where('rombongan_belajar_id', $presensi->rombongan_belajar_id)
                        ->count();
                }
                if ($totalSiswaRombel === 0 && Table::exists('peserta_didik')) {
                    $totalSiswaRombel = DB::table('peserta_didik')
                        ->where('rombongan_belajar_id', $presensi->rombongan_belajar_id)
                        ->count();
                }

                if ($validated['status'] === 'H') {
                    $validated['jumlah_siswa_hadir'] = $presensi->jumlah_siswa_hadir ?? $totalSiswaRombel;
                    $validated['jumlah_siswa_tidak_hadir'] = $presensi->jumlah_siswa_tidak_hadir ?? 0;
                } else {
                    $validated['jumlah_siswa_hadir'] = 0;
                    $validated['jumlah_siswa_tidak_hadir'] = $totalSiswaRombel;
                }
            }

            $presensi->update($validated);

            if ($request->expectsJson()) {
                return response()->json([
                    'status'  => 'success',
                    'message' => 'Presensi mengajar berhasil diperbarui.',
                ]);
            }

            return back()->with('success', 'Presensi mengajar berhasil diperbarui.');
        } catch (\Illuminate\Validation\ValidationException $ve) {
            throw $ve;
        } catch (\Throwable $e) {
            Log::error('PresensiMengajar update error: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
                'request' => $request->all(),
            ]);
            if ($request->expectsJson()) {
                return response()->json([
                    'status'  => 'error',
                    'message' => 'Gagal memperbarui presensi: ' . $e->getMessage(),
                ], 500);
            }
            return back()->with('error', 'Gagal memperbarui presensi: ' . $e->getMessage());
        }
    }

    /**
     * Hapus Presensi Mengajar
     */
    public function destroy(Request $request, $id)
    {
        $user = session('user');
        $role = is_array($user) ? ($user['role'] ?? '') : ($user->role ?? '');

        if (!RolePermission::canAccess($user ?: $role, 'menu_presensi_mengajar', 'delete')) {
            if ($request->expectsJson()) {
                return response()->json(['status' => 'error', 'message' => 'Akses ditolak.'], 403);
            }
            return back()->with('error', 'Akses ditolak.');
        }

        $presensi = PresensiMengajar::findOrFail($id);

        // Jika ada agenda KBM yang terhubung, lepaskan relasi
        AgendaKbm::where('presensi_mengajar_id', $presensi->id)->update(['presensi_mengajar_id' => null]);

        $presensi->delete();

        if ($request->expectsJson()) {
            return response()->json([
                'status'  => 'success',
                'message' => 'Data presensi mengajar berhasil dihapus.',
            ]);
        }

        return back()->with('success', 'Data presensi mengajar berhasil dihapus.');
    }
}
