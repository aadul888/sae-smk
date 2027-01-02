<?php

namespace App\Http\Controllers\Laboran\Concerns;

use App\Support\LaboranScope;
use Illuminate\Support\Facades\DB;

/**
 * Pengajuan peminjaman mandiri untuk Guru/Tendik.
 *
 * Guru/tendik tanpa hak menu laboran/sarpras/teknisi tetap dapat mengajukan
 * peminjaman atas namanya sendiri ke alur peminjaman terpadu. Mereka hanya
 * melihat dan membuat pengajuan miliknya; proses persetujuan, serah terima,
 * dan pengembalian tetap dilakukan staf berwenang.
 */
trait PeminjamanMandiri
{
    /**
     * Identitas pengguna yang sedang masuk (untuk pengajuan mandiri GTK).
     *
     * @return array{uid:string, ptkId:string, nama:string, role:string}
     */
    protected function penggunaSaatIni(): array
    {
        $user = session('user');
        $get = static function (string $key) use ($user) {
            if (is_array($user)) {
                return $user[$key] ?? null;
            }

            return $user->{$key} ?? null;
        };

        $uid = (string) ($get('pengguna_id') ?: ($get('id') ?: ''));
        $ptkId = (string) ($get('ptk_id') ?: '');
        $nama = trim((string) ($get('nama') ?: ($get('name') ?: '')));

        return [
            'uid'   => $uid,
            'ptkId' => $ptkId,
            'nama'  => $nama,
            'role'  => $this->sessionRole(),
        ];
    }

    /**
     * Apakah kolom `pengaju_id` sudah tersedia (migrasi sudah dijalankan)?
     */
    protected function adaKolomPengaju(): bool
    {
        return \App\Support\Table::hasColumn('laboran_peminjaman', 'pengaju_id');
    }

    /**
     * Konteks katalog untuk pengajuan mandiri GTK: GTK tidak terikat jurusan
     * sehingga seluruh referensi alat/bahan/aset/ruang sekolah dapat dipilih.
     */
    protected function katalogContext(array $context, bool $selfService): array
    {
        if (!$selfService) {
            return $context;
        }

        $context['unrestricted'] = true;
        $context['jurusan_id'] = null;
        $context['jurusan_nama'] = null;
        $context['jurusan_ids'] = [];

        return $context;
    }

    /**
     * Terapkan cakupan data: staf memakai LaboranScope, GTK memakai data miliknya.
     */
    protected function scopePeminjaman($query, array $context, bool $selfService, string $alias = ''): void
    {
        if ($selfService) {
            $this->applySelfScope($query, $alias);

            return;
        }

        $kolom = ($alias !== '' ? $alias . '.' : '') . 'jurusan_id';
        LaboranScope::apply($query, $kolom, $context);
    }

    /**
     * Batasi query ke peminjaman milik pengguna (pengaju_id atau identitas
     * peminjam yang sama dengan akun GTK saat ini).
     */
    protected function applySelfScope($query, string $alias = ''): void
    {
        $p = $alias !== '' ? $alias . '.' : '';
        $me = $this->penggunaSaatIni();

        $query->where(function ($q) use ($p, $me) {
            $ada = false;

            if ($this->adaKolomPengaju() && $me['uid'] !== '') {
                $q->where($p . 'pengaju_id', $me['uid']);
                $ada = true;
            }

            if (in_array($me['role'], ['guru', 'tendik'], true)) {
                $kunci = $me['ptkId'] !== '' ? $me['ptkId'] : $me['uid'];
                if ($kunci !== '') {
                    $method = $ada ? 'orWhere' : 'where';
                    $q->{$method}(function ($q2) use ($p, $me, $kunci) {
                        $q2->where($p . 'peminjam_tipe', $me['role'])
                            ->where($p . 'peminjam_id', $kunci);
                    });
                    $ada = true;
                } elseif ($me['nama'] !== '') {
                    $method = $ada ? 'orWhere' : 'where';
                    $q->{$method}(function ($q2) use ($p, $me) {
                        $q2->where($p . 'peminjam_tipe', $me['role'])
                            ->where($p . 'peminjam_nama', $me['nama']);
                    });
                    $ada = true;
                }
            }

            if (!$ada) {
                $q->whereRaw('1 = 0');
            }
        });
    }

    /**
     * Cari satu baris milik pengguna sendiri (mode pengajuan mandiri GTK).
     */
    protected function findSelfScoped(string $table, $id)
    {
        $q = DB::table($table)->where('id', $id);
        $this->applySelfScope($q);

        return $q->first();
    }

    /**
     * Jurusan header peminjaman untuk pengajuan mandiri GTK diambil dari
     * item/aset terpilih (bila seragam), agar laboran jurusan terkait tetap
     * melihat pengajuan tersebut.
     *
     * @param  iterable<int, object>  $labItems
     * @param  iterable<int, object>  $asetItems
     */
    protected function jurusanDariPilihan($labItems, $asetItems): ?string
    {
        $ids = collect($labItems)->pluck('jurusan_id')
            ->merge(collect($asetItems)->pluck('jurusan_id'))
            ->map(fn ($v) => trim((string) $v))
            ->filter(fn ($v) => $v !== '')
            ->unique()
            ->values();

        return $ids->first();
    }
}
