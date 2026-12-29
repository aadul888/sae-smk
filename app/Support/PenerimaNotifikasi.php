<?php

namespace App\Support;

use App\Models\NotifikasiTransaksi;
use Illuminate\Support\Facades\DB;

/**
 * Penerima notifikasi untuk modul baru (pengajuan Sarpras, aduan Kesiswaan/BK):
 * pengguna dengan tugas tambahan tertentu + admin sekolah.
 */
class PenerimaNotifikasi
{
    /**
     * @param array<int, string> $kodeTugas kode ref_tugas_tambahan (mis. WAKA_SARPRAS, GURU_BK)
     * @return array<int, string> daftar pengguna_id unik
     */
    public static function penggunaIdsDenganTugas(array $kodeTugas): array
    {
        if (!Table::exists('ptk_tugas_tambahan') || !Table::exists('ref_tugas_tambahan')) {
            return [];
        }

        $ids = DB::table('ptk_tugas_tambahan as ptt')
            ->join('ref_tugas_tambahan as rtt', 'ptt.tugas_tambahan_id', '=', 'rtt.id')
            ->whereIn('rtt.kode', $kodeTugas)
            ->where('ptt.is_active', true)
            ->whereNotNull('ptt.user_id')
            ->pluck('ptt.user_id')
            ->all();

        return array_values(array_unique(array_filter($ids)));
    }

    public static function adminIds(): array
    {
        if (!Table::exists('pengguna')) {
            return [];
        }

        return DB::table('pengguna')
            ->where(function ($q) {
                $q->where('peran_id_str', 'like', '%admin%')
                    ->orWhere('peran_id_str', 'like', '%Admin%');
            })
            ->pluck('pengguna_id')
            ->all();
    }

    public static function kirim(array $penggunaIds, string $kategori, string $judul, string $pesan, string $tipe = 'info', string $icon = 'bell', ?string $url = null): void
    {
        foreach (array_unique(array_filter($penggunaIds)) as $uid) {
            try {
                NotifikasiTransaksi::create([
                    'pengguna_id'      => (string) $uid,
                    'peserta_didik_id' => null,
                    'kategori'         => $kategori,
                    'judul'            => $judul,
                    'pesan'            => $pesan,
                    'tipe'             => $tipe,
                    'icon'             => $icon,
                    'url'              => $url,
                    'is_read'          => false,
                ]);
            } catch (\Throwable $e) {
                // Notifikasi gagal tidak boleh membatalkan transaksi utama.
            }
        }
    }
}
