<?php

namespace App\Http\Controllers\Laboran\Concerns;

use Illuminate\Support\Facades\DB;

/**
 * Katalog & ketersediaan sumber peminjaman terpadu.
 *
 * Sumber: inventaris laboran (`laboran_bahan_alat`: alat + bahan habis pakai),
 * aset Sarpras (`sarpras_aset`), dan ruang/bangunan (`sarpras_ruang`).
 * Dipisah dari controller agar berkas tetap <= 1000 baris.
 */
trait PeminjamanKatalog
{
    /**
     * Jumlah unit aset yang sedang dipinjam pada peminjaman aktif.
     *
     * @param  array<int,int|string>  $asetIds
     * @return array<int,float>  aset_id => total unit dipinjam
     */
    protected function unitDipinjamAset(array $asetIds): array
    {
        if (empty($asetIds)) {
            return [];
        }

        return DB::table('laboran_peminjaman_item as lpi')
            ->join('laboran_peminjaman as lp', 'lpi.peminjaman_id', '=', 'lp.id')
            ->whereIn('lpi.aset_id', $asetIds)
            ->whereIn('lp.status', $this->statusMenahanUnit())
            ->groupBy('lpi.aset_id')
            ->selectRaw('lpi.aset_id, SUM(lpi.jumlah) as total')
            ->pluck('total', 'lpi.aset_id')
            ->map(fn ($v) => (float) $v)
            ->all();
    }

    /**
     * Status peminjaman yang unitnya masih dianggap terpakai (belum kembali).
     *
     * @return array<int,string>
     */
    protected function statusMenahanUnit(): array
    {
        return ['disetujui', 'dipinjam', 'terlambat'];
    }

    /**
     * Hitung unit aset yang masih dapat dipinjam.
     *
     * Aset Sarpras memuat banyak unit (kolom `jumlah`), sehingga peminjaman
     * sebagian unit TIDAK boleh mengunci seluruh aset. Unit tersedia =
     * jumlah - rusak ringan - rusak berat - unit yang sedang dipinjam.
     * Nilai `jumlah` yang tidak diisi (null/0) dianggap tidak diketahui dan
     * hanya mengandalkan `status_ketersediaan`.
     */
    protected function unitTersediaAset(object $aset, array $dipinjamMap): float
    {
        $jumlah = (float) ($aset->jumlah ?? 0);
        if ($jumlah <= 0) {
            return 0;
        }

        $rusak = (float) ($aset->jumlah_rusak_ringan ?? 0) + (float) ($aset->jumlah_rusak_berat ?? 0);
        $dipakai = (float) ($dipinjamMap[$aset->id] ?? 0);

        return max(0, $jumlah - $rusak - $dipakai);
    }

    /**
     * Daftar aset Sarpras dalam cakupan jurusan (untuk pilihan alat pinjam).
     *
     * Aset Sarpras dipakai sebagai sumber alat yang dapat dipinjam selain
     * inventaris laboratorium. Seluruh aset dalam cakupan ditampilkan, beserta
     * jumlah unit yang masih tersedia agar peminjaman sebagian tetap terbuka.
     */
    protected function asetOptions(array $context)
    {
        $q = DB::table('sarpras_aset as sa')
            ->leftJoin('sarpras_ruang as sr', 'sa.ruang_id', '=', 'sr.id')
            ->select(
                'sa.id',
                'sa.kode_aset',
                'sa.nama_barang',
                'sa.kategori',
                'sa.merk_tipe',
                'sa.kondisi',
                'sa.jumlah',
                'sa.jumlah_rusak_ringan',
                'sa.jumlah_rusak_berat',
                'sa.satuan',
                'sa.status_ketersediaan',
                'sa.jurusan_id',
                'sr.nama_ruang as ruang_nama'
            )
            ->orderBy('sa.nama_barang');

        // Aset milik jurusan lain disembunyikan; aset tanpa jurusan (umum sekolah)
        // tetap tampil karena dapat dipinjam lintas jurusan.
        if (!$context['unrestricted']) {
            $ids = $context['jurusan_ids'];
            $q->where(function ($w) use ($ids) {
                $w->whereNull('sa.jurusan_id')->orWhere('sa.jurusan_id', '');
                if (!empty($ids)) {
                    $w->orWhereIn('sa.jurusan_id', $ids);
                }
            });
        }

        $rows = $q->get();
        $dipinjamMap = $this->unitDipinjamAset($rows->pluck('id')->all());

        foreach ($rows as $row) {
            $row->unit_dipinjam = (float) ($dipinjamMap[$row->id] ?? 0);
            $row->unit_tersedia = $this->unitTersediaAset($row, $dipinjamMap);
        }

        return $rows;
    }

    /**
     * Katalog tunggal sumber peminjaman (alat & bahan lab + aset Sarpras + ruang).
     * Dikirim sekali sebagai JSON ke modal: pengguna mencari, menambahkan item,
     * lalu mengisi kuantitas — daftar panjang tidak lagi dirender di HTML.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function sumberPeminjamanOptions(array $context): array
    {
        $out = [];

        foreach ($this->itemOptions($context, ['alat', 'bahan_habis_pakai']) as $io) {
            $stok = (int) $io->stok_tersedia;
            $isBahan = ($io->jenis ?? 'alat') === 'bahan_habis_pakai';
            $jurusanLabel = $io->nama_jurusan ?: ($io->jurusan_id ?: 'Tanpa Jurusan');
            $out[] = [
                'tipe'    => 'lab',
                'id'      => (int) $io->id,
                'nama'    => $io->nama_item,
                'kode'    => $io->kode_item,
                'merk'    => $io->merk,
                'stok'    => $stok,
                'satuan'  => $io->satuan ?: 'unit',
                'lokasi'  => $io->ruang_lab_nama,
                'group'   => ($isBahan ? 'Bahan Habis Pakai — ' : 'Inventaris Lab — ') . $jurusanLabel,
                'label'   => $isBahan ? 'Bahan' : 'Alat Lab',
                'cari'    => strtolower(trim(($io->nama_item ?? '') . ' ' . ($io->kode_item ?? '') . ' ' . ($io->merk ?? '') . ' ' . ($io->nama_jurusan ?? '') . ' ' . ($io->singkatan ?? ''))),
            ];
        }

        foreach ($this->asetOptions($context) as $ao) {
            $tersedia = (int) floor((float) ($ao->unit_tersedia ?? 0));
            $tidakBisa = in_array($ao->status_ketersediaan ?? 'tersedia', ['dipinjam', 'hilang'], true) || $tersedia <= 0;
            $out[] = [
                'tipe'    => 'aset',
                'id'      => (int) $ao->id,
                'nama'    => $ao->nama_barang,
                'kode'    => $ao->kode_aset,
                'merk'    => $ao->merk_tipe,
                'stok'    => $tidakBisa ? 0 : $tersedia,
                'satuan'  => $ao->satuan ?: 'unit',
                'lokasi'  => $ao->ruang_nama,
                'group'   => 'Aset Sarpras',
                'label'   => 'Aset Sarpras',
                'cari'    => strtolower(trim(($ao->nama_barang ?? '') . ' ' . ($ao->kode_aset ?? '') . ' ' . ($ao->merk_tipe ?? '') . ' ' . ($ao->kategori ?? '') . ' ' . ($ao->ruang_nama ?? ''))),
            ];
        }

        foreach ($this->ruangOptions() as $ro) {
            $out[] = [
                'tipe'    => 'ruang',
                'id'      => (int) $ro->id,
                'nama'    => $ro->nama_ruang,
                'kode'    => $ro->kode_ruang,
                'merk'    => null,
                'stok'    => 1,
                'satuan'  => null,
                'lokasi'  => $ro->gedung,
                'group'   => 'Ruang & Bangunan',
                'label'   => 'Ruang',
                'cari'    => strtolower(trim(($ro->nama_ruang ?? '') . ' ' . ($ro->kode_ruang ?? '') . ' ' . ($ro->gedung ?? ''))),
            ];
        }

        return $out;
    }

    /**
     * Daftar ruang/bangunan master Sarpras untuk pilihan peminjaman terpadu.
     */
    protected function ruangOptions()
    {
        if (!\App\Support\Table::exists('sarpras_ruang')) {
            return collect();
        }

        return DB::table('sarpras_ruang')
            ->select('id', 'kode_ruang', 'nama_ruang', 'gedung', 'kondisi')
            ->orderBy('nama_ruang')
            ->get();
    }

    /**
     * Apakah aset berada dalam cakupan jurusan pengguna?
     * Aset tanpa jurusan dianggap milik umum sekolah sehingga boleh dipinjam.
     */
    protected function asetDalamCakupan(?string $asetJurusanId, array $context): bool
    {
        if ($context['unrestricted']) {
            return true;
        }

        if ($asetJurusanId === null || trim($asetJurusanId) === '') {
            return true;
        }

        return in_array($asetJurusanId, $context['jurusan_ids'], true);
    }

    /**
     * Sinkronkan `status_ketersediaan` aset setelah unit dipinjam/dikembalikan.
     *
     * Status hanya menjadi `dipinjam` bila seluruh unit habis terpakai, agar
     * peminjaman sebagian tidak mengunci aset untuk peminjam lain. Status
     * `hilang` tidak ditimpa.
     */
    protected function syncStatusAset(int $asetId): void
    {
        $aset = DB::table('sarpras_aset')->where('id', $asetId)->first();
        if (!$aset) {
            return;
        }

        if (($aset->status_ketersediaan ?? '') === 'hilang') {
            return;
        }

        $dipinjamMap = $this->unitDipinjamAset([$asetId]);
        $tersedia = $this->unitTersediaAset($aset, $dipinjamMap);

        DB::table('sarpras_aset')->where('id', $asetId)->update([
            'status_ketersediaan' => $tersedia > 0 ? 'tersedia' : 'dipinjam',
            'updated_at'          => now(),
        ]);
    }
}
