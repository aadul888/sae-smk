<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ChecksAuthenticatedSession;
use App\Models\AdminAktivitas;
use App\Models\RolePermission;
use App\Models\Sekolah;
use App\Models\SekolahMeta;
use App\Models\SertifikatAkreditasi;
use App\Support\Table;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Sertifikat Akreditasi Sekolah.
 *
 * Administrator mengunggah berkas sertifikat akreditasi (BAN-S/M) dan
 * mempublikasikannya. Halaman publik `/sertifikat-akreditasi` memungkinkan
 * alumni mengunduh ulang berkas tanpa perlu masuk akun.
 */
class SertifikatAkreditasiController extends Controller
{
    use ChecksAuthenticatedSession;

    private const PERMISSION = 'menu_sertifikat_akreditasi';

    private const DISK = 'public';

    private const DIRECTORY = 'sertifikat-akreditasi';

    /**
     * Halaman pengelolaan sertifikat akreditasi.
     */
    public function index(Request $request)
    {
        if ($res = $this->checkAuth()) {
            return $res;
        }

        $user = $this->sessionUser();
        $role = $this->sessionRole();

        $canCreate = RolePermission::canAccess($user ?: $role, self::PERMISSION, 'create');
        $canUpdate = RolePermission::canAccess($user ?: $role, self::PERMISSION, 'update');
        $canDelete = RolePermission::canAccess($user ?: $role, self::PERMISSION, 'delete');

        $q = trim((string) $request->get('q', ''));
        $status = (string) $request->get('status', '');
        if (!in_array($status, ['', 'aktif', 'nonaktif'], true)) {
            $status = '';
        }

        $perPage = (int) $request->get('per_page', 10);
        if (!in_array($perPage, [10, 25, 50, 100], true)) {
            $perPage = 10;
        }

        $allowedSorts = ['judul', 'nomor_sertifikat', 'peringkat', 'tahun_akreditasi', 'tanggal_berakhir', 'diunduh', 'is_active', 'created_at'];
        $sort = (string) $request->get('sort', 'tahun_akreditasi');
        if (!in_array($sort, $allowedSorts, true)) {
            $sort = 'tahun_akreditasi';
        }
        $sortDir = strtolower((string) $request->get('sort_dir', 'desc')) === 'asc' ? 'asc' : 'desc';

        $query = SertifikatAkreditasi::query();

        if ($q !== '') {
            $query->where(function ($sub) use ($q) {
                $sub->where('judul', 'like', "%{$q}%")
                    ->orWhere('nomor_sertifikat', 'like', "%{$q}%")
                    ->orWhere('lembaga', 'like', "%{$q}%")
                    ->orWhere('peringkat', 'like', "%{$q}%")
                    ->orWhere('keterangan', 'like', "%{$q}%");
            });
        }

        if ($status === 'aktif') {
            $query->where('is_active', true);
        } elseif ($status === 'nonaktif') {
            $query->where('is_active', false);
        }

        $list = $query->orderBy($sort, $sortDir)
            ->orderByDesc('id')
            ->paginate($perPage)
            ->appends($request->query());

        $terbaru = SertifikatAkreditasi::orderByDesc('tahun_akreditasi')->orderByDesc('id')->first();

        $stats = [
            'total' => SertifikatAkreditasi::count(),
            'aktif' => SertifikatAkreditasi::where('is_active', true)->count(),
            'diunduh' => (int) SertifikatAkreditasi::sum('diunduh'),
            'peringkat_terbaru' => $terbaru?->peringkat ?: '-',
            'tahun_terbaru' => $terbaru?->tahun_akreditasi,
        ];

        return view('dashboard.sertifikat-akreditasi', compact(
            'list',
            'stats',
            'q',
            'status',
            'sort',
            'sortDir',
            'perPage',
            'canCreate',
            'canUpdate',
            'canDelete'
        ));
    }

    /**
     * Simpan sertifikat baru beserta berkasnya.
     */
    public function store(Request $request)
    {
        if ($res = $this->checkAuth()) {
            return $res;
        }

        $user = $this->sessionUser();
        $role = $this->sessionRole();

        if (!RolePermission::canAccess($user ?: $role, self::PERMISSION, 'create')) {
            return back()->with('error', 'Akses ditolak: Anda tidak memiliki hak untuk mengunggah sertifikat.');
        }

        $validated = $request->validate($this->rules(true), $this->messages());

        $upload = $this->storeUploadedFile($request);

        if (!$upload) {
            return back()->withInput()->with('error', 'Berkas sertifikat gagal disimpan. Silakan coba lagi.');
        }

        try {
            $isActive = $request->boolean('is_active');

            $tahunAkreditasi = $validated['tahun_akreditasi'] ?? null;
            if (!$tahunAkreditasi && !empty($validated['tanggal_mulai'])) {
                $tahunAkreditasi = (int) substr($validated['tanggal_mulai'], 0, 4);
            }

            $sertifikat = DB::transaction(function () use ($validated, $upload, $user, $isActive, $tahunAkreditasi) {
                return SertifikatAkreditasi::create([
                    'judul' => $validated['judul'],
                    'nomor_sertifikat' => $validated['nomor_sertifikat'] ?? null,
                    'lembaga' => $validated['lembaga'] ?: 'BAN-S/M',
                    'peringkat' => $validated['peringkat'] ?? null,
                    'tahun_akreditasi' => $tahunAkreditasi,
                    'tanggal_mulai' => $validated['tanggal_mulai'] ?? null,
                    'tanggal_berakhir' => $validated['tanggal_berakhir'] ?? null,
                    'keterangan' => $validated['keterangan'] ?? null,
                    'is_active' => $isActive,
                    'uploaded_by' => $this->userName($user),
                ] + $upload);
            });
        } catch (\Throwable $e) {
            Storage::disk(self::DISK)->delete($upload['file_path']);
            Log::error('Gagal menyimpan sertifikat akreditasi: ' . $e->getMessage());

            return back()->withInput()->with('error', 'Gagal menyimpan data sertifikat akreditasi.');
        }

        AdminAktivitas::recordCrud(
            'CREATE',
            'Unggah sertifikat akreditasi: ' . $sertifikat->judul,
            'Sertifikat Akreditasi',
            'Berkas ' . $sertifikat->file_name_original
        );

        return redirect()->route('dashboard.sertifikat-akreditasi.index')
            ->with('success', 'Sertifikat akreditasi berhasil diunggah.');
    }

    /**
     * Perbarui data / berkas sertifikat.
     */
    public function update(Request $request, $id)
    {
        if ($res = $this->checkAuth()) {
            return $res;
        }

        $user = $this->sessionUser();
        $role = $this->sessionRole();

        if (!RolePermission::canAccess($user ?: $role, self::PERMISSION, 'update')) {
            return back()->with('error', 'Akses ditolak: Anda tidak memiliki hak untuk mengubah sertifikat.');
        }

        $sertifikat = SertifikatAkreditasi::findOrFail($id);

        $validated = $request->validate($this->rules(false), $this->messages());

        $upload = null;
        if ($request->hasFile('file')) {
            $upload = $this->storeUploadedFile($request);
            if (!$upload) {
                return back()->withInput()->with('error', 'Berkas sertifikat gagal disimpan. Silakan coba lagi.');
            }
        }

        $oldPath = $sertifikat->file_path;

        try {
            DB::transaction(function () use ($sertifikat, $validated, $upload, $request) {
                $tahunAkreditasi = $validated['tahun_akreditasi'] ?? null;
                if (!$tahunAkreditasi && !empty($validated['tanggal_mulai'])) {
                    $tahunAkreditasi = (int) substr($validated['tanggal_mulai'], 0, 4);
                }

                $payload = [
                    'judul' => $validated['judul'],
                    'nomor_sertifikat' => $validated['nomor_sertifikat'] ?? null,
                    'lembaga' => $validated['lembaga'] ?: 'BAN-S/M',
                    'peringkat' => $validated['peringkat'] ?? null,
                    'tahun_akreditasi' => $tahunAkreditasi,
                    'tanggal_mulai' => $validated['tanggal_mulai'] ?? null,
                    'tanggal_berakhir' => $validated['tanggal_berakhir'] ?? null,
                    'keterangan' => $validated['keterangan'] ?? null,
                    'is_active' => $request->boolean('is_active'),
                ];

                if ($upload) {
                    $payload += $upload;
                }

                $sertifikat->update($payload);
            });
        } catch (\Throwable $e) {
            if ($upload) {
                Storage::disk(self::DISK)->delete($upload['file_path']);
            }
            Log::error('Gagal memperbarui sertifikat akreditasi: ' . $e->getMessage());

            return back()->withInput()->with('error', 'Gagal memperbarui data sertifikat akreditasi.');
        }

        if ($upload && $oldPath && $oldPath !== $upload['file_path']) {
            Storage::disk(self::DISK)->delete($oldPath);
        }

        AdminAktivitas::recordCrud(
            'UPDATE',
            'Perbarui sertifikat akreditasi: ' . $sertifikat->judul,
            'Sertifikat Akreditasi'
        );

        return redirect()->route('dashboard.sertifikat-akreditasi.index')
            ->with('success', 'Sertifikat akreditasi berhasil diperbarui.');
    }

    /**
     * Hapus sertifikat beserta berkasnya.
     */
    public function destroy(Request $request, $id)
    {
        if ($res = $this->checkAuth()) {
            return $res;
        }

        $user = $this->sessionUser();
        $role = $this->sessionRole();

        if (!RolePermission::canAccess($user ?: $role, self::PERMISSION, 'delete')) {
            if ($request->expectsJson()) {
                return response()->json(['status' => 'error', 'message' => 'Akses ditolak.'], 403);
            }

            return back()->with('error', 'Akses ditolak: Anda tidak memiliki hak untuk menghapus sertifikat.');
        }

        $sertifikat = SertifikatAkreditasi::findOrFail($id);
        $judul = $sertifikat->judul;
        $path = $sertifikat->file_path;

        $sertifikat->delete();

        if ($path) {
            Storage::disk(self::DISK)->delete($path);
        }

        AdminAktivitas::recordCrud('DELETE', 'Hapus sertifikat akreditasi: ' . $judul, 'Sertifikat Akreditasi');

        if ($request->expectsJson()) {
            return response()->json(['status' => 'success', 'message' => 'Sertifikat akreditasi berhasil dihapus.']);
        }

        return redirect()->route('dashboard.sertifikat-akreditasi.index')
            ->with('success', 'Sertifikat akreditasi berhasil dihapus.');
    }

    /**
     * Publikasikan / sembunyikan sertifikat dari halaman publik.
     */
    public function toggle(Request $request, $id)
    {
        if ($res = $this->checkAuth()) {
            return $res;
        }

        $user = $this->sessionUser();
        $role = $this->sessionRole();

        if (!RolePermission::canAccess($user ?: $role, self::PERMISSION, 'update')) {
            if ($request->expectsJson()) {
                return response()->json(['status' => 'error', 'message' => 'Akses ditolak.'], 403);
            }

            return back()->with('error', 'Akses ditolak.');
        }

        $sertifikat = SertifikatAkreditasi::findOrFail($id);
        $sertifikat->update(['is_active' => !$sertifikat->is_active]);

        AdminAktivitas::recordCrud(
            'UPDATE',
            ($sertifikat->is_active ? 'Publikasikan' : 'Sembunyikan') . ' sertifikat akreditasi: ' . $sertifikat->judul,
            'Sertifikat Akreditasi'
        );

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'success',
                'message' => $sertifikat->is_active
                    ? 'Sertifikat dipublikasikan ke halaman alumni.'
                    : 'Sertifikat disembunyikan dari halaman publik.',
                'is_active' => $sertifikat->is_active,
            ]);
        }

        return back()->with('success', 'Status publikasi sertifikat diperbarui.');
    }

    /**
     * Unduh berkas dari dashboard (termasuk sertifikat yang belum dipublikasikan).
     */
    public function downloadAdmin($id)
    {
        if ($res = $this->checkAuth()) {
            return $res;
        }

        $user = $this->sessionUser();
        $role = $this->sessionRole();

        if (!RolePermission::canAccess($user ?: $role, self::PERMISSION, 'read')) {
            abort(403, 'Anda tidak memiliki hak untuk mengunduh berkas ini.');
        }

        return $this->serveDownload(SertifikatAkreditasi::findOrFail($id));
    }

    /**
     * Halaman publik: daftar sertifikat akreditasi untuk diunduh alumni.
     */
    public function publicIndex(Request $request)
    {
        $tahunLulusInput = trim((string) $request->get('tahun_lulus', $request->get('tahun', '')));
        $tahunLulus = null;
        if ($tahunLulusInput !== '' && ctype_digit($tahunLulusInput)) {
            $tahunLulus = (int) $tahunLulusInput;
        }

        $query = SertifikatAkreditasi::aktif();
        if ($tahunLulus !== null) {
            // Sertifikat berlaku pada rentang masa berlaku: tahun akreditasi s.d. tanggal berakhir.
            $query->where('tahun_akreditasi', '<=', $tahunLulus)
                ->where(function ($q) use ($tahunLulus) {
                    $q->whereNull('tanggal_berakhir')
                        ->orWhereYear('tanggal_berakhir', '>=', $tahunLulus);
                });
        }

        $sertifikat = $query
            ->orderByDesc('tahun_akreditasi')
            ->orderByDesc('tanggal_berakhir')
            ->orderByDesc('id')
            ->get();

        $sekolah = Table::exists('sekolah') ? Sekolah::first() : null;
        $sekolahMeta = Table::exists('sekolah_meta') ? SekolahMeta::first() : null;

        $terbaru = $sertifikat->first();

        $stats = [
            'total' => $sertifikat->count(),
            'diunduh' => (int) $sertifikat->sum('diunduh'),
            'peringkat' => $terbaru?->peringkat ?: '-',
            'tahun' => $tahunLulus ?? $terbaru?->tahun_akreditasi,
        ];

        return view('sertifikat-akreditasi.publik', compact(
            'sertifikat', 'sekolah', 'sekolahMeta', 'stats', 'tahunLulus', 'tahunLulusInput'
        ));
    }

    /**
     * Unduh berkas dari halaman publik (hanya sertifikat yang dipublikasikan).
     */
    public function downloadPublic($id)
    {
        $sertifikat = SertifikatAkreditasi::aktif()->findOrFail($id);

        return $this->serveDownload($sertifikat);
    }

    /**
     * Aturan validasi formulir.
     *
     * @return array<string, mixed>
     */
    private function rules(bool $fileRequired): array
    {
        return [
            'judul' => 'required|string|max:200',
            'nomor_sertifikat' => 'nullable|string|max:120',
            'lembaga' => 'nullable|string|max:150',
            'peringkat' => 'nullable|string|max:60',
            'tahun_akreditasi' => 'nullable|integer|min:1990|max:' . (date('Y') + 1),
            'tanggal_mulai' => 'nullable|date',
            'tanggal_berakhir' => 'nullable|date',
            'keterangan' => 'nullable|string|max:2000',
            'file' => ($fileRequired ? 'required' : 'nullable') . '|file|mimes:pdf,jpg,jpeg,png,webp|max:10240',
            'is_active' => 'nullable|boolean',
        ];
    }

    /**
     * Pesan validasi berbahasa Indonesia.
     *
     * @return array<string, string>
     */
    private function messages(): array
    {
        return [
            'judul.required' => 'Judul sertifikat wajib diisi.',
            'file.required' => 'Berkas sertifikat wajib diunggah.',
            'file.mimes' => 'Berkas harus berformat PDF, JPG, PNG, atau WEBP.',
            'file.max' => 'Ukuran berkas maksimal 10 MB.',
            'tahun_akreditasi.integer' => 'Tahun akreditasi harus berupa angka.',
            'tanggal_berakhir.date' => 'Tanggal berakhir tidak valid.',
        ];
    }

    /**
     * Simpan berkas unggahan dan kembalikan metadata kolom berkas.
     *
     * @return array<string, mixed>|null
     */
    private function storeUploadedFile(Request $request): ?array
    {
        if (!$request->hasFile('file') || !$request->file('file')->isValid()) {
            return null;
        }

        $file = $request->file('file');
        $ext = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'pdf');
        $filename = 'sertifikat-' . now()->format('YmdHis') . '-' . Str::lower(Str::random(6)) . '.' . $ext;

        $path = $file->storeAs(self::DIRECTORY, $filename, self::DISK);
        if (!$path) {
            return null;
        }

        return [
            'file_path' => $path,
            'file_name_original' => $file->getClientOriginalName(),
            'file_size' => $file->getSize(),
            'file_mime' => $file->getClientMimeType(),
        ];
    }

    /**
     * Kirim berkas sebagai unduhan dan catat jumlah unduhan.
     */
    private function serveDownload(SertifikatAkreditasi $sertifikat)
    {
        $disk = Storage::disk(self::DISK);

        if (!$sertifikat->file_path || !$disk->exists($sertifikat->file_path)) {
            abort(404, 'Berkas sertifikat tidak ditemukan.');
        }

        $sertifikat->increment('diunduh');

        $ext = pathinfo($sertifikat->file_path, PATHINFO_EXTENSION) ?: 'pdf';
        $nama = 'Sertifikat_Akreditasi_'
            . ($sertifikat->tahun_akreditasi ? $sertifikat->tahun_akreditasi . '_' : '')
            . Str::slug($sertifikat->judul, '_')
            . '.' . $ext;

        $nama = preg_replace('/[^A-Za-z0-9._-]/', '_', $nama);

        return $disk->download($sertifikat->file_path, $nama, [
            'Content-Type' => $sertifikat->file_mime ?: 'application/octet-stream',
        ]);
    }

    /**
     * Nama pengunggah dari sesi.
     */
    private function userName(mixed $user): string
    {
        return (string) (is_array($user)
            ? ($user['nama'] ?? $user['name'] ?? 'Administrator')
            : ($user->nama ?? $user->name ?? 'Administrator'));
    }
}
