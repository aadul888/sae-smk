<?php

namespace App\Services;

use App\Models\KesiswaanMutasi;
use App\Models\NotifikasiTransaksi;
use App\Models\RolePermission;
use App\Models\User;
use App\Support\ActorLabel;
use App\Support\Table;
use Illuminate\Support\Facades\DB;

/**
 * Notifikasi alur mutasi kesiswaan.
 *
 * Alur mutasi punya dua pihak yang bekerja bergantian:
 *  - Administrasi Kesiswaan mencatat & mengunggah Surat 1 (permohonan/penerimaan).
 *  - Administrator/operator Dapodik mengunggah Surat 2 (surat mutasi resmi).
 *
 * Setiap tahap dikirim ke pihak "seberang" saja, bukan ke seluruh pengguna,
 * agar badge menu, badge tab, dan lonceng notifikasi sistem menunjuk ke
 * pengguna yang memang perlu menindaklanjuti.
 */
class MutasiNotificationService
{
    public const KATEGORI = 'mutasi';

    /**
     * Notifikasi Surat 1 (permohonan/penerimaan) sudah dicatat/diunggah.
     */
    public static function notifySuratPenerimaan(KesiswaanMutasi $mutasi, mixed $actor, string $aksi = 'diunggah'): void
    {
        static::notifyStage($mutasi, $actor, 1, $aksi);
    }

    /**
     * Notifikasi Surat 2 (surat mutasi resmi Dapodik) sudah diunggah.
     */
    public static function notifySuratDapodik(KesiswaanMutasi $mutasi, mixed $actor, string $aksi = 'diunggah'): void
    {
        static::notifyStage($mutasi, $actor, 2, $aksi);
    }

    /**
     * Jumlah notifikasi mutasi yang belum dibaca untuk pengguna aktif.
     * Dipakai badge tab Mutasi Siswa.
     */
    public static function unreadCount(mixed $user): int
    {
        if (!Table::exists('notifikasi_transaksi')) {
            return 0;
        }

        $userId = static::userId($user);
        if ($userId === null) {
            return 0;
        }

        try {
            static::resolveSelesai($userId);

            return (int) NotifikasiTransaksi::query()
                ->where('pengguna_id', $userId)
                ->where('kategori', self::KATEGORI)
                ->where('is_read', false)
                ->count();
        } catch (\Throwable $e) {
            return 0;
        }
    }

    /**
     * Tandai notifikasi mutasi sudah dibaca begitu berkas mutasi berstatus
     * 'selesai', agar badge & lonceng tidak menyisakan tumpukan lama.
     * Berjalan otomatis saat badge dimuat (tanpa perlu scheduler).
     */
    public static function resolveSelesai(?string $userId = null): void
    {
        if (!Table::exists('notifikasi_transaksi') || !Table::exists('kesiswaan_mutasi')) {
            return;
        }

        try {
            $selesaiIds = KesiswaanMutasi::query()
                ->where('status_proses', 'selesai')
                ->pluck('id')
                ->map(fn($id) => (int) $id)
                ->all();

            if (empty($selesaiIds)) {
                return;
            }
            $selesaiSet = array_flip($selesaiIds);

            $unread = NotifikasiTransaksi::query()
                ->where('kategori', self::KATEGORI)
                ->where('is_read', false)
                ->when($userId !== null, fn($q) => $q->where('pengguna_id', $userId))
                ->get(['id', 'url']);

            $idsToRead = $unread->filter(function ($n) use ($selesaiSet) {
                // Notifikasi penyelesaian (tahap=2) adalah pemberitahuan "berkas
                // selesai" untuk pihak seberang — biarkan terbaca sekali, jangan
                // ikut dihapus oleh sweep.
                if (str_contains((string) $n->url, 'tahap=2')) {
                    return false;
                }

                parse_str((string) parse_url((string) $n->url, PHP_URL_QUERY), $query);
                $mutasiId = isset($query['mutasi']) ? (int) $query['mutasi'] : 0;

                return $mutasiId > 0 && isset($selesaiSet[$mutasiId]);
            })->pluck('id');

            if ($idsToRead->isNotEmpty()) {
                NotifikasiTransaksi::whereIn('id', $idsToRead)->update(['is_read' => true]);
            }
        } catch (\Throwable $e) {
            // Biarkan badge tetap tampil bila sweep gagal.
        }
    }

    protected static function notifyStage(KesiswaanMutasi $mutasi, mixed $actor, int $stage, string $aksi): void
    {
        if (!Table::exists('notifikasi_transaksi') || !Table::exists('pengguna')) {
            return;
        }

        try {
            $actorId = static::userId($actor);
            $actorLabel = ActorLabel::for($actor);
            $nama = $mutasi->nama_siswa ?: ($mutasi->siswa?->nama ?: 'Peserta Didik');
            $nisn = $mutasi->nisn_siswa ?: ($mutasi->siswa?->nisn ?? '-');

            // URL sengaja memakai halaman Administrasi Kesiswaan tab Mutasi agar
            // badge menu Kesiswaan/Verval PD, badge tab, dan item lonceng sistem
            // semuanya mengarah ke tempat tindak lanjut yang sama.
            $url = route('dashboard.kesiswaan.administrasi.index', [
                'tab'    => 'mutasi',
                'mutasi' => $mutasi->id,
                'tahap'  => $stage,
            ]);

            if ($stage === 1) {
                $judul = 'Surat Penerimaan Mutasi ' . ucfirst($aksi);
                $pesan = "Surat Penerimaan/Permohonan (Surat 1) untuk {$nama} ({$nisn}) telah {$aksi} oleh {$actorLabel}. Lanjutkan pencatatan Surat Mutasi Dapodik (Surat 2).";
                $tipe = 'info';
                $icon = 'fas fa-file-arrow-up';
            } else {
                $judul = 'Surat Mutasi Dapodik ' . ucfirst($aksi);
                $pesan = "Surat Mutasi resmi Dapodik (Surat 2) untuk {$nama} ({$nisn}) telah {$aksi} oleh {$actorLabel}. Berkas mutasi dinyatakan selesai.";
                $tipe = 'success';
                $icon = 'fas fa-file-circle-check';
            }

            foreach (static::recipients($actorId, static::isAdmin($actor)) as $recipient) {
                // Cegah notifikasi ganda untuk tahap & mutasi yang sama selama
                // belum dibaca. Notifikasi baru tetap dibuat bila yang lama sudah
                // dibaca (mis. berkas diganti pada tahap yang sama).
                $sudahAda = NotifikasiTransaksi::query()
                    ->where('pengguna_id', $recipient->pengguna_id)
                    ->where('kategori', self::KATEGORI)
                    ->where('url', $url)
                    ->where('is_read', false)
                    ->exists();

                if ($sudahAda) {
                    continue;
                }

                NotifikasiTransaksi::create([
                    'pengguna_id'      => $recipient->pengguna_id,
                    'peserta_didik_id' => null,
                    'kategori'         => self::KATEGORI,
                    'judul'            => $judul,
                    'pesan'            => $pesan,
                    'tipe'             => $tipe,
                    'icon'             => $icon,
                    'url'              => $url,
                    'is_read'          => false,
                ]);
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Gagal kirim notifikasi mutasi: ' . $e->getMessage());
        }
    }

    /**
     * Penerima notifikasi: pihak seberang pelaku (admin ↔ administrasi kesiswaan).
     * Bila pihak seberang tidak ada, pakai rekan satu sisi agar notifikasi tidak hilang.
     */
    protected static function recipients(?string $actorId, bool $actorIsAdmin): \Illuminate\Support\Collection
    {
        $kandidat = User::query()
            ->where(function ($q) {
                $q->whereNotNull('ptk_id')
                    ->orWhere('peran_id_str', 'like', '%admin%')
                    ->orWhere('peran_id_str', 'like', '%operator%')
                    ->orWhere('peran_id_str', 'like', '%dinas%')
                    ->orWhere('peran_id_str', 'like', '%yayasan%')
                    ->orWhere('peran_id_str', 'like', '%tendik%')
                    ->orWhere('peran_id_str', 'like', '%tenaga kependidikan%');
            })
            ->get();

        $bolehAkses = function (User $u): bool {
            try {
                if (RolePermission::canAccess($u, 'menu_kesiswaan_administrasi', 'read')
                    || RolePermission::canAccess($u, 'menu_kesiswaan', 'read')) {
                    return true;
                }
            } catch (\Throwable $e) {
                // Lanjut ke pemeriksaan tugas tambahan di bawah.
            }

            return static::hasKesiswaanDuty($u);
        };

        $seberang = $kandidat->filter(function (User $u) use ($actorId, $actorIsAdmin, $bolehAkses) {
            if ($actorId !== null && (string) $u->pengguna_id === $actorId) {
                return false;
            }

            return static::isAdmin($u) !== $actorIsAdmin && $bolehAkses($u);
        });

        if ($seberang->isNotEmpty()) {
            return $seberang->values();
        }

        return $kandidat
            ->reject(fn(User $u) => $actorId !== null && (string) $u->pengguna_id === $actorId)
            ->filter($bolehAkses)
            ->values();
    }

    protected static function isAdmin(mixed $user): bool
    {
        $role = strtolower(trim((string) static::field($user, 'role')));
        $peran = strtolower(trim((string) static::field($user, 'peran_id_str')));
        $raw = $role !== '' ? $role : $peran;

        foreach (['admin', 'administrator', 'operator', 'dinas', 'yayasan'] as $kata) {
            if (str_contains($raw, $kata)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Cadangan saat matriks role belum memuat menu kesiswaan: personel dengan
     * tugas tambahan kesiswaan aktif tetap dianggap pihak administrasi kesiswaan.
     */
    protected static function hasKesiswaanDuty(User $user): bool
    {
        if (!Table::exists('ptk_tugas_tambahan') || !Table::exists('ref_tugas_tambahan')) {
            return false;
        }

        $userId = $user->pengguna_id ?? $user->getKey();
        $ptkId = $user->ptk_id ?? null;

        if (($userId === null || $userId === '') && ($ptkId === null || $ptkId === '')) {
            return false;
        }

        try {
            return DB::table('ptk_tugas_tambahan as ptt')
                ->join('ref_tugas_tambahan as rtt', 'ptt.tugas_tambahan_id', '=', 'rtt.id')
                ->where('ptt.is_active', true)
                ->where('rtt.is_active', true)
                ->where(function ($q) use ($userId, $ptkId) {
                    if ($userId !== null && $userId !== '') {
                        $q->where('ptt.user_id', $userId);
                    }
                    if ($ptkId !== null && $ptkId !== '') {
                        $q->orWhere('ptt.ptk_id', $ptkId);
                    }
                })
                ->where(function ($q) {
                    $q->where('rtt.kode', 'like', '%KESISWAAN%')
                        ->orWhere('rtt.nama', 'like', '%Kesiswaan%');
                })
                ->exists();
        } catch (\Throwable $e) {
            return false;
        }
    }

    protected static function userId(mixed $user): ?string
    {
        $id = static::field($user, 'pengguna_id') ?? static::field($user, 'id');

        return $id !== null && $id !== '' ? (string) $id : null;
    }

    protected static function field(mixed $user, string $key): mixed
    {
        return is_array($user) ? ($user[$key] ?? null) : ($user->{$key} ?? null);
    }
}
