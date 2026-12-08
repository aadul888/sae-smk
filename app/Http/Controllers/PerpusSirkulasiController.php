<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\RolePermission;
use App\Models\PerpusAnggota;

class PerpusSirkulasiController extends Controller
{
    public function index(Request $request)
    {
        $user = session('user');
        $role = $user['role'] ?? 'tendik';

        $canCreate = RolePermission::canAccess($user, 'menu_perpustakaan', 'create') || RolePermission::canAccess($user, 'menu_perpustakaan_sirkulasi', 'create');
        $canRead = RolePermission::canAccess($user, 'menu_perpustakaan', 'read') || RolePermission::canAccess($user, 'menu_perpustakaan_sirkulasi', 'read');
        $canUpdate = RolePermission::canAccess($user, 'menu_perpustakaan', 'update') || RolePermission::canAccess($user, 'menu_perpustakaan_sirkulasi', 'update');
        $canDelete = RolePermission::canAccess($user, 'menu_perpustakaan', 'delete') || RolePermission::canAccess($user, 'menu_perpustakaan_sirkulasi', 'delete');

        if (!$canRead && !in_array($role, ['admin', 'tendik', 'guru', 'pustakawan'])) {
            return redirect()->route('dashboard.' . $role)->with('error', 'Anda tidak memiliki hak akses ke Sirkulasi Perpustakaan.');
        }

        $q = $request->get('q', $request->get('search', ''));
        $search = $q;
        $status = $request->get('status', '');
        $tanggal = $request->get('tanggal', '');
        $perPage = (int) $request->get('perPage', 15);
        $sort = $request->get('sort', 'id');
        $sortDir = $request->get('sortDir', $request->get('sort_dir', 'desc'));

        $allowedSort = ['id', 'kode_transaksi', 'peminjam_nama', 'tgl_pinjam', 'tgl_jatuh_tempo', 'status', 'denda'];
        if (!in_array($sort, $allowedSort)) {
            $sort = 'id';
        }
        $sortDir = strtolower($sortDir) === 'asc' ? 'asc' : 'desc';

        $query = DB::table('perpus_sirkulasi as s')
            ->leftJoin('perpus_koleksi_buku as b', 's.buku_id', '=', 'b.id')
            ->select(
                's.*',
                'b.judul as judul_buku',
                'b.kode_buku',
                'b.lokasi_rak'
            );

        if ($status) {
            $query->where('s.status', $status);
        }

        if ($tanggal) {
            $query->where('s.tgl_pinjam', $tanggal);
        }

        if (!empty($q)) {
            $query->where(function ($qb) use ($q) {
                $qb->where('s.kode_transaksi', 'like', "%{$q}%")
                    ->orWhere('s.peminjam_nama', 'like', "%{$q}%")
                    ->orWhere('b.judul', 'like', "%{$q}%")
                    ->orWhere('b.kode_buku', 'like', "%{$q}%");
            });
        }

        if ($request->boolean('cetak')) {
            $rows = $query->orderBy('s.' . $sort, $sortDir)->get();

            return view('dashboard.perpus.cetak-daftar', [
                'judul' => 'Sirkulasi Peminjaman & Pengembalian',
                'subjudul' => 'Status: ' . ($status ?: 'Semua') . ' • Tanggal Pinjam: ' . ($tanggal ?: 'Semua') . ' • Pencarian: ' . ($q ?: '-'),
                'kembali' => route('dashboard.perpustakaan.sirkulasi'),
                'kolom' => [
                    ['label' => 'Kode', 'width' => '11%'],
                    ['label' => 'Peminjam', 'width' => '16%'],
                    ['label' => 'Judul Buku'],
                    ['label' => 'Pinjam', 'width' => '8%', 'align' => 'center'],
                    ['label' => 'Tempo', 'width' => '8%', 'align' => 'center'],
                    ['label' => 'Kembali', 'width' => '8%', 'align' => 'center'],
                    ['label' => 'Status', 'width' => '8%', 'align' => 'center'],
                    ['label' => 'Denda', 'width' => '8%', 'align' => 'right'],
                ],
                'baris' => $rows->map(fn($r) => [
                    $r->kode_transaksi,
                    $r->peminjam_nama,
                    $r->judul_buku ?: '-',
                    $r->tgl_pinjam ? \Carbon\Carbon::parse($r->tgl_pinjam)->format('d/m/Y') : '-',
                    $r->tgl_jatuh_tempo ? \Carbon\Carbon::parse($r->tgl_jatuh_tempo)->format('d/m/Y') : '-',
                    $r->tgl_kembali ? \Carbon\Carbon::parse($r->tgl_kembali)->format('d/m/Y') : '-',
                    ucfirst($r->status),
                    $r->denda > 0 ? number_format((float) $r->denda, 0, ',', '.') : '-',
                ])->all(),
                'ringkasan' => [
                    'Total Transaksi' => $rows->count(),
                    'Dipinjam' => $rows->where('status', 'dipinjam')->count(),
                    'Terlambat' => $rows->where('status', 'dipinjam')->filter(fn($r) => $r->tgl_jatuh_tempo && $r->tgl_jatuh_tempo < date('Y-m-d'))->count(),
                    'Dikembalikan' => $rows->where('status', 'kembali')->count(),
                    'Denda (Rp)' => (float) $rows->sum('denda'),
                ],
            ]);
        }

        $sirkulasi = $query->orderBy('s.' . $sort, $sortDir)->paginate($perPage)->withQueryString();

        // Daftar Buku Tersedia untuk Modal Pinjam
        $bukuTersedia = DB::table('perpus_koleksi_buku')
            ->where('eksemplar_tersedia', '>', 0)
            ->orderBy('judul')
            ->get();

        $bukuList = $bukuTersedia;

        // Statistik Sirkulasi
        $stats = [
            'total_pinjam'    => DB::table('perpus_sirkulasi')->count(),
            'total_dipinjam'  => DB::table('perpus_sirkulasi')->where('status', 'dipinjam')->count(),
            'terlambat'       => DB::table('perpus_sirkulasi')->where('status', 'dipinjam')->where('tgl_jatuh_tempo', '<', date('Y-m-d'))->count(),
            'total_kembali'   => DB::table('perpus_sirkulasi')->where('status', 'kembali')->count(),
            'denda_terkumpul' => DB::table('perpus_sirkulasi')->where('status_denda', 'lunas')->sum('denda') ?: 0,
        ];

        return view('dashboard.perpus.sirkulasi', compact(
            'sirkulasi', 'q', 'search', 'status', 'tanggal', 'perPage', 'sort', 'sortDir',
            'bukuTersedia', 'bukuList',
            'canCreate', 'canRead', 'canUpdate', 'canDelete', 'stats'
        ));
    }

    public function store(Request $request)
    {
        $request->validate([
            'buku_id' => 'required|exists:perpus_koleksi_buku,id',
            'peminjam_tipe' => 'required|string',
            'peminjam_id' => 'nullable|string',
            'peminjam_nama' => 'required|string',
            'tgl_pinjam' => 'required|date',
            'tgl_jatuh_tempo' => 'required|date|after_or_equal:tgl_pinjam',
        ]);

        $buku = DB::table('perpus_koleksi_buku')->where('id', $request->buku_id)->first();
        if ($buku->eksemplar_tersedia <= 0) {
            return redirect()->back()->with('error', 'Stok eksemplar buku "' . $buku->judul . '" sedang kosong/habis dipinjam.');
        }

        $user = session('user');
        $petugasPtkId = $user['ptk_id'] ?? null;

        $kodeTransaksi = 'PJM-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -4));

        $peminjamId = $request->peminjam_id ?: ('ID-' . strtoupper(substr(md5($request->peminjam_nama), 0, 8)));

        // Identitas kanonik: tautkan ke perpus_anggota agar riwayat anggota akurat.
        $anggota = \App\Services\PerpustakaanIdentitasService::findAnggota($request->peminjam_id)
            ?: (PerpusAnggota::where('nama', $request->peminjam_nama)
                ->when($request->peminjam_tipe, fn($q) => $q->where('tipe', $request->peminjam_tipe === 'guru' ? 'gtk' : $request->peminjam_tipe))
                ->limit(2)->get()->count() === 1
                ? PerpusAnggota::where('nama', $request->peminjam_nama)->first()
                : null);

        $anggotaId = $anggota?->id;

        DB::transaction(function () use ($request, $buku, $kodeTransaksi, $petugasPtkId, $peminjamId, $anggotaId) {
            DB::table('perpus_sirkulasi')->insert(array_filter([
                'kode_transaksi' => $kodeTransaksi,
                'buku_id' => $request->buku_id,
                'peminjam_tipe' => $request->peminjam_tipe,
                'peminjam_id' => $peminjamId,
                'anggota_id' => \App\Services\PerpustakaanIdentitasService::hasAnggotaColumn('perpus_sirkulasi') ? $anggotaId : null,
                'peminjam_nama' => $request->peminjam_nama,
                'tgl_pinjam' => $request->tgl_pinjam,
                'tgl_jatuh_tempo' => $request->tgl_jatuh_tempo,
                'status' => 'dipinjam',
                'denda' => 0,
                'status_denda' => 'lunas',
                'petugas_ptk_id' => $petugasPtkId,
                'catatan' => $request->catatan,
                'created_at' => now(),
                'updated_at' => now(),
            ], fn($v) => $v !== null));

            // Kurangi stok tersedia
            DB::table('perpus_koleksi_buku')->where('id', $buku->id)->decrement('eksemplar_tersedia', 1);
        });

        // Poin literasi + notifikasi untuk anggota terdaftar.
        if ($anggota) {
            try {
                \App\Services\PerpustakaanMemberService::tambahPoin($anggota, 'pinjam');
                \App\Services\PerpustakaanMemberService::notifikasi(
                    $anggota,
                    'Peminjaman berhasil dicatat',
                    'Buku "' . $buku->judul . '" dipinjam. Jatuh tempo ' . \Carbon\Carbon::parse($request->tgl_jatuh_tempo)->translatedFormat('d F Y') . '.',
                    ['kategori' => 'sirkulasi', 'tipe' => 'info', 'icon' => 'fa-solid fa-book-open']
                );
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Gagal memproses poin/notifikasi pinjam: ' . $e->getMessage());
            }
        }

        return redirect()->route('dashboard.perpustakaan.sirkulasi')->with('success', 'Peminjaman buku berhasil dicatat (' . $kodeTransaksi . ').');
    }

    public function kembalikan(Request $request, $id)
    {
        $sirkulasi = DB::table('perpus_sirkulasi')->where('id', $id)->first();
        if (!$sirkulasi || $sirkulasi->status !== 'dipinjam') {
            return redirect()->back()->with('error', 'Transaksi sirkulasi tidak valid atau buku sudah dikembalikan.');
        }

        $tglKembali = $request->tgl_kembali ?: date('Y-m-d');
        $jatuhTempo = $sirkulasi->tgl_jatuh_tempo;

        // Hitung denda Rp 1.000 / hari keterlambatan
        $denda = 0;
        if ($tglKembali > $jatuhTempo) {
            $diffDays = (strtotime($tglKembali) - strtotime($jatuhTempo)) / 86400;
            $denda = max(0, $diffDays * 1000);
        }

        DB::transaction(function () use ($sirkulasi, $tglKembali, $denda, $request) {
            DB::table('perpus_sirkulasi')->where('id', $sirkulasi->id)->update([
                'tgl_kembali' => $tglKembali,
                'status' => 'kembali',
                'denda' => $denda,
                'status_denda' => $denda > 0 ? ($request->status_denda ?? 'lunas') : 'lunas',
                'catatan' => $request->catatan ?: $sirkulasi->catatan,
                'updated_at' => now(),
            ]);

            // Tambah kembali stok tersedia buku
            DB::table('perpus_koleksi_buku')->where('id', $sirkulasi->buku_id)->increment('eksemplar_tersedia', 1);
        });

        // Poin literasi + notifikasi untuk anggota terdaftar.
        try {
            $anggota = null;

            if (!empty($sirkulasi->anggota_id)) {
                $anggota = PerpusAnggota::find($sirkulasi->anggota_id);
            }
            if (!$anggota) {
                $anggota = \App\Services\PerpustakaanIdentitasService::findAnggota($sirkulasi->peminjam_id ?? null);
            }
            if (!$anggota && !empty($sirkulasi->peminjam_nama)) {
                $kandidat = PerpusAnggota::where('nama', $sirkulasi->peminjam_nama)->limit(2)->get();
                $anggota = $kandidat->count() === 1 ? $kandidat->first() : null;
            }

            if ($anggota) {
                // Tautkan bila belum tertaut (transaksi lama).
                if (empty($sirkulasi->anggota_id)
                    && \App\Services\PerpustakaanIdentitasService::hasAnggotaColumn('perpus_sirkulasi')) {
                    DB::table('perpus_sirkulasi')->where('id', $sirkulasi->id)->update(['anggota_id' => $anggota->id]);
                }

                $aktivitas = $denda > 0 ? 'kembali_telat' : 'kembali_tepat';
                \App\Services\PerpustakaanMemberService::tambahPoin($anggota, $aktivitas);

                $judulBuku = DB::table('perpus_koleksi_buku')->where('id', $sirkulasi->buku_id)->value('judul') ?: 'buku';
                $pesan = $denda > 0
                    ? 'Buku "' . $judulBuku . '" dikembalikan dengan keterlambatan. Denda Rp ' . number_format($denda, 0, ',', '.') . '.'
                    : 'Buku "' . $judulBuku . '" dikembalikan tepat waktu. Terima kasih!';

                \App\Services\PerpustakaanMemberService::notifikasi(
                    $anggota,
                    $denda > 0 ? 'Buku dikembalikan (terlambat)' : 'Buku dikembalikan tepat waktu',
                    $pesan,
                    [
                        'kategori' => 'sirkulasi',
                        'tipe'     => $denda > 0 ? 'warning' : 'success',
                        'icon'     => 'fa-solid fa-circle-check',
                    ]
                );

                // Reservasi yang menunggu untuk buku ini -> beri tahu bahwa stok tersedia.
                if (\App\Support\Table::exists('perpus_reservasi')) {
                    $siap = DB::table('perpus_reservasi')
                        ->where('buku_id', $sirkulasi->buku_id)
                        ->where('status', 'menunggu')
                        ->orderBy('antrean')
                        ->first();

                    if ($siap) {
                        DB::table('perpus_reservasi')->where('id', $siap->id)->update([
                            'status'      => 'siap',
                            'notified_at' => now(),
                            'expires_at'  => now()->addDays(2),
                            'updated_at'  => now(),
                        ]);

                        $pemesan = PerpusAnggota::find($siap->anggota_id);
                        if ($pemesan) {
                            \App\Services\PerpustakaanMemberService::notifikasi(
                                $pemesan,
                                'Buku pesanan Anda tersedia',
                                'Buku "' . $judulBuku . '" sudah tersedia. Ambil dalam 2 hari kerja.',
                                ['kategori' => 'reservasi', 'tipe' => 'success', 'icon' => 'fa-solid fa-book-open']
                            );
                        }
                    }
                }
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Gagal memproses poin/notifikasi pengembalian: ' . $e->getMessage());
        }

        $msg = 'Buku berhasil dikembalikan.';
        if ($denda > 0) {
            $msg .= ' Denda keterlambatan: Rp ' . number_format($denda, 0, ',', '.') . '.';
        }

        return redirect()->route('dashboard.perpustakaan.sirkulasi')->with('success', $msg);
    }

    public function destroy($id)
    {
        $sirkulasi = DB::table('perpus_sirkulasi')->where('id', $id)->first();
        if (!$sirkulasi) {
            return redirect()->back()->with('error', 'Data sirkulasi tidak ditemukan.');
        }

        DB::transaction(function () use ($sirkulasi) {
            if ($sirkulasi->status === 'dipinjam') {
                DB::table('perpus_koleksi_buku')->where('id', $sirkulasi->buku_id)->increment('eksemplar_tersedia', 1);
            }
            DB::table('perpus_sirkulasi')->where('id', $sirkulasi->id)->delete();
        });

        return redirect()->route('dashboard.perpustakaan.sirkulasi')->with('success', 'Data transaksi sirkulasi berhasil dihapus.');
    }
}
