<?php

namespace App\Http\Controllers;

use App\Models\KalenderPendidikan;
use App\Models\RolePermission;
use App\Services\RealtimeService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Carbon\Carbon;

class KalenderPendidikanController extends Controller
{
    private const SORTABLE = ['nama_kegiatan', 'tipe', 'mode_presensi', 'tanggal_mulai', 'tanggal_selesai', 'created_by'];

    /**
     * Pastikan agenda tidak memaksa hari aktif (luring/daring) pada rentang yang
     * SELURUHNYA adalah akhir pekan / hari non-aktif skema KBM. Hari Sabtu & Minggu
     * (skema 5 hari) atau Minggu (skema 6 hari) WAJIB libur dan tidak boleh "dipakai"
     * sebagai hari efektif/daring. Agenda boleh disimpan sebagai penanda, tetapi harus
     * berstatus libur agar tidak menimpa aturan libur akhir pekan.
     */
    private function enforceWeekendLock(Request $request): void
    {
        $mulai = $request->input('tanggal_mulai');
        $selesai = $request->input('tanggal_selesai');
        if (!$mulai || !$selesai) {
            return;
        }

        $start = Carbon::parse($mulai)->startOfDay();
        $end = Carbon::parse($selesai)->startOfDay();
        if ($end->lt($start)) {
            $end = $start->copy();
        }

        // Cek apakah ada minimal satu hari aktif (Sekolah/KBM) dalam rentang.
        $adaHariAktif = false;
        $cursor = $start->copy();
        while ($cursor->lte($end)) {
            $isAktif = class_exists(\App\Models\JadwalPengaturan::class)
                ? \App\Models\JadwalPengaturan::isHariAktif($cursor)
                : !in_array($cursor->dayOfWeekIso, [6, 7], true);
            if ($isAktif) {
                $adaHariAktif = true;
                break;
            }
            $cursor->addDay();
        }

        if ($adaHariAktif) {
            return; // Ada hari kerja, agenda sah-sah saja.
        }

        // Rentang murni akhir pekan/libur skema: larang memaksa mode aktif.
        $mode = $request->input('mode_presensi');
        $isLiburPd = (bool) $request->input('libur_pd', false);
        $tipe = (string) $request->input('tipe', '');
        $effectiveMode = $mode ?: ($isLiburPd ? 'libur' : ($tipe === 'pembelajaran_daring' ? 'daring' : 'luring'));

        if (in_array($effectiveMode, ['luring', 'daring'], true)) {
            throw ValidationException::withMessages([
                'tanggal_mulai' => 'Rentang tanggal yang dipilih seluruhnya adalah akhir pekan (hari non-aktif KBM). '
                    . 'Sabtu & Minggu wajib libur, sehingga agenda tidak dapat diberi mode Luring/Daring. '
                    . 'Silakan pilih rentang yang memuat hari sekolah, atau gunakan mode Libur.',
            ]);
        }
    }

    public function index(Request $request)
    {
        $user = session('user');
        if (!$user) {
            return redirect()->route('login');
        }

        $role = is_array($user) ? ($user['role'] ?? 'peserta_didik') : ($user->role ?? 'peserta_didik');

        if (!RolePermission::canAccess($user, 'menu_kalender_pendidikan', 'read')) {
            return redirect()->route('dashboard.' . ($role ?: 'peserta_didik'))->with('error', 'Akses ke menu Kalender Pendidikan dibatasi oleh Administrator.');
        }

        $canCreate = RolePermission::canAccess($user, 'menu_kalender_pendidikan', 'create');
        $canUpdate = RolePermission::canAccess($user, 'menu_kalender_pendidikan', 'update');
        $canDelete = RolePermission::canAccess($user, 'menu_kalender_pendidikan', 'delete');

        $q            = trim($request->get('q', ''));
        $tipe         = trim($request->get('tipe', ''));
        $modePresensi = trim($request->get('mode_presensi', ''));
        $dampak       = trim($request->get('dampak', ''));
        $perPage      = (int) $request->get('perPage', 15);
        if (!in_array($perPage, [10, 15, 25, 50, 100], true)) {
            $perPage = 15;
        }

        // Filter Tahun Pelajaran & Semester (2 Semester per Tahun Ajaran)
        $now = now();
        $currYear = (int) $now->year;
        $defaultTa = ($now->month >= 7) ? "{$currYear}/" . ($currYear + 1) : ($currYear - 1) . "/{$currYear}";
        $tahunAjaran  = trim($request->get('tahun_ajaran', $defaultTa));
        if (!preg_match('/^\d{4}\/\d{4}$/', $tahunAjaran)) {
            $tahunAjaran = $defaultTa;
        }
        $semester     = trim($request->get('semester', 'semua')); // 'semua' | '1' | '2'
        if (!in_array($semester, ['semua', '1', '2'], true)) {
            $semester = 'semua';
        }
        $bulanRaw     = trim($request->get('bulan', ''));
        $bulan        = preg_match('/^(0?[1-9]|1[0-2])$/', $bulanRaw) ? sprintf('%02d', (int) $bulanRaw) : '';

        // Mode Tampilan: 'kalender' (Visual Grid) atau 'tabel' (Data Table)
        $view = trim($request->get('view', 'kalender'));
        if (!in_array($view, ['kalender', 'tabel'], true)) {
            $view = 'kalender';
        }

        // Scope Tampilan Kalender: 'bulan', 'semester', 'tahun'
        $scope = trim($request->get('scope', ''));
        if (!in_array($scope, ['bulan', 'semester', 'tahun'], true)) {
            $scope = (!empty($bulan)) ? 'bulan' : (($semester !== 'semua' && $semester !== '') ? 'semester' : 'tahun');
        }

        if ($view === 'kalender') {
            // Normalisasi parameter sesuai scope aktif (khusus tampilan kalender)
            if ($scope === 'tahun') {
                $bulan = '';
                $semester = 'semua';
            } elseif ($scope === 'semester') {
                $bulan = '';
                if ($semester === 'semua' || empty($semester)) {
                    $semester = ($now->month >= 7) ? '1' : '2';
                }
            } elseif ($scope === 'bulan' && empty($bulan)) {
                $bulan = sprintf('%02d', $now->month);
            }
        } else {
            // Tampilan tabel: scope tidak boleh menimpa filter bulan/semester.
            // Periode sepenuhnya mengikuti tahun_ajaran + semester + bulan yang dipilih.
            $scope = (!empty($bulan)) ? 'bulan' : (($semester !== 'semua' && $semester !== '') ? 'semester' : 'tahun');
        }

        // Resolusi Rentang Tanggal Kalender Akademik
        $periode = KalenderPendidikan::resolvePeriodeDates($tahunAjaran, $semester, $bulan);
        $periodStart = $periode['start'];
        $periodEnd   = $periode['end'];

        $sort    = in_array($request->get('sort'), self::SORTABLE, true) ? $request->get('sort') : 'tanggal_mulai';
        $sortDir = $request->get('sort_dir', 'asc') === 'desc' ? 'desc' : 'asc';

        // Apakah ada filter/sort/paging non-default aktif? (untuk tombol reset)
        $hasActiveFilter = $q !== ''
            || $tipe !== ''
            || $modePresensi !== ''
            || $dampak !== ''
            || $bulan !== ''
            || $semester !== 'semua'
            || $tahunAjaran !== $defaultTa
            || $perPage !== 15
            || $sort !== 'tanggal_mulai'
            || $sortDir !== 'asc';

        // Hitung Hari Efektif Belajar (HEB) dalam Periode Kalender Terpilih
        $hariEfektif = KalenderPendidikan::hitungHariEfektif($periodStart, $periodEnd, 'pd');
        $hariEfektifTerlewati = KalenderPendidikan::hitungHariEfektifBerjalan($periodStart, $periodEnd, now()->toDateString(), 'pd');

        // Scoped query dasar sesuai periode akademik terpilih
        $basePeriodQuery = KalenderPendidikan::betweenDates($periodStart, $periodEnd);

        // Dynamic summary counts menyesuaikan filter periode akademik
        $totalAgenda   = (clone $basePeriodQuery)->count();
        $totalLiburPd  = (clone $basePeriodQuery)->where(function ($sq) {
            $sq->where('libur_pd', true)->orWhere('mode_presensi', 'libur');
        })->count();
        $totalDaring   = (clone $basePeriodQuery)->where(function ($sq) {
            $sq->where('mode_presensi', 'daring')->orWhere('tipe', 'pembelajaran_daring');
        })->count();
        $totalLiburGtk = (clone $basePeriodQuery)->where(function ($sq) {
            $sq->where('libur_guru', true)->orWhere('libur_tendik', true);
        })->count();
        $totalUjian    = (clone $basePeriodQuery)->where('tipe', 'ujian_asesmen')->count();

        // Query tabel data agenda
        $query = (clone $basePeriodQuery);

        if ($q !== '') {
            $query->where(function ($sub) use ($q) {
                $sub->where('nama_kegiatan', 'like', "%{$q}%")
                    ->orWhere('keterangan', 'like', "%{$q}%")
                    ->orWhere('created_by', 'like', "%{$q}%");
            });
        }

        if ($tipe !== '') {
            $query->where('tipe', $tipe);
        }

        if ($modePresensi !== '') {
            $query->where('mode_presensi', $modePresensi);
        }

        if ($dampak === 'libur_pd') {
            $query->where(function ($sq) {
                $sq->where('libur_pd', true)->orWhere('mode_presensi', 'libur');
            });
        } elseif ($dampak === 'libur_guru') {
            $query->where('libur_guru', true);
        } elseif ($dampak === 'libur_tendik') {
            $query->where('libur_tendik', true);
        } elseif ($dampak === 'libur_semua') {
            $query->where('libur_pd', true)->where('libur_guru', true)->where('libur_tendik', true);
        }

        $list = $query->orderBy($sort, $sortDir)->paginate($perPage)->withQueryString();

        // Daftar opsi Tahun Pelajaran
        $taOptions = [];
        for ($y = $currYear + 1; $y >= $currYear - 2; $y--) {
            $taOptions[] = "{$y}/" . ($y + 1);
        }

        // Data Matriks Kalender Akademik per Bulan/Semester/Tahun beserta Keterangan
        $calendarData = KalenderPendidikan::getAcademicCalendarData(
            $tahunAjaran,
            $semester,
            $bulan,
            $scope,
            $tipe,
            $modePresensi
        );

        $skemaHari = class_exists(\App\Models\JadwalPengaturan::class)
            ? (\App\Models\JadwalPengaturan::getSettings()->skema_hari ?? '5_hari')
            : '5_hari';
        $hariAktifSekolah = class_exists(\App\Models\JadwalPengaturan::class)
            ? \App\Models\JadwalPengaturan::getHariAktifList()
            : ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'];

        return view('dashboard.kalender-pendidikan', compact(
            'list',
            'hariEfektif',
            'hariEfektifTerlewati',
            'totalAgenda',
            'totalLiburPd',
            'totalDaring',
            'totalLiburGtk',
            'totalUjian',
            'canCreate',
            'canUpdate',
            'canDelete',
            'q',
            'tipe',
            'modePresensi',
            'bulan',
            'tahunAjaran',
            'semester',
            'periode',
            'taOptions',
            'dampak',
            'perPage',
            'sort',
            'sortDir',
            'view',
            'scope',
            'hasActiveFilter',
            'calendarData',
            'skemaHari',
            'hariAktifSekolah'
        ));
    }

    public function getEvents(Request $request): JsonResponse
    {
        $user = session('user');
        if (!$user || !RolePermission::canAccess($user, 'menu_kalender_pendidikan', 'read')) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 403);
        }

        $start = $request->get('start', now()->startOfMonth()->subMonth()->format('Y-m-d'));
        $end   = $request->get('end', now()->endOfMonth()->addMonth()->format('Y-m-d'));

        $events = KalenderPendidikan::betweenDates($start, $end)
            ->orderBy('tanggal_mulai')
            ->get()
            ->map(function ($ev) {
                return [
                    'id'                  => $ev->id,
                    'title'               => $ev->nama_kegiatan,
                    'start'               => $ev->tanggal_mulai->format('Y-m-d'),
                    'end'                 => $ev->tanggal_selesai->copy()->addDay()->format('Y-m-d'), // FullCalendar non-inclusive end
                    'raw_end'             => $ev->tanggal_selesai->format('Y-m-d'),
                    'color'               => $ev->warna ?: '#3b82f6',
                    'tipe'                => $ev->tipe,
                    'tipe_label'          => $ev->tipe_label,
                    'mode_presensi'       => $ev->mode_presensi,
                    'mode_presensi_label' => $ev->mode_presensi_label,
                    'mode_presensi_badge' => $ev->mode_presensi_badge,
                    'libur_pd'            => $ev->libur_pd,
                    'libur_guru'          => $ev->libur_guru,
                    'libur_tendik'        => $ev->libur_tendik,
                    'keterangan'          => $ev->keterangan,
                ];
            });

        return response()->json(['status' => 'success', 'data' => $events]);
    }

    public function store(Request $request)
    {
        $user = session('user');
        if (!$user || !RolePermission::canAccess($user, 'menu_kalender_pendidikan', 'create')) {
            if ($request->expectsJson()) {
                return response()->json(['status' => 'error', 'message' => 'Tidak memiliki izin menambah agenda kalender.'], 403);
            }
            return back()->with('error', 'Tidak memiliki izin menambah agenda kalender.');
        }

        $validated = $request->validate([
            'nama_kegiatan'   => 'required|string|max:200',
            'tipe'            => 'required|string|max:50',
            'mode_presensi'   => 'nullable|string|in:luring,daring,libur',
            'tanggal_mulai'   => 'required|date',
            'tanggal_selesai' => 'required|date|after_or_equal:tanggal_mulai',
            'warna'           => 'nullable|string|max:20',
            'keterangan'      => 'nullable|string|max:1000',
            'libur_pd'        => 'nullable|boolean',
            'libur_guru'      => 'nullable|boolean',
            'libur_tendik'    => 'nullable|boolean',
        ]);

        // Kunci akhir pekan: cegah agenda memaksa hari aktif pada rentang yang murni Sabtu/Minggu.
        $this->enforceWeekendLock($request);

        $userName = is_array($user) ? ($user['nama'] ?? ($user['username'] ?? 'User')) : ($user->nama ?? ($user->username ?? 'User'));

        $isLiburPd = (bool) ($request->input('libur_pd', false));
        $modePresensi = $validated['mode_presensi'] ?? ($isLiburPd ? 'libur' : ($validated['tipe'] === 'pembelajaran_daring' ? 'daring' : 'luring'));
        if ($isLiburPd && $modePresensi !== 'libur') {
            $modePresensi = 'libur';
        }

        $event = KalenderPendidikan::create([
            'nama_kegiatan'   => trim($validated['nama_kegiatan']),
            'tipe'            => $validated['tipe'],
            'mode_presensi'   => $modePresensi,
            'tanggal_mulai'   => $validated['tanggal_mulai'],
            'tanggal_selesai' => $validated['tanggal_selesai'],
            'warna'           => !empty($validated['warna']) ? $validated['warna'] : '#3b82f6',
            'keterangan'      => $validated['keterangan'] ?? null,
            'libur_pd'        => $isLiburPd,
            'libur_guru'      => (bool) ($request->input('libur_guru', false)),
            'libur_tendik'    => (bool) ($request->input('libur_tendik', false)),
            'created_by'      => $userName,
        ]);

        RealtimeService::trigger('kalender.changed', [
            'action'        => 'created',
            'id'            => $event->id,
            'nama_kegiatan' => $event->nama_kegiatan,
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'status'  => 'success',
                'message' => 'Agenda kalender pendidikan berhasil ditambahkan.',
                'data'    => $event
            ]);
        }

        return back()->with('success', 'Agenda kalender pendidikan berhasil ditambahkan.');
    }

    public function show(Request $request, $id): JsonResponse
    {
        $user = session('user');
        if (!$user || !RolePermission::canAccess($user, 'menu_kalender_pendidikan', 'read')) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 403);
        }

        $event = KalenderPendidikan::find($id);
        if (!$event) {
            return response()->json(['status' => 'error', 'message' => 'Data agenda tidak ditemukan.'], 404);
        }

        return response()->json([
            'status' => 'success',
            'data'   => [
                'id'                  => $event->id,
                'nama_kegiatan'       => $event->nama_kegiatan,
                'tipe'                => $event->tipe,
                'tipe_label'          => $event->tipe_label,
                'mode_presensi'       => $event->mode_presensi,
                'mode_presensi_label' => $event->mode_presensi_label,
                'mode_presensi_badge' => $event->mode_presensi_badge,
                'tanggal_mulai'       => $event->tanggal_mulai->format('Y-m-d'),
                'tanggal_selesai'     => $event->tanggal_selesai->format('Y-m-d'),
                'warna'               => $event->warna,
                'libur_pd'            => (bool) $event->libur_pd,
                'libur_guru'          => (bool) $event->libur_guru,
                'libur_tendik'        => (bool) $event->libur_tendik,
                'keterangan'          => $event->keterangan,
                'created_by'          => $event->created_by,
                'created_at'          => $event->created_at?->format('d M Y H:i'),
            ]
        ]);
    }

    public function update(Request $request, $id)
    {
        $user = session('user');
        if (!$user || !RolePermission::canAccess($user, 'menu_kalender_pendidikan', 'update')) {
            if ($request->expectsJson()) {
                return response()->json(['status' => 'error', 'message' => 'Tidak memiliki izin memperbarui agenda kalender.'], 403);
            }
            return back()->with('error', 'Tidak memiliki izin memperbarui agenda kalender.');
        }

        $event = KalenderPendidikan::find($id);
        if (!$event) {
            if ($request->expectsJson()) {
                return response()->json(['status' => 'error', 'message' => 'Data agenda tidak ditemukan.'], 404);
            }
            return back()->with('error', 'Data agenda tidak ditemukan.');
        }

        $validated = $request->validate([
            'nama_kegiatan'   => 'required|string|max:200',
            'tipe'            => 'required|string|max:50',
            'mode_presensi'   => 'nullable|string|in:luring,daring,libur',
            'tanggal_mulai'   => 'required|date',
            'tanggal_selesai' => 'required|date|after_or_equal:tanggal_mulai',
            'warna'           => 'nullable|string|max:20',
            'keterangan'      => 'nullable|string|max:1000',
            'libur_pd'        => 'nullable|boolean',
            'libur_guru'      => 'nullable|boolean',
            'libur_tendik'    => 'nullable|boolean',
        ]);

        // Kunci akhir pekan: cegah agenda memaksa hari aktif pada rentang yang murni Sabtu/Minggu.
        $this->enforceWeekendLock($request);

        $isLiburPd = (bool) ($request->input('libur_pd', false));
        $modePresensi = $validated['mode_presensi'] ?? ($isLiburPd ? 'libur' : ($validated['tipe'] === 'pembelajaran_daring' ? 'daring' : 'luring'));
        if ($isLiburPd && $modePresensi !== 'libur') {
            $modePresensi = 'libur';
        }

        $event->update([
            'nama_kegiatan'   => trim($validated['nama_kegiatan']),
            'tipe'            => $validated['tipe'],
            'mode_presensi'   => $modePresensi,
            'tanggal_mulai'   => $validated['tanggal_mulai'],
            'tanggal_selesai' => $validated['tanggal_selesai'],
            'warna'           => !empty($validated['warna']) ? $validated['warna'] : $event->warna,
            'keterangan'      => $validated['keterangan'] ?? null,
            'libur_pd'        => $isLiburPd,
            'libur_guru'      => (bool) ($request->input('libur_guru', false)),
            'libur_tendik'    => (bool) ($request->input('libur_tendik', false)),
        ]);

        RealtimeService::trigger('kalender.changed', [
            'action'        => 'updated',
            'id'            => $event->id,
            'nama_kegiatan' => $event->nama_kegiatan,
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'status'  => 'success',
                'message' => 'Agenda kalender pendidikan berhasil diperbarui.',
                'data'    => $event
            ]);
        }

        return back()->with('success', 'Agenda kalender pendidikan berhasil diperbarui.');
    }

    public function destroy(Request $request, $id)
    {
        $user = session('user');
        if (!$user || !RolePermission::canAccess($user, 'menu_kalender_pendidikan', 'delete')) {
            if ($request->expectsJson()) {
                return response()->json(['status' => 'error', 'message' => 'Tidak memiliki izin menghapus agenda kalender.'], 403);
            }
            return back()->with('error', 'Tidak memiliki izin menghapus agenda kalender.');
        }

        $event = KalenderPendidikan::find($id);
        if (!$event) {
            if ($request->expectsJson()) {
                return response()->json(['status' => 'error', 'message' => 'Data agenda tidak ditemukan.'], 404);
            }
            return back()->with('error', 'Data agenda tidak ditemukan.');
        }

        $eventId = $event->id;
        $eventNama = $event->nama_kegiatan;
        $event->delete();

        RealtimeService::trigger('kalender.changed', [
            'action'        => 'deleted',
            'id'            => $eventId,
            'nama_kegiatan' => $eventNama,
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'status'  => 'success',
                'message' => 'Agenda kalender pendidikan berhasil dihapus.'
            ]);
        }

        return back()->with('success', 'Agenda kalender pendidikan berhasil dihapus.');
    }
}
