<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ChecksAuthenticatedSession;
use App\Models\RolePermission;
use App\Support\PenerimaNotifikasi;
use App\Support\Table;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Aduan bullying/perundungan: pelapor (siswa/guru/tendik/orang tua)
 * dan pengelolaan oleh Kesiswaan serta Guru BK (BP/BK).
 */
class KesiswaanAduanController extends Controller
{
    use ChecksAuthenticatedSession;

    private const STATUS = ['baru', 'ditangani', 'selesai', 'ditolak'];
    private const JENIS = [
        'bullying' => 'Bullying / Perundungan',
        'perundungan_verbal' => 'Perundungan Verbal',
        'perundungan_fisik' => 'Perundungan Fisik',
        'perundungan_siber' => 'Perundungan Siber (Online)',
        'ancaman' => 'Ancaman / Intimidasi',
        'lainnya' => 'Lainnya',
    ];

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
        foreach (['menu_kesiswaan_kedisiplinan', 'menu_kesiswaan', 'menu_kesiswaan_administrasi'] as $perm) {
            if (RolePermission::canAccess($user ?: $role, $perm, 'read')) {
                return true;
            }
        }
        return false;
    }

    private function ensureTable(): void
    {
        abort_unless(Table::exists('kesiswaan_aduan'), 404, 'Tabel aduan Kesiswaan belum dimigrasi.');
    }

    public function indexPelapor(Request $request)
    {
        if ($res = $this->checkAuth()) return $res;
        $this->ensureTable();

        $user = session('user');
        $role = $this->sessionRole();
        $uid = $this->uid($user);
        $canManage = $this->canManage($user, $role);

        $list = DB::table('kesiswaan_aduan')
            ->where('pelapor_pengguna_id', $uid)
            ->orderByDesc('id')
            ->paginate(10);

        return view('dashboard.aduan-bullying', [
            'list' => $list,
            'canManage' => $canManage,
            'jenisList' => self::JENIS,
        ]);
    }

    public function store(Request $request)
    {
        if ($res = $this->checkAuth()) return $res;
        $this->ensureTable();

        $user = session('user');
        $role = $this->sessionRole();

        $data = $request->validate([
            'jenis'            => 'required|in:' . implode(',', array_keys(self::JENIS)),
            'kategori'         => 'nullable|string|max:100',
            'lokasi'           => 'nullable|string|max:200',
            'tanggal_kejadian' => 'required|date|before_or_equal:today',
            'korban_nama'      => 'nullable|string|max:200',
            'korban_kelas'     => 'nullable|string|max:100',
            'terlapor_nama'    => 'nullable|string|max:200',
            'terlapor_kelas'   => 'nullable|string|max:100',
            'kronologi'        => 'required|string|max:5000',
            'anonim'           => 'nullable|boolean',
            'bukti'            => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120',
        ]);

        $buktiPath = null;
        if ($request->hasFile('bukti')) {
            try {
                $buktiPath = $request->file('bukti')->store('aduan-bukti', 'public');
            } catch (\Throwable $e) {
                $buktiPath = null;
            }
        }

        $kode = 'ADU-' . now()->format('Ymd') . '-' . str_pad((string) (DB::table('kesiswaan_aduan')->whereDate('created_at', now()->toDateString())->count() + 1), 4, '0', STR_PAD_LEFT);

        DB::table('kesiswaan_aduan')->insert([
            'kode'                => $kode,
            'pelapor_pengguna_id' => $this->uid($user),
            'pelapor_role'        => $role,
            'pelapor_nama'        => $this->nama($user) ?: 'Pengguna',
            'anonim'              => $request->boolean('anonim'),
            'jenis'               => $data['jenis'],
            'kategori'            => $data['kategori'] ?? null,
            'lokasi'              => $data['lokasi'] ?? null,
            'tanggal_kejadian'    => $data['tanggal_kejadian'],
            'korban_nama'         => $data['korban_nama'] ?? null,
            'korban_kelas'        => $data['korban_kelas'] ?? null,
            'terlapor_nama'       => $data['terlapor_nama'] ?? null,
            'terlapor_kelas'      => $data['terlapor_kelas'] ?? null,
            'kronologi'           => $data['kronologi'],
            'bukti_path'          => $buktiPath,
            'status'              => 'baru',
            'created_at'          => now(),
            'updated_at'          => now(),
        ]);

        $tujuan = array_merge(
            PenerimaNotifikasi::penggunaIdsDenganTugas(['GURU_BK', 'WAKA_KESISWAAN', 'STAF_WAKA_KESISWAAN', 'STAF_KESISWAAN']),
            PenerimaNotifikasi::adminIds()
        );
        PenerimaNotifikasi::kirim(
            $tujuan,
            'aduan_bullying',
            'Aduan Bullying Baru',
            "Aduan {$kode} ({$data['jenis']}) masuk dan menunggu penanganan Kesiswaan/BK.",
            'warning',
            'fa-bullhorn',
            route('dashboard.kesiswaan.aduan.index')
        );

        return redirect()->route('dashboard.aduan-bullying.index')
            ->with('success', 'Aduan berhasil dikirim. Kesiswaan dan Guru BK akan menindaklanjuti.');
    }

    public function indexPengelola(Request $request)
    {
        if ($res = $this->checkAuth()) return $res;
        $this->ensureTable();

        $user = session('user');
        $role = $this->sessionRole();
        abort_unless($this->canManage($user, $role), 403);

        $status = trim($request->query('status', ''));
        $jenis = trim($request->query('jenis', ''));
        $q = trim($request->query('q', ''));

        $query = DB::table('kesiswaan_aduan');
        if (in_array($status, self::STATUS, true)) {
            $query->where('status', $status);
        }
        if (isset(self::JENIS[$jenis])) {
            $query->where('jenis', $jenis);
        }
        if ($q !== '') {
            $query->where(function ($w) use ($q) {
                $w->where('kode', 'like', "%{$q}%")
                    ->orWhere('korban_nama', 'like', "%{$q}%")
                    ->orWhere('terlapor_nama', 'like', "%{$q}%")
                    ->orWhere('kronologi', 'like', "%{$q}%")
                    ->orWhere('lokasi', 'like', "%{$q}%");
            });
        }

        $list = $query->orderByDesc('id')->paginate(15)->withQueryString();

        $stats = [
            'total' => DB::table('kesiswaan_aduan')->count(),
            'baru' => DB::table('kesiswaan_aduan')->where('status', 'baru')->count(),
            'ditangani' => DB::table('kesiswaan_aduan')->where('status', 'ditangani')->count(),
            'selesai' => DB::table('kesiswaan_aduan')->where('status', 'selesai')->count(),
        ];

        return view('dashboard.kesiswaan.aduan.index', [
            'list' => $list,
            'stats' => $stats,
            'status' => $status,
            'jenis' => $jenis,
            'q' => $q,
            'jenisList' => self::JENIS,
        ]);
    }

    public function update(Request $request, $id)
    {
        if ($res = $this->checkAuth()) return $res;
        $this->ensureTable();

        $user = session('user');
        $role = $this->sessionRole();
        abort_unless($this->canManage($user, $role), 403);

        $row = DB::table('kesiswaan_aduan')->where('id', $id)->first();
        abort_unless($row, 404);

        $data = $request->validate([
            'status'             => 'required|in:' . implode(',', self::STATUS),
            'penanganan_catatan' => 'nullable|string|max:5000',
            'tindak_lanjut'      => 'nullable|string|max:5000',
        ]);

        DB::table('kesiswaan_aduan')->where('id', $id)->update([
            'status'             => $data['status'],
            'penanganan_catatan' => $data['penanganan_catatan'] ?? null,
            'tindak_lanjut'      => $data['tindak_lanjut'] ?? null,
            'ditangani_oleh'     => $this->nama($user) ?: 'Kesiswaan/BK',
            'updated_at'         => now(),
        ]);

        if (!empty($row->pelapor_pengguna_id)) {
            $label = [
                'baru' => 'Diterima',
                'ditangani' => 'Sedang Ditangani',
                'selesai' => 'Selesai',
                'ditolak' => 'Ditolak',
            ][$data['status']] ?? $data['status'];

            PenerimaNotifikasi::kirim(
                [$row->pelapor_pengguna_id],
                'aduan_bullying',
                "Status Aduan {$row->kode}: {$label}",
                'Aduan Anda telah diperbarui oleh Kesiswaan/BK.'
                    . (!empty($data['penanganan_catatan']) ? ' Catatan: ' . $data['penanganan_catatan'] : ''),
                $data['status'] === 'selesai' ? 'success' : ($data['status'] === 'ditolak' ? 'warning' : 'info'),
                'fa-bullhorn',
                route('dashboard.aduan-bullying.index')
            );
        }

        return back()->with('success', 'Aduan berhasil diperbarui.');
    }
}
