<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ChecksAuthenticatedSession;
use App\Models\RolePermission;
use App\Support\KibGolongan;
use App\Support\Table;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Controller Kartu Inventaris Barang (KIB) Sarpras.
 *
 * KIB = view per-golongan barang (A–F) dari `sarpras_aset`, pelengkap KIR
 * (view per-ruangan). Tidak ada tabel/kolom baru: golongan diturunkan dari
 * `kategori` lewat App\Support\KibGolongan.
 */
class SarprasKibController extends Controller
{
    use ChecksAuthenticatedSession;

    /** Ekspresi SQL: kategori -> golongan KIB (selaras KibGolongan). */
    private function golonganExpr(): string
    {
        return "CASE WHEN sa.kategori = 'Lainnya' OR sa.kategori IS NULL THEN 'E' "
            ."WHEN sa.kategori IN ('Elektronik','Mebel/Furnitur','Kendaraan','Alat Peraga','Mesin') THEN 'B' "
            ."ELSE 'E' END";
    }

    private function baseQuery(Request $request, string $golongan)
    {
        $search = trim($request->query('q', ''));
        $gedungFilter = trim($request->query('gedung', ''));
        $kondisiF = trim($request->query('kondisi', ''));
        $sumberF = trim($request->query('sumber_dana', ''));
        $tahunF = trim($request->query('tahun', ''));

        $query = DB::table('sarpras_aset as sa')
            ->leftJoin('sarpras_ruang as sr', 'sa.ruang_id', '=', 'sr.id')
            ->leftJoin('jurusan_meta as jm', 'sa.jurusan_id', '=', 'jm.jurusan_id')
            ->select('sa.*', 'sr.nama_ruang', 'sr.gedung', 'jm.singkatan as jurusan_singkatan');

        // Filter golongan
        if ($golongan !== '') {
            $query->whereRaw($this->golonganExpr().' = ?', [$golongan]);
        }
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('sa.kode_aset', 'like', "%{$search}%")
                    ->orWhere('sa.nama_barang', 'like', "%{$search}%")
                    ->orWhere('sa.merk_tipe', 'like', "%{$search}%")
                    ->orWhere('sr.nama_ruang', 'like', "%{$search}%");
            });
        }
        if ($gedungFilter !== '') {
            $query->where('sr.gedung', $gedungFilter);
        }
        if ($kondisiF !== '') {
            $query->where('sa.kondisi', $kondisiF);
        }
        if ($sumberF !== '') {
            $query->where('sa.sumber_dana', $sumberF);
        }
        if ($tahunF !== '') {
            $query->where('sa.tahun_perolehan', (int) $tahunF);
        }

        return $query;
    }

    public function index(Request $request)
    {
        if ($res = $this->checkAuth()) {
            return $res;
        }

        $user = session('user');
        $role = is_array($user) ? ($user['role'] ?? '') : ($user->role ?? '');

        $canRead = RolePermission::canAccess($user ?: $role, 'menu_sarpras', 'read')
            || RolePermission::canAccess($user ?: $role, 'menu_inventaris', 'read');
        $canUpdate = RolePermission::canAccess($user ?: $role, 'menu_sarpras', 'update')
            || RolePermission::canAccess($user ?: $role, 'menu_inventaris', 'update');

        $golonganFilter = strtoupper(trim($request->query('golongan', '')));
        if ($golonganFilter !== '' && ! KibGolongan::valid($golonganFilter)) {
            $golonganFilter = '';
        }

        // Rekap per golongan (jenis, unit, nilai, kondisi)
        $rekap = [];
        foreach (array_keys(KibGolongan::LABELS) as $g) {
            $rekap[$g] = ['jenis' => 0, 'unit' => 0, 'nilai' => 0.0, 'baik' => 0, 'rr' => 0, 'rb' => 0];
        }
        if (Table::exists('sarpras_aset')) {
            $raw = DB::table('sarpras_aset as sa')
                ->selectRaw($this->golonganExpr().' as gol, COUNT(*) as jenis, '
                    .'SUM(sa.jumlah) as unit, SUM(COALESCE(sa.harga_perolehan,0) * sa.jumlah) as nilai, '
                    .'SUM(COALESCE(sa.jumlah_baik,0)) as baik, '
                    .'SUM(COALESCE(sa.jumlah_rusak_ringan,0)) as rr, '
                    .'SUM(COALESCE(sa.jumlah_rusak_berat,0)) as rb')
                ->groupBy('gol')
                ->get();

            foreach ($raw as $r) {
                $g = strtoupper((string) $r->gol);
                if (! isset($rekap[$g])) {
                    continue;
                }
                $rekap[$g] = [
                    'jenis' => (int) $r->jenis,
                    'unit' => (int) $r->unit,
                    'nilai' => (float) $r->nilai,
                    'baik' => (int) $r->baik,
                    'rr' => (int) $r->rr,
                    'rb' => (int) $r->rb,
                ];
            }
        }

        $statTotalUnit = array_sum(array_column($rekap, 'unit'));
        $statTotalJenis = array_sum(array_column($rekap, 'jenis'));
        $statTotalNilai = array_sum(array_column($rekap, 'nilai'));
        $statTotalRb = array_sum(array_column($rekap, 'rb'));

        $gedungList = DB::table('sarpras_ruang')->whereNotNull('gedung')->where('gedung', '<>', '')
            ->distinct()->orderBy('gedung')->pluck('gedung');
        $sumberList = DB::table('sarpras_aset')->whereNotNull('sumber_dana')->where('sumber_dana', '<>', '')
            ->distinct()->orderBy('sumber_dana')->pluck('sumber_dana');
        $tahunList = DB::table('sarpras_aset')->whereNotNull('tahun_perolehan')
            ->distinct()->orderBy('tahun_perolehan', 'desc')->pluck('tahun_perolehan');

        $perPage = (int) $request->query('perPage', $request->query('per_page', 15));
        $perPage = in_array($perPage, [10, 15, 25, 50, 100], true) ? $perPage : 15;

        $list = $this->baseQuery($request, $golonganFilter)
            ->orderByRaw($this->golonganExpr().' asc')
            ->orderBy('sa.nama_barang', 'asc')
            ->paginate($perPage)
            ->withQueryString();

        return view('dashboard.sarpras.kib', compact(
            'list',
            'rekap',
            'gedungList',
            'sumberList',
            'tahunList',
            'golonganFilter',
            'statTotalUnit',
            'statTotalJenis',
            'statTotalNilai',
            'statTotalRb',
            'canRead',
            'canUpdate',
            'perPage'
        ) + [
            'search' => trim($request->query('q', '')),
            'gedungFilter' => trim($request->query('gedung', '')),
            'kondisiFilter' => trim($request->query('kondisi', '')),
            'sumberFilter' => trim($request->query('sumber_dana', '')),
            'tahunFilter' => trim($request->query('tahun', '')),
        ]);
    }

    public function cetak(Request $request)
    {
        if ($res = $this->checkAuth()) {
            return $res;
        }

        $golongan = strtoupper(trim($request->query('golongan', '')));
        if ($golongan === '' || ! KibGolongan::valid($golongan)) {
            $golongan = 'B';
        }

        $items = $this->baseQuery($request, $golongan)
            ->orderBy('sr.gedung', 'asc')
            ->orderBy('sr.nama_ruang', 'asc')
            ->orderBy('sa.nama_barang', 'asc')
            ->get();

        $kepalaSekolah = DB::table('gtk')
            ->where(function ($q) {
                $q->where('jenis_ptk_id_str', 'like', '%Kepala Sekolah%')
                    ->orWhere('jabatan_ptk_id_str', 'like', '%Kepala Sekolah%');
            })->first();

        $wakaSarpras = DB::table('ptk_tugas_tambahan as ptt')
            ->join('ref_tugas_tambahan as rtt', 'ptt.tugas_tambahan_id', '=', 'rtt.id')
            ->join('gtk', 'ptt.ptk_id', '=', 'gtk.ptk_id')
            ->where('rtt.kode', 'WAKA_SARPRAS')
            ->where('ptt.is_active', true)
            ->select('gtk.nama', 'gtk.nip')
            ->first();

        return view('dashboard.sarpras.kib-cetak', compact(
            'items',
            'golongan',
            'kepalaSekolah',
            'wakaSarpras'
        ) + [
            'golonganLabel' => KibGolongan::LABELS[$golongan],
        ]);
    }
}
