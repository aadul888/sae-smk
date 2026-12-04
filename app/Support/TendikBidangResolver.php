<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Resolusi bidang kerja Tendik dari tugas tambahan aktif.
 * Satu-satunya sumber kebenaran agar Target, Input Aktivitas, dan Laporan
 * menampilkan bidang yang sama untuk pengguna yang sama.
 */
class TendikBidangResolver
{
    /** Kode tugas tambahan (ref_tugas_tambahan.kode) => kode bidang kinerja. */
    public const CODE_MAP = [
        'KEPALA_TAS'       => 'kepala_tas',
        'STAF_KESISWAAN'   => 'kesiswaan',
        'STAF_KEPEGAWAIAN' => 'kepegawaian',
        'STAF_SARPRAS'     => 'sarpras',
        'LABORAN'          => 'laboran',
        'PUSTAKAWAN'       => 'perpustakaan',
        'TEKNISI_IT'       => 'teknisi',
        'SATPAM'           => 'keamanan',
        'PENJAGA_SEKOLAH'  => 'penjaga',
        'STAF_PERSURATAN'  => 'persuratan',
    ];

    /** Ambil kode tugas tambahan aktif milik pengguna. */
    public static function duties(mixed $userId, mixed $ptkId): \Illuminate\Support\Collection
    {
        if (!Table::exists('ptk_tugas_tambahan') || !Table::exists('ref_tugas_tambahan')) {
            return collect();
        }

        return DB::table('ptk_tugas_tambahan as ptt')
            ->join('ref_tugas_tambahan as rtt', 'ptt.tugas_tambahan_id', '=', 'rtt.id')
            ->where('ptt.is_active', true)
            ->where('rtt.is_active', true)
            ->where(function ($q) use ($userId, $ptkId) {
                if ($userId) $q->where('ptt.user_id', $userId);
                if ($ptkId) $q->orWhere('ptt.ptk_id', $ptkId);
            })
            ->pluck('rtt.kode');
    }

    /** Bidang kinerja pertama dari daftar kode tugas. */
    public static function bidangFromDuties(\Illuminate\Support\Collection|array $duties): ?string
    {
        $items = $duties instanceof \Illuminate\Support\Collection ? $duties->all() : $duties;
        foreach ($items as $d) {
            if (isset(self::CODE_MAP[$d])) {
                return self::CODE_MAP[$d];
            }
        }
        return null;
    }

    /**
     * Petakan teks bebas (mis. ref_tugas_tambahan.bidang) ke kode bidang kinerja.
     * Fallback bila tugas tambahan belum terdaftar.
     */
    public static function bidangFromText(?string $str): ?string
    {
        $low = strtolower((string) $str);
        if ($low === '') return null;
        if (str_contains($low, 'pegawai') || str_contains($low, 'kepegawaian')) return 'kepegawaian';
        if (str_contains($low, 'surat') || str_contains($low, 'arsip')) return 'persuratan';
        if (str_contains($low, 'siswa')) return 'kesiswaan';
        if (str_contains($low, 'sarpras') || str_contains($low, 'aset')) return 'sarpras';
        if (str_contains($low, 'lab')) return 'laboran';
        if (str_contains($low, 'pustaka')) return 'perpustakaan';
        if (str_contains($low, 'it') || str_contains($low, 'teknisi')) return 'teknisi';
        if (str_contains($low, 'aman') || str_contains($low, 'satpam')) return 'keamanan';
        if (str_contains($low, 'jaga') || str_contains($low, 'bersih')) return 'penjaga';
        if (str_contains($low, 'tas') || str_contains($low, 'ktu') || str_contains($low, 'kepala')) return 'kepala_tas';
        return null;
    }

    /**
     * Resolusi konteks bidang lengkap untuk satu pengguna.
     *
     * @return array{isKepalaTas:bool,isKepegawaian:bool,activeBidang:string,currentBidang:string,filterBidang:string}
     */
    public static function resolveContext(mixed $sessionUser, ?string $reqBidang = null): array
    {
        $isArray = is_array($sessionUser);
        $userId = $isArray
            ? ($sessionUser['pengguna_id'] ?? ($sessionUser['id'] ?? null))
            : ($sessionUser->pengguna_id ?? ($sessionUser->id ?? null));
        $ptkId = $isArray ? ($sessionUser['ptk_id'] ?? null) : ($sessionUser->ptk_id ?? null);
        $role = $isArray ? ($sessionUser['role'] ?? '') : ($sessionUser->role ?? '');

        $duties = self::duties($userId, $ptkId);

        $isKepalaTas = $duties->contains('KEPALA_TAS') || str_contains(strtolower($role), 'admin');
        $isKepegawaian = $duties->contains('STAF_KEPEGAWAIAN') || $isKepalaTas;

        $activeBidang = self::bidangFromDuties($duties) ?: 'umum';

        $currentBidang = $activeBidang;
        if ($isKepalaTas) {
            if ($reqBidang && $reqBidang !== 'all') {
                $currentBidang = $reqBidang;
            } elseif ($currentBidang === 'umum' || !$currentBidang) {
                $currentBidang = 'kepala_tas';
            }
        }

        return [
            'isKepalaTas'   => $isKepalaTas,
            'isKepegawaian' => $isKepegawaian,
            'activeBidang'  => $activeBidang,
            'currentBidang' => $currentBidang,
            'filterBidang'  => $currentBidang,
        ];
    }
}
