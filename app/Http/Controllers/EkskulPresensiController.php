<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ChecksAuthenticatedSession;
use App\Models\Ekskul;
use App\Models\EkskulPertemuan;
use App\Models\RolePermission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Presensi & Jurnal Ekstrakurikuler.
 *
 * Pembina mencatat kehadiran anggota per pertemuan lalu mengisi jurnal
 * (materi/uraian). Admin dapat melihat & mengelola seluruh ekskul.
 */
class EkskulPresensiController extends Controller
{
    use ChecksAuthenticatedSession;

    private const PERMISSION = 'menu_ekskul';

    private const STATUSES = ['H', 'I', 'S', 'A'];

    // ---------------------------------------------------------------------
    // Halaman presensi & jurnal per ekskul
    // ---------------------------------------------------------------------

    public function index(Request $request, $id)
    {
        if ($res = $this->checkAuth()) {
            return $res;
        }
        if (!$this->can('read')) {
            return $this->backDenied('melihat presensi');
        }

        $ekskul = $this->findOwned($id);
        if (!$ekskul) {
            return $this->backDenied('melihat presensi');
        }

        $perPage = (int) $request->get('perPage', 10);
        if (!in_array($perPage, [10, 15, 25, 50, 100], true)) {
            $perPage = 10;
        }

        $pertemuan = EkskulPertemuan::where('ekskul_id', $ekskul->id)
            ->orderByDesc('tanggal')
            ->orderByDesc('pertemuan_ke')
            ->paginate($perPage)
            ->withQueryString();

        // Rekap kehadiran per pertemuan untuk halaman ini.
        $ids = $pertemuan->pluck('id')->all();
        $rekap = collect();
        if (!empty($ids)) {
            $rekap = DB::table('ekskul_presensi')
                ->whereIn('pertemuan_id', $ids)
                ->select('pertemuan_id', 'status', DB::raw('COUNT(*) as jumlah'))
                ->groupBy('pertemuan_id', 'status')
                ->get()
                ->groupBy('pertemuan_id')
                ->map(fn($rows) => $rows->pluck('jumlah', 'status'));
        }

        $anggota = $this->anggotaList($ekskul->id);

        $stats = [
            'anggota' => $anggota->count(),
            'pertemuan' => EkskulPertemuan::where('ekskul_id', $ekskul->id)->count(),
            'hadir' => DB::table('ekskul_presensi')->where('ekskul_id', $ekskul->id)->where('status', 'H')->count(),
            'alpa' => DB::table('ekskul_presensi')->where('ekskul_id', $ekskul->id)->where('status', 'A')->count(),
        ];

        $nextPertemuan = (int) (EkskulPertemuan::where('ekskul_id', $ekskul->id)->max('pertemuan_ke') ?? 0) + 1;

        return view('dashboard.ekskul-presensi', [
            'ekskul' => $ekskul,
            'pertemuan' => $pertemuan,
            'rekap' => $rekap,
            'anggota' => $anggota,
            'stats' => $stats,
            'nextPertemuan' => $nextPertemuan,
            'perPage' => $perPage,
            'canCreate' => $this->can('create'),
            'canUpdate' => $this->can('update'),
            'canDelete' => $this->can('delete'),
        ]);
    }

    // ---------------------------------------------------------------------
    // CRUD pertemuan (+ presensi + jurnal)
    // ---------------------------------------------------------------------

    public function store(Request $request, $id)
    {
        if ($res = $this->checkAuth()) {
            return $res;
        }
        if (!$this->can('create')) {
            return $this->deny($request, 'menambah presensi');
        }

        $ekskul = $this->findOwned($id);
        if (!$ekskul) {
            return $this->deny($request, 'menambah presensi');
        }

        $data = $this->validated($request);
        $data['ekskul_id'] = $ekskul->id;
        $data['created_by'] = $this->identity($this->sessionUser())[0];

        DB::transaction(function () use ($data, $ekskul, $request) {
            $pertemuan = EkskulPertemuan::create([
                'ekskul_id' => $ekskul->id,
                'pertemuan_ke' => $data['pertemuan_ke'] ?? null,
                'tanggal' => $data['tanggal'],
                'jam_mulai' => $data['jam_mulai'] ?? null,
                'jam_selesai' => $data['jam_selesai'] ?? null,
                'materi' => $data['materi'],
                'uraian' => $data['uraian'] ?? null,
                'catatan' => $data['catatan'] ?? null,
                'created_by' => $data['created_by'],
            ]);

            $this->syncPresensi($pertemuan, $ekskul->id, $request);
        });

        return $this->ok($request, 'Presensi & jurnal pertemuan berhasil disimpan.');
    }

    public function update(Request $request, $id, $pertemuanId)
    {
        if ($res = $this->checkAuth()) {
            return $res;
        }
        if (!$this->can('update')) {
            return $this->deny($request, 'mengubah presensi');
        }

        $ekskul = $this->findOwned($id);
        $pertemuan = $ekskul
            ? EkskulPertemuan::where('ekskul_id', $ekskul->id)->where('id', $pertemuanId)->first()
            : null;
        if (!$pertemuan) {
            return $this->deny($request, 'mengubah presensi');
        }

        $data = $this->validated($request);

        DB::transaction(function () use ($pertemuan, $ekskul, $data, $request) {
            $pertemuan->update([
                'pertemuan_ke' => $data['pertemuan_ke'] ?? null,
                'tanggal' => $data['tanggal'],
                'jam_mulai' => $data['jam_mulai'] ?? null,
                'jam_selesai' => $data['jam_selesai'] ?? null,
                'materi' => $data['materi'],
                'uraian' => $data['uraian'] ?? null,
                'catatan' => $data['catatan'] ?? null,
            ]);

            DB::table('ekskul_presensi')->where('pertemuan_id', $pertemuan->id)->delete();
            $this->syncPresensi($pertemuan, $ekskul->id, $request);
        });

        return $this->ok($request, 'Presensi & jurnal pertemuan berhasil diperbarui.');
    }

    public function destroy(Request $request, $id, $pertemuanId)
    {
        if ($res = $this->checkAuth()) {
            return $res;
        }
        if (!$this->can('delete')) {
            return $this->deny($request, 'menghapus presensi');
        }

        $ekskul = $this->findOwned($id);
        $pertemuan = $ekskul
            ? EkskulPertemuan::where('ekskul_id', $ekskul->id)->where('id', $pertemuanId)->first()
            : null;
        if (!$pertemuan) {
            return $this->deny($request, 'menghapus presensi');
        }

        $pertemuan->delete();

        return $this->ok($request, 'Pertemuan berhasil dihapus.');
    }

    /** Detail pertemuan + presensi (JSON, untuk modal edit/detail). */
    public function show(Request $request, $id, $pertemuanId)
    {
        if ($res = $this->checkAuth()) {
            return $res;
        }
        if (!$this->can('read')) {
            return response()->json(['status' => 'error', 'message' => 'Akses ditolak.'], 403);
        }

        $ekskul = $this->findOwned($id);
        $pertemuan = $ekskul
            ? EkskulPertemuan::where('ekskul_id', $ekskul->id)->where('id', $pertemuanId)->first()
            : null;
        if (!$pertemuan) {
            return response()->json(['status' => 'error', 'message' => 'Data tidak ditemukan.'], 404);
        }

        $presensi = DB::table('ekskul_presensi as ep')
            ->leftJoin('peserta_didik as pd', 'ep.peserta_didik_id', '=', 'pd.peserta_didik_id')
            ->where('ep.pertemuan_id', $pertemuan->id)
            ->orderBy('pd.nama')
            ->get([
                'ep.peserta_didik_id',
                'ep.status',
                'ep.keterangan',
                'pd.nama',
                'pd.nisn',
                'pd.nipd',
                'pd.nama_rombel',
            ]);

        return response()->json([
            'status' => 'success',
            'pertemuan' => [
                'id' => $pertemuan->id,
                'pertemuan_ke' => $pertemuan->pertemuan_ke,
                'tanggal' => $pertemuan->tanggal?->format('Y-m-d'),
                'jam_mulai' => $pertemuan->jam_mulai ? substr($pertemuan->jam_mulai, 0, 5) : '',
                'jam_selesai' => $pertemuan->jam_selesai ? substr($pertemuan->jam_selesai, 0, 5) : '',
                'materi' => $pertemuan->materi,
                'uraian' => $pertemuan->uraian,
                'catatan' => $pertemuan->catatan,
            ],
            'presensi' => $presensi,
        ]);
    }

    // ---------------------------------------------------------------------
    // Helper
    // ---------------------------------------------------------------------

    private function validated(Request $request): array
    {
        return $request->validate([
            'tanggal' => 'required|date',
            'pertemuan_ke' => 'nullable|integer|min:1|max:200',
            'jam_mulai' => 'nullable|date_format:H:i',
            'jam_selesai' => 'nullable|date_format:H:i',
            'materi' => 'required|string|max:500',
            'uraian' => 'nullable|string',
            'catatan' => 'nullable|string',
            'presensi' => 'nullable|array',
            'presensi.*' => 'nullable|in:H,I,S,A',
            'keterangan' => 'nullable|array',
        ]);
    }

    /** Simpan baris presensi; hanya untuk anggota ekskul yang valid. */
    private function syncPresensi(EkskulPertemuan $pertemuan, int $ekskulId, Request $request): void
    {
        $statuses = (array) $request->input('presensi', []);
        $keterangan = (array) $request->input('keterangan', []);
        if (empty($statuses)) {
            return;
        }

        $anggotaIds = DB::table('ekskul_anggota')
            ->where('ekskul_id', $ekskulId)
            ->whereIn('peserta_didik_id', array_keys($statuses))
            ->pluck('peserta_didik_id')
            ->all();

        $now = now();
        $rows = [];
        foreach ($anggotaIds as $pdId) {
            $status = strtoupper((string) ($statuses[$pdId] ?? 'H'));
            if (!in_array($status, self::STATUSES, true)) {
                $status = 'H';
            }
            $rows[] = [
                'pertemuan_id' => $pertemuan->id,
                'ekskul_id' => $ekskulId,
                'peserta_didik_id' => $pdId,
                'status' => $status,
                'keterangan' => $keterangan[$pdId] ?? null,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        foreach (array_chunk($rows, 200) as $chunk) {
            DB::table('ekskul_presensi')->insert($chunk);
        }
    }

    private function anggotaList(int $ekskulId)
    {
        return DB::table('ekskul_anggota as ea')
            ->join('peserta_didik as pd', 'ea.peserta_didik_id', '=', 'pd.peserta_didik_id')
            ->where('ea.ekskul_id', $ekskulId)
            ->orderBy('pd.nama')
            ->get(['ea.peserta_didik_id', 'pd.nama', 'pd.nisn', 'pd.nipd', 'pd.nama_rombel']);
    }

    private function can(string $action): bool
    {
        $user = $this->sessionUser();
        $role = $this->sessionRole();

        return RolePermission::canAccess($user ?: $role, self::PERMISSION, $action);
    }

    private function findOwned($id): ?Ekskul
    {
        return Ekskul::forUser($this->sessionUser())->where('id', $id)->first();
    }

    /** @return array{0: ?string, 1: ?string} */
    private function identity(mixed $user): array
    {
        $uid = is_array($user) ? ($user['id'] ?? ($user['pengguna_id'] ?? null)) : ($user->id ?? ($user->pengguna_id ?? null));
        $ptkId = is_array($user) ? ($user['ptk_id'] ?? null) : ($user->ptk_id ?? null);

        return [$uid ? (string) $uid : null, $ptkId ? (string) $ptkId : null];
    }

    private function ok(Request $request, string $message)
    {
        if ($request->expectsJson()) {
            return response()->json(['status' => 'success', 'message' => $message]);
        }

        return back()->with('success', $message);
    }

    private function deny(Request $request, string $action)
    {
        $message = "Akses ditolak: Anda tidak berhak {$action}.";

        if ($request->expectsJson()) {
            return response()->json(['status' => 'error', 'message' => $message], 403);
        }

        return back()->with('error', $message);
    }

    private function backDenied(string $action)
    {
        return redirect()->route('dashboard.ekskul.index')
            ->with('error', "Akses ditolak: Anda tidak berhak {$action}.");
    }
}
