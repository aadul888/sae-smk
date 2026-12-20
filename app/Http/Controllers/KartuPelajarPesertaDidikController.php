<?php

namespace App\Http\Controllers;

use App\Models\KartuPelajarRequest;
use App\Services\KartuPelajarPesertaDidikService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Portal Peserta Didik: Pengajuan Cetak Kartu Pelajar & Status Garansi.
 */
class KartuPelajarPesertaDidikController extends Controller
{
    public function __construct(
        protected KartuPelajarPesertaDidikService $service
    ) {}

    /**
     * Resolusi data siswa dari sesi login (pola sama dengan portal peserta didik lain).
     */
    protected function getSiswaFromSession()
    {
        $user = session('user');
        if (!$user) {
            return null;
        }

        $pdId = is_array($user) ? ($user['peserta_didik_id'] ?? null) : ($user->peserta_didik_id ?? null);
        $nisn = is_array($user) ? ($user['nisn'] ?? null) : ($user->nisn ?? null);

        if ($pdId) {
            return DB::table('peserta_didik as pd')
                ->leftJoin('rombongan_belajar as rb', 'pd.rombongan_belajar_id', '=', 'rb.rombongan_belajar_id')
                ->leftJoin('peserta_didik_meta as pdm', 'pd.peserta_didik_id', '=', 'pdm.peserta_didik_id')
                ->leftJoin('gtk as wali', 'rb.ptk_id', '=', 'wali.ptk_id')
                ->where('pd.peserta_didik_id', $pdId)
                ->select(
                    'pd.*',
                    'rb.nama as nama_rombel',
                    'rb.tingkat_pendidikan_id',
                    'rb.jurusan_id_str',
                    'pdm.foto_path',
                    'wali.nama as wali_nama',
                    'wali.nip as wali_nip'
                )
                ->first();
        }

        if ($nisn) {
            return DB::table('peserta_didik as pd')
                ->leftJoin('rombongan_belajar as rb', 'pd.rombongan_belajar_id', '=', 'rb.rombongan_belajar_id')
                ->leftJoin('peserta_didik_meta as pdm', 'pd.peserta_didik_id', '=', 'pdm.peserta_didik_id')
                ->leftJoin('gtk as wali', 'rb.ptk_id', '=', 'wali.ptk_id')
                ->where('pd.nisn', $nisn)
                ->select(
                    'pd.*',
                    'rb.nama as nama_rombel',
                    'rb.tingkat_pendidikan_id',
                    'rb.jurusan_id_str',
                    'pdm.foto_path',
                    'wali.nama as wali_nama',
                    'wali.nip as wali_nip'
                )
                ->first();
        }

        // Fallback pratinjau untuk akun non-peserta didik yang berwenang.
        return DB::table('peserta_didik as pd')
            ->leftJoin('rombongan_belajar as rb', 'pd.rombongan_belajar_id', '=', 'rb.rombongan_belajar_id')
            ->leftJoin('peserta_didik_meta as pdm', 'pd.peserta_didik_id', '=', 'pdm.peserta_didik_id')
            ->leftJoin('gtk as wali', 'rb.ptk_id', '=', 'wali.ptk_id')
            ->select(
                'pd.*',
                'rb.nama as nama_rombel',
                'rb.tingkat_pendidikan_id',
                'rb.jurusan_id_str',
                'pdm.foto_path',
                'wali.nama as wali_nama',
                'wali.nip as wali_nip'
            )
            ->first();
    }

    /**
     * Halaman Portal Kartu Pelajar Peserta Didik.
     */
    public function index(Request $request)
    {
        $siswa = $this->getSiswaFromSession();
        if (!$siswa) {
            abort(403, 'Akses ditolak. Akun Anda tidak terhubung dengan data Peserta Didik aktif.');
        }

        $data = $this->service->getPortalIndexData($siswa, $request);

        return view('dashboard.kartu-pelajar-peserta-didik', $data);
    }

    /**
     * Simpan pengajuan cetak kartu pelajar dari portal peserta didik.
     */
    public function store(Request $request): JsonResponse
    {
        $siswa = $this->getSiswaFromSession();
        if (!$siswa) {
            return response()->json([
                'success' => false,
                'message' => 'Data peserta didik tidak terdeteksi dari sesi aktif.',
            ], 403);
        }

        $validated = $request->validate([
            'jenis_request'     => 'required|in:' . implode(',', array_keys(KartuPelajarRequest::JENIS)),
            'metode_pembayaran' => 'required|in:qris,transfer,ewallet',
            'metode_detail'     => 'nullable|string|max:100',
            'alasan'            => 'nullable|string|max:500',
            'bukti_pembayaran'  => 'required|file|mimes:jpg,jpeg,png,webp,pdf|max:4096',
            'foto'              => 'nullable|file|mimes:jpg,jpeg,png,webp|max:4096',
        ], [
            'jenis_request.required'     => 'Jenis pengajuan wajib dipilih.',
            'jenis_request.in'           => 'Jenis pengajuan tidak valid.',
            'metode_pembayaran.required' => 'Metode pembayaran wajib dipilih.',
            'metode_pembayaran.in'       => 'Metode pembayaran portal hanya QRIS atau Transfer Bank / E-Wallet.',
            'alasan.max'                 => 'Alasan maksimal 500 karakter.',
            'bukti_pembayaran.required'  => 'Bukti pembayaran wajib diunggah.',
            'bukti_pembayaran.file'      => 'Bukti pembayaran tidak valid.',
            'bukti_pembayaran.mimes'     => 'Format bukti pembayaran harus JPG, PNG, WEBP, atau PDF.',
            'bukti_pembayaran.max'       => 'Ukuran bukti pembayaran maksimal 4 MB.',
            'foto.file'                  => 'Berkas foto tidak valid.',
            'foto.mimes'                 => 'Format foto harus JPG, PNG, atau WEBP.',
            'foto.max'                   => 'Ukuran foto maksimal 4 MB.',
        ]);

        $res = $this->service->ajukanRequest($siswa, $validated, $request, session('user'));

        if (!($res['success'] ?? false)) {
            return response()->json([
                'success' => false,
                'message' => $res['message'] ?? 'Pengajuan gagal.',
            ], $res['status_code'] ?? 422);
        }

        return response()->json($res, 200);
    }
}
