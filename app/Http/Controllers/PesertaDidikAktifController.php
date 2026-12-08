<?php

namespace App\Http\Controllers;

use App\Models\RolePermission;
use App\Services\ImageOptimizerService;
use App\Services\PesertaDidikFotoService;
use App\Services\PesertaDidikImportService;
use App\Services\PesertaDidikQueryService;
use App\Services\GuruPengampuService;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Http\Requests\PesertaDidik\ImportPesertaDidikRequest;

class PesertaDidikAktifController extends Controller
{
    public const SORTABLE = PesertaDidikQueryService::SORTABLE;

    public function __construct(
        protected PesertaDidikQueryService $queryService,
        protected PesertaDidikFotoService $fotoService,
        protected PesertaDidikImportService $importService
    ) {}

    /**
     * Tampilan Utama Manajemen Peserta Didik Aktif.
     */
    public function index(Request $request)
    {
        $user = session('user');
        if (!$user) return redirect()->route('login');
        $role = is_array($user) ? ($user['role'] ?? '') : ($user->role ?? '');

        $isKoordinator = ($role === 'peserta_didik') && RolePermission::isKoordinator($user);
        $isGuruBiasa = ($role === 'guru' && !RolePermission::isWaliKelasOrAdmin($user));
        $hasMenuAccess = RolePermission::canAccess($user, 'menu_peserta_didik_aktif') || RolePermission::canAccess($user, 'menu_wali_kelas_aktif')
            || ($isGuruBiasa && RolePermission::canAccess($user, 'menu_presensi_peserta_didik'));

        if (($role === 'peserta_didik' && !$isKoordinator) || !$hasMenuAccess) {
            return redirect()->route('dashboard.' . ($role ?: 'peserta_didik'))->with('error', 'Akses ke menu Peserta Didik Aktif dinonaktifkan.');
        }

        $data = $this->queryService->getIndexData($request, $user);

        return view('dashboard.peserta-didik-aktif', $data);
    }

    /**
     * Detail peserta didik via JSON untuk modal.
     */
    public function show(Request $request, string|int $id)
    {
        $user = session('user');
        if (!$user) return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 401);
        $role = is_array($user) ? ($user['role'] ?? '') : ($user->role ?? '');
        if ($role !== 'admin') {
            $ptkId = is_array($user) ? ($user['ptk_id'] ?? null) : ($user->ptk_id ?? null);
            $konteks = ($role === 'guru' && $ptkId && !RolePermission::isWaliKelasOrAdmin($user))
                ? GuruPengampuService::konteks($ptkId) : null;
            if ($konteks === null) {
                return response()->json(['status' => 'error', 'message' => 'Hanya Administrator yang memiliki wewenang melihat data lengkap peserta didik.'], 403);
            }
            $pd = DB::table('peserta_didik')->where('peserta_didik_id', $id)
                ->select('rombongan_belajar_id', 'nama_rombel')->first();
            $rombelIds = $konteks['rombelIds'] ?: ['__none__'];
            $rombelNames = $konteks['rombelNames'] ?: ['__none__'];
            if (!$pd || (!in_array($pd->rombongan_belajar_id, $rombelIds, true) && !in_array($pd->nama_rombel, $rombelNames, true))) {
                return response()->json(['status' => 'error', 'message' => 'Peserta didik bukan anggota kelas yang Anda ajar.'], 403);
            }
        }

        $data = $this->queryService->getShowData($id);
        if (!$data) {
            return response()->json(['status' => 'error', 'message' => 'Peserta Didik tidak ditemukan'], 404);
        }

        return response()->json($data);
    }

    /**
     * Unggah dan auto-kompresi pasfoto peserta didik (khusus format PNG).
     */
    public function uploadFoto(Request $request, ImageOptimizerService $optimizer)
    {
        $user = session('user');
        if (!$user) return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 401);
        $role = is_array($user) ? ($user['role'] ?? '') : ($user->role ?? '');
        $canUpdate = RolePermission::canAccess($user, 'menu_peserta_didik_aktif', 'update') || RolePermission::canAccess($user, 'menu_wali_kelas_aktif', 'update');
        $canCreate = RolePermission::canAccess($user, 'menu_peserta_didik_aktif', 'create') || RolePermission::canAccess($user, 'menu_wali_kelas_aktif', 'create');
        $isAdmin = ($role === 'admin');
        $isWaliOrAdmin = RolePermission::isWaliKelasOrAdmin($user);

        if ((!$canUpdate && !$canCreate) && !$isAdmin && !$isWaliOrAdmin) {
            return response()->json([
                'status' => 'error',
                'message' => 'Akses ditolak: Anda tidak memiliki wewenang untuk mengunggah pasfoto peserta didik.'
            ], 403);
        }

        $request->validate([
            'peserta_didik_id' => 'required|string|max:50',
            'foto' => 'required|file|mimes:png|max:5120',
        ], [
            'peserta_didik_id.required' => 'ID peserta didik wajib disertakan.',
            'foto.required' => 'File foto wajib diunggah.',
            'foto.mimes' => 'Format foto harus berupa PNG (.png) untuk kebutuhan kartu pelajar digital.',
            'foto.max' => 'Ukuran file foto maksimal adalah 5 MB.',
        ]);

        $res = $this->fotoService->uploadFoto($request, $optimizer, $user);

        return response()->json($res, $res['status_code'] ?? 200);
    }

    /**
     * Hapus pasfoto peserta didik.
     */
    public function deleteFoto(Request $request, string|int $id, ImageOptimizerService $optimizer)
    {
        $user = session('user');
        if (!$user) return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 401);
        $role = is_array($user) ? ($user['role'] ?? '') : ($user->role ?? '');
        $canDelete = RolePermission::canAccess($user, 'menu_peserta_didik_aktif', 'delete') || RolePermission::canAccess($user, 'menu_wali_kelas_aktif', 'delete');
        $isAdmin = ($role === 'admin');
        $isWaliOrAdmin = RolePermission::isWaliKelasOrAdmin($user);

        if (!$canDelete && !$isAdmin && !$isWaliOrAdmin) {
            return response()->json([
                'status' => 'error',
                'message' => 'Akses ditolak: Anda tidak memiliki wewenang untuk menghapus pasfoto peserta didik.'
            ], 403);
        }

        $res = $this->fotoService->deleteFoto($id, $optimizer, $user);

        return response()->json($res, $res['status_code'] ?? 200);
    }

    /**
     * Unduh berkas fisik pasfoto peserta didik.
     */
    public function downloadFoto(Request $request, string|int $id)
    {
        $user = session('user');
        if (!$user) return redirect()->route('login');
        $canRead = RolePermission::canAccess($user, 'menu_peserta_didik_aktif', 'read')
            || RolePermission::canAccess($user, 'menu_wali_kelas_aktif', 'read');
        $role = is_array($user) ? ($user['role'] ?? '') : ($user->role ?? '');
        $isWaliOrAdmin = RolePermission::isWaliKelasOrAdmin($user);

        if (!$canRead && $role !== 'admin' && !$isWaliOrAdmin) {
            abort(403, 'Akses ditolak: Anda tidak memiliki wewenang untuk mengunduh pasfoto peserta didik.');
        }

        return $this->fotoService->downloadFoto($id, $user);
    }

    /**
     * Unduh masal pasfoto peserta didik yang tersedia sebagai arsip ZIP.
     */
    public function bulkDownloadFoto(Request $request)
    {
        $user = session('user');
        if (!$user) return redirect()->route('login');
        $canRead = RolePermission::canAccess($user, 'menu_peserta_didik_aktif', 'read')
            || RolePermission::canAccess($user, 'menu_wali_kelas_aktif', 'read');
        $role = is_array($user) ? ($user['role'] ?? '') : ($user->role ?? '');
        $isWaliOrAdmin = RolePermission::isWaliKelasOrAdmin($user);

        if (!$canRead && $role !== 'admin' && !$isWaliOrAdmin) {
            abort(403, 'Akses ditolak: Anda tidak memiliki wewenang untuk mengunduh pasfoto peserta didik.');
        }

        return $this->fotoService->bulkDownloadFoto($request, $user);
    }

    /**
     * Dapatkan daftar anggota rombel untuk modal batch photo.
     */
    public function getRombelMembers(Request $request)
    {
        $user = session('user');
        if (!$user) return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 401);
        $role = is_array($user) ? ($user['role'] ?? '') : ($user->role ?? '');
        if ($role !== 'admin') {
            return response()->json([
                'status' => 'error',
                'message' => 'Akses ditolak: Hanya Administrator yang diizinkan mengakses data rombel kelas di menu Manajemen Data.'
            ], 403);
        }

        $rombelName = trim($request->get('rombel', ''));
        if (!$rombelName) {
            return response()->json(['status' => 'error', 'message' => 'Rombel kelas wajib dipilih.'], 422);
        }

        $res = $this->queryService->getRombelMembers($rombelName);

        return response()->json($res, $res['status_code'] ?? 200);
    }

    /**
     * Menerima upload foto masal atau satu per satu secara batch dari antrean async klien.
     */
    public function bulkUploadFoto(Request $request, ImageOptimizerService $optimizer)
    {
        $user = session('user');
        if (!$user) return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 401);
        $role = is_array($user) ? ($user['role'] ?? '') : ($user->role ?? '');
        $canUpdate = RolePermission::canAccess($user, 'menu_peserta_didik_aktif', 'update') || RolePermission::canAccess($user, 'menu_wali_kelas_aktif', 'update');
        $canCreate = RolePermission::canAccess($user, 'menu_peserta_didik_aktif', 'create') || RolePermission::canAccess($user, 'menu_wali_kelas_aktif', 'create');
        $isAdmin = ($role === 'admin');
        $isWaliOrAdmin = RolePermission::isWaliKelasOrAdmin($user);

        if ((!$canUpdate && !$canCreate) && !$isAdmin && !$isWaliOrAdmin) {
            return response()->json([
                'status' => 'error',
                'message' => 'Akses ditolak: Anda tidak memiliki wewenang untuk mengunggah pasfoto masal.'
            ], 403);
        }

        $res = $this->fotoService->bulkUploadFoto($request, $optimizer, $user);

        return response()->json($res, $res['status_code'] ?? 200);
    }

    /**
     * Reset password akun peserta didik ke default (NISN).
     */
    public function resetPassword(Request $request)
    {
        $user = session('user');
        if (!$user) return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 401);

        $canAccessUpdate = RolePermission::canAccess($user, 'menu_peserta_didik_aktif', 'update')
            || RolePermission::canAccess($user, 'menu_wali_kelas_aktif', 'update')
            || RolePermission::isWaliKelasOrAdmin($user);

        if (!$canAccessUpdate) {
            return response()->json([
                'status' => 'error',
                'message' => 'Akses ditolak: Anda tidak memiliki wewenang untuk mereset password akun peserta didik.',
            ], 403);
        }

        $pdId = $request->input('peserta_didik_id');
        if (!$pdId) {
            return response()->json(['status' => 'error', 'message' => 'ID Peserta Didik wajib disertakan.'], 400);
        }

        $res = $this->queryService->resetPassword($pdId);

        return response()->json($res, $res['status_code'] ?? 200);
    }

    /**
     * Reset status konfirmasi identitas peserta didik ke posisi awal
     * ('belum_konfirmasi') tanpa menghapus riwayat usulan perubahan.
     */
    public function resetKonfirmasi(Request $request)
    {
        $user = session('user');
        if (!$user) return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 401);

        $canAccessUpdate = RolePermission::canAccess($user, 'menu_peserta_didik_aktif', 'update')
            || RolePermission::canAccess($user, 'menu_wali_kelas_aktif', 'update')
            || RolePermission::isWaliKelasOrAdmin($user);

        if (!$canAccessUpdate) {
            return response()->json([
                'status' => 'error',
                'message' => 'Akses ditolak: Anda tidak memiliki wewenang untuk mereset konfirmasi identitas peserta didik.',
            ], 403);
        }

        $pdId = $request->input('peserta_didik_id');
        if (!$pdId) {
            return response()->json(['status' => 'error', 'message' => 'ID Peserta Didik wajib disertakan.'], 400);
        }

        $res = $this->queryService->resetKonfirmasi($pdId);

        return response()->json($res, $res['status_code'] ?? 200);
    }

    /**
     * Tunjuk atau cabut wewenang peserta didik sebagai Koordinator Kelas.
     */
    public function toggleKoordinator(Request $request)
    {
        $user = session('user');
        if (!$user) return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 401);

        $canAccessUpdate = RolePermission::canAccess($user, 'menu_peserta_didik_aktif', 'update')
            || RolePermission::canAccess($user, 'menu_wali_kelas_aktif', 'update')
            || RolePermission::isWaliKelasOrAdmin($user);

        if (!$canAccessUpdate) {
            return response()->json([
                'status' => 'error',
                'message' => 'Akses ditolak: Anda tidak memiliki wewenang untuk menunjuk Koordinator Kelas.',
            ], 403);
        }

        $pdId = $request->input('peserta_didik_id');
        if (!$pdId) {
            return response()->json(['status' => 'error', 'message' => 'ID Peserta Didik wajib disertakan.'], 400);
        }

        $res = $this->queryService->toggleKoordinator($pdId, $request->input('jabatan'));

        return response()->json($res, $res['status_code'] ?? 200);
    }

    /**
     * Cetak Data Peserta Didik per Rombongan Belajar (Kelas).
     */
    public function printRombel(Request $request, string $rombelId)
    {
        $user = session('user');
        if (!$user) return redirect()->route('login');

        $role = is_array($user) ? ($user['role'] ?? '') : ($user->role ?? '');
        if ($role === 'peserta_didik' || !RolePermission::canAccess($user, 'menu_peserta_didik_aktif')) {
            abort(403, 'Akses ke menu Peserta Didik Aktif dinonaktifkan.');
        }

        $data = $this->queryService->getPrintRombelData($rombelId, $request);
        if (isset($data['error'])) {
            abort(404, 'Data rombongan belajar atau peserta didik tidak ditemukan.');
        }

        return view('dashboard.peserta-didik-aktif-cetak', $data);
    }

    /**
     * Unduh berkas template Microsoft Excel (.xlsx) untuk import peserta didik aktif sementara.
     */
    public function downloadTemplate(Request $request)
    {
        $user = session('user');
        if (!$user) return redirect()->route('login');
        $canRead = RolePermission::canAccess($user, 'menu_peserta_didik_aktif', 'read')
            || RolePermission::canAccess($user, 'menu_wali_kelas_aktif', 'read');
        $role = is_array($user) ? ($user['role'] ?? '') : ($user->role ?? '');
        if (!$canRead && $role !== 'admin') {
            abort(403, 'Akses ditolak: Anda tidak memiliki wewenang mengunduh berkas template.');
        }

        return $this->importService->downloadTemplate();
    }

    /**
     * Import berkas Excel / CSV untuk penambahan peserta didik aktif sementara.
     */
    public function importExcel(ImportPesertaDidikRequest $request): JsonResponse
    {
        $user = session('user');
        if (!$user) return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 401);
        $role = is_array($user) ? ($user['role'] ?? '') : ($user->role ?? '');
        $canCreate = RolePermission::canAccess($user, 'menu_peserta_didik_aktif', 'create')
            || RolePermission::canAccess($user, 'menu_wali_kelas_aktif', 'create');
        $isAdmin = ($role === 'admin');

        if (!$canCreate && !$isAdmin) {
            return response()->json([
                'status' => 'error',
                'message' => 'Akses ditolak: Anda tidak memiliki wewenang untuk menambah / mengimpor data peserta didik.'
            ], 403);
        }

        $res = $this->importService->importExcel($request);

        return response()->json($res, $res['status_code'] ?? 200);
    }
}
