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
 * Mapel & kelompok diisi manual di tab Referensi, lalu pembagian jam per
 * rombel di Input Analisis memakai mapel dari Referensi. Hasilnya disimpan
 * di `pembelajaran_analisis` (dipakai jadwal lewat `sumber=analisis`) dan tidak
 * pernah menulis ke tabel Dapodik.
 */
class AnalisisPembelajaranController extends Controller
{
    private const PERMISSION = 'menu_analisis_pembelajaran';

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
        if (!in_array($tab, ['dashboard', 'input', 'referensi'], true)) {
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

        $data = [
            'tab'        => $tab,
            'rombelList' => $rombelList,
            'canCreate'  => RolePermission::canAccess($user, self::PERMISSION, 'create'),
            'canUpdate'  => RolePermission::canAccess($user, self::PERMISSION, 'update'),
            'canDelete'  => RolePermission::canAccess($user, self::PERMISSION, 'delete'),
        ];

        if ($tab === 'dashboard') {
            $data += $this->dashboardPayload($rombelList);
        } elseif ($tab === 'input') {
            $data += $this->gridPayload($rombelList);
        } else {
            $data += $this->referensiPayload();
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

        $mapel = $this->mapelOpsi()
            ->map(fn($r) => [
                'mata_pelajaran_id'    => $r->mata_pelajaran_id ?: 'REF-' . $r->id,
                'nama_mata_pelajaran'  => $r->nama,
            ])
            ->values();

        $gelarMap = $this->gelarMap();
        $guru = $this->guruUrutDuk()
            ->map(fn($g) => [
                'ptk_id'        => $g->ptk_id,
                'nama'          => $this->namaBergelar($g->nama, $g->ptk_id, $gelarMap),
                'nip'           => $g->nip ?? null,
                'nuptk'         => $g->nuptk ?? null,
                'jenis_kelamin' => $g->jenis_kelamin ?? null,
            ])
            ->values();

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
            'jurusan_id'            => 'nullable|string|max:150',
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
            'mata_pelajaran_id'    => 'nullable|string|max:50',
            'nama_mata_pelajaran'  => 'nullable|string|max:200',
            'ptk_id'               => 'nullable|string|max:50',
            'jam'                  => 'required|integer|min:0|max:40',
        ]);

        $ptkId = $validated['ptk_id'] ?? null;
        $mapelId = filled($validated['mata_pelajaran_id'] ?? null) ? $validated['mata_pelajaran_id'] : null;
        $namaMapel = (string) ($validated['nama_mata_pelajaran'] ?? '');
        $jam = (int) $validated['jam'];

        $query = DB::table('pembelajaran_analisis')
            ->where('rombongan_belajar_id', $validated['rombongan_belajar_id']);
        $mapelId !== null ? $query->where('mata_pelajaran_id', $mapelId) : $query->whereNull('mata_pelajaran_id');
        $ptkId ? $query->where('ptk_id', $ptkId) : $query->whereNull('ptk_id');
        $row = $query->first();

        if ($jam <= 0) {
            if ($row) {
                DB::table('pembelajaran_analisis')->where('id', $row->id)->delete();
            }
        } elseif ($row) {
            DB::table('pembelajaran_analisis')->where('id', $row->id)->update([
                'nama_mata_pelajaran'    => $namaMapel,
                'jam_mengajar_per_minggu' => $jam,
                'updated_at'              => now(),
            ]);
        } else {
            DB::table('pembelajaran_analisis')->insert([
                'rombongan_belajar_id'    => $validated['rombongan_belajar_id'],
                'mata_pelajaran_id'       => $mapelId,
                'nama_mata_pelajaran'     => $namaMapel,
                'ptk_id'                  => $ptkId,
                'jam_mengajar_per_minggu'  => $jam,
                'created_at'              => now(),
                'updated_at'              => now(),
            ]);
        }

        // Baris jam nyata sudah tersimpan: rencana mapel guru yang belum punya jam
        // untuk kombinasi ini tidak perlu ditampilkan lagi.
        if ($ptkId && $jam > 0 && \Illuminate\Support\Facades\Schema::hasTable('analisis_mapel_guru')) {
            $plan = DB::table('analisis_mapel_guru')->where('ptk_id', $ptkId);
            $mapelId !== null ? $plan->where('mata_pelajaran_id', $mapelId) : $plan->whereNull('mata_pelajaran_id');
            $plan->delete();
        }

        $rombel = DB::table('rombongan_belajar')
            ->where('rombongan_belajar_id', $validated['rombongan_belajar_id'])
            ->first(['nama', 'tingkat_pendidikan_id', 'jurusan_id', 'jurusan_id_str']);

        $totalQuery = DB::table('pembelajaran_analisis')
            ->where('rombongan_belajar_id', $validated['rombongan_belajar_id']);
        $mapelId !== null ? $totalQuery->where('mata_pelajaran_id', $mapelId) : $totalQuery->whereNull('mata_pelajaran_id');
        $total = (int) $totalQuery->sum('jam_mengajar_per_minggu');

        $max = $rombel && $mapelId !== null
            ? ($this->batasLookup())(
                $rombel->tingkat_pendidikan_id,
                $rombel->jurusan_id,
                $mapelId,
                $rombel->jurusan_id_str
            )
            : 0;
        $over = $max > 0 && $total > $max;

        $message = $over
            ? sprintf(
                'Total %d JP untuk %s di %s melebihi batas maksimal (%d JP).',
                $total,
                $namaMapel ?: ($mapelId ?? 'mapel'),
                $rombel->nama ?? 'rombel',
                $max
            )
            : null;

        return response()->json([
            'status'  => 'success',
            'jam'     => $jam,
            'total'   => $total,
            'max'     => $max,
            'over'    => $over,
            'message' => $message,
        ]);
    }

    /**
     * Ganti/kosongkan mapel untuk baris guru pada Input Analisis.
     * Mapel_id null/'' berarti baris dibiarkan tanpa mapel (diisi manual nanti).
     */
    public function gridMapelSimpan(Request $request): JsonResponse
    {
        if (!$this->allow($request, 'update') && !$this->allow($request, 'create')) {
            return $this->denied();
        }

        $validated = $request->validate([
            'ptk_id'              => 'required|string|max:50',
            'mapel_lama'          => 'nullable|string|max:50',
            'mapel_baru'          => 'nullable|string|max:50',
            'nama_mata_pelajaran' => 'nullable|string|max:200',
            'plan_id'             => 'nullable|integer',
        ]);

        $ptkId = $validated['ptk_id'];
        $lama = filled($validated['mapel_lama'] ?? null) ? $validated['mapel_lama'] : null;
        $baru = filled($validated['mapel_baru'] ?? null) ? $validated['mapel_baru'] : null;
        $nama = (string) ($validated['nama_mata_pelajaran'] ?? '');
        $planId = $validated['plan_id'] ?? null;
        $hasPlanTable = \Illuminate\Support\Facades\Schema::hasTable('analisis_mapel_guru');

        // Baris rencana mapel (belum punya jam/rombel).
        if ($planId && $hasPlanTable) {
            $plan = DB::table('analisis_mapel_guru')->where('id', $planId)->where('ptk_id', $ptkId);
            if ($baru === null) {
                $plan->delete();
                $planId = null;
            } else {
                $plan->update([
                    'mata_pelajaran_id'   => $baru,
                    'nama_mata_pelajaran' => $nama,
                    'updated_at'          => now(),
                ]);
            }

            return response()->json([
                'status'              => 'success',
                'mata_pelajaran_id'   => $baru,
                'nama_mata_pelajaran' => $nama,
                'plan_id'             => $planId,
            ]);
        }

        $query = DB::table('pembelajaran_analisis')->where('ptk_id', $ptkId);
        $lama !== null ? $query->where('mata_pelajaran_id', $lama) : $query->whereNull('mata_pelajaran_id');
        $adaReal = (clone $query)->exists();

        if ($adaReal && $baru !== null && $baru !== $lama) {
            $bentrok = DB::table('pembelajaran_analisis as a')
                ->where('a.ptk_id', $ptkId)
                ->where('a.mata_pelajaran_id', $baru)
                ->whereExists(function ($q) use ($ptkId, $lama) {
                    $q->select(DB::raw(1))
                        ->from('pembelajaran_analisis as b')
                        ->whereColumn('b.rombongan_belajar_id', 'a.rombongan_belajar_id')
                        ->where('b.ptk_id', $ptkId);
                    $lama !== null
                        ? $q->where('b.mata_pelajaran_id', $lama)
                        : $q->whereNull('b.mata_pelajaran_id');
                })
                ->exists();

            if ($bentrok) {
                return response()->json([
                    'status'  => 'error',
                    'message' => 'Guru ini sudah punya baris dengan mata pelajaran tersebut di rombel yang sama.',
                ], 422);
            }
        }

        if ($adaReal) {
            $query->update([
                'mata_pelajaran_id'   => $baru,
                'nama_mata_pelajaran' => $nama,
                'updated_at'          => now(),
            ]);
        } else {
            // Guru belum punya baris jam: simpan sebagai rencana mapel.
            $adaPlanLama = false;
            $planLama = null;
            if ($hasPlanTable && $lama !== null) {
                $planLama = DB::table('analisis_mapel_guru')
                    ->where('ptk_id', $ptkId)
                    ->where('mata_pelajaran_id', $lama)
                    ->first();
                $adaPlanLama = (bool) $planLama;
            }

            if ($adaPlanLama) {
                if ($baru === null) {
                    DB::table('analisis_mapel_guru')->where('id', $planLama->id)->delete();
                    $planId = null;
                } else {
                    DB::table('analisis_mapel_guru')->where('id', $planLama->id)->update([
                        'mata_pelajaran_id'   => $baru,
                        'nama_mata_pelajaran' => $nama,
                        'updated_at'          => now(),
                    ]);
                    $planId = $planLama->id;
                }
            } elseif ($hasPlanTable && $baru !== null) {
                $planId = DB::table('analisis_mapel_guru')->insertGetId([
                    'ptk_id'              => $ptkId,
                    'mata_pelajaran_id'   => $baru,
                    'nama_mata_pelajaran' => $nama,
                    'created_at'          => now(),
                    'updated_at'          => now(),
                ]);
            }
        }

        return response()->json([
            'status'              => 'success',
            'mata_pelajaran_id'   => $baru,
            'nama_mata_pelajaran' => $nama,
            'plan_id'             => $planId,
        ]);
    }

    /**
     * Tambah baris mapel kosong untuk seorang guru (bisa >1 mapel per guru).
     */
    public function gridMapelTambah(Request $request): JsonResponse
    {
        if (!$this->allow($request, 'update') && !$this->allow($request, 'create')) {
            return $this->denied();
        }

        $validated = $request->validate(['ptk_id' => 'required|string|max:50']);
        if (!\Illuminate\Support\Facades\Schema::hasTable('analisis_mapel_guru')) {
            return response()->json(['status' => 'error', 'message' => 'Tabel rencana mapel belum tersedia.'], 500);
        }

        $id = DB::table('analisis_mapel_guru')->insertGetId([
            'ptk_id'              => $validated['ptk_id'],
            'mata_pelajaran_id'   => null,
            'nama_mata_pelajaran' => '',
            'created_at'          => now(),
            'updated_at'          => now(),
        ]);

        return response()->json(['status' => 'success', 'plan_id' => $id]);
    }

    /**
     * Hapus satu baris mapel guru beserta jam & jadwal analisisnya.
     */
    public function gridMapelHapus(Request $request): JsonResponse
    {
        if (!$this->allow($request, 'update') && !$this->allow($request, 'delete') && !$this->allow($request, 'create')) {
            return $this->denied();
        }

        $validated = $request->validate([
            'ptk_id'   => 'required|string|max:50',
            'mapel_id' => 'nullable|string|max:50',
            'plan_id'  => 'nullable|integer',
        ]);

        $ptkId = $validated['ptk_id'];
        $mapel = filled($validated['mapel_id'] ?? null) ? $validated['mapel_id'] : null;
        $planId = $validated['plan_id'] ?? null;

        if ($planId && \Illuminate\Support\Facades\Schema::hasTable('analisis_mapel_guru')) {
            DB::table('analisis_mapel_guru')->where('id', $planId)->where('ptk_id', $ptkId)->delete();
        } else {
            $q = DB::table('pembelajaran_analisis')->where('ptk_id', $ptkId);
            $mapel !== null ? $q->where('mata_pelajaran_id', $mapel) : $q->whereNull('mata_pelajaran_id');
            $ids = (clone $q)->pluck('id')->all();
            if ($ids) {
                DB::table('pembelajaran_analisis')->whereIn('id', $ids)->delete();
                DB::table('jadwal_kbm')->whereIn('pembelajaran_id', array_map(fn($id) => 'ANL-' . $id, $ids))->delete();
            }
            if (\Illuminate\Support\Facades\Schema::hasTable('analisis_mapel_guru')) {
                $p = DB::table('analisis_mapel_guru')->where('ptk_id', $ptkId);
                $mapel !== null ? $p->where('mata_pelajaran_id', $mapel) : $p->whereNull('mata_pelajaran_id');
                $p->delete();
            }
        }

        return response()->json(['status' => 'success']);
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
            'nama_lokal'  => 'nullable|string|max:200',
            'urutan'      => 'nullable|integer|min:1|max:999',
        ]);

        $id = $validated['id'] ?? null;

        // Kode mapel kini singkatan dari nama, bukan kode nasional/Dapodik.
        $kodeLama = $id
            ? DB::table('referensi_mapel')->where('id', (int) $id)->value('mata_pelajaran_id')
            : null;

        $namaLokal = trim((string) ($validated['nama_lokal'] ?? ''));
        $attrs = [
            'kelompok_id'       => (int) $validated['kelompok_id'],
            'nama'              => $validated['nama'],
            'nama_lokal'        => $namaLokal === '' ? null : $namaLokal,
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
                'r.jurusan_id_str',
                'r.nama as nama_rombel'
            )
            ->get();

        $batas = $this->batasLookup();

        // Pelanggaran batas maksimal per rombel + mapel (total semua guru).
        $pelanggaran = [];
        foreach ($rows->groupBy(fn($r) => $r->rombongan_belajar_id . '|' . $r->mata_pelajaran_id) as $items) {
            $first = $items->first();
            $total = (int) $items->sum('jam_mengajar_per_minggu');
            $max = $batas($first->tingkat_pendidikan_id, $first->jurusan_id, $first->mata_pelajaran_id, $first->jurusan_id_str ?? null);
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

        // Data grafik Ringkasan Analisis (semua dari Input Analisis).
        $tingkatLabel = fn($t) => match ((string) $t) {
            '10' => 'Kelas X',
            '11' => 'Kelas XI',
            '12' => 'Kelas XII',
            default => 'Kelas ' . ($t ?: '-'),
        };
        $tingkatRows = $rows
            ->groupBy(fn($r) => (string) ($r->tingkat_pendidikan_id ?? ''))
            ->map(fn($items, $t) => ['label' => $tingkatLabel($t), 'jp' => (int) $items->sum('jam_mengajar_per_minggu')])
            ->sortKeys()
            ->values();

        $mapelRows = $rows
            ->groupBy(fn($r) => ($r->nama_mata_pelajaran ?: $r->mata_pelajaran_id ?: 'Tanpa mapel'))
            ->map(fn($items, $nama) => ['nama' => (string) $nama, 'jp' => (int) $items->sum('jam_mengajar_per_minggu')])
            ->sortByDesc('jp')
            ->take(10)
            ->values();

        $guruTop = collect($guruRows)->take(12)->values();

        $chartData = [
            'total' => (int) $rows->sum('jam_mengajar_per_minggu'),
            'guru' => [
                'labels' => $guruTop->pluck('nama_guru')->all(),
                'data'   => $guruTop->pluck('total_jp')->map(fn($v) => (int) $v)->all(),
                'status' => $guruTop->pluck('status')->all(),
            ],
            'statusGuru' => [
                'labels' => ['Kelebihan (>40 JP)', 'Ideal (24–40 JP)', 'Kekurangan (<24 JP)'],
                'data'   => [
                    (int) $stats['guru_lebih'],
                    max(0, count($guruRows) - (int) $stats['guru_lebih'] - (int) $stats['guru_kurang']),
                    (int) $stats['guru_kurang'],
                ],
            ],
            'linier' => [
                'labels' => ['Linier', 'Tidak Linier'],
                'data'   => [
                    max(0, count($guruRows) - (int) $stats['guru_tidak_linier']),
                    (int) $stats['guru_tidak_linier'],
                ],
            ],
            'tingkat' => [
                'labels' => $tingkatRows->pluck('label')->all(),
                'data'   => $tingkatRows->pluck('jp')->map(fn($v) => (int) $v)->all(),
            ],
            'mapel' => [
                'labels' => $mapelRows->pluck('nama')->all(),
                'data'   => $mapelRows->pluck('jp')->map(fn($v) => (int) $v)->all(),
            ],
        ];

        return compact('stats', 'guruRows', 'pelanggaran', 'tidakLinier', 'chartData');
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
                'r.nama as nama_rombel',
                'r.tingkat_pendidikan_id',
                'r.jurusan_id',
                'r.jurusan_id_str'
            )
            ->get();

        // Total per rombel+mapel (dipakai untuk menandai sel yang melebihi batas).
        $rombelMapelTotal = $rows
            ->groupBy(fn($r) => $r->rombongan_belajar_id . '|' . $r->mata_pelajaran_id)
            ->map(fn($items) => (int) $items->sum('jam_mengajar_per_minggu'));

        // Guru tampil otomatis sesuai urutan DUK (hanya Kepala Sekolah & Guru);
        // bila belum punya baris analisis, tampilkan baris kosong yang bisa diisi.
        $dukList = $this->guruUrutDuk();
        $dukIds = $dukList->pluck('ptk_id')->flip();
        $dukById = $dukList->keyBy('ptk_id');
        $gelarMap = $this->gelarMap();

        $existingRows = $rows->groupBy(fn($r) => ($r->ptk_id ?: '-') . '|' . ($r->mata_pelajaran_id ?? ''))
            ->map(function ($items) use ($batas, $rombelMapelTotal, $dukById, $gelarMap) {
                $first = $items->first();
                $cells = [];
                $over = [];

                foreach ($items as $item) {
                    $cells[$item->rombongan_belajar_id] = (int) $item->jam_mengajar_per_minggu;
                    $max = $item->mata_pelajaran_id
                        ? $batas($item->tingkat_pendidikan_id ?? null, $item->jurusan_id, $item->mata_pelajaran_id, $item->jurusan_id_str ?? null)
                        : 0;
                    $total = $rombelMapelTotal[$item->rombongan_belajar_id . '|' . ($item->mata_pelajaran_id ?? '')] ?? 0;
                    if ($max > 0 && $total > $max) {
                        $over[$item->rombongan_belajar_id] = $max;
                    }
                }

                $duk = $first->ptk_id ? ($dukById[$first->ptk_id] ?? null) : null;
                $nama = $first->nama_guru ?: ($duk->nama ?? 'Belum Ditugaskan');

                return [
                    'ptk_id'              => $first->ptk_id,
                    'nama_guru'           => $this->namaBergelar($nama, $first->ptk_id, $gelarMap),
                    'nip'                 => $duk->nip ?? '',
                    'mata_pelajaran_id'   => $first->mata_pelajaran_id,
                    'nama_mata_pelajaran' => $first->nama_mata_pelajaran,
                    'cells'               => $cells,
                    'over'                => $over,
                    'total'               => array_sum($cells),
                ];
            });

        $plannedByPtk = collect();
        if (\Illuminate\Support\Facades\Schema::hasTable('analisis_mapel_guru')) {
            $plannedByPtk = DB::table('analisis_mapel_guru')->orderBy('id')->get()->groupBy('ptk_id');
        }

        $gridRows = collect();
        $noUrut = 0;
        foreach ($dukList as $guru) {
            $noUrut++;
            $namaGuru = $this->namaBergelar($guru->nama, $guru->ptk_id, $gelarMap);
            $guruRows = $existingRows
                ->filter(fn($r) => $r['ptk_id'] === $guru->ptk_id)
                ->values();

            foreach ($plannedByPtk[$guru->ptk_id] ?? collect() as $plan) {
                $duplikat = $plan->mata_pelajaran_id !== null && $guruRows->contains(
                    fn($r) => ($r['mata_pelajaran_id'] ?? null) === $plan->mata_pelajaran_id
                );
                if ($duplikat) {
                    continue;
                }
                $guruRows->push([
                    'ptk_id'              => $guru->ptk_id,
                    'nama_guru'           => $namaGuru,
                    'nip'                 => $guru->nip ?? '',
                    'plan_id'             => $plan->id,
                    'mata_pelajaran_id'   => $plan->mata_pelajaran_id,
                    'nama_mata_pelajaran' => $plan->nama_mata_pelajaran,
                    'cells'               => [],
                    'over'                => [],
                    'total'               => 0,
                ]);
            }

            if ($guruRows->isEmpty()) {
                $guruRows = collect([[
                    'ptk_id'              => $guru->ptk_id,
                    'nama_guru'           => $namaGuru,
                    'nip'                 => $guru->nip ?? '',
                    'plan_id'             => null,
                    'mata_pelajaran_id'   => null,
                    'nama_mata_pelajaran' => '',
                    'cells'               => [],
                    'over'                => [],
                    'total'               => 0,
                ]]);
            }

            $guruRows = $guruRows
                ->sortBy(fn($r) => in_array($r['mata_pelajaran_id'] ?? '', [null, ''], true) ? '~' : $r['mata_pelajaran_id'])
                ->values();

            $jumlahMapel = $guruRows->count();
            foreach ($guruRows as $idx => $row) {
                $row['no'] = $noUrut;
                $row['kode_mapel'] = $jumlahMapel > 1
                    ? $noUrut . $this->suffixMapel($idx)
                    : (string) $noUrut;
                $row['is_first'] = $idx === 0;
                $row['rowspan'] = $jumlahMapel;
                $gridRows->push($row);
            }
        }
        $existingRows
            ->reject(fn($r) => $r['ptk_id'] && $dukIds->has($r['ptk_id']))
            ->sortBy(fn($r) => ($r['nama_guru'] ?: '') . '|' . ($r['nama_mata_pelajaran'] ?? ''))
            ->each(function ($r) use ($gridRows) {
                $r['no'] = '-';
                $r['kode_mapel'] = '-';
                $r['is_first'] = true;
                $r['rowspan'] = 1;
                $gridRows->push($r);
            });

        $mapelOptions = $this->mapelOpsi();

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

        // Validasi: total jam per rombel+mapel terhadap batas maksimal (bila diatur).
        $pelanggaranGrid = [];
        foreach ($rows->groupBy(fn($r) => $r->rombongan_belajar_id . '|' . ($r->mata_pelajaran_id ?? '')) as $items) {
            $first = $items->first();
            $max = $first->mata_pelajaran_id
                ? $batas($first->tingkat_pendidikan_id ?? null, $first->jurusan_id, $first->mata_pelajaran_id, $first->jurusan_id_str ?? null)
                : 0;
            $total = (int) $items->sum('jam_mengajar_per_minggu');
            if ($max > 0 && $total > $max) {
                $pelanggaranGrid[] = [
                    'nama_rombel'         => $first->nama_rombel ?: '-',
                    'nama_mata_pelajaran' => $first->nama_mata_pelajaran ?: ($first->mata_pelajaran_id ?: '-'),
                    'jam'                 => $total,
                    'max'                 => $max,
                    'selisih'             => $total - $max,
                ];
            }
        }
        usort($pelanggaranGrid, fn($a, $b) => $b['selisih'] <=> $a['selisih']);

        return compact(
            'columns',
            'columnGroups',
            'columnTotals',
            'grandTotal',
            'gridRows',
            'mapelOptions',
            'pelanggaranGrid'
        );
    }

    /**
     * Seluruh guru diurutkan sesuai DUK (Daftar Urut Kepangkatan)
     * memakai logika yang sama dengan menu Kepegawaian → Tab DUK.
     */
    private function guruUrutDuk()
    {
        $ptkPendidik = DB::table('gtk')
            ->whereIn('jenis_ptk_id_str', ['Guru', 'Kepala Sekolah'])
            ->pluck('ptk_id')
            ->flip();

        return app(\App\Services\KepegawaianLaporanService::class)
            ->duk('semua')
            ->filter(fn($g) => filled($g->nama ?? null) && $ptkPendidik->has($g->ptk_id))
            ->values();
    }

    /** Peta gelar depan/belakang GTK dari `gtk_meta` (bila tabel tersedia). */
    private function gelarMap()
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('gtk_meta')) {
            return collect();
        }

        return DB::table('gtk_meta')
            ->get(['ptk_id', 'gelar_depan', 'gelar_belakang'])
            ->keyBy('ptk_id');
    }

    /** Nama guru dengan gelar yang sudah diatur di profil GTK. */
    private function namaBergelar(?string $nama, ?string $ptkId, $gelarMap = null): string
    {
        if (!$ptkId) {
            return (string) $nama;
        }

        $gelarMap ??= $this->gelarMap();
        $meta = $gelarMap[$ptkId] ?? null;

        return \App\Services\GtkMetaService::namaLengkap(
            $nama,
            $meta->gelar_depan ?? null,
            $meta->gelar_belakang ?? null
        );
    }

    /** Sufiks kode mapel: A..Z, lalu AA, AB, dst. */
    private function suffixMapel(int $index): string
    {
        $suffix = '';
        $n = $index;
        do {
            $suffix = chr(65 + ($n % 26)) . $suffix;
            $n = intdiv($n, 26) - 1;
        } while ($n >= 0);

        return $suffix;
    }
    /**
     * Data tab Referensi: kelompok mapel + daftar mapel.
     */
    private function referensiPayload(): array
    {
        $kelompok = DB::table('referensi_kelompok_mapel')->orderBy('urutan')->orderBy('kode')->get();
        $namaById = $kelompok->pluck('nama', 'id');

        $kelompokList = $kelompok->map(fn($k) => [
            'id'        => $k->id,
            'kode'      => $k->kode,
            'nama'      => $k->nama,
            'urutan'    => (int) $k->urutan,
        ])->values();

        $mapelRefList = DB::table('referensi_mapel')->orderBy('urutan')->orderBy('nama')->get()
            ->map(fn($m) => [
                'id'                => $m->id,
                'kelompok_id'       => $m->kelompok_id,
                'kelompok'          => $namaById[$m->kelompok_id] ?? '-',
                'nama'              => $m->nama,
                'nama_lokal'        => $m->nama_lokal,
                'mata_pelajaran_id' => $m->mata_pelajaran_id,
                'urutan'            => (int) $m->urutan,
            ])->values();

        return compact('kelompokList', 'mapelRefList');
    }

    /**
     * Opsi mapel untuk Input Analisis, diambil dari Referensi mapel.
     * Memakai nama mapel lokal bila diisi, selain itu nama mapel asli.
     */
    private function mapelOpsi()
    {
        return DB::table('referensi_mapel')
            ->orderBy('urutan')
            ->orderBy('nama')
            ->get(['id', 'mata_pelajaran_id', 'nama', 'nama_lokal'])
            ->map(function ($m) {
                $lokal = trim((string) ($m->nama_lokal ?? ''));

                return (object) [
                    'id'                => $m->id,
                    'mata_pelajaran_id' => $m->mata_pelajaran_id,
                    'nama'              => $lokal !== '' ? $lokal : (string) $m->nama,
                    'nama_asli'         => $m->nama,
                ];
            })
            ->values();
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
     * Peta batas jam maksimal per minggu (diatur manual).
     * Urutan: exact (tingkat+jurusan+mapel) → umum (tingkat+mapel).
     */
    private function batasLookup(): \Closure
    {
        $exact = [];
        $umum = [];

        foreach (AnalisisJamMaksimal::get() as $row) {
            $key = $row->tingkat_pendidikan_id . '|' . $row->mata_pelajaran_id;
            if ($row->jurusan_id) {
                $exact[$key . '|' . $row->jurusan_id] = (int) $row->jam_maksimal;
            } else {
                $umum[$key] = (int) $row->jam_maksimal;
            }
        }

        return function (?string $tingkat, ?string $jurusan, ?string $mapel, ?string $namaJurusan = null) use ($exact, $umum): int {
            $key = (string) $tingkat . '|' . (string) $mapel;

            // Urutan prioritas: kompetensi keahlian → program keahlian → id mentah.
            $candidates = [];
            $namaJurusan = trim((string) $namaJurusan);
            if ($namaJurusan !== '') {
                $candidates[] = $namaJurusan;
                $program = ProgramKeahlian::resolve($namaJurusan);
                if ($program !== '') {
                    $candidates[] = $program;
                }
            }
            if ($jurusan) {
                $programId = ProgramKeahlian::programOfId((string) $jurusan);
                if ($programId !== '') {
                    $candidates[] = $programId;
                }
                $candidates[] = (string) $jurusan;
            }
            $candidates = array_values(array_unique($candidates));

            foreach ($candidates as $j) {
                if (isset($exact[$key . '|' . $j])) {
                    return (int) $exact[$key . '|' . $j];
                }
            }

            return (int) ($umum[$key] ?? 0);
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
