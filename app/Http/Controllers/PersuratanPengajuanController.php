<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ChecksAuthenticatedSession;
use App\Models\RolePermission;
use App\Support\PenerimaNotifikasi;
use App\Support\Table;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Pengajuan pembuatan surat dari Guru/Tendik ke administrasi persuratan.
 * Penerbitan/pencatatan surat tetap dilakukan staf persuratan pada modul persuratan.
 */
class PersuratanPengajuanController extends Controller
{
    use ChecksAuthenticatedSession;

    private const STATUS = ['diajukan', 'disetujui', 'ditolak'];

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
        return RolePermission::canAccess($user ?: $role, 'menu_persuratan', 'read');
    }

    private function ensureTable(): void
    {
        abort_unless(Table::exists('persuratan_pengajuan'), 404, 'Tabel pengajuan persuratan belum dimigrasi.');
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
        $base = fn () => DB::table('persuratan_pengajuan')->when(!$canManage, fn ($w) => $w->where('pengaju_id', $uid));

        $list = $base()
            ->when(in_array($status, self::STATUS, true), fn ($w) => $w->where('status', $status))
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $stats = [
            'total' => $base()->count(),
            'diajukan' => $base()->where('status', 'diajukan')->count(),
            'disetujui' => $base()->where('status', 'disetujui')->count(),
            'ditolak' => $base()->where('status', 'ditolak')->count(),
            'no_surat_masuk_terakhir' => Table::exists('persuratan')
                ? (DB::table('persuratan')->where('jenis_surat', 'masuk')->orderByDesc('id')->value('nomor_surat') ?: '-')
                : '-',
            'no_surat_keluar_terakhir' => Table::exists('persuratan')
                ? (DB::table('persuratan')->where('jenis_surat', 'keluar')->orderByDesc('id')->value('nomor_surat') ?: '-')
                : '-',
        ];

        $canSubmit = in_array($role, ['guru', 'tendik', 'admin'], true);

        return view('dashboard.persuratan.pengajuan.index', compact(
            'list', 'stats', 'canManage', 'canSubmit', 'status'
        ));
    }

    public function store(Request $request)
    {
        if ($res = $this->checkAuth()) return $res;
        $this->ensureTable();

        $user = session('user');
        $role = $this->sessionRole();
        if (!in_array($role, ['guru', 'tendik', 'admin'], true)) {
            return back()->with('error', 'Hanya guru dan tenaga kependidikan yang dapat mengajukan surat.');
        }

        $data = $request->validate([
            'jenis_surat'        => 'required|string|max:100',
            'perihal'            => 'required|string|max:200',
            'keterangan'         => 'required|string|max:2000',
            'tanggal_dibutuhkan' => 'nullable|date',
        ]);

        $nomor = 'PSR-' . now()->format('Ymd') . '-' . str_pad(
            (string) (DB::table('persuratan_pengajuan')->whereDate('created_at', now()->toDateString())->count() + 1),
            4,
            '0',
            STR_PAD_LEFT
        );

        DB::table('persuratan_pengajuan')->insert([
            'nomor_pengajuan'    => $nomor,
            'pengaju_id'         => $this->uid($user),
            'pengaju_nama'       => $this->nama($user) ?: 'Pengguna',
            'pengaju_role'       => $role,
            'jenis_surat'        => $data['jenis_surat'],
            'perihal'            => $data['perihal'],
            'keterangan'         => $data['keterangan'],
            'tanggal_dibutuhkan' => $data['tanggal_dibutuhkan'] ?? null,
            'status'             => 'diajukan',
            'created_at'         => now(),
            'updated_at'         => now(),
        ]);

        $tujuan = array_merge(
            PenerimaNotifikasi::penggunaIdsDenganTugas(['STAF_PERSURATAN']),
            PenerimaNotifikasi::adminIds()
        );
        PenerimaNotifikasi::kirim(
            $tujuan,
            'persuratan_pengajuan',
            'Pengajuan Pembuatan Surat Baru',
            ($this->nama($user) ?: 'Pengguna') . " mengajukan {$data['jenis_surat']}: {$data['perihal']}.",
            'info',
            'fa-envelope-open-text',
            route('dashboard.persuratan.pengajuan.index')
        );

        return redirect()->route('dashboard.persuratan.pengajuan.index')
            ->with('success', 'Pengajuan pembuatan surat berhasil dikirim ke administrasi persuratan.');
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

        $row = DB::table('persuratan_pengajuan')->where('id', $id)->first();
        abort_unless($row, 404);

        $data = $request->validate([
            'catatan_persuratan' => 'nullable|string|max:2000',
        ]);

        DB::table('persuratan_pengajuan')->where('id', $id)->update([
            'status'             => $status,
            'catatan_persuratan' => $data['catatan_persuratan'] ?? $row->catatan_persuratan,
            'diproses_oleh'      => $this->uid($user),
            'diproses_at'        => now(),
            'updated_at'         => now(),
        ]);

        PenerimaNotifikasi::kirim(
            [$row->pengaju_id],
            'persuratan_pengajuan',
            $status === 'disetujui' ? 'Pengajuan Surat Disetujui' : 'Pengajuan Surat Ditolak',
            "Pengajuan {$row->nomor_pengajuan} ({$row->perihal}) "
                . ($status === 'disetujui' ? 'disetujui administrasi persuratan.' : 'ditolak. ' . ($data['catatan_persuratan'] ?? '')),
            $status === 'disetujui' ? 'success' : 'warning',
            'fa-envelope-open-text',
            route('dashboard.persuratan.pengajuan.index')
        );

        return back()->with('success', 'Status pengajuan surat diperbarui.');
    }
}
