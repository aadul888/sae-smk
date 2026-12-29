<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ChecksAuthenticatedSession;
use App\Models\RolePermission;
use App\Support\PenerimaNotifikasi;
use App\Support\Table;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Pengajuan barang dari Guru/TU ke Sarpras + persetujuan & BAST lokal.
 */
class SarprasPengajuanController extends Controller
{
    use ChecksAuthenticatedSession;

    private const STATUS = ['diajukan', 'disetujui', 'ditolak', 'diserahkan'];

    private function uid($user): string
    {
        return (string) (is_array($user)
            ? ($user['pengguna_id'] ?? ($user['id'] ?? ''))
            : ($user->pengguna_id ?? ($user->id ?? '')));
    }

    private function nama($user): string
    {
        return (string) (is_array($user)
            ? ($user['nama'] ?? ($user['name'] ?? ''))
            : ($user->nama ?? ($user->name ?? '')));
    }

    private function canManage($user, string $role): bool
    {
        return RolePermission::canAccess($user ?: $role, 'menu_sarpras', 'read')
            || RolePermission::canAccess($user ?: $role, 'menu_sarpras', 'update');
    }

    private function ensureTable(): void
    {
        abort_unless(Table::exists('sarpras_pengajuan'), 404, 'Tabel pengajuan Sarpras belum dimigrasi.');
    }

    public function index(Request $request)
    {
        if ($res = $this->checkAuth()) return $res;
        $this->ensureTable();

        $user = session('user');
        $role = $this->sessionRole();
        $canManage = $this->canManage($user, $role);
        $uid = $this->uid($user);

        $status = trim($request->query('status', ''));
        $q = trim($request->query('q', ''));

        $query = DB::table('sarpras_pengajuan');
        if (!$canManage) {
            $query->where('pengaju_id', $uid);
        }
        if (in_array($status, self::STATUS, true)) {
            $query->where('status', $status);
        }
        if ($q !== '') {
            $query->where(function ($w) use ($q) {
                $w->where('nama_barang', 'like', "%{$q}%")
                    ->orWhere('nomor_pengajuan', 'like', "%{$q}%")
                    ->orWhere('pengaju_nama', 'like', "%{$q}%")
                    ->orWhere('bagian_unit', 'like', "%{$q}%");
            });
        }

        $list = $query->orderByDesc('id')->paginate(15)->withQueryString();

        $stats = [
            'total' => DB::table('sarpras_pengajuan')->when(!$canManage, fn ($w) => $w->where('pengaju_id', $uid))->count(),
            'diajukan' => DB::table('sarpras_pengajuan')->when(!$canManage, fn ($w) => $w->where('pengaju_id', $uid))->where('status', 'diajukan')->count(),
            'disetujui' => DB::table('sarpras_pengajuan')->when(!$canManage, fn ($w) => $w->where('pengaju_id', $uid))->where('status', 'disetujui')->count(),
            'diserahkan' => DB::table('sarpras_pengajuan')->when(!$canManage, fn ($w) => $w->where('pengaju_id', $uid))->where('status', 'diserahkan')->count(),
        ];

        $canCreate = in_array($role, ['guru', 'tendik', 'admin'], true);

        return view('dashboard.sarpras.pengajuan.index', compact(
            'list', 'stats', 'canManage', 'canCreate', 'status', 'q'
        ));
    }

    public function store(Request $request)
    {
        if ($res = $this->checkAuth()) return $res;
        $this->ensureTable();

        $user = session('user');
        $role = $this->sessionRole();
        if (!in_array($role, ['guru', 'tendik', 'admin'], true)) {
            return back()->with('error', 'Hanya guru dan tenaga kependidikan yang dapat mengajukan barang.');
        }

        $data = $request->validate([
            'nama_barang'        => 'required|string|max:200',
            'spesifikasi'        => 'nullable|string|max:2000',
            'jumlah'             => 'required|numeric|min:0.01|max:99999',
            'satuan'             => 'required|string|max:50',
            'bagian_unit'        => 'nullable|string|max:150',
            'alasan'             => 'required|string|max:2000',
            'tanggal_dibutuhkan' => 'nullable|date',
        ]);

        $nomor = 'PGJ-' . now()->format('Ymd') . '-' . str_pad((string) (DB::table('sarpras_pengajuan')->whereDate('created_at', now()->toDateString())->count() + 1), 4, '0', STR_PAD_LEFT);

        DB::table('sarpras_pengajuan')->insert([
            'nomor_pengajuan'    => $nomor,
            'pengaju_id'         => $this->uid($user),
            'pengaju_nama'       => $this->nama($user) ?: 'Pengguna',
            'pengaju_role'       => $role,
            'bagian_unit'        => $data['bagian_unit'] ?? null,
            'nama_barang'        => $data['nama_barang'],
            'spesifikasi'        => $data['spesifikasi'] ?? null,
            'jumlah'             => $data['jumlah'],
            'satuan'             => $data['satuan'],
            'alasan'             => $data['alasan'],
            'tanggal_dibutuhkan' => $data['tanggal_dibutuhkan'] ?? null,
            'status'             => 'diajukan',
            'created_at'         => now(),
            'updated_at'         => now(),
        ]);

        $tujuan = array_merge(
            PenerimaNotifikasi::penggunaIdsDenganTugas(['WAKA_SARPRAS', 'STAF_SARPRAS']),
            PenerimaNotifikasi::adminIds()
        );
        PenerimaNotifikasi::kirim(
            $tujuan,
            'sarpras_pengajuan',
            'Pengajuan Barang Baru',
            ($this->nama($user) ?: 'Pengguna') . " mengajukan {$data['nama_barang']} ({$data['jumlah']} {$data['satuan']}).",
            'info',
            'fa-boxes-packing',
            route('dashboard.sarpras.pengajuan.index')
        );

        return redirect()->route('dashboard.sarpras.pengajuan.index')
            ->with('success', 'Pengajuan barang berhasil dikirim ke Sarpras.');
    }

    public function setujui(Request $request, $id)
    {
        return $this->ubahStatus($request, $id, 'disetujui');
    }

    public function tolak(Request $request, $id)
    {
        return $this->ubahStatus($request, $id, 'ditolak');
    }

    private function ubahStatus(Request $request, $id, string $status)
    {
        if ($res = $this->checkAuth()) return $res;
        $this->ensureTable();

        $user = session('user');
        $role = $this->sessionRole();
        abort_unless($this->canManage($user, $role), 403);

        $row = DB::table('sarpras_pengajuan')->where('id', $id)->first();
        abort_unless($row, 404);

        $data = $request->validate([
            'catatan_sarpras' => $status === 'ditolak' ? 'required|string|max:2000' : 'nullable|string|max:2000',
        ]);

        DB::table('sarpras_pengajuan')->where('id', $id)->update([
            'status'          => $status,
            'catatan_sarpras' => $data['catatan_sarpras'] ?? $row->catatan_sarpras,
            'diproses_oleh'   => $this->uid($user),
            'updated_at'      => now(),
        ]);

        PenerimaNotifikasi::kirim(
            [$row->pengaju_id],
            'sarpras_pengajuan',
            $status === 'disetujui' ? 'Pengajuan Barang Disetujui' : 'Pengajuan Barang Ditolak',
            "Pengajuan {$row->nomor_pengajuan} ({$row->nama_barang}) " . ($status === 'disetujui' ? 'disetujui Sarpras.' : 'ditolak. ' . ($data['catatan_sarpras'] ?? '')),
            $status === 'disetujui' ? 'success' : 'warning',
            'fa-boxes-packing',
            route('dashboard.sarpras.pengajuan.index')
        );

        return back()->with('success', 'Status pengajuan diperbarui.');
    }

    public function serahkan(Request $request, $id)
    {
        if ($res = $this->checkAuth()) return $res;
        $this->ensureTable();

        $user = session('user');
        $role = $this->sessionRole();
        abort_unless($this->canManage($user, $role), 403);

        $row = DB::table('sarpras_pengajuan')->where('id', $id)->first();
        abort_unless($row, 404);

        $data = $request->validate([
            'nomor_bast'             => 'required|string|max:100',
            'tanggal_bast'           => 'required|date',
            'pejabat_penyerah_nama'  => 'required|string|max:200',
            'pejabat_penyerah_nip'   => 'nullable|string|max:50',
            'penerima_nama'          => 'required|string|max:200',
            'penerima_nip'           => 'nullable|string|max:50',
        ]);

        DB::table('sarpras_pengajuan')->where('id', $id)->update([
            'status'                => 'diserahkan',
            'nomor_bast'            => $data['nomor_bast'],
            'tanggal_bast'          => $data['tanggal_bast'],
            'pejabat_penyerah_nama' => $data['pejabat_penyerah_nama'],
            'pejabat_penyerah_nip'  => $data['pejabat_penyerah_nip'] ?? null,
            'penerima_nama'         => $data['penerima_nama'],
            'penerima_nip'          => $data['penerima_nip'] ?? null,
            'diproses_oleh'         => $this->uid($user),
            'updated_at'            => now(),
        ]);

        PenerimaNotifikasi::kirim(
            [$row->pengaju_id],
            'sarpras_pengajuan',
            'Barang Telah Diserahkan (BAST)',
            "Pengajuan {$row->nomor_pengajuan} ({$row->nama_barang}) telah diserahkan. BAST: {$data['nomor_bast']}.",
            'success',
            'fa-file-signature',
            route('dashboard.sarpras.pengajuan.bast', $id)
        );

        return back()->with('success', 'Serah terima BAST berhasil disimpan.');
    }

    public function bast($id)
    {
        if ($res = $this->checkAuth()) return $res;
        $this->ensureTable();

        $user = session('user');
        $role = $this->sessionRole();
        $row = DB::table('sarpras_pengajuan')->where('id', $id)->first();
        abort_unless($row, 404);

        if (!$this->canManage($user, $role) && $row->pengaju_id !== $this->uid($user)) {
            abort(403);
        }
        abort_unless($row->status === 'diserahkan' && $row->nomor_bast, 404, 'BAST belum diterbitkan.');

        return view('dashboard.sarpras.pengajuan.bast', ['row' => $row]);
    }
}
