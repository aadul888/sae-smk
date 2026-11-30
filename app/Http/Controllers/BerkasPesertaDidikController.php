<?php

namespace App\Http\Controllers;

use App\Models\AdminAktivitas;
use App\Models\PesertaDidik;
use App\Models\PesertaDidikBerkas;
use App\Models\PesertaDidikMeta;
use App\Models\RolePermission;
use App\Services\ImageOptimizerService;
use App\Services\VervalPdBerkasRiwayatService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;


use App\Http\Controllers\Concerns\ChecksAuthenticatedSession;
use App\Support\ActorLabel;
use App\Support\Table;

class BerkasPesertaDidikController extends Controller
{
    use ChecksAuthenticatedSession;

    public function __construct(protected VervalPdBerkasRiwayatService $riwayatBerkas) {}

    

    private function resolveStudentContext(Request $request): array
    {
        $user = session('user');
        $userRole = $this->sessionRole();
        $userId = is_array($user) ? ($user['pengguna_id'] ?? ($user['id'] ?? null)) : ($user->pengguna_id ?? ($user->id ?? null));
        $userName = is_array($user) ? ($user['nama'] ?? ($user['name'] ?? 'Pengguna')) : ($user->nama ?? ($user->name ?? 'Pengguna'));

        $pdId = null;
        $allPdList = collect();

        if ($userRole === 'peserta_didik') {
            $pdId = is_array($user) ? ($user['peserta_didik_id'] ?? null) : ($user->peserta_didik_id ?? null);
            if (!$pdId && !empty($user['username'])) {
                $pdId = DB::table('peserta_didik')
                    ->where('nisn', $user['username'])
                    ->orWhere('nik', $user['username'])
                    ->value('peserta_didik_id');
            }
        } elseif ($userRole === 'orang_tua') {
            $pdId = session('parent_active_student_id') ?? (is_array($user) ? ($user['peserta_didik_id'] ?? null) : ($user->peserta_didik_id ?? null));
            if (!$pdId && !empty($user['username'])) {
                $pdId = DB::table('peserta_didik')
                    ->where('nisn', $user['username'])
                    ->orWhere('nik', $user['username'])
                    ->value('peserta_didik_id');
            }
        } else {
            // Admin, Guru, Tendik dapat melihat daftar dan memilih siswa
            if (Table::exists('peserta_didik')) {
                $allPdList = DB::table('peserta_didik')
                    ->select('peserta_didik_id', 'nama', 'nisn', 'nipd', 'nama_rombel')
                    ->orderBy('nama')
                    ->limit(200)
                    ->get();
            }

            $reqPdId = $request->get('peserta_didik_id');
            if ($reqPdId) {
                $pdId = $reqPdId;
            } elseif ($allPdList->isNotEmpty()) {
                $pdId = $allPdList->first()->peserta_didik_id;
            }
        }

        $pd = null;
        if ($pdId && Table::exists('peserta_didik')) {
            $pd = PesertaDidik::where('peserta_didik_id', $pdId)->first();
        }

        return [
            'userRole' => $userRole,
            'userName' => $userName,
            'pd' => $pd,
            'pdId' => $pdId,
            'allPdList' => $allPdList,
        ];
    }

    /**
     * Tampilan Modul Validasi Berkas Peserta Didik
     */
    public function index(Request $request)
    {
        if ($res = $this->checkAuth()) return $res;

        $ctx = $this->resolveStudentContext($request);
        $userRole = $ctx['userRole'];
        $userName = $ctx['userName'];
        $pd = $ctx['pd'];
        $allPdList = $ctx['allPdList'];

        if (!$pd) {
            return view('dashboard.berkas-peserta-didik', [
                'pd' => null,
                'userRole' => $userRole,
                'userName' => $userName,
                'allPdList' => $allPdList,
                'slots' => [],
                'berkasMap' => collect(),
                'stats' => [
                    'total' => 0,
                    'valid' => 0,
                    'tidak_valid' => 0,
                    'menunggu' => 0,
                    'belum_unggah' => 0,
                ],
            ])->with('error', 'Data profil peserta didik tidak ditemukan.');
        }

        // Ambil foto profil siswa
        $meta = PesertaDidikMeta::where('peserta_didik_id', $pd->peserta_didik_id)->first();
        $studentPhoto = $meta?->foto_url ?? null;

        // Ambil seluruh slot berkas baku
        $slots = PesertaDidikBerkas::getJenisBerkasOptions();

        // Ambil data berkas yang sudah diunggah siswa
        $berkasList = PesertaDidikBerkas::where('peserta_didik_id', $pd->peserta_didik_id)->get();
        $berkasMap = $berkasList->keyBy('jenis_berkas');

        // Hitung statistik
        $totalSlots = count($slots);
        $validCount = $berkasList->where('status', 'valid')->count();
        $tidakValidCount = $berkasList->where('status', 'tidak_valid')->count();
        $menungguCount = $berkasList->where('status', 'menunggu')->count();
        $uploadedCount = $berkasList->count();
        $belumUnggahCount = max(0, $totalSlots - $uploadedCount);

        $stats = [
            'total' => $totalSlots,
            'valid' => $validCount,
            'tidak_valid' => $tidakValidCount,
            'menunggu' => $menungguCount,
            'belum_unggah' => $belumUnggahCount,
        ];

        return view('dashboard.berkas-peserta-didik', compact(
            'pd',
            'userRole',
            'userName',
            'allPdList',
            'studentPhoto',
            'slots',
            'berkasMap',
            'stats'
        ));
    }

    /**
     * Upload File Berkas Siswa (HANYA 1 JENIS FILE: PDF)
     */
    public function upload(Request $request)
    {
        if ($res = $this->checkAuth()) return $res;

        $ctx = $this->resolveStudentContext($request);
        $pd = $ctx['pd'];
        $userName = $ctx['userName'];
        $userRole = $ctx['userRole'];
        $actorLabel = ActorLabel::for(session('user'));

        if (!$pd) {
            return back()->with('error', 'Peserta didik tidak ditemukan.');
        }

        $request->validate([
            'jenis_berkas' => 'required|string|in:akta_kelahiran,kartu_keluarga,ijazah_smp,ktp_orang_tua,kip_pip,lainnya',
            'file_berkas' => 'required|file|max:5120', // Maksimal 5MB, hanya PDF
        ], [
            'file_berkas.required' => 'Silakan pilih berkas PDF yang ingin diunggah.',
            'file_berkas.max' => 'Ukuran file PDF terlalu besar! Maksimal ukuran file adalah 5 MB.',
        ]);

        $file = $request->file('file_berkas');

        // Validasi PDF yang tahan perangkat. PWA/WebView (Android & iOS) sering
        // melaporkan getClientMimeType() sebagai application/octet-stream atau string
        // kosong untuk PDF sah, sehingga aturan `mimes:pdf` Laravel (menebak ekstensi
        // dari MIME) menolak unggahan sah. Patokan di sini: ekstensi .pdf DAN tanda
        // tangan %PDF di awal berkas — tidak bergantung pada MIME yang dilaporkan
        // perangkat. MIME client & MIME nyata hanya dicatat untuk log diagnosa.
        $extension  = strtolower($file->getClientOriginalExtension());
        $clientMime = strtolower((string) $file->getClientMimeType());
        $realMime   = strtolower((string) (@mime_content_type($file->getRealPath()) ?: ''));

        // Spesifikasi PDF: header %PDF- harus berada dalam 1024 byte pertama.
        $head = (string) @file_get_contents($file->getRealPath(), false, null, 0, 1024);
        $isPdf = $extension === 'pdf' && str_contains($head, '%PDF');

        if (!$isPdf) {
            Log::error('Unggah berkas ditolak: bukan PDF', [
                'peserta_didik_id' => $pd->peserta_didik_id,
                'user_role'        => $userRole,
                'extension'        => $extension,
                'client_mime'      => $clientMime,
                'real_mime'        => $realMime,
                'file_size'        => $file->getSize(),
                'head_sample'      => $head !== '' ? bin2hex(substr($head, 0, 8)) : '(kosong)',
                'file_name'        => $file->getClientOriginalName(),
            ]);

            return back()->with('error', $file->getSize() < 1
                ? 'Berkas yang diunggah kosong (0 byte). Simpan/unduh berkas ke perangkat dulu, lalu pilih ulang dari folder Unduhan.'
                : 'File yang diunggah bukan file PDF yang valid. Pastikan berkas berekstensi .pdf dan isinya benar-benar PDF.');
        }

        $jenisBerkas = $request->input('jenis_berkas');
        $slots = PesertaDidikBerkas::getJenisBerkasOptions();
        $namaBerkas = $slots[$jenisBerkas]['label'] ?? 'Dokumen PDF Siswa';

        try {
            // Cek jika berkas lama ada di database dan storage, hapus file lama untuk menghemat kapasitas
            $existing = PesertaDidikBerkas::where('peserta_didik_id', $pd->peserta_didik_id)
                ->where('jenis_berkas', $jenisBerkas)
                ->first();

            // `file_path` bisa kosong (mis. verifikasi fisik/manual) — Storage::delete('') akan
            // menghapus direktori akar. Hanya hapus bila benar-benar ada berkas.
            if ($existing && !empty($existing->file_path) && Storage::disk('public')->exists($existing->file_path)) {
                Storage::disk('public')->delete($existing->file_path);
            }

            // Simpan file ke direktori khusus per siswa di storage/app/public/berkas_siswa/{pd_id}
            $directory = 'berkas_siswa/' . $pd->peserta_didik_id;
            // Nama berkas digenerate acak saat unggah — tidak memakai nama asli
            // maupun jenis dokumen, agar tidak bisa ditebak dari URL.
            $hasil = app(ImageOptimizerService::class)->optimizeAndSaveImage(
                $file,
                storage_path('app/public/' . $directory),
                Str::random(24)
            );
            $savedPath = $directory . '/' . $hasil['filename'];

            // Simpan atau perbarui record di tabel `peserta_didik_berkas`
            // Status di-reset ke 'menunggu', catatan penolakan dibersihkan
            $berkas = PesertaDidikBerkas::updateOrCreate(
                [
                    'peserta_didik_id' => $pd->peserta_didik_id,
                    'jenis_berkas' => $jenisBerkas,
                ],
                [
                    'nama_berkas' => $namaBerkas,
                    'file_path' => $savedPath,
                    'file_name' => mb_substr($file->getClientOriginalName(), 0, 255),
                    'file_size' => $hasil['size'],
                    'mime_type' => mb_substr($hasil['mime'], 0, 50),
                    'status' => 'menunggu',
                    'catatan_penolakan' => null,
                    'rekomendasi_penolakan' => null,
                    'verified_by' => null,
                    'verified_at' => null,
                    'uploaded_by' => mb_substr($userName . ' (' . $actorLabel . ')', 0, 100),
                    // Waktu unggah bergeser tiap ganti berkas → memindahkan siswa
                    // ke bawah antrean validasi (lihat KesiswaanQueryService::getBerkasTab).
                    'uploaded_at' => now(),
                ]
            );

            if (class_exists(AdminAktivitas::class)) {
                AdminAktivitas::record(
                    "Upload Berkas Siswa ({$namaBerkas}): {$pd->nama}",
                    'Kesiswaan',
                    "File PDF {$file->getClientOriginalName()} berhasil diunggah dan menunggu verifikasi.",
                    'info'
                );
            }

            // Riwayat PER SISWA: unggahan menempel pada NISN siswa, bukan pengguna.
            $this->riwayatBerkas->catatDokumen(
                $pd,
                $jenisBerkas,
                'upload',
                $existing->status ?? null,
                'menunggu',
                "File PDF \"{$file->getClientOriginalName()}\" diunggah oleh {$userName} ({$actorLabel}); menunggu verifikasi.",
                $userName,
                'Berkas Peserta Didik',
                null,
                $file->getClientOriginalName(),
                (int) ($hasil['size'] ?? 0),
                $actorLabel
            );
        } catch (\Throwable $e) {
            // Kesalahan pemrosesan berkas (jenis/konten ditolak, penyimpanan gagal,
            // nama berkas terlalu panjang, dsb.) harus muncul sebagai pesan validasi —
            // bukan 500 Server Internal. Detail lengkap ditulis ke log agar bisa dilacak.
            Log::error('Gagal unggah berkas peserta didik', [
                'peserta_didik_id' => $pd->peserta_didik_id,
                'user_role'        => $userRole,
                'jenis_berkas'     => $jenisBerkas,
                'file_name'        => $file->getClientOriginalName(),
                'file_size'        => $file->getSize(),
                'client_mime'      => $clientMime,
                'real_mime'        => $realMime,
                'exception'        => $e::class,
                'message'          => $e->getMessage(),
            ]);

            return back()->with('error', 'Berkas gagal diunggah: ' . $e->getMessage());
        }

        return back()->with('success', "Berkas \"{$namaBerkas}\" berhasil diunggah dalam format PDF. Tim Kesiswaan akan memvalidasi dokumen Anda.");
    }

    /**
     * Preview / Stream File PDF Berkas Siswa
     */
    public function preview($id)
    {
        if ($res = $this->checkAuth()) return $res;

        $user = session('user');
        $userRole = $this->sessionRole();
        $userId = is_array($user) ? ($user['pengguna_id'] ?? ($user['id'] ?? null)) : ($user->pengguna_id ?? ($user->id ?? null));

        $berkas = PesertaDidikBerkas::findOrFail($id);

        // Otorisasi: Siswa hanya boleh lihat berkas miliknya sendiri, kecuali staf kesiswaan/admin/guru
        if ($userRole === 'peserta_didik') {
            $myPdId = is_array($user) ? ($user['peserta_didik_id'] ?? null) : ($user->peserta_didik_id ?? null);
            if (!$myPdId && !empty($user['username'])) {
                $myPdId = DB::table('peserta_didik')->where('nisn', $user['username'])->orWhere('nik', $user['username'])->value('peserta_didik_id');
            }
            if ($myPdId !== $berkas->peserta_didik_id) {
                abort(403, 'Akses ditolak. Anda tidak berhak melihat dokumen siswa lain.');
            }
        }

        if (empty($berkas->file_path) || !Storage::disk('public')->exists($berkas->file_path)) {
            abort(404, 'File PDF tidak ditemukan di server penyimpanan.');
        }

        $fullPath = Storage::disk('public')->path($berkas->file_path);

        // setContentDisposition menangani nama non-ASCII/kutip/baris-baru dengan aman
        // (RFC 6266), berbeda dari menyusun header manual yang bisa memicu error 500.
        //
        // `no-store` penting: URL pratinjau memakai `id` yang TETAP saat siswa mengganti
        // berkas (baris DB di-update, bukan dibuat baru). Tanpa ini, service worker
        // (stale-while-revalidate) atau cache HTTP menyajikan PDF lama.
        return response()->file($fullPath, [
            'Content-Type'  => 'application/pdf',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            'Pragma'        => 'no-cache',
        ])->setContentDisposition('inline', $berkas->file_name ?: basename($fullPath));
    }

    /**
     * Hapus berkas digital peserta didik. HANYA Administrator yang boleh menghapus.
     */
    public function destroy($id)
    {
        if ($res = $this->checkAuth()) return $res;

        $userRole = $this->sessionRole();
        if ($userRole !== 'admin') {
            return response()->json(['status' => 'error', 'message' => 'Hanya Administrator yang dapat menghapus dokumen peserta didik.'], 403);
        }

        $berkas = PesertaDidikBerkas::find($id);
        if (!$berkas) {
            return response()->json(['status' => 'error', 'message' => 'Dokumen tidak ditemukan.'], 404);
        }

        $nama = $berkas->nama_berkas;
        $pdId = $berkas->peserta_didik_id;

        if (!empty($berkas->file_path)) {
            Storage::disk('public')->delete($berkas->file_path);
        }
        $berkas->delete();

        $user = session('user');
        $userName = is_array($user) ? ($user['nama'] ?? ($user['name'] ?? 'Administrator')) : ($user->nama ?? ($user->name ?? 'Administrator'));
        $actorLabel = ActorLabel::for($user);
        $pd = PesertaDidik::where('peserta_didik_id', $pdId)->first();

        // Riwayat PER SISWA: penghapusan dokumen tercatat pada NISN siswa.
        $this->riwayatBerkas->catatDokumen(
            $pd,
            $berkas->jenis_berkas,
            'hapus',
            $berkas->status,
            null,
            "Dokumen \"{$nama}\" dihapus oleh {$userName} ({$actorLabel}).",
            $userName,
            'Berkas Peserta Didik',
            null,
            $berkas->file_name ?: null,
            $berkas->file_size ? (int) $berkas->file_size : null,
            $actorLabel
        );

        if (class_exists(AdminAktivitas::class)) {
            AdminAktivitas::record(
                "Hapus Berkas Peserta Didik: {$pd?->nama} - {$nama}",
                'Kesiswaan',
                "Dokumen \"{$nama}\" dihapus oleh {$userName} (Administrator).",
                'warning'
            );
        }

        return response()->json(['status' => 'success', 'message' => "Dokumen \"{$nama}\" berhasil dihapus."]);
    }
}
