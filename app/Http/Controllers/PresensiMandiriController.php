<?php

namespace App\Http\Controllers;

use App\Models\PresensiHarian;
use App\Models\PresensiPengaturan;
use App\Services\PresensiKioskService;
use App\Support\PresensiLocationGuard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Presensi harian mandiri peserta didik dari HP (geolokasi + kamera).
 * Aturan radius, hari aktif, keterlambatan, snapshot & notifikasi memakai
 * ulang PresensiKioskService agar identik dengan terminal kiosk sekolah.
 */
class PresensiMandiriController extends Controller
{
    /**
     * Data siswa dari sesi login (tanpa fallback admin agar tidak salah presensi).
     */
    protected function siswa()
    {
        $user = session('user');
        if (!$user) {
            return null;
        }

        $pdId = is_array($user) ? ($user['peserta_didik_id'] ?? null) : ($user->peserta_didik_id ?? null);
        if (!$pdId) {
            $nisn = is_array($user) ? ($user['nisn'] ?? null) : ($user->nisn ?? null);
            if ($nisn) {
                $pdId = DB::table('peserta_didik')->where('nisn', $nisn)->value('peserta_didik_id');
            }
        }
        if (!$pdId) {
            return null;
        }

        return DB::table('peserta_didik as pd')
            ->leftJoin('rombongan_belajar as rb', 'pd.rombongan_belajar_id', '=', 'rb.rombongan_belajar_id')
            ->leftJoin('peserta_didik_meta as pdm', 'pd.peserta_didik_id', '=', 'pdm.peserta_didik_id')
            ->where('pd.peserta_didik_id', $pdId)
            ->select(
                'pd.peserta_didik_id',
                'pd.nama',
                'pd.nisn',
                'pd.nipd',
                'pd.rombongan_belajar_id',
                'rb.nama as nama_rombel',
                'pdm.foto_path'
            )
            ->first();
    }

    public function store(Request $request)
    {
        $siswa = $this->siswa();
        if (!$siswa) {
            return response()->json([
                'status' => 'error',
                'code' => 401,
                'title' => 'Tidak Terautentikasi',
                'message' => 'Sesi peserta didik tidak ditemukan.',
            ], 401);
        }

        $request->validate([
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'accuracy' => 'nullable|numeric',
            'geo_samples' => 'nullable|array|max:12',
            'snapshot' => 'nullable|string',
            'mode' => 'nullable|in:masuk,pulang,auto',
        ]);

        $pengaturan = PresensiPengaturan::getPengaturan();
        if (!$pengaturan->allow_mandiri) {
            return response()->json([
                'status' => 'error',
                'code' => 403,
                'title' => 'Presensi Mandiri Tidak Diberlakukan',
                'message' => 'Presensi mandiri sedang tidak diberlakukan oleh sekolah.',
            ], 403);
        }

        $snapshot = (string) $request->input('snapshot', '');
        if ($pengaturan->require_camera) {
            $snapshotError = $this->snapshotError($snapshot);
            if ($snapshotError !== null) {
                return response()->json([
                    'status' => 'error',
                    'code' => 422,
                    'title' => 'Foto Tidak Valid',
                    'message' => $snapshotError,
                ], 422);
            }
        }

        $userLat = $request->filled('latitude') ? (float) $request->input('latitude') : null;
        $userLon = $request->filled('longitude') ? (float) $request->input('longitude') : null;
        $userAccuracy = $request->filled('accuracy') ? (float) $request->input('accuracy') : null;

        if ($pengaturan->require_location) {
            $guard = PresensiLocationGuard::validate(
                $request->input('geo_samples'),
                $pengaturan->getEffectiveLatitude(),
                $pengaturan->getEffectiveLongitude(),
                $pengaturan->getEffectiveRadius()
            );

            if (!($guard['ok'] ?? false)) {
                return response()->json([
                    'status' => 'error',
                    'code' => 422,
                    'title' => $guard['title'] ?? 'Verifikasi Lokasi Gagal',
                    'message' => $guard['message'] ?? 'Lokasi GPS tidak dapat diverifikasi.',
                ], 422);
            }

            $userLat = $guard['lat'];
            $userLon = $guard['lon'];
            $userAccuracy = $guard['accuracy'];
        }

        $hasil = PresensiKioskService::processScan(new Request([
            'identifier' => $siswa->peserta_didik_id,
            'mode' => $request->input('mode', 'auto'),
            'latitude' => $userLat,
            'longitude' => $userLon,
            'accuracy' => $userAccuracy,
            'snapshot' => $snapshot,
        ]));

        if (($hasil['status'] ?? '') === 'success' && empty($hasil['is_duplicate'])) {
            $kolom = ($hasil['action'] ?? '') === 'pulang' ? 'metode_pulang' : 'metode_masuk';
            PresensiHarian::where('peserta_didik_id', $siswa->peserta_didik_id)
                ->whereDate('tanggal', now()->toDateString())
                ->update([$kolom => 'kamera']);
        }

        $code = (int) ($hasil['code'] ?? 200);
        unset($hasil['code'], $hasil['speech_text']);

        return response()->json($hasil, $code);
    }

    /**
     * Pastikan snapshot benar-benar gambar selfie yang wajar, bukan base64 asal .
     */
    protected function snapshotError(string $snapshot): ?string
    {
        if ($snapshot === '' || !str_starts_with($snapshot, 'data:image/')) {
            return 'Ambil foto selfie terlebih dahulu sebagai bukti kehadiran.';
        }
        if (strlen($snapshot) > 8 * 1024 * 1024) {
            return 'Ukuran foto terlalu besar. Ambil ulang foto dari kamera.';
        }
        if (!preg_match('#^data:image/(jpeg|jpg|png|webp);base64,([A-Za-z0-9+/=]+)$#', $snapshot, $match)) {
            return 'Format foto tidak valid. Ambil ulang foto dari kamera.';
        }

        $binary = base64_decode($match[2], true);
        if ($binary === false || strlen($binary) < 1024 || strlen($binary) > 6 * 1024 * 1024) {
            return 'Isi foto tidak valid. Ambil ulang foto dari kamera.';
        }

        $info = @getimagesizefromstring($binary);
        if (!$info || ($info[0] ?? 0) < 160 || ($info[1] ?? 0) < 120) {
            return 'Resolusi foto terlalu kecil. Ambil ulang foto dari kamera.';
        }
        if (!in_array($info['mime'] ?? '', ['image/jpeg', 'image/png', 'image/webp'], true)) {
            return 'Tipe foto tidak didukung. Ambil ulang foto dari kamera.';
        }

        return null;
    }
}
