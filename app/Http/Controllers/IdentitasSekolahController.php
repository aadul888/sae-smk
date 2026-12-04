<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use App\Http\Controllers\Concerns\ChecksAuthenticatedSession;
use App\Support\Table;

class IdentitasSekolahController extends Controller
{
    use ChecksAuthenticatedSession;

    

    public function index(Request $request)
    {
        if ($res = $this->checkAuth()) return $res;

        $sekolah = null;
        if (Table::exists('sekolah')) {
            $sekolah = DB::table('sekolah')->first();
        }

        $settings = null;
        if (Table::exists('settings')) {
            $settings = DB::table('settings')->where('id', 1)->first();
        }

        $stats = [
            'total_pd' => Table::exists('peserta_didik') ? DB::table('peserta_didik')->count() : 0,
            'total_gtk' => Table::exists('gtk') ? DB::table('gtk')->count() : 0,
            'total_rombel' => \App\Support\RombelScope::count(),
            'total_pembelajaran' => Table::exists('pembelajaran') ? DB::table('pembelajaran')->count() : 0,
            'total_pengguna' => Table::exists('pengguna') ? DB::table('pengguna')->count() : 0,
        ];

        $sekolahMeta = null;
        if (Table::exists('sekolah_meta')) {
            $sekolahMeta = \App\Models\SekolahMeta::first();
        }

        $user = session('user');
        $role = is_array($user) ? ($user['role'] ?? '') : ($user->role ?? '');
        $canCreate = \App\Models\RolePermission::canAccess($user ?: $role, 'menu_pengaturan', 'create');
        $canRead   = \App\Models\RolePermission::canAccess($user ?: $role, 'menu_pengaturan', 'read');
        $canUpdate = \App\Models\RolePermission::canAccess($user ?: $role, 'menu_pengaturan', 'update');
        $canDelete = \App\Models\RolePermission::canAccess($user ?: $role, 'menu_pengaturan', 'delete');

        return view('dashboard.identitas-sekolah', compact('sekolah', 'settings', 'stats', 'sekolahMeta', 'canCreate', 'canRead', 'canUpdate', 'canDelete'));
    }

    public function update(Request $request)
    {
        $user = session('user');
        if (!$user) return redirect()->route('login');
        $role = is_array($user) ? ($user['role'] ?? '') : ($user->role ?? '');
        if (!\App\Models\RolePermission::canAccess($user ?: $role, 'menu_pengaturan', 'update')) {
            return back()->with('error', 'Anda tidak memiliki hak akses untuk memperbarui identitas sekolah.');
        }

        $request->validate([
            'nama' => 'nullable|string|max:200',
            'npsn' => 'nullable|string|max:20',
            'nss' => 'nullable|string|max:50',
            'bentuk_pendidikan' => 'nullable|string|max:100',
            'status_sekolah' => 'nullable|string|max:100',
            'alamat_jalan' => 'nullable|string',
            'rt' => 'nullable|string|max:10',
            'rw' => 'nullable|string|max:10',
            'dusun' => 'nullable|string|max:100',
            'desa_kelurahan' => 'nullable|string|max:100',
            'kecamatan' => 'nullable|string|max:100',
            'kabupaten_kota' => 'nullable|string|max:100',
            'provinsi' => 'nullable|string|max:100',
            'kode_pos' => 'nullable|string|max:10',
            'lintang' => 'nullable|string|max:50',
            'bujur' => 'nullable|string|max:50',
            'nomor_telepon' => 'nullable|string|max:50',
            'nomor_fax' => 'nullable|string|max:50',
            'email' => 'nullable|string|email|max:100',
            'website' => 'nullable|string|max:200',
        ]);

        if (Table::exists('sekolah')) {
            $current = DB::table('sekolah')->first();
            $data = [
                'nama' => $request->input('nama', $current->nama ?? null),
                'npsn' => $request->input('npsn', $current->npsn ?? null),
                'nss' => $request->input('nss', $current->nss ?? null),
                'bentuk_pendidikan_id_str' => $request->input('bentuk_pendidikan', $current->bentuk_pendidikan_id_str ?? null),
                'status_sekolah_str' => $request->input('status_sekolah', $current->status_sekolah_str ?? null),
                'alamat_jalan' => $request->input('alamat_jalan', $current->alamat_jalan ?? null),
                'rt' => $request->input('rt', $current->rt ?? null),
                'rw' => $request->input('rw', $current->rw ?? null),
                'dusun' => $request->input('dusun', $current->dusun ?? null),
                'desa_kelurahan' => $request->input('desa_kelurahan', $current->desa_kelurahan ?? null),
                'kecamatan' => $request->input('kecamatan', $current->kecamatan ?? null),
                'kabupaten_kota' => $request->input('kabupaten_kota', $current->kabupaten_kota ?? null),
                'provinsi' => $request->input('provinsi', $current->provinsi ?? null),
                'kode_pos' => $request->input('kode_pos', $current->kode_pos ?? null),
                'lintang' => $request->input('lintang', $current->lintang ?? null),
                'bujur' => $request->input('bujur', $current->bujur ?? null),
                'nomor_telepon' => $request->input('nomor_telepon', $current->nomor_telepon ?? null),
                'nomor_fax' => $request->input('nomor_fax', $current->nomor_fax ?? null),
                'email' => $request->input('email', $current->email ?? null),
                'website' => $request->input('website', $current->website ?? null),
                'updated_at' => now(),
            ];

            if ($current) {
                DB::table('sekolah')->where('sekolah_id', $current->sekolah_id)->update($data);
            } else {
                $data['sekolah_id'] = 'SCH-' . uniqid();
                $data['created_at'] = now();
                DB::table('sekolah')->insert($data);
            }
        }

        return back()->with('success', 'Identitas Sekolah berhasil disimpan.');
    }

    /**
     * Unggah dan auto-kompresi logo sekolah (khusus format PNG transparan)
     */
    public function uploadLogo(Request $request, \App\Services\ImageOptimizerService $optimizer)
    {
        $user = session('user');
        if (!$user) {
            return response()->json(['status' => 'error', 'message' => 'Sesi login telah berakhir.'], 401);
        }

        $role = is_array($user) ? ($user['role'] ?? '') : ($user->role ?? '');
        if (!\App\Models\RolePermission::canAccess($user ?: $role, 'menu_pengaturan', 'update')) {
            return response()->json(['status' => 'error', 'message' => 'Anda tidak memiliki hak akses untuk mengunggah logo sekolah.'], 403);
        }

        $request->validate([
            'logo' => 'required|file|mimes:png|max:5120',
        ], [
            'logo.required' => 'Silakan pilih file logo terlebih dahulu.',
            'logo.mimes' => 'Format file logo sekolah wajib berupa PNG (.png) untuk kebutuhan kartu pelajar dan kop digital.',
            'logo.max' => 'Ukuran file logo sekolah maksimal 5 MB sebelum dikompresi.',
        ]);

        try {
            $sekolah = Table::exists('sekolah') ? DB::table('sekolah')->first() : null;
            $meta = \App\Models\SekolahMeta::getActiveMeta($sekolah?->sekolah_id, $sekolah?->npsn);

            // Hapus file fisik logo lama jika sudah pernah ada
            if (!empty($meta->logo_path)) {
                $optimizer->deleteFile($meta->logo_path);
            }

            // Simpan dan kompresi PNG baru secara lossless dengan alpha channel
            $result = $optimizer->optimizeAndSavePng(
                $request->file('logo'),
                \App\Services\ImageOptimizerService::ASSET_DIR_SEKOLAH,
                'logo_sekolah_' . ($sekolah->npsn ?? 'main') . '_' . time(),
                1000 // Resolusi optimal untuk logo resmi & background kartu pelajar
            );

            $meta->logo_path = $result['path'];
            $meta->logo_size = $result['size'];
            $meta->save();

            return response()->json([
                'status' => 'success',
                'message' => 'Logo sekolah berhasil disimpan dan dioptimasi secara persisten.',
                'logo_url' => $meta->logo_url,
                'logo_size' => $meta->formatted_logo_size,
                'dimensions' => $result['width'] . ' × ' . $result['height'] . ' px',
                'savings_percent' => $result['savings_percent'],
            ]);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Gagal mengunggah logo sekolah', [
                'exception' => $e::class,
                'message'   => $e->getMessage(),
            ]);

            return response()->json([
                'status' => 'error',
                'message' => $this->pesanGagalSimpan($e, 'Gagal mengunggah logo sekolah.'),
            ], 500);
        }
    }

    /**
     * Terjemahkan kegagalan database menjadi pesan yang bisa dipahami operator,
     * tanpa membocorkan SQL mentah. Detail teknis tetap dicatat di log.
     */
    private function pesanGagalSimpan(\Throwable $e, string $fallback): string
    {
        $raw = $e->getMessage();

        if (str_contains($raw, "doesn't have a default value") || str_contains($raw, '1364')) {
            return 'Struktur basis data sekolah perlu diperbaiki (kolom kunci tabel sekolah tidak lengkap). '
                . 'Silakan hubungi administrator untuk menjalankan pemulihan skema, lalu coba lagi.';
        }

        if (str_contains($raw, 'Duplicate entry')) {
            return 'Data sekolah sudah tersimpan ganda. Muat ulang halaman lalu ulangi aksi Anda.';
        }

        if (str_contains($raw, 'SQLSTATE[HY000] [2002]') || str_contains($raw, 'Connection refused')) {
            return 'Koneksi ke basis data terputus. Coba lagi beberapa saat, atau hubungi administrator bila berlanjut.';
        }

        return $fallback;
    }

    /**
     * Hapus logo sekolah
     */
    public function deleteLogo(Request $request, \App\Services\ImageOptimizerService $optimizer)
    {
        $user = session('user');
        if (!$user) {
            return response()->json(['status' => 'error', 'message' => 'Sesi login telah berakhir.'], 401);
        }

        $role = is_array($user) ? ($user['role'] ?? '') : ($user->role ?? '');
        if (!\App\Models\RolePermission::canAccess($user ?: $role, 'menu_pengaturan', 'delete')) {
            return response()->json(['status' => 'error', 'message' => 'Anda tidak memiliki hak akses untuk menghapus logo sekolah.'], 403);
        }

        try {
            $meta = \App\Models\SekolahMeta::first();
            if ($meta && !empty($meta->logo_path)) {
                $optimizer->deleteFile($meta->logo_path);
                $meta->logo_path = null;
                $meta->logo_size = null;
                $meta->save();
            }

            return response()->json([
                'status' => 'success',
                'message' => 'Logo sekolah berhasil dihapus.',
            ]);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Gagal menghapus logo sekolah', [
                'exception' => $e::class,
                'message'   => $e->getMessage(),
            ]);

            return response()->json([
                'status' => 'error',
                'message' => $this->pesanGagalSimpan($e, 'Gagal menghapus logo sekolah.'),
            ], 500);
        }
    }

    /**
     * Unggah kop surat resmi sekolah (Format PNG Lossless)
     */
    public function uploadKop(Request $request, \App\Services\ImageOptimizerService $optimizer)
    {
        $user = session('user');
        if (!$user) {
            return response()->json(['status' => 'error', 'message' => 'Sesi login telah berakhir.'], 401);
        }

        $role = is_array($user) ? ($user['role'] ?? '') : ($user->role ?? '');
        if (!\App\Models\RolePermission::canAccess($user ?: $role, 'menu_pengaturan', 'update')) {
            return response()->json(['status' => 'error', 'message' => 'Anda tidak memiliki hak akses untuk mengunggah kop sekolah.'], 403);
        }

        $request->validate([
            'kop' => 'required|file|mimes:png|max:6144',
        ], [
            'kop.required' => 'Silakan pilih berkas kop surat terlebih dahulu.',
            'kop.mimes' => 'Format berkas kop surat sekolah wajib berupa PNG (.png) untuk kebutuhan surat dinas, rapor, dan kartu digital.',
            'kop.max' => 'Ukuran berkas kop sekolah maksimal 6 MB sebelum dikompresi.',
        ]);

        try {
            $sekolah = Table::exists('sekolah') ? DB::table('sekolah')->first() : null;
            $meta = \App\Models\SekolahMeta::getActiveMeta($sekolah?->sekolah_id, $sekolah?->npsn);

            // Hapus file fisik kop lama jika sudah pernah ada
            if (!empty($meta->kop_path)) {
                $optimizer->deleteFile($meta->kop_path);
            }

            // Simpan dan kompresi PNG kop surat (lebar resolusi hingga 1800px untuk cetak A4 tajam)
            $result = $optimizer->optimizeAndSavePng(
                $request->file('kop'),
                \App\Services\ImageOptimizerService::ASSET_DIR_SEKOLAH,
                'kop_sekolah_' . ($sekolah->npsn ?? 'main') . '_' . time(),
                1800 // Resolusi optimal kop surat standar A4 cetak
            );

            $meta->kop_path = $result['path'];
            $meta->kop_size = $result['size'];
            $meta->save();

            return response()->json([
                'status' => 'success',
                'message' => 'Kop surat sekolah berhasil disimpan dan dioptimasi secara persisten.',
                'kop_url' => $meta->kop_url,
                'kop_size' => $meta->formatted_kop_size,
                'dimensions' => $result['width'] . ' × ' . $result['height'] . ' px',
                'savings_percent' => $result['savings_percent'],
            ]);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Gagal mengunggah kop sekolah', [
                'exception' => $e::class,
                'message'   => $e->getMessage(),
            ]);

            return response()->json([
                'status' => 'error',
                'message' => $this->pesanGagalSimpan($e, 'Gagal mengunggah kop sekolah.'),
            ], 500);
        }
    }

    /**
     * Hapus kop surat sekolah
     */
    public function deleteKop(Request $request, \App\Services\ImageOptimizerService $optimizer)
    {
        $user = session('user');
        if (!$user) {
            return response()->json(['status' => 'error', 'message' => 'Sesi login telah berakhir.'], 401);
        }

        $role = is_array($user) ? ($user['role'] ?? '') : ($user->role ?? '');
        if (!\App\Models\RolePermission::canAccess($user ?: $role, 'menu_pengaturan', 'delete')) {
            return response()->json(['status' => 'error', 'message' => 'Anda tidak memiliki hak akses untuk menghapus kop sekolah.'], 403);
        }

        try {
            $meta = \App\Models\SekolahMeta::first();
            if ($meta && !empty($meta->kop_path)) {
                $optimizer->deleteFile($meta->kop_path);
                $meta->kop_path = null;
                $meta->kop_size = null;
                $meta->save();
            }

            return response()->json([
                'status' => 'success',
                'message' => 'Kop surat sekolah berhasil dihapus.',
            ]);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Gagal menghapus kop sekolah', [
                'exception' => $e::class,
                'message'   => $e->getMessage(),
            ]);

            return response()->json([
                'status' => 'error',
                'message' => $this->pesanGagalSimpan($e, 'Gagal menghapus kop sekolah.'),
            ], 500);
        }
    }

    /**
     * Simpan URL pusat (sae-core) per instalasi. Berbeda antar server sekolah,
     * jadi tidak ditanam di kode.
     */
    public function updateCoreConfig(Request $request)
    {
        $user = session('user');
        if (!$user) {
            return redirect()->route('login');
        }

        $role = is_array($user) ? ($user['role'] ?? '') : ($user->role ?? '');
        if (!\App\Models\RolePermission::canAccess($user ?: $role, 'menu_pengaturan', 'update')) {
            return back()->with('error', 'Anda tidak memiliki hak akses untuk mengubah alamat pusat.');
        }

        $request->validate([
            'core_url' => ['nullable', 'url', 'max:255'],
        ], [
            'core_url.url' => 'Alamat pusat harus berupa URL lengkap, mis. https://appsae.com',
        ]);

        \App\Support\CoreApiKey::saveCoreUrl($request->input('core_url'));

        try {
            Artisan::call('config:clear');
        } catch (\Throwable) {
        }

        return back()->with('success', 'Alamat pusat sae-core berhasil disimpan.');
    }

    /**
     * Simpan konfigurasi kredensial Google Belajar.id ke basis data (tabel settings).
     * Tidak menyentuh .env — diatur murni dari halaman Pengaturan.
     */
    public function updateGoogleConfig(Request $request)
    {
        $user = session('user');
        if (!$user) {
            return redirect()->route('login');
        }

        $role = is_array($user) ? ($user['role'] ?? '') : ($user->role ?? '');
        if (!\App\Models\RolePermission::canAccess($user ?: $role, 'menu_pengaturan', 'update')) {
            return back()->with('error', 'Anda tidak memiliki hak akses untuk mengubah pengaturan sistem.');
        }

        $request->validate([
            'google_client_id'     => 'nullable|string|max:255',
            'google_client_secret' => 'nullable|string|max:255',
            'google_redirect_uri'  => 'nullable|string|max:255',
        ]);

        $clientId     = trim((string) $request->input('google_client_id', ''), " \"'\t\n\r");
        $clientSecret = trim((string) $request->input('google_client_secret', ''), " \"'\t\n\r");
        $redirectUri  = trim((string) $request->input('google_redirect_uri', ''), " \"'\t\n\r");

        if (!empty($clientId) && !str_contains($clientId, '.apps.googleusercontent.com')) {
            return back()->withInput()->with('error', 'Google Client ID tidak valid. Pastikan menyalin Client ID OAuth 2.0 berakhiran ".apps.googleusercontent.com" dari Google Cloud Console.');
        }

        if (empty($redirectUri)) {
            $redirectUri = route('auth.google.callback');
        }

        if (!Table::exists('settings') || !\Illuminate\Support\Facades\Schema::hasColumn('settings', 'google_client_id')) {
            return back()->withInput()->with('error', 'Skema pengaturan belum siap. Jalankan migrasi terlebih dahulu.');
        }

        // Secret kosong = pertahankan nilai lama (field sengaja tidak diisi ulang).
        $existingSecret = DB::table('settings')->where('id', 1)->value('google_client_secret');
        $secretToSave = $clientSecret !== '' ? $clientSecret : ($existingSecret ?: null);

        if (($clientId !== '' && $secretToSave === null)) {
            return back()->withInput()->with('error', 'Client Secret wajib diisi saat pertama kali mengaktifkan integrasi Google.');
        }

        DB::table('settings')->updateOrInsert(
            ['id' => 1],
            [
                'google_client_id'     => $clientId ?: null,
                'google_client_secret' => $secretToSave,
                'google_redirect_uri'  => $redirectUri ?: null,
                'updated_at'           => now(),
            ]
        );

        try {
            Artisan::call('config:clear');
        } catch (\Throwable) {
        }

        return back()->with('success', 'Konfigurasi kredensial Google Belajar.id berhasil disimpan.');
    }
}
