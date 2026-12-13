<?php

namespace App\Http\Controllers;

use App\Models\AnalisisJamMaksimal;
use App\Models\RolePermission;
use App\Support\ProgramKeahlian;
use App\Support\SingkatanMapel;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Analisis pembagian jam mengajar (rencana manual, lepas dari Dapodik).
 *
 * Mapel & kelompok diisi manual di tab Referensi, jam per kelas di Struktur
 * Kurikulum, lalu pembagian jam per rombel di Input Analisis. Hasilnya disimpan
 * di `pembelajaran_analisis` (dipakai jadwal lewat `sumber=analisis`) dan tidak
 * pernah menulis ke tabel Dapodik.
 */
class AnalisisPembelajaranController extends Controller
{
    private const PERMISSION = 'menu_analisis_pembelajaran';

    /** Kolom jam struktur kurikulum: kelas × semester. */
    private const JAM_FIELDS = ['jam_x1', 'jam_x2', 'jam_xi1', 'jam_xi2', 'jam_xii1', 'jam_xii2'];

    /** Kata umum yang diabaikan saat mencocokkan mapel dengan bidang studi guru. */
    private const LINIER_STOPWORDS = [
        'pendidikan', 'umum', 'bahasa', 'mata', 'pelajaran', 'budi', 'pekerti',
        'projek', 'proyek', 'dasar', 'keahlian', 'konsentrasi', 'pilihan',
        'muatan', 'lokal', 'daerah', 'dan', 'atau', 'serta', 'kelas',
    ];

    public function index(Request $request)
    {
        $user = session('user');
        if (!$user) {
            return redirect()->route('login');
        }
        $role = is_array($user) ? ($user['role'] ?? '') : ($user->role ?? '');
        if (!RolePermission::canAccess($user, self::PERMISSION)) {
            return redirect()->route('dashboard.' . ($role ?: 'peserta_didik'))
                ->with('error', 'Akses ke menu Analisis Pembelajaran dinonaktifkan oleh Administrator.');
        }

        $tab = (string) $request->get('tab', 'dashboard');
        if ($tab === 'batas') {
            $tab = 'struktur';
        }
        if (!in_array($tab, ['dashboard', 'input', 'struktur', 'referensi'], true)) {
            $tab = 'dashboard';
        }

        $rombelList = DB::table('rombongan_belajar')
            ->where('jenis_rombel', 1)
            ->orderBy('nama')
            ->get([
                'rombongan_belajar_id',
                'nama',
                'tingkat_pendidikan_id',
                'jurusan_id',
                'jurusan_id_str',
            ]);

        // Daftar jurusan disamakan dengan menu Kompetensi Keahlian:
        // digabung per PROGRAM keahlian (kelas X + XI/XII satu jurusan nyata).
        $jurusanList = collect(ProgramKeahlian::mergeRows(
            $rombelList
                ->filter(fn($r) => filled($r->jurusan_id))
                ->map(fn($r) => ['kode' => $r->jurusan_id, 'nama' => $r->jurusan_id_str ?: $r->jurusan_id])
                ->values()
        ))->map(fn($r) => [
            'id'   => $r['nama'],
            'nama' => $r['nama'],
        ])->sortBy('nama')->values();

        $jurusan = '';
        if ($tab === 'struktur') {
            $diminta = trim((string) $request->get('jurusan', ''));
            $jurusan = $jurusanList->firstWhere('id', $diminta)['id'] ?? '';
            if ($jurusan === '' && $jurusanList->isNotEmpty()) {
                $jurusan = $jurusanList->first()['id'];
            }
        }

        $data = [
            'tab'         => $tab,
            'rombelList'  => $rombelList,
            'jurusan'     => $jurusan,
            'jurusanList' => $jurusanList,
            'canCreate'   => RolePermission::canAccess($user, self::PERMISSION, 'create'),
            'canUpdate'   => RolePermission::canAccess($user, self::PERMISSION, 'update'),
            'canDelete'   => RolePermission::canAccess($user, self::PERMISSION, 'delete'),
        ];

        if ($tab === 'dashboard') {
            $data += $this->dashboardPayload($rombelList);
        } elseif ($tab === 'input') {
            $data += $this->gridPayload($rombelList);
        } elseif ($tab === 'referensi') {
            $data += $this->referensiPayload();
        } else {
            $data += $this->strukturPayload($jurusan);
        }

        return view('dashboard.analisis-pembelajaran', $data);
    }

    /**
     * Opsi form: mapel dari Referensi Kurikulum + daftar guru GTK.
     */
    public function opsi(Request $request): JsonResponse
    {
        if (!$this->allow($request, 'read')) {
            return $this->denied();
        }

        $mapel = DB::table('referensi_mapel')
            ->orderBy('urutan')
            ->orderBy('nama')
            ->get(['id', 'mata_pelajaran_id', 'nama'])
            ->map(fn($r) => [
                'mata_pelajaran_id'    => $r->mata_pelajaran_id ?: 'REF-' . $r->id,
                'nama_mata_pelajaran'  => $r->nama,
            ])
            ->values();

        $guru = DB::table('gtk')
            ->whereNotNull('nama')
            ->orderBy('nama')
            ->limit(2000)
            ->get(['ptk_id', 'nama', 'nip', 'nuptk', 'jenis_kelamin']);

        return response()->json(['mapel' => $mapel, 'guru' => $guru]);
    }

    /**
     * Rekap beban jam per guru untuk filter yang sedang aktif.
     */
    public function rekap(Request $request): JsonResponse
    {
        if (!$this->allow($request, 'read')) {
            return $this->denied();
        }

        $rombelId = (string) $request->get('rombel', '');

        $rows = DB::table('pembelajaran_analisis as a')
            ->leftJoin('gtk as g', 'a.ptk_id', '=', 'g.ptk_id')
            ->when($rombelId !== '', fn($b) => $b->where('a.rombongan_belajar_id', $rombelId))
            ->select(
                'a.ptk_id',
                DB::raw('COALESCE(g.nama, "Belum Ditugaskan") as nama_guru'),
                DB::raw('SUM(a.jam_mengajar_per_minggu) as total_jp'),
                DB::raw('COUNT(*) as jumlah_mapel'),
                DB::raw('COUNT(DISTINCT a.rombongan_belajar_id) as jumlah_rombel')
            )
            ->groupBy('a.ptk_id', 'g.nama')
            ->orderByDesc('total_jp')
            ->get();

        return response()->json(['rekap' => $rows]);
    }

    /**
     * Simpan/ubah batas jam maksimal (tingkat + jurusan + mapel).
     */
    public function batasSimpan(Request $request): JsonResponse
    {
        if (!$this->allow($request, 'create') && !$this->allow($request, 'update')) {
            return $this->denied();
        }

        $validated = $request->validate([
            'tingkat_pendidikan_id' => 'required|in:10,11,12',
            'jurusan_id'            => 'nullable|string|max:50',
            'mata_pelajaran_id'     => 'required|string|max:50',
            'nama_mata_pelajaran'   => 'nullable|string|max:200',
            'jam_maksimal'          => 'required|integer|min:0|max:60',
        ]);

        $jurusanId = $validated['jurusan_id'] ?? null;

        $query = AnalisisJamMaksimal::where('tingkat_pendidikan_id', $validated['tingkat_pendidikan_id'])
            ->where('mata_pelajaran_id', $validated['mata_pelajaran_id']);
        $jurusanId ? $query->where('jurusan_id', $jurusanId) : $query->whereNull('jurusan_id');

        $row = $query->first();
        $jam = (int) $validated['jam_maksimal'];

        if ($jam <= 0) {
            if ($row) {
                $row->delete();
            }

            return response()->json([
                'status'  => 'success',
                'message' => 'Batas jam dihapus.',
                'data'    => null,
                'jam'     => 0,
            ]);
        }

        $attrs = [
            'nama_mata_pelajaran' => $validated['nama_mata_pelajaran'] ?? null,
            'jam_maksimal'        => $jam,
        ];

        if ($row) {
            $row->update($attrs);
        } else {
            $row = AnalisisJamMaksimal::create($attrs + [
                'tingkat_pendidikan_id' => $validated['tingkat_pendidikan_id'],
                'jurusan_id'            => $jurusanId,
                'mata_pelajaran_id'     => $validated['mata_pelajaran_id'],
            ]);
        }

        return response()->json([
            'status'  => 'success',
            'message' => 'Batas jam disimpan.',
            'data'    => $row,
        ]);
    }

    /**
     * Simpan satu sel matriks input analisis (rombel + mapel + guru).
     * Jam 0 berarti menghapus baris analisis pada kombinasi tersebut.
     */
    public function gridSimpan(Request $request): JsonResponse
    {
        if (!$this->allow($request, 'update') && !$this->allow($request, 'create')) {
            return $this->denied();
        }

        $validated = $request->validate([
            'rombongan_belajar_id' => 'required|string|max:50',
            'mata_pelajaran_id'    => 'required|string|max:50',
            'nama_mata_pelajaran'  => 'required|string|max:200',
            'ptk_id'               => 'nullable|string|max:50',
            'jam'                  => 'required|integer|min:0|max:40',
        ]);

        $ptkId = $validated['ptk_id'] ?? null;
        $jam = (int) $validated['jam'];

        $query = DB::table('pembelajaran_analisis')
            ->where('rombongan_belajar_id', $validated['rombongan_belajar_id'])
            ->where('mata_pelajaran_id', $validated['mata_pelajaran_id']);
        $ptkId ? $query->where('ptk_id', $ptkId) : $query->whereNull('ptk_id');
        $row = $query->first();

        if ($jam <= 0) {
            if ($row) {
                DB::table('pembelajaran_analisis')->where('id', $row->id)->delete();
            }
        } elseif ($row) {
            DB::table('pembelajaran_analisis')->where('id', $row->id)->update([
                'nama_mata_pelajaran'    => $validated['nama_mata_pelajaran'],
                'jam_mengajar_per_minggu' => $jam,
                'updated_at'              => now(),
            ]);
        } else {
            DB::table('pembelajaran_analisis')->insert([
                'rombongan_belajar_id'    => $validated['rombongan_belajar_id'],
                'mata_pelajaran_id'       => $validated['mata_pelajaran_id'],
                'nama_mata_pelajaran'     => $validated['nama_mata_pelajaran'],
                'ptk_id'                  => $ptkId,
                'jam_mengajar_per_minggu'  => $jam,
                'created_at'              => now(),
                'updated_at'              => now(),
            ]);
        }

        $rombel = DB::table('rombongan_belajar')
            ->where('rombongan_belajar_id', $validated['rombongan_belajar_id'])
            ->first(['tingkat_pendidikan_id', 'jurusan_id']);

        $total = (int) DB::table('pembelajaran_analisis')
            ->where('rombongan_belajar_id', $validated['rombongan_belajar_id'])
            ->where('mata_pelajaran_id', $validated['mata_pelajaran_id'])
            ->sum('jam_mengajar_per_minggu');

        $max = $rombel
            ? ($this->batasLookup())($rombel->tingkat_pendidikan_id, $rombel->jurusan_id, $validated['mata_pelajaran_id'])
            : 0;

        return response()->json([
            'status' => 'success',
            'jam'    => $jam,
            'total'  => $total,
            'max'    => $max,
            'over'   => $max > 0 && $total > $max,
        ]);
    }

    /**
     * Simpan satu sel jam struktur kurikulum (mapel × kelas × semester).
     */
    public function strukturSimpan(Request $request): JsonResponse
    {
        if (!$this->allow($request, 'update')) {
            return $this->denied();
        }

        $validated = $request->validate([
            'mapel_id'   => 'required|integer',
            'field'      => 'required|in:' . implode(',', self::JAM_FIELDS),
            'jam'        => 'required|integer|min:0|max:60',
            'jurusan_id' => 'nullable|string|max:50',
        ]);

        $mapelId = (int) $validated['mapel_id'];
        $jam = (int) $validated['jam'];
        $jurusanId = trim((string) ($validated['jurusan_id'] ?? ''));
        $field = $validated['field'];

        $saved = false;

        if ($jurusanId !== '') {
            $row = DB::table('referensi_mapel_jurusan')
                ->where('mapel_id', $mapelId)
                ->where('jurusan_id', $jurusanId)
                ->first();

            if ($row) {
                DB::table('referensi_mapel_jurusan')->where('id', $row->id)->update([
                    $field      => $jam,
                    'updated_at' => now(),
                ]);
                $saved = true;
            } else {
                // Baris pertama jurusan: salin jam global dulu agar semester lain tidak nol.
                $global = DB::table('referensi_mapel')->where('id', $mapelId)->first();
                if ($global) {
                    $attrs = ['mapel_id' => $mapelId, 'jurusan_id' => $jurusanId];
                    foreach (self::JAM_FIELDS as $f) {
                        $attrs[$f] = (int) $global->$f;
                    }
                    $attrs[$field] = $jam;

                    DB::table('referensi_mapel_jurusan')->insert($attrs + [
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                    $saved = true;
                }
            }
        } else {
            $saved = DB::table('referensi_mapel')
                ->where('id', $mapelId)
                ->update([$field => $jam, 'updated_at' => now()]) > 0;
        }

        return response()->json([
            'status'  => 'success',
            'message' => $saved ? 'Jam struktur kurikulum disimpan.' : 'Tidak ada perubahan.',
            'saved'   => $saved,
        ]);
    }

    public function kelompokSimpan(Request $request): JsonResponse
    {
        if (!$this->allow($request, 'create') && !$this->allow($request, 'update')) {
            return $this->denied();
        }

        $validated = $request->validate([
            'id'     => 'nullable|integer',
            'kode'   => 'required|string|max:20',
            'nama'   => 'required|string|max:150',
            'urutan' => 'nullable|integer|min:1|max:999',
        ]);

        $id = $validated['id'] ?? null;

        $attrs = [
            'parent_id' => null,
            'kode'      => $validated['kode'],
            'nama'      => $validated['nama'],
        ];

        if ($id) {
            DB::table('referensi_kelompok_mapel')->where('id', $id)->update($attrs + ['updated_at' => now()]);
            if (!empty($validated['urutan'])) {
                $this->pindahUrutan('referensi_kelompok_mapel', (int) $id, (int) $validated['urutan']);
            }
            $row = DB::table('referensi_kelompok_mapel')->find($id);
        } else {
            $id = DB::table('referensi_kelompok_mapel')->insertGetId($attrs + [
                'urutan'     => $this->urutanBaru('referensi_kelompok_mapel'),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $row = DB::table('referensi_kelompok_mapel')->find($id);
        }

        return response()->json(['status' => 'success', 'message' => 'Kelompok mapel disimpan.', 'data' => $row]);
    }

    public function kelompokHapus(Request $request, $id): JsonResponse
    {
        if (!$this->allow($request, 'delete')) {
            return $this->denied();
        }

        DB::table('referensi_kelompok_mapel')->where('id', $id)->delete();

        return response()->json(['status' => 'success', 'message' => 'Kelompok mapel dihapus.']);
    }

    public function mapelSimpan(Request $request): JsonResponse
    {
        if (!$this->allow($request, 'create') && !$this->allow($request, 'update')) {
            return $this->denied();
        }

        $validated = $request->validate([
            'id'          => 'nullable|integer',
            'kelompok_id' => 'required|integer|exists:referensi_kelompok_mapel,id',
            'nama'        => 'required|string|max:200',
            'urutan'      => 'nullable|integer|min:1|max:999',
        ]);

        $id = $validated['id'] ?? null;

        // Kode mapel kini singkatan dari nama, bukan kode nasional/Dapodik.
        $kodeLama = $id
            ? DB::table('referensi_mapel')->where('id', (int) $id)->value('mata_pelajaran_id')
            : null;

        $attrs = [
            'kelompok_id'       => (int) $validated['kelompok_id'],
            'nama'              => $validated['nama'],
            'mata_pelajaran_id' => $kodeLama ?: SingkatanMapel::unik($validated['nama'], $id ? (int) $id : null),
        ];

        if ($id) {
            DB::table('referensi_mapel')->where('id', $id)->update($attrs + ['updated_at' => now()]);
            if (!empty($validated['urutan'])) {
                $this->pindahUrutan('referensi_mapel', (int) $id, (int) $validated['urutan']);
            }
            $row = DB::table('referensi_mapel')->find($id);
        } else {
            $id = DB::table('referensi_mapel')->insertGetId($attrs + [
                'urutan'     => $this->urutanBaru('referensi_mapel'),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $row = DB::table('referensi_mapel')->find($id);
        }

        return response()->json(['status' => 'success', 'message' => 'Mata pelajaran disimpan.', 'data' => $row]);
    }

    public function mapelHapus(Request $request, $id): JsonResponse
    {
        if (!$this->allow($request, 'delete')) {
            return $this->denied();
        }

        DB::table('referensi_mapel')->where('id', $id)->delete();

        return response()->json(['status' => 'success', 'message' => 'Mata pelajaran dihapus.']);
    }

    /**
     * Data tab 1: rekap beban guru, pelanggaran batas, dan penunjukan tidak linier.
     */
    private function dashboardPayload($rombelList): array
    {
        $rows = DB::table('pembelajaran_analisis as a')
            ->leftJoin('gtk as g', 'a.ptk_id', '=', 'g.ptk_id')
            ->leftJoin('rombongan_belajar as r', 'a.rombongan_belajar_id', '=', 'r.rombongan_belajar_id')
            ->select(
                'a.ptk_id',
                'a.mata_pelajaran_id',
                'a.nama_mata_pelajaran',
                'a.rombongan_belajar_id',
                'a.jam_mengajar_per_minggu',
                'g.nama as nama_guru',
                'g.bidang_studi_terakhir',
                'g.jabatan_ptk_id_str',
                'r.tingkat_pendidikan_id',
                'r.jurusan_id',
                'r.nama as nama_rombel'
            )
            ->get();

        $batas = $this->batasLookup();

        // Pelanggaran batas maksimal per rombel + mapel (total semua guru).
        $pelanggaran = [];
        foreach ($rows->groupBy(fn($r) => $r->rombongan_belajar_id . '|' . $r->mata_pelajaran_id) as $items) {
            $first = $items->first();
            $total = (int) $items->sum('jam_mengajar_per_minggu');
            $max = $batas($first->tingkat_pendidikan_id, $first->jurusan_id, $first->mata_pelajaran_id);
            if ($max > 0 && $total > $max) {
                $pelanggaran[] = [
                    'tingkat'             => $first->tingkat_pendidikan_id,
                    'nama_rombel'         => $first->nama_rombel ?: '-',
                    'nama_mata_pelajaran' => $first->nama_mata_pelajaran,
                    'jam'                 => $total,
                    'max'                 => $max,
                    'selisih'             => $total - $max,
                ];
            }
        }
        usort($pelanggaran, fn($a, $b) => $b['selisih'] <=> $a['selisih']);

        // Beban per guru + deteksi penunjukan tidak linier.
        $guruRows = [];
        $tidakLinier = [];
        foreach ($rows->whereNotNull('ptk_id')->groupBy('ptk_id') as $ptkId => $items) {
            $first = $items->first();
            $bidang = trim(($first->bidang_studi_terakhir ?? '') . ' ' . ($first->jabatan_ptk_id_str ?? ''));
            $total = (int) $items->sum('jam_mengajar_per_minggu');
            $mapel = $items->pluck('nama_mata_pelajaran')->unique()->values();
            $nonLinier = [];

            foreach ($mapel as $nama) {
                if ($this->isLinier($nama, $bidang) === false) {
                    $nonLinier[] = $nama;
                    $tidakLinier[] = [
                        'nama_guru'           => $first->nama_guru ?: 'Tanpa Nama',
                        'nama_mata_pelajaran' => $nama,
                        'bidang'              => $first->bidang_studi_terakhir,
                    ];
                }
            }

            $guruRows[] = [
                'ptk_id'             => $ptkId,
                'nama_guru'          => $first->nama_guru ?: 'Tanpa Nama',
                'total_jp'           => $total,
                'jumlah_mapel'       => $mapel->count(),
                'jumlah_rombel'      => $items->pluck('rombongan_belajar_id')->unique()->count(),
                'status'             => $total > 40 ? 'lebih' : ($total < 24 ? 'kurang' : 'pas'),
                'linier'             => $nonLinier === [],
                'mapel_tidak_linier' => $nonLinier,
            ];
        }
        usort($guruRows, fn($a, $b) => $b['total_jp'] <=> $a['total_jp']);

        $stats = [
            'baris'              => $rows->count(),
            'jp'                 => (int) $rows->sum('jam_mengajar_per_minggu'),
            'guru'               => count($guruRows),
            'guru_lebih'         => count(array_filter($guruRows, fn($g) => $g['status'] === 'lebih')),
            'guru_kurang'        => count(array_filter($guruRows, fn($g) => $g['status'] === 'kurang')),
            'guru_tidak_linier'  => count(array_filter($guruRows, fn($g) => !$g['linier'])),
            'pelanggaran_max'    => count($pelanggaran),
            'belum_ditugaskan'   => $rows->whereNull('ptk_id')->count(),
            'rombel_terisi'      => $rows->pluck('rombongan_belajar_id')->unique()->count(),
            'rombel_total'       => $rombelList->count(),
        ];

        return compact('stats', 'guruRows', 'pelanggaran', 'tidakLinier');
    }

    /**
     * Data tab Input Analisis: matriks guru × mapel untuk semua tingkat & jurusan.
     */
    private function gridPayload($rombelList): array
    {
        $columns = $rombelList
            ->sortBy(fn($r) => ($r->tingkat_pendidikan_id ?: '') . '|' . ($r->jurusan_id_str ?: '') . '|' . $r->nama)
            ->values();

        $batas = $this->batasLookup();

        $rows = DB::table('pembelajaran_analisis as a')
            ->leftJoin('gtk as g', 'a.ptk_id', '=', 'g.ptk_id')
            ->leftJoin('rombongan_belajar as r', 'a.rombongan_belajar_id', '=', 'r.rombongan_belajar_id')
            ->select(
                'a.ptk_id',
                'a.mata_pelajaran_id',
                'a.nama_mata_pelajaran',
                'a.rombongan_belajar_id',
                'a.jam_mengajar_per_minggu',
                'g.nama as nama_guru',
                'r.tingkat_pendidikan_id',
                'r.jurusan_id'
            )
            ->get();

        // Total per rombel+mapel (dipakai untuk menandai sel yang melebihi batas).
        $rombelMapelTotal = $rows
            ->groupBy(fn($r) => $r->rombongan_belajar_id . '|' . $r->mata_pelajaran_id)
            ->map(fn($items) => (int) $items->sum('jam_mengajar_per_minggu'));

        $gridRows = $rows->groupBy(fn($r) => ($r->ptk_id ?: '-') . '|' . $r->mata_pelajaran_id)
            ->map(function ($items) use ($batas, $rombelMapelTotal) {
                $first = $items->first();
                $cells = [];
                $over = [];

                foreach ($items as $item) {
                    $cells[$item->rombongan_belajar_id] = (int) $item->jam_mengajar_per_minggu;
                    $max = $batas($item->tingkat_pendidikan_id ?? null, $item->jurusan_id, $item->mata_pelajaran_id);
                    $total = $rombelMapelTotal[$item->rombongan_belajar_id . '|' . $item->mata_pelajaran_id] ?? 0;
                    if ($max > 0 && $total > $max) {
                        $over[$item->rombongan_belajar_id] = $max;
                    }
                }

                return [
                    'ptk_id'              => $first->ptk_id,
                    'nama_guru'           => $first->nama_guru ?: 'Belum Ditugaskan',
                    'mata_pelajaran_id'   => $first->mata_pelajaran_id,
                    'nama_mata_pelajaran' => $first->nama_mata_pelajaran,
                    'cells'               => $cells,
                    'over'                => $over,
                    'total'               => array_sum($cells),
                ];
            })
            ->sortBy(fn($r) => ($r['nama_guru'] ?: '') . '|' . $r['nama_mata_pelajaran'])
            ->values();

        $columnTotals = [];
        $grandTotal = 0;
        foreach ($columns as $col) {
            $sum = (int) $rows->where('rombongan_belajar_id', $col->rombongan_belajar_id)
                ->sum('jam_mengajar_per_minggu');
            $columnTotals[$col->rombongan_belajar_id] = $sum;
            $grandTotal += $sum;
        }

        $columnGroups = $columns->groupBy(fn($c) => (string) $c->tingkat_pendidikan_id)
            ->sortKeys()
            ->map(fn($items, $tingkat) => [
                'nama'   => 'Kelas ' . ($tingkat === '10' ? 'X' : ($tingkat === '11' ? 'XI' : ($tingkat === '12' ? 'XII' : $tingkat))),
                'rombel' => $items->values(),
            ])
            ->values();

        return compact(
            'columns',
            'columnGroups',
            'columnTotals',
            'grandTotal',
            'gridRows'
        );
    }
    /**
     * Data tab 3: struktur kurikulum (kelompok → mapel, kolom kelas × semester).
     */
    private function strukturPayload(?string $jurusanId = ''): array
    {
        $fields = self::JAM_FIELDS;
        $kelompok = DB::table('referensi_kelompok_mapel')->orderBy('urutan')->orderBy('kode')->get();
        $mapel = DB::table('referensi_mapel')->orderBy('urutan')->orderBy('nama')->get();

        // Jam per jurusan (bila ada) menimpa jam global pada referensi_mapel.
        $override = $jurusanId
            ? DB::table('referensi_mapel_jurusan')->where('jurusan_id', $jurusanId)->get()->keyBy('mapel_id')
            : collect();

        $jamMapel = function ($m) use ($fields, $override): array {
            $row = $override[$m->id] ?? null;
            $jam = [];
            foreach ($fields as $f) {
                $jam[$f] = (int) ($row ? $row->$f : $m->$f);
            }

            return $jam;
        };

        $mapelByKelompok = $mapel->groupBy('kelompok_id');
        $children = $kelompok->groupBy(fn($k) => (string) ($k->parent_id ?? ''));

        $sums = [];
        $compute = function ($k) use (&$compute, &$sums, $mapelByKelompok, $children, $fields, $jamMapel): array {
            $jam = array_fill_keys($fields, 0);

            foreach ($mapelByKelompok[$k->id] ?? [] as $m) {
                foreach ($jamMapel($m) as $f => $n) {
                    $jam[$f] += $n;
                }
            }
            foreach ($children[(string) $k->id] ?? [] as $kid) {
                $sub = $compute($kid);
                foreach ($fields as $f) {
                    $jam[$f] += $sub[$f];
                }
            }

            return $sums[$k->id] = $jam;
        };

        $lines = [];
        $grand = array_fill_keys($fields, 0);

        $pushMapel = function ($k) use (&$lines, $mapelByKelompok, $jamMapel): void {
            foreach ($mapelByKelompok[$k->id] ?? [] as $m) {
                $lines[] = ['type' => 'mapel', 'row' => $m, 'jam' => $jamMapel($m), 'bucket' => $k->id];
            }
        };

        foreach ($children[''] ?? [] as $root) {
            $rootJam = $compute($root);
            foreach ($fields as $f) {
                $grand[$f] += $rootJam[$f];
            }

            $lines[] = ['type' => 'group', 'kode' => $root->kode, 'nama' => $root->nama, 'child' => false];
            $kids = $children[(string) $root->id] ?? collect();

            if ($kids->isEmpty()) {
                $pushMapel($root);
                $lines[] = ['type' => 'subtotal', 'kode' => $root->kode, 'id' => $root->id];
            } else {
                foreach ($kids as $kid) {
                    $lines[] = ['type' => 'group', 'kode' => $kid->kode, 'nama' => $kid->nama, 'child' => true];
                    $pushMapel($kid);
                    $lines[] = ['type' => 'subtotal', 'kode' => $kid->kode, 'id' => $kid->id];
                }
                $lines[] = ['type' => 'subtotal', 'kode' => $root->kode, 'id' => $root->id];
            }
        }

        $strukturColumns = [
            ['label' => 'X', 'fields' => ['jam_x1', 'jam_x2']],
            ['label' => 'XI', 'fields' => ['jam_xi1', 'jam_xi2']],
            ['label' => 'XII', 'fields' => ['jam_xii1', 'jam_xii2']],
        ];

        return [
            'strukturLines'     => $lines,
            'strukturColumns'   => $strukturColumns,
            'strukturSubtotals' => $sums,
            'strukturGrand'     => $grand,
        ];
    }

    /**
     * Data tab Referensi: kelompok mapel + daftar mapel.
     */
    private function referensiPayload(): array
    {
        $fields = self::JAM_FIELDS;
        $kelompok = DB::table('referensi_kelompok_mapel')->orderBy('urutan')->orderBy('kode')->get();
        $namaById = $kelompok->pluck('nama', 'id');

        $kelompokList = $kelompok->map(fn($k) => [
            'id'        => $k->id,
            'kode'      => $k->kode,
            'nama'      => $k->nama,
            'urutan'    => (int) $k->urutan,
        ])->values();

        $mapelRefList = DB::table('referensi_mapel')->orderBy('urutan')->orderBy('nama')->get()
            ->map(function ($m) use ($namaById, $fields) {
                $row = [
                    'id'                => $m->id,
                    'kelompok_id'       => $m->kelompok_id,
                    'kelompok'          => $namaById[$m->kelompok_id] ?? '-',
                    'nama'              => $m->nama,
                    'mata_pelajaran_id' => $m->mata_pelajaran_id,
                    'urutan'            => (int) $m->urutan,
                ];

                foreach ($fields as $f) {
                    $row[$f] = (int) $m->$f;
                }

                return $row;
            })->values();

        return compact('kelompokList', 'mapelRefList');
    }

    /** Nomor urut berikutnya (baris baru selalu di belakang). */
    private function urutanBaru(string $table): int
    {
        return (int) DB::table($table)->max('urutan') + 1;
    }

    /**
     * Pindahkan satu baris ke posisi urutan tertentu lalu nomori ulang 1..N.
     * Hanya dipakai saat ubah; baris baru selalu otomatis di belakang.
     */
    private function pindahUrutan(string $table, int $id, int $posisi): void
    {
        $ids = DB::table($table)
            ->orderBy('urutan')
            ->orderBy('id')
            ->pluck('id')
            ->map(fn($x) => (int) $x)
            ->all();

        $ids = array_values(array_filter($ids, fn($x) => $x !== $id));
        $pos = max(1, min($posisi, count($ids) + 1));
        array_splice($ids, $pos - 1, 0, [$id]);

        foreach ($ids as $i => $rowId) {
            DB::table($table)->where('id', $rowId)->update(['urutan' => $i + 1]);
        }
    }

    /**
     * Peta batas jam maksimal per minggu.
     * Urutan: exact (tingkat+jurusan+mapel) → umum (tingkat+mapel) → struktur kurikulum.
     */
    private function batasLookup(): \Closure
    {
        $exact = [];
        $umum = [];
        $struktur = [];

        foreach (AnalisisJamMaksimal::get() as $row) {
            $key = $row->tingkat_pendidikan_id . '|' . $row->mata_pelajaran_id;
            if ($row->jurusan_id) {
                $exact[$key . '|' . $row->jurusan_id] = (int) $row->jam_maksimal;
            } else {
                $umum[$key] = (int) $row->jam_maksimal;
            }
        }

        // Fallback: jam maksimal per minggu dari struktur kurikulum (semester tertinggi).
        $tingkatFields = [
            '10' => ['jam_x1', 'jam_x2'],
            '11' => ['jam_xi1', 'jam_xi2'],
            '12' => ['jam_xii1', 'jam_xii2'],
        ];

        foreach (DB::table('referensi_mapel')->whereNotNull('mata_pelajaran_id')->get() as $row) {
            foreach ($tingkatFields as $tingkat => [$a, $b]) {
                $jam = max((int) $row->$a, (int) $row->$b);
                if ($jam > 0) {
                    $struktur[$tingkat . '|' . $row->mata_pelajaran_id] = $jam;
                }
            }
        }

        // Struktur per jurusan mengalahkan struktur global di atas.
        $strukturJurusan = [];
        if (DB::getSchemaBuilder()->hasTable('referensi_mapel_jurusan')) {
            $rows = DB::table('referensi_mapel_jurusan as j')
                ->join('referensi_mapel as m', 'j.mapel_id', '=', 'm.id')
                ->whereNotNull('m.mata_pelajaran_id')
                ->get(['j.*', 'm.mata_pelajaran_id']);

            foreach ($rows as $row) {
                foreach ($tingkatFields as $tingkat => [$a, $b]) {
                    $jam = max((int) $row->$a, (int) $row->$b);
                    if ($jam > 0) {
                        $strukturJurusan[$tingkat . '|' . $row->jurusan_id . '|' . $row->mata_pelajaran_id] = $jam;
                    }
                }
            }
        }

        return function (?string $tingkat, ?string $jurusan, ?string $mapel) use ($exact, $umum, $struktur, $strukturJurusan): int {
            $key = (string) $tingkat . '|' . (string) $mapel;

            $value = null;
            if ($jurusan) {
                // Struktur disimpan per program keahlian; rombel memakai id mentah.
                $nama = ProgramKeahlian::programOfId((string) $jurusan) ?: (string) $jurusan;
                foreach (array_unique([$nama, (string) $jurusan]) as $j) {
                    $value = $exact[$key . '|' . $j] ?? $strukturJurusan[$key . '|' . $j] ?? $value;
                }
            }

            return (int) ($value ?? $umum[$key] ?? $struktur[$key] ?? 0);
        };
    }

    /**
     * Tebak kesesuaian mapel dengan bidang studi guru (linier / tidak).
     * NULL bila tidak bisa ditentukan.
     */
    private function isLinier(?string $mapel, ?string $bidang): ?bool
    {
        $tokens = function (?string $value): array {
            $parts = preg_split('/[^a-z0-9]+/', strtolower((string) $value)) ?: [];

            return array_values(array_unique(array_filter(
                $parts,
                fn($t) => strlen($t) >= 4 && !in_array($t, self::LINIER_STOPWORDS, true)
            )));
        };

        $a = $tokens($mapel);
        $b = $tokens($bidang);
        if (!$a || !$b) {
            return null;
        }

        return array_intersect($a, $b) !== [];
    }

    private function allow(Request $request, string $action): bool
    {
        $user = session('user');
        if (!$user) {
            return false;
        }

        return RolePermission::canAccess($user, self::PERMISSION, $action);
    }

    private function denied(): JsonResponse
    {
        return response()->json(['status' => 'error', 'message' => 'Anda tidak memiliki hak akses untuk aksi ini.'], 403);
    }
}
