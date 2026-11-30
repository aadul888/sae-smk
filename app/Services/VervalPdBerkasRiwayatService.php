<?php

namespace App\Services;

use App\Models\PesertaDidikBerkas;
use App\Support\Table;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

/**
 * Riwayat berkas Verval PD — dicatat PER PESERTA DIDIK (kunci NISN), bukan per pengguna.
 *
 * Semua aksi yang mengubah dokumen/konfirmasi siswa menulis satu baris append-only
 * di tabel `verval_pd_berkas_riwayat`, sehingga tab Riwayat halaman
 * `dashboard/verval-pd/berkas?tab=riwayat` dapat menampilkan satu kartu per siswa
 * (nama + NISN) berisi seluruh jejak upload/verifikasi/hapus/konfirmasi.
 */
class VervalPdBerkasRiwayatService
{
    public const TABLE = 'verval_pd_berkas_riwayat';

    /** Aksi yang valid (dipakai filter tab Riwayat). */
    public const AKSI = [
        'upload' => 'Upload',
        'verifikasi' => 'Verifikasi',
        'hapus' => 'Hapus',
        'konfirmasi' => 'Konfirmasi',
    ];

    /** Catat satu peristiwa untuk seorang peserta didik. */
    public function catatDokumen(
        mixed $pd,
        ?string $jenisBerkas,
        string $aksi,
        ?string $statusLama = null,
        ?string $statusBaru = null,
        ?string $catatan = null,
        ?string $oleh = null,
        ?string $sumber = null,
        ?string $jenisLabel = null,
        ?string $fileName = null,
        ?int $fileSize = null,
        ?string $olehRole = null
    ): void {
        if (!Table::exists(self::TABLE)) {
            return;
        }

        $nisn = trim((string) ($pd->nisn ?? ''));
        $nama = trim((string) ($pd->nama ?? ''));
        if ($nisn === '' && $nama === '') {
            return;
        }

        if ($jenisLabel === null && $jenisBerkas !== null) {
            $jenisLabel = $this->labelJenis($jenisBerkas);
        }

        DB::table(self::TABLE)->insert([
            'kunci' => $nisn !== '' ? $nisn : 'N:' . $nama,
            'nisn' => $nisn !== '' ? $nisn : null,
            'nama' => $nama !== '' ? $nama : null,
            'peserta_didik_id' => $pd->peserta_didik_id ?? null,
            'jenis_berkas' => $jenisBerkas,
            'jenis_label' => $jenisLabel,
            'file_name' => $fileName,
            'file_size' => $fileSize,
            'aksi' => $aksi,
            'status_lama' => $statusLama,
            'status_baru' => $statusBaru,
            'catatan' => $catatan,
            'admin_name' => $oleh,
            'oleh_role' => $olehRole,
            'sumber' => $sumber,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Catat reset konfirmasi identitas massal (satu baris per siswa).
     *
     * @param iterable $pds  Koleksi objek dengan peserta_didik_id, nisn, nama.
     */
    public function catatResetKonfirmasi(iterable $pds, string $catatan, ?string $oleh = null, ?string $sumber = null, ?string $olehRole = null): void
    {
        if (!Table::exists(self::TABLE)) {
            return;
        }

        $now = now();
        $payload = [];
        foreach ($pds as $pd) {
            $nisn = trim((string) ($pd->nisn ?? ''));
            $nama = trim((string) ($pd->nama ?? ''));
            if ($nisn === '' && $nama === '') {
                continue;
            }
            $payload[] = [
                'kunci' => $nisn !== '' ? $nisn : 'N:' . $nama,
                'nisn' => $nisn !== '' ? $nisn : null,
                'nama' => $nama !== '' ? $nama : null,
                'peserta_didik_id' => $pd->peserta_didik_id ?? null,
                'jenis_berkas' => 'konfirmasi_identitas',
                'jenis_label' => 'Konfirmasi Identitas',
                'aksi' => 'konfirmasi',
                'status_lama' => $pd->status_lama ?? 'sesuai',
                'status_baru' => 'belum_konfirmasi',
                'catatan' => $catatan,
                'admin_name' => $oleh,
                'oleh_role' => $olehRole,
                'sumber' => $sumber,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        foreach (array_chunk($payload, 500) as $chunk) {
            DB::table(self::TABLE)->insert($chunk);
        }
    }

    /**
     * Riwayat berkas dikelompokkan PER SISWA (satu NISN = satu kartu),
     * lengkap dengan seluruh peristiwa. Mendukung pencarian (rq),
     * filter aksi (raksi), dan paginasi (rperPage).
     */
    public function riwayatPerSiswa(Request $request): LengthAwarePaginator
    {
        if (!Table::exists(self::TABLE)) {
            return new LengthAwarePaginator([], 0, 15);
        }

        $q = trim((string) $request->get('rq', ''));
        $aksi = trim((string) $request->get('raksi', ''));
        $perPage = (int) $request->get('rperPage', 15);
        if (!in_array($perPage, [10, 15, 25, 50, 100], true)) {
            $perPage = 15;
        }

        $base = DB::table(self::TABLE)
            ->when($q !== '', fn($w) => $w->where(fn($x) => $x->where('nama', 'like', "%{$q}%")
                ->orWhere('nisn', 'like', "%{$q}%")
                ->orWhere('kunci', 'like', "%{$q}%")))
            ->when($aksi !== '', fn($w) => $w->where('aksi', $aksi));

        $paginator = $base->clone()
            ->select('kunci', DB::raw('MAX(created_at) as terakhir'))
            ->groupBy('kunci')
            ->orderByDesc('terakhir')
            ->paginate($perPage, ['kunci', 'terakhir'], 'berkas_riwayat_page')
            ->withQueryString();

        $keys = collect($paginator->items())->pluck('kunci')->all();
        if (empty($keys)) {
            return $paginator;
        }

        $events = DB::table(self::TABLE)
            ->whereIn('kunci', $keys)
            ->when($aksi !== '', fn($w) => $w->where('aksi', $aksi))
            ->orderBy('created_at')->orderBy('id')
            ->get()->groupBy('kunci');

        foreach ($paginator->items() as $item) {
            $list = $events->get($item->kunci, collect());
            $first = $list->first();
            $last = $list->last();

            $item->nama = $last->nama ?? ($first->nama ?? '-');
            $item->nisn = $last->nisn ?? ($first->nisn ?? null);
            $item->total = $list->count();
            $item->update_terakhir = $item->terakhir;
            $item->aksi_terakhir = $last->aksi ?? null;
            $item->events = $list;
        }

        return $paginator;
    }

    /** Label tampilan jenis berkas (key DB → teks). */
    public function labelJenis(string $jenisBerkas): string
    {
        $slots = PesertaDidikBerkas::getJenisBerkasOptions();

        return $slots[$jenisBerkas]['label'] ?? ucwords(str_replace('_', ' ', $jenisBerkas));
    }
}
