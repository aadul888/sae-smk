<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Models\RolePermission;
use App\Models\Persuratan;
use App\Models\PersuratanDisposisi;
use App\Services\PersuratanHddService;
use App\Services\PersuratanImportService;
use App\Http\Controllers\Concerns\ChecksAuthenticatedSession;

class SuratMasukController extends Controller
{
    use ChecksAuthenticatedSession;

    
    /**
     * Tampilan Buku Agenda Surat Masuk
     */
    public function index(Request $request)
    {
        if ($res = $this->checkAuth()) return $res;

        $user = session('user');
        $role = is_array($user) ? ($user['role'] ?? '') : ($user->role ?? '');

        if (!RolePermission::canAccess($user ?: $role, 'menu_surat_masuk', 'read')) {
            abort(403, 'Akses ke modul surat masuk tidak diizinkan.');
        }

        $canCreate = RolePermission::canAccess($user ?: $role, 'menu_surat_masuk', 'create');
        $canRead   = RolePermission::canAccess($user ?: $role, 'menu_surat_masuk', 'read');
        $canUpdate = RolePermission::canAccess($user ?: $role, 'menu_surat_masuk', 'update');
        $canDelete = RolePermission::canAccess($user ?: $role, 'menu_surat_masuk', 'delete');

        // Statistik Surat Masuk
        $stats = [
            'total'    => Persuratan::where('jenis_surat', 'masuk')->count(),
            'menunggu' => Persuratan::where('jenis_surat', 'masuk')->where('status', 'menunggu_disposisi')->count(),
            'proses'   => Persuratan::where('jenis_surat', 'masuk')->where('status', 'diproses')->count(),
            'selesai'  => Persuratan::where('jenis_surat', 'masuk')->where('status', 'selesai')->count(),
        ];

        $q          = trim($request->get('q', ''));
        $status     = $request->get('status', '');
        $filterPtk  = $request->get('ptk_id', '');
        $bulan      = $request->get('bulan', '');
        $tglMulai   = $request->get('tanggal_mulai', '');
        $tglSelesai = $request->get('tanggal_selesai', '');
        $sort       = $request->get('sort', 'tanggal_surat');
        $sortDir    = strtolower($request->get('sort_dir', $request->get('dir', 'desc'))) === 'asc' ? 'asc' : 'desc';
        $perPageVal = $request->get('perPage', $request->get('per_page', '25'));
        $perPage    = in_array($perPageVal, ['10', '15', '25', '50', '100']) ? (int)$perPageVal : 25;

        $query = Persuratan::where('jenis_surat', 'masuk')
            ->with(['latestDisposisi.ptk', 'disposisi.ptk']);

        if ($q !== '') {
            $query->where(function ($b) use ($q) {
                $b->where('nomor_surat', 'like', "%{$q}%")
                  ->orWhere('perihal', 'like', "%{$q}%")
                  ->orWhere('pengirim_asal', 'like', "%{$q}%")
                  ->orWhere('keterangan', 'like', "%{$q}%")
                  ->orWhere('kode_indeks', 'like', "%{$q}%");
            });
        }

        if ($status !== '') {
            $query->where('status', $status);
        }

        if ($filterPtk !== '') {
            $query->whereHas('disposisi', function ($b) use ($filterPtk) {
                $b->where('ptk_id_tujuan', $filterPtk);
            });
        }

        // Filter bulan (1-12) dan rentang tanggal surat.
        if ($bulan !== '' && $bulan !== 'semua') {
            $query->whereMonth('tanggal_surat', (int) $bulan);
        }
        if ($tglMulai !== '') {
            $query->whereDate('tanggal_surat', '>=', $tglMulai);
        }
        if ($tglSelesai !== '') {
            $query->whereDate('tanggal_surat', '<=', $tglSelesai);
        }

        $allowedSorts = ['nomor_surat', 'tanggal_surat', 'tanggal_diterima', 'status', 'created_at', 'pengirim_asal'];
        if (in_array($sort, $allowedSorts)) {
            $query->orderBy($sort, $sortDir);
        } else {
            $query->orderBy('tanggal_surat', 'desc');
        }

        $items = $query->paginate($perPage)->withQueryString();

        // Master GTK untuk filter tujuan disposisi.
        $ptkList = DB::table('gtk')
            ->select('ptk_id', 'nama')
            ->orderBy('nama')
            ->get();

        // Master Indeks Klasifikasi Surat
        $indeksList = DB::table('ref_indeks_surat')->where('is_active', true)->orderBy('kode')->get();

        // Cek status HDD
        $hddStatus = PersuratanHddService::checkStatus();

        return view('dashboard.persuratan.masuk', compact(
            'stats',
            'items',
            'q',
            'status',
            'filterPtk',
            'bulan',
            'tglMulai',
            'tglSelesai',
            'sort',
            'sortDir',
            'perPage',
            'canCreate',
            'canRead',
            'canUpdate',
            'canDelete',
            'ptkList',
            'indeksList',
            'hddStatus'
        ));
    }

    /**
     * Catat Surat Masuk Baru + Simpan Berkas Fisik ke Harddisk
     */
    public function store(Request $request)
    {
        if ($res = $this->checkAuth()) return $res;

        $user = session('user');
        $role = is_array($user) ? ($user['role'] ?? '') : ($user->role ?? '');

        if (!RolePermission::canAccess($user ?: $role, 'menu_surat_masuk', 'create')) {
            abort(403, 'Akses ditolak.');
        }

        $request->validate([
            'nomor_surat' => 'required|string|max:100',
            'perihal' => 'required|string|max:255',
            'pengirim_asal' => 'required|string|max:200',
            'tanggal_surat' => 'required|date',
            'tanggal_diterima' => 'nullable|date',
            'kode_indeks' => 'nullable|string|max:50',
            'status' => 'nullable|string|in:menunggu_disposisi,diproses,selesai,diarsipkan',
            'keterangan' => 'nullable|string|max:1000',
            'file_arsip' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:10240', // max 10MB
        ]);

        $filePath = null;
        $fileSize = null;
        $fileNameOriginal = null;

        if ($request->hasFile('file_arsip')) {
            $uploaded = PersuratanHddService::storeFile($request->file('file_arsip'), 'masuk');
            $filePath = $uploaded['relative_path'];
            $fileSize = $uploaded['file_size'];
            $fileNameOriginal = $uploaded['file_name_original'];
        }

        $userName = is_array($user) ? ($user['nama'] ?? ($user['name'] ?? 'Petugas')) : ($user->nama ?? ($user->name ?? 'Petugas'));

        $persuratan = Persuratan::create([
            'nomor_surat' => trim($request->nomor_surat),
            'kode_indeks' => null, // Surat masuk tidak menggunakan relasi kode indeks internal sekolah
            'jenis_surat' => 'masuk',
            'perihal' => trim($request->perihal),
            'pengirim_asal' => trim($request->pengirim_asal),
            'tujuan_penerima' => 'SMK SAE',
            'tanggal_surat' => $request->tanggal_surat,
            'tanggal_diterima' => $request->tanggal_diterima ?: date('Y-m-d'),
            'status' => $request->status ?: 'menunggu_disposisi',
            'file_path' => $filePath,
            'file_size' => $fileSize,
            'file_name_original' => $fileNameOriginal,
            'keterangan' => $request->keterangan ? trim($request->keterangan) : null,
            'created_by' => $userName,
        ]);

        return redirect()->route('dashboard.persuratan.masuk.index')->with('success', "Surat masuk nomor {$persuratan->nomor_surat} berhasil dicatat.");
    }

    /**
     * Tampilkan Detail Surat Masuk & Riwayat Disposisi (JSON untuk Modal)
     */
    public function show($id): JsonResponse
    {
        $surat = Persuratan::where('jenis_surat', 'masuk')->findOrFail($id);
        $disposisi = PersuratanDisposisi::with('ptk')->where('persuratan_id', $id)->orderByDesc('id')->get();

        return response()->json([
            'success' => true,
            'data' => $surat,
            'disposisi' => $disposisi,
            'has_file' => !empty($surat->file_path),
            'file_url' => !empty($surat->file_path) ? route('dashboard.persuratan.dokumen.view', $surat->id) : null,
            'file_download_url' => !empty($surat->file_path) ? route('dashboard.persuratan.dokumen.download', $surat->id) : null,
        ]);
    }

    /**
     * Update Data Surat Masuk + Ganti Berkas di HDD jika Ada
     */
    public function update(Request $request, $id)
    {
        if ($res = $this->checkAuth()) return $res;

        $user = session('user');
        $role = is_array($user) ? ($user['role'] ?? '') : ($user->role ?? '');

        if (!RolePermission::canAccess($user ?: $role, 'menu_surat_masuk', 'update')) {
            abort(403, 'Akses ditolak.');
        }

        $surat = Persuratan::where('jenis_surat', 'masuk')->findOrFail($id);

        $request->validate([
            'nomor_surat' => 'required|string|max:100',
            'perihal' => 'required|string|max:255',
            'pengirim_asal' => 'required|string|max:200',
            'tanggal_surat' => 'required|date',
            'tanggal_diterima' => 'nullable|date',
            'kode_indeks' => 'nullable|string|max:50',
            'status' => 'nullable|string|in:menunggu_disposisi,diproses,selesai,diarsipkan',
            'keterangan' => 'nullable|string|max:1000',
            'file_arsip' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:10240',
        ]);

        $data = [
            'nomor_surat' => trim($request->nomor_surat),
            'kode_indeks' => null, // Surat masuk tidak menggunakan relasi kode indeks internal sekolah
            'perihal' => trim($request->perihal),
            'pengirim_asal' => trim($request->pengirim_asal),
            'tanggal_surat' => $request->tanggal_surat,
            'tanggal_diterima' => $request->tanggal_diterima ?: $surat->tanggal_diterima,
            'status' => $request->status ?: $surat->status,
            'keterangan' => $request->keterangan ? trim($request->keterangan) : null,
        ];

        if ($request->hasFile('file_arsip')) {
            // Hapus file lama jika ada
            if ($surat->file_path) {
                PersuratanHddService::deleteFile($surat->file_path);
            }

            $uploaded = PersuratanHddService::storeFile($request->file('file_arsip'), 'masuk');
            $data['file_path'] = $uploaded['relative_path'];
            $data['file_size'] = $uploaded['file_size'];
            $data['file_name_original'] = $uploaded['file_name_original'];
        }

        $surat->update($data);

        return redirect()->route('dashboard.persuratan.masuk.index')->with('success', 'Data surat masuk berhasil diperbarui.');
    }

    /**
     * Hapus Surat Masuk + Hapus Berkas Fisik di HDD
     */
    public function destroy($id)
    {
        if ($res = $this->checkAuth()) return $res;

        $user = session('user');
        $role = is_array($user) ? ($user['role'] ?? '') : ($user->role ?? '');

        if (!RolePermission::canAccess($user ?: $role, 'menu_surat_masuk', 'delete')) {
            abort(403, 'Akses ditolak.');
        }

        $surat = Persuratan::where('jenis_surat', 'masuk')->findOrFail($id);

        // Hapus berkas fisik di HDD
        if ($surat->file_path) {
            PersuratanHddService::deleteFile($surat->file_path);
        }

        // Hapus disposisi terkait
        PersuratanDisposisi::where('persuratan_id', $id)->delete();
        $surat->delete();

        return redirect()->route('dashboard.persuratan.masuk.index')->with('success', 'Surat masuk beserta arsip dokumennya berhasil dihapus.');
    }

    /**
     * Buat atau Tambahkan Lembar Disposisi Surat Masuk
     */
    public function disposisi(Request $request, $id)
    {
        if ($res = $this->checkAuth()) return $res;

        $user = session('user');
        $role = is_array($user) ? ($user['role'] ?? '') : ($user->role ?? '');

        if (!RolePermission::canAccess($user ?: $role, 'menu_surat_masuk', 'update')) {
            abort(403, 'Akses ditolak.');
        }

        $surat = Persuratan::where('jenis_surat', 'masuk')->findOrFail($id);

        $request->validate([
            'disposisi_dari' => 'nullable|string|max:100',
            'disposisi_ke' => 'required|string|max:100',
            'ptk_id_tujuan' => 'nullable|string|max:100',
            'instruksi' => 'required|string|max:100',
            'catatan' => 'nullable|string|max:1000',
            'tanggal_disposisi' => 'nullable|date',
            'status' => 'nullable|string|in:menunggu,diproses,selesai',
        ]);

        PersuratanDisposisi::create([
            'persuratan_id' => $id,
            'disposisi_dari' => $request->disposisi_dari ?: 'Kepala Sekolah',
            'disposisi_ke' => trim($request->disposisi_ke),
            'ptk_id_tujuan' => $request->ptk_id_tujuan ?: null,
            'instruksi' => trim($request->instruksi),
            'catatan' => $request->catatan ? trim($request->catatan) : null,
            'tanggal_disposisi' => $request->tanggal_disposisi ?: date('Y-m-d'),
            'status' => $request->status ?: 'diproses',
        ]);

        // Update status surat ke diproses
        $surat->update(['status' => 'diproses']);

        return redirect()->route('dashboard.persuratan.masuk.index')->with('success', 'Lembar disposisi surat masuk berhasil disimpan.');
    }

    /**
     * Cetak Lembar Disposisi Resmi Ber-Kop Sekolah
     */
    public function cetakDisposisi(Request $request, $id)
    {
        $surat = Persuratan::where('jenis_surat', 'masuk')->findOrFail($id);
        $sekolah = DB::table('sekolah')->first();
        $sekolahMeta = \App\Models\SekolahMeta::first();

        $orientasi = in_array(strtolower($request->get('orientasi', 'portrait')), ['portrait', 'landscape'])
            ? strtolower($request->get('orientasi', 'portrait'))
            : 'portrait';

        // Ambil data disposisi terakhir (view mengharapkan satu model, bukan collection)
        $disposisi = PersuratanDisposisi::where('persuratan_id', $surat->id)->orderByDesc('id')->first();

        $disposisiTujuan = $disposisi ? explode(',', (string) $disposisi->disposisi_ke) : [];
        $disposisiTujuan = array_map('trim', $disposisiTujuan);
        $disposisiTujuanLain = $disposisi?->disposisi_ke;
        $disposisiInstruksi = $disposisi?->instruksi ?: 'Tanggapi / Tindak Lanjuti';
        $disposisiCatatan = $disposisi?->catatan;

        $kepsek = DB::table('gtk')
            ->where(function ($q) {
                $q->where('jenis_ptk_id_str', 'like', '%Kepala Sekolah%')
                  ->orWhere('jabatan_ptk_id_str', 'like', '%Kepala Sekolah%');
            })
            ->first();

        $kepalaTas = DB::table('ptk_tugas_tambahan as ptt')
            ->join('ref_tugas_tambahan as rtt', 'ptt.tugas_tambahan_id', '=', 'rtt.id')
            ->join('gtk', 'ptt.ptk_id', '=', 'gtk.ptk_id')
            ->where('rtt.kode', 'KEPALA_TAS')
            ->where('ptt.is_active', true)
            ->select('gtk.nama', 'gtk.nip', 'gtk.nuptk')
            ->first();

        $docId = 'SAE-DISP-' . $surat->id;
        $qrVerifyUrl = url('/v/doc/' . $docId);
        $qrUri = \App\Services\QrCodeService::generateDataUri($qrVerifyUrl, 140, 1);

        return view('dashboard.persuratan.cetak-disposisi', compact(
            'surat',
            'sekolah',
            'sekolahMeta',
            'orientasi',
            'disposisi',
            'disposisiTujuan',
            'disposisiTujuanLain',
            'disposisiInstruksi',
            'disposisiCatatan',
            'kepsek',
            'kepalaTas',
            'docId',
            'qrUri'
        ));
    }

    /**
     * Cetak Buku Agenda Surat Masuk Resmi (Format Landscape A4 Kedinasan)
     */
    public function cetakAgenda(Request $request)
    {
        $user = session('user');
        $role = is_array($user) ? ($user['role'] ?? '') : ($user->role ?? '');
        if (!RolePermission::canAccess($user ?: $role, 'menu_surat_masuk', 'read') && !RolePermission::canAccess($user ?: $role, 'menu_persuratan', 'read')) {
            abort(403, 'Akses pencetakan buku agenda surat masuk tidak diizinkan.');
        }

        $data = \App\Services\SuratAgendaEkspedisiService::buildAgendaData($request, 'masuk');

        return view('dashboard.persuratan.cetak-agenda', $data);
    }

    /**
     * Render / Preview Berkas Dokumen dari HDD Komputer
     */
    public function viewDokumen($id)
    {
        $user = session('user');
        $role = is_array($user) ? ($user['role'] ?? '') : ($user->role ?? '');
        if (!RolePermission::canAccess($user ?: $role, 'menu_surat_masuk', 'read') && !RolePermission::canAccess($user ?: $role, 'menu_surat_keluar', 'read') && !RolePermission::canAccess($user ?: $role, 'menu_persuratan', 'read')) {
            abort(403, 'Akses ditolak.');
        }

        $surat = Persuratan::findOrFail($id);
        if (empty($surat->file_path)) {
            abort(404, 'Dokumen surat ini tidak memiliki lampiran berkas.');
        }

        return PersuratanHddService::streamFile($surat->file_path);
    }

    /**
     * Unduh Berkas Dokumen dari HDD Komputer
     */
    public function downloadDokumen($id)
    {
        $user = session('user');
        $role = is_array($user) ? ($user['role'] ?? '') : ($user->role ?? '');
        if (!RolePermission::canAccess($user ?: $role, 'menu_surat_masuk', 'read') && !RolePermission::canAccess($user ?: $role, 'menu_surat_keluar', 'read') && !RolePermission::canAccess($user ?: $role, 'menu_persuratan', 'read')) {
            abort(403, 'Akses ditolak.');
        }

        $surat = Persuratan::findOrFail($id);
        if (empty($surat->file_path)) {
            abort(404, 'Dokumen surat ini tidak memiliki lampiran berkas.');
        }

        return PersuratanHddService::downloadFile($surat->file_path, $surat->file_name_original);
    }

    /**
     * Unduh template import Surat Masuk.
     */
    public function templateImport(PersuratanImportService $service)
    {
        $path = $service->generateTemplateFile('masuk');

        return response()->download($path, 'Format_Import_Surat_Masuk.xlsx')->deleteFileAfterSend(true);
    }

    /**
     * Import Surat Masuk dari Excel/CSV.
     */
    public function importExcel(Request $request, PersuratanImportService $service)
    {
        if ($res = $this->checkAuth()) return $res;

        $user = session('user');
        $role = is_array($user) ? ($user['role'] ?? '') : ($user->role ?? '');

        if (!RolePermission::canAccess($user ?: $role, 'menu_surat_masuk', 'create')) {
            return response()->json(['status' => 'error', 'message' => 'Tidak berwenang mengimpor data.'], 403);
        }

        $request->validate([
            'file_excel' => ['required', 'file', 'max:20480', 'mimes:xlsx,xls,csv,txt', 'extensions:xlsx,xls,csv,txt'],
        ], [
            'file_excel.required' => 'Berkas Excel wajib dipilih.',
            'file_excel.mimes'    => 'Format tidak didukung. Gunakan Excel (.xlsx/.xls) atau CSV.',
        ]);

        $userName = is_array($user) ? ($user['nama'] ?? ($user['name'] ?? 'Petugas')) : ($user->nama ?? ($user->name ?? 'Petugas'));

        try {
            $hasil = $service->import($request->file('file_excel'), 'masuk', $userName);
        } catch (\Throwable $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 422);
        }

        return response()->json([
            'status'  => 'success',
            'message' => "Import selesai: {$hasil['imported']} surat masuk ditambahkan, {$hasil['updated']} diperbarui, {$hasil['skipped']} dilewati.",
            'summary' => $hasil,
        ]);
    }
}
