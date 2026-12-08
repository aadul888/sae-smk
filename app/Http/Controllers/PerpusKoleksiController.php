<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\RolePermission;

class PerpusKoleksiController extends Controller
{
    public function index(Request $request)
    {
        $user = session('user');
        $role = $user['role'] ?? 'tendik';

        $canCreate = RolePermission::canAccess($user, 'menu_perpustakaan', 'create') || RolePermission::canAccess($user, 'menu_perpustakaan_koleksi', 'create');
        $canRead = RolePermission::canAccess($user, 'menu_perpustakaan', 'read') || RolePermission::canAccess($user, 'menu_perpustakaan_koleksi', 'read');
        $canUpdate = RolePermission::canAccess($user, 'menu_perpustakaan', 'update') || RolePermission::canAccess($user, 'menu_perpustakaan_koleksi', 'update');
        $canDelete = RolePermission::canAccess($user, 'menu_perpustakaan', 'delete') || RolePermission::canAccess($user, 'menu_perpustakaan_koleksi', 'delete');

        if (!$canRead && !in_array($role, ['admin', 'tendik', 'guru', 'pustakawan'])) {
            return redirect()->route('dashboard.' . $role)->with('error', 'Anda tidak memiliki hak akses ke modul Perpustakaan.');
        }

        $q = $request->get('q', $request->get('search', ''));
        $search = $q;
        $kategori = $request->get('kategori', '');
        $perPage = (int) $request->get('perPage', 15);
        $sort = $request->get('sort', 'id');
        $sortDir = $request->get('sortDir', $request->get('sort_dir', 'desc'));

        $allowedSort = ['id', 'kode_buku', 'judul', 'penulis', 'kategori', 'jumlah_eksemplar', 'eksemplar_tersedia', 'lokasi_rak'];
        if (!in_array($sort, $allowedSort)) {
            $sort = 'id';
        }
        $sortDir = strtolower($sortDir) === 'asc' ? 'asc' : 'desc';

        $query = DB::table('perpus_koleksi_buku');

        if ($kategori) {
            $query->where('kategori', $kategori);
        }

        if (!empty($q)) {
            $query->where(function ($qb) use ($q) {
                $qb->where('judul', 'like', "%{$q}%")
                    ->orWhere('kode_buku', 'like', "%{$q}%")
                    ->orWhere('penulis', 'like', "%{$q}%")
                    ->orWhere('penerbit', 'like', "%{$q}%")
                    ->orWhere('isbn', 'like', "%{$q}%")
                    ->orWhere('lokasi_rak', 'like', "%{$q}%");
            });
        }

        if ($request->boolean('cetak')) {
            $rows = $query->orderBy($sort, $sortDir)->get();

            return view('dashboard.perpus.cetak-daftar', [
                'judul' => 'Katalog Koleksi Buku & Bahan Pustaka',
                'subjudul' => 'Kategori: ' . ($kategori ?: 'Semua') . ' • Pencarian: ' . ($q ?: '-'),
                'kembali' => route('dashboard.perpustakaan.koleksi.index'),
                'kolom' => [
                    ['label' => 'Kode / ISBN', 'width' => '11%'],
                    ['label' => 'Judul Buku'],
                    ['label' => 'Penulis / Penerbit', 'width' => '18%'],
                    ['label' => 'Kategori / DDC', 'width' => '13%'],
                    ['label' => 'Stok', 'width' => '8%', 'align' => 'center'],
                    ['label' => 'Lokasi Rak', 'width' => '10%'],
                ],
                'baris' => $rows->map(fn($r) => [
                    trim($r->kode_buku . ($r->isbn ? ' / ' . $r->isbn : '')),
                    $r->judul . ($r->tahun_terbit ? ' (' . $r->tahun_terbit . ')' : ''),
                    trim(($r->penulis ?: '—') . ($r->penerbit ? ' / ' . $r->penerbit : '')),
                    trim(($r->kategori ?: '-') . ($r->klasifikasi_ddc ? ' / ' . $r->klasifikasi_ddc : '')),
                    (int) $r->eksemplar_tersedia . ' / ' . (int) $r->jumlah_eksemplar,
                    $r->lokasi_rak ?: '-',
                ])->all(),
                'ringkasan' => [
                    'Total Judul' => $rows->count(),
                    'Total Eksemplar' => (int) $rows->sum('jumlah_eksemplar'),
                    'Tersedia' => (int) $rows->sum('eksemplar_tersedia'),
                    'Dipinjam' => max(0, (int) $rows->sum('jumlah_eksemplar') - (int) $rows->sum('eksemplar_tersedia')),
                ],
            ]);
        }

        $list = $query->orderBy($sort, $sortDir)->paginate($perPage)->withQueryString();

        // Kategori List
        $kategoriList = DB::table('perpus_koleksi_buku')
            ->select('kategori')
            ->distinct()
            ->whereNotNull('kategori')
            ->pluck('kategori');

        // Statistik Koleksi
        $stats = [
            'total_judul' => DB::table('perpus_koleksi_buku')->count(),
            'total_eksemplar' => DB::table('perpus_koleksi_buku')->sum('jumlah_eksemplar') ?: 0,
            'tersedia' => DB::table('perpus_koleksi_buku')->sum('eksemplar_tersedia') ?: 0,
            'dipinjam' => DB::table('perpus_sirkulasi')->where('status', 'dipinjam')->count(),
        ];

        return view('dashboard.perpus.koleksi', compact(
            'list', 'q', 'search', 'kategori', 'kategoriList', 'perPage', 'sort', 'sortDir',
            'canCreate', 'canRead', 'canUpdate', 'canDelete', 'stats'
        ));
    }

    public function store(Request $request)
    {
        $request->validate([
            'kode_buku' => 'required|string|max:50|unique:perpus_koleksi_buku,kode_buku',
            'judul' => 'required|string|max:255',
            'jumlah_eksemplar' => 'required|integer|min:1',
        ]);

        $eksemplar = (int) $request->jumlah_eksemplar;

        DB::table('perpus_koleksi_buku')->insert([
            'kode_buku' => $request->kode_buku,
            'isbn' => $request->isbn,
            'judul' => $request->judul,
            'penulis' => $request->penulis,
            'penerbit' => $request->penerbit,
            'tahun_terbit' => $request->tahun_terbit ?: null,
            'klasifikasi_ddc' => $request->klasifikasi_ddc,
            'kategori' => $request->kategori ?: 'Umum',
            'jumlah_eksemplar' => $eksemplar,
            'eksemplar_tersedia' => $eksemplar,
            'lokasi_rak' => $request->lokasi_rak,
            'barcode' => $request->barcode ?: null,
            'tgl_pembelian' => $request->tgl_pembelian ?: null,
            'harga_perolehan' => $request->harga_perolehan ?: 0,
            'sumber_dana' => $request->sumber_dana ?: null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->route('dashboard.perpustakaan.koleksi.index')->with('success', 'Buku berhasil ditambahkan ke katalog.');
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'kode_buku' => 'required|string|max:50|unique:perpus_koleksi_buku,kode_buku,' . $id,
            'judul' => 'required|string|max:255',
            'jumlah_eksemplar' => 'required|integer|min:1',
        ]);

        $buku = DB::table('perpus_koleksi_buku')->where('id', $id)->first();
        if (!$buku) {
            return redirect()->back()->with('error', 'Data buku tidak ditemukan.');
        }

        $eksemplarBaru = (int) $request->jumlah_eksemplar;
        $selisih = $eksemplarBaru - (int) $buku->jumlah_eksemplar;
        $tersediaBaru = max(0, (int) $buku->eksemplar_tersedia + $selisih);

        DB::table('perpus_koleksi_buku')->where('id', $id)->update([
            'kode_buku' => $request->kode_buku,
            'isbn' => $request->isbn,
            'judul' => $request->judul,
            'penulis' => $request->penulis,
            'penerbit' => $request->penerbit,
            'tahun_terbit' => $request->tahun_terbit ?: null,
            'klasifikasi_ddc' => $request->klasifikasi_ddc,
            'kategori' => $request->kategori ?: 'Umum',
            'jumlah_eksemplar' => $eksemplarBaru,
            'eksemplar_tersedia' => $tersediaBaru,
            'lokasi_rak' => $request->lokasi_rak,
            'barcode' => $request->barcode ?: null,
            'tgl_pembelian' => $request->tgl_pembelian ?: null,
            'harga_perolehan' => $request->harga_perolehan ?: 0,
            'sumber_dana' => $request->sumber_dana ?: null,
            'updated_at' => now(),
        ]);

        return redirect()->route('dashboard.perpustakaan.koleksi.index')->with('success', 'Data buku berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $cekDipinjam = DB::table('perpus_sirkulasi')->where('buku_id', $id)->where('status', 'dipinjam')->count();
        if ($cekDipinjam > 0) {
            return redirect()->back()->with('error', 'Buku tidak dapat dihapus karena masih ada eksemplar yang sedang dipinjam.');
        }

        DB::table('perpus_koleksi_buku')->where('id', $id)->delete();
        return redirect()->route('dashboard.perpustakaan.koleksi.index')->with('success', 'Buku berhasil dihapus dari katalog.');
    }
}
