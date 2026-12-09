<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ChecksAuthenticatedSession;
use App\Models\Ekskul;
use App\Models\EkskulAnggota;
use App\Models\RolePermission;
use App\Support\EkskulJenis;
use App\Support\Table;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Modul Ekstrakurikuler (kebutuhan Dapodik).
 *
 * - Admin: melihat & mengelola seluruh ekskul (termasuk pembina luar sekolah
 *   yang diinput manual).
 * - Pembina (tugas tambahan PEMBINA_EKSKUL): hanya mengelola ekskul miliknya.
 */
class EkskulController extends Controller
{
    use ChecksAuthenticatedSession;

    private const PERMISSION = 'menu_ekskul';

    private const SORTABLE = ['nama_ekskul', 'jenis', 'pembina_nama', 'jam_per_minggu', 'is_active'];

    // ---------------------------------------------------------------------
    // Halaman utama
    // ---------------------------------------------------------------------

    public function index(Request $request)
    {
        if ($res = $this->checkAuth()) {
            return $res;
        }

        $user = $this->sessionUser();
        $role = $this->sessionRole();

        if (!RolePermission::canAccess($user ?: $role, self::PERMISSION, 'read')) {
            return redirect()->route('dashboard.' . ($role ?: 'admin'))
                ->with('error', 'Akses modul Ekstrakurikuler dinonaktifkan oleh Administrator.');
        }

        $q = trim((string) $request->get('q', ''));
        $jenis = trim((string) $request->get('jenis', ''));
        $perPage = (int) $request->get('perPage', 25);
        if (!in_array($perPage, [10, 15, 25, 50, 100], true)) {
            $perPage = 25;
        }
        $sort = in_array($request->get('sort'), self::SORTABLE, true) ? $request->get('sort') : 'nama_ekskul';
        $sortDir = $request->get('sort_dir', 'asc') === 'desc' ? 'desc' : 'asc';

        $query = Ekskul::forUser($user)->withCount('anggota');

        if ($q !== '') {
            $query->where(function ($w) use ($q) {
                $w->where('nama_ekskul', 'like', "%{$q}%")
                    ->orWhere('jenis', 'like', "%{$q}%")
                    ->orWhere('pembina_nama', 'like', "%{$q}%")
                    ->orWhere('nomor_sk', 'like', "%{$q}%");
            });
        }
        if ($jenis !== '') {
            $query->where('jenis', $jenis);
        }

        $list = $query->orderBy($sort, $sortDir)->paginate($perPage)->withQueryString();

        // Statistik mengikuti cakupan akses pengguna.
        $statQuery = Ekskul::forUser($user);
        $stats = [
            'total' => (clone $statQuery)->count(),
            'aktif' => (clone $statQuery)->where('is_active', true)->count(),
            'pembina' => (clone $statQuery)->whereNotNull('pembina_nama')->where('pembina_nama', '<>', '')->distinct()->count('pembina_nama'),
            'anggota' => (int) DB::table('ekskul_anggota')
                ->whereIn('ekskul_id', (clone $statQuery)->select('id'))
                ->count(),
        ];

        $ruangList = Table::exists('sarpras_ruang')
            ? DB::table('sarpras_ruang')->orderBy('gedung')->orderBy('nama_ruang')
                ->get(['id', 'nama_ruang', 'gedung'])
            : collect();

        $ruangNames = $ruangList->keyBy('id');

        return view('dashboard.ekskul', [
            'list' => $list,
            'stats' => $stats,
            'jenisList' => EkskulJenis::list(),
            'ruangList' => $ruangList,
            'ruangNames' => $ruangNames,
            'q' => $q,
            'jenis' => $jenis,
            'perPage' => $perPage,
            'sort' => $sort,
            'sortDir' => $sortDir,
            'isAdmin' => $role === 'admin',
            'canRombel' => RolePermission::canAccess($user ?: $role, 'menu_rombel', 'read'),
            'canCreate' => RolePermission::canAccess($user ?: $role, self::PERMISSION, 'create'),
            'canRead' => true,
            'canUpdate' => RolePermission::canAccess($user ?: $role, self::PERMISSION, 'update'),
            'canDelete' => RolePermission::canAccess($user ?: $role, self::PERMISSION, 'delete'),
            'selfName' => is_array($user) ? ($user['nama'] ?? ($user['name'] ?? '')) : ($user->nama ?? ($user->name ?? '')),
        ]);
    }

    /** Halaman Anggota: daftar anggota seluruh ekskul yang boleh diakses pengguna. */
    public function anggota(Request $request)
    {
        if ($res = $this->checkAuth()) {
            return $res;
        }

        $user = $this->sessionUser();
        $role = $this->sessionRole();

        if (!RolePermission::canAccess($user ?: $role, self::PERMISSION, 'read')) {
            return redirect()->route('dashboard.' . ($role ?: 'admin'))
                ->with('error', 'Akses modul Ekstrakurikuler dinonaktifkan oleh Administrator.');
        }

        $q = trim((string) $request->get('q', ''));
        $ekskulId = (int) $request->get('ekskul_id', 0);
        $perPage = (int) $request->get('perPage', 25);
        if (!in_array($perPage, [10, 15, 25, 50, 100], true)) {
            $perPage = 25;
        }

        $ekskulQuery = Ekskul::forUser($user)->orderBy('nama_ekskul');
        $ekskulList = $ekskulQuery->get(['id', 'nama_ekskul']);

        $query = DB::table('ekskul_anggota as ea')
            ->join('ekskul as e', 'ea.ekskul_id', '=', 'e.id')
            ->leftJoin('peserta_didik as pd', 'ea.peserta_didik_id', '=', 'pd.peserta_didik_id')
            ->whereIn('ea.ekskul_id', $ekskulList->pluck('id'))
            ->select(
                'ea.id',
                'e.nama_ekskul',
                'e.jenis',
                'pd.nama',
                'pd.nisn',
                'pd.nipd',
                'pd.nama_rombel'
            )
            ->orderBy('e.nama_ekskul')
            ->orderBy('pd.nama');

        if ($ekskulId > 0) {
            $query->where('ea.ekskul_id', $ekskulId);
        }
        if ($q !== '') {
            $query->where(function ($w) use ($q) {
                $w->where('pd.nama', 'like', "%{$q}%")
                    ->orWhere('pd.nisn', 'like', "%{$q}%")
                    ->orWhere('pd.nipd', 'like', "%{$q}%")
                    ->orWhere('e.nama_ekskul', 'like', "%{$q}%");
            });
        }

        $list = $query->paginate($perPage)->withQueryString();

        $stats = [
            'anggota' => (int) DB::table('ekskul_anggota')->whereIn('ekskul_id', $ekskulList->pluck('id'))->count(),
            'ekskul' => $ekskulList->count(),
            'kelas' => (int) DB::table('ekskul_anggota as ea')
                ->join('peserta_didik as pd', 'ea.peserta_didik_id', '=', 'pd.peserta_didik_id')
                ->whereIn('ea.ekskul_id', $ekskulList->pluck('id'))
                ->distinct()->count('pd.nama_rombel'),
            'pembina' => (int) Ekskul::forUser($user)->whereNotNull('pembina_nama')->where('pembina_nama', '<>', '')
                ->distinct()->count('pembina_nama'),
        ];

        return view('dashboard.ekskul-anggota', [
            'ekskulList' => $ekskulList,
            'list' => $list,
            'stats' => $stats,
            'q' => $q,
            'ekskulId' => $ekskulId,
            'perPage' => $perPage,
            'canRombel' => RolePermission::canAccess($user ?: $role, 'menu_rombel', 'read'),
        ]);
    }

    // ---------------------------------------------------------------------
    // CRUD
    // ---------------------------------------------------------------------

    public function store(Request $request)
    {
        if ($res = $this->checkAuth()) {
            return $res;
        }
        if (!$this->can('create')) {
            return $this->deny($request, 'menambah');
        }

        $data = $this->validated($request);
        $user = $this->sessionUser();
        $role = $this->sessionRole();
        [$uid, $ptkId] = $this->identity($user);

        $data = $this->resolvePembina($data, $role, $user, $uid, $ptkId);
        $data['created_by'] = $uid;

        $ekskul = Ekskul::create($data);

        return $this->ok($request, "Ekstrakurikuler \"{$ekskul->nama_ekskul}\" berhasil disimpan.", $ekskul);
    }

    public function update(Request $request, $id)
    {
        if ($res = $this->checkAuth()) {
            return $res;
        }
        if (!$this->can('update')) {
            return $this->deny($request, 'mengubah');
        }

        $ekskul = $this->findOwned($id);
        if (!$ekskul) {
            return $this->deny($request, 'mengubah');
        }

        $data = $this->validated($request);
        $user = $this->sessionUser();
        $role = $this->sessionRole();
        [$uid, $ptkId] = $this->identity($user);

        $data = $this->resolvePembina($data, $role, $user, $uid, $ptkId);

        $ekskul->update($data);

        return $this->ok($request, "Ekstrakurikuler \"{$ekskul->nama_ekskul}\" berhasil diperbarui.", $ekskul);
    }

    public function destroy(Request $request, $id)
    {
        if ($res = $this->checkAuth()) {
            return $res;
        }
        if (!$this->can('delete')) {
            return $this->deny($request, 'menghapus');
        }

        $ekskul = $this->findOwned($id);
        if (!$ekskul) {
            return $this->deny($request, 'menghapus');
        }

        $nama = $ekskul->nama_ekskul;
        $ekskul->delete();

        return $this->ok($request, "Ekstrakurikuler \"{$nama}\" berhasil dihapus.");
    }

    /** Detail JSON (untuk modal kelola anggota). */
    public function show(Request $request, $id)
    {
        if ($res = $this->checkAuth()) {
            return $res;
        }
        if (!$this->can('read')) {
            return response()->json(['status' => 'error', 'message' => 'Akses ditolak.'], 403);
        }

        $ekskul = $this->findOwned($id);
        if (!$ekskul) {
            return response()->json(['status' => 'error', 'message' => 'Data tidak ditemukan.'], 404);
        }

        $anggota = DB::table('ekskul_anggota as ea')
            ->leftJoin('peserta_didik as pd', 'ea.peserta_didik_id', '=', 'pd.peserta_didik_id')
            ->where('ea.ekskul_id', $ekskul->id)
            ->orderBy('pd.nama')
            ->get([
                'ea.id',
                'ea.peserta_didik_id',
                'ea.nomor_anggota',
                'ea.status',
                'pd.nama',
                'pd.nisn',
                'pd.nipd',
                'pd.nama_rombel',
            ]);

        return response()->json([
            'status' => 'success',
            'ekskul' => [
                'id' => $ekskul->id,
                'nama_ekskul' => $ekskul->nama_ekskul,
                'jenis' => $ekskul->jenis,
                'pembina_nama' => $ekskul->pembina_nama,
            ],
            'anggota' => $anggota,
        ]);
    }

    // ---------------------------------------------------------------------
    // Anggota
    // ---------------------------------------------------------------------

    public function storeAnggota(Request $request, $id)
    {
        if ($res = $this->checkAuth()) {
            return $res;
        }
        if (!$this->can('update')) {
            return $this->deny($request, 'menambah anggota');
        }

        $ekskul = $this->findOwned($id);
        if (!$ekskul) {
            return $this->deny($request, 'menambah anggota');
        }

        $ids = (array) $request->input('peserta_didik_id', []);
        $ids = array_values(array_unique(array_filter(array_map('strval', $ids))));
        if (empty($ids)) {
            return response()->json(['status' => 'error', 'message' => 'Pilih minimal satu peserta didik.'], 422);
        }

        // Hanya simpan id peserta didik yang valid.
        $validIds = DB::table('peserta_didik')->whereIn('peserta_didik_id', $ids)->pluck('peserta_didik_id')->all();
        $existing = DB::table('ekskul_anggota')->where('ekskul_id', $ekskul->id)
            ->whereIn('peserta_didik_id', $validIds)->pluck('peserta_didik_id')->all();
        $toInsert = array_values(array_diff($validIds, $existing));

        $added = 0;
        if (!empty($toInsert)) {
            DB::transaction(function () use ($toInsert, $ekskul, &$added) {
                $now = now();
                $rows = [];
                foreach ($toInsert as $pdId) {
                    $rows[] = [
                        'ekskul_id' => $ekskul->id,
                        'peserta_didik_id' => $pdId,
                        'status' => 'aktif',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
                foreach (array_chunk($rows, 200) as $chunk) {
                    DB::table('ekskul_anggota')->insert($chunk);
                }
                $added = count($rows);
            });
        }

        return response()->json([
            'status' => 'success',
            'message' => $added > 0 ? "{$added} anggota berhasil ditambahkan." : 'Tidak ada anggota baru yang ditambahkan.',
        ]);
    }

    public function destroyAnggota(Request $request, $id, $anggotaId)
    {
        if ($res = $this->checkAuth()) {
            return $res;
        }
        if (!$this->can('update')) {
            return $this->deny($request, 'menghapus anggota');
        }

        $ekskul = $this->findOwned($id);
        if (!$ekskul) {
            return $this->deny($request, 'menghapus anggota');
        }

        $deleted = DB::table('ekskul_anggota')
            ->where('id', $anggotaId)
            ->where('ekskul_id', $ekskul->id)
            ->delete();

        return response()->json([
            'status' => $deleted ? 'success' : 'error',
            'message' => $deleted ? 'Anggota berhasil dihapus.' : 'Anggota tidak ditemukan.',
        ]);
    }

    // ---------------------------------------------------------------------
    // Pencarian pembina (pengguna dengan tugas tambahan PEMBINA_EKSKUL)
    // ---------------------------------------------------------------------

    public function searchPembina(Request $request)
    {
        if ($res = $this->checkAuth()) {
            return $res;
        }
        if (!$this->can('read')) {
            return response()->json([]);
        }

        $q = trim((string) $request->get('q', ''));
        $id = $request->get('id');

        if (!$id && mb_strlen($q) < 2) {
            return response()->json([]);
        }

        if (!Table::exists('ptk_tugas_tambahan') || !Table::exists('ref_tugas_tambahan')) {
            return response()->json([]);
        }

        $duties = DB::table('ptk_tugas_tambahan as ptt')
            ->join('ref_tugas_tambahan as rtt', 'ptt.tugas_tambahan_id', '=', 'rtt.id')
            ->where('rtt.kode', 'PEMBINA_EKSKUL')
            ->where('ptt.is_active', true)
            ->select('ptt.user_id', 'ptt.ptk_id')
            ->get();

        $uids = [];
        $ptks = [];
        foreach ($duties as $d) {
            if (!empty($d->user_id)) {
                $uids[] = $d->user_id;
            }
            if (!empty($d->ptk_id)) {
                $ptks[] = $d->ptk_id;
            }
        }
        if (empty($uids) && empty($ptks)) {
            return response()->json([]);
        }

        $users = DB::table('pengguna')
            ->where(function ($w) use ($uids, $ptks) {
                if (!empty($uids)) {
                    $w->whereIn('pengguna_id', $uids);
                }
                if (!empty($ptks)) {
                    $w->orWhereIn('ptk_id', $ptks);
                }
            })
            ->when($id, fn($w) => $w->where('pengguna_id', $id))
            ->when(!$id && $q !== '', fn($w) => $w->where('nama', 'like', "%{$q}%"))
            ->orderBy('nama')
            ->limit(20)
            ->get(['pengguna_id', 'nama', 'ptk_id', 'peran_id_str']);

        return response()->json($users->map(fn($u) => [
            'id' => $u->pengguna_id,
            'nama' => $u->nama,
            'identifier' => 'Pembina Ekstrakurikuler',
            'context' => $u->peran_id_str ?: 'Pengguna',
            'type' => 'pembina',
        ])->values());
    }

    // ---------------------------------------------------------------------
    // Helper
    // ---------------------------------------------------------------------

    private function can(string $action): bool
    {
        $user = $this->sessionUser();
        $role = $this->sessionRole();

        return RolePermission::canAccess($user ?: $role, self::PERMISSION, $action);
    }

    /** @return array{0: ?string, 1: ?string} [pengguna_id, ptk_id] */
    private function identity(mixed $user): array
    {
        $uid = is_array($user) ? ($user['id'] ?? ($user['pengguna_id'] ?? null)) : ($user->id ?? ($user->pengguna_id ?? null));
        $ptkId = is_array($user) ? ($user['ptk_id'] ?? null) : ($user->ptk_id ?? null);

        return [$uid ? (string) $uid : null, $ptkId ? (string) $ptkId : null];
    }

    /** Ambil ekskul bila berada dalam wewenang pengguna. */
    private function findOwned($id): ?Ekskul
    {
        return Ekskul::forUser($this->sessionUser())->where('id', $id)->first();
    }

    private function validated(Request $request): array
    {
        $rules = [
            'nama_ekskul' => 'required|string|max:190',
            'jenis' => 'required|string|max:100',
            'pembina_user_id' => 'nullable|string|max:50',
            'pembina_nama' => 'nullable|string|max:190|required_without:pembina_user_id',
            'prasarana_ruang_id' => 'nullable|integer',
            'nomor_sk' => 'nullable|string|max:100',
            'tanggal_sk' => 'nullable|date',
            'jam_per_minggu' => 'nullable|integer|min:0|max:200',
            'keterangan' => 'nullable|string',
            'is_active' => 'nullable|boolean',
        ];

        $data = $request->validate($rules);

        if (!EkskulJenis::isValid($data['jenis'] ?? null)) {
            abort(422, 'Jenis ekstrakurikuler tidak valid.');
        }

        if (!empty($data['prasarana_ruang_id'])) {
            $exists = Table::exists('sarpras_ruang')
                && DB::table('sarpras_ruang')->where('id', $data['prasarana_ruang_id'])->exists();
            if (!$exists) {
                $data['prasarana_ruang_id'] = null;
            }
        }

        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }

    /** Tentukan pembina: pembina selalu dirinya sendiri; admin bebas / manual. */
    private function resolvePembina(array $data, string $role, mixed $user, ?string $uid, ?string $ptkId): array
    {
        if ($role !== 'admin') {
            $data['pembina_user_id'] = $uid;
            $data['pembina_ptk_id'] = $ptkId;
            $data['pembina_nama'] = is_array($user) ? ($user['nama'] ?? ($user['name'] ?? '')) : ($user->nama ?? ($user->name ?? ''));

            return $data;
        }

        $data['pembina_ptk_id'] = null;
        if (!empty($data['pembina_user_id'])) {
            $pembina = DB::table('pengguna')->where('pengguna_id', $data['pembina_user_id'])->first();
            if ($pembina) {
                $data['pembina_ptk_id'] = $pembina->ptk_id ?: null;
                if (empty($data['pembina_nama'])) {
                    $data['pembina_nama'] = $pembina->nama;
                }
            } else {
                $data['pembina_user_id'] = null;
            }
        }

        return $data;
    }

    private function ok(Request $request, string $message, $data = null)
    {
        if ($request->expectsJson()) {
            return response()->json(['status' => 'success', 'message' => $message, 'data' => $data]);
        }

        return back()->with('success', $message);
    }

    private function deny(Request $request, string $action)
    {
        $message = "Akses ditolak: Anda tidak berhak {$action} data ekstrakurikuler ini.";

        if ($request->expectsJson()) {
            return response()->json(['status' => 'error', 'message' => $message], 403);
        }

        return back()->with('error', $message);
    }
}
