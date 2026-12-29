<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EkskulAnggota extends Model
{
    protected $table = 'ekskul_anggota';

    protected $fillable = [
        'ekskul_id',
        'peserta_didik_id',
        'nomor_anggota',
        'status',
    ];

    /**
     * Daftar keanggotaan ekstrakurikuler seorang peserta didik (untuk profil siswa).
     *
     * @return array<int, array{nama_ekskul: string, jenis: ?string, pembina_nama: ?string, status: string}>
     */
    public static function untukSiswa(string $pdId): array
    {
        if ($pdId === '' || !\App\Support\Table::exists('ekskul_anggota')) {
            return [];
        }

        return static::query()
            ->join('ekskul', 'ekskul.id', '=', 'ekskul_anggota.ekskul_id')
            ->where('ekskul_anggota.peserta_didik_id', $pdId)
            ->orderBy('ekskul.nama_ekskul')
            ->get([
                'ekskul.nama_ekskul',
                'ekskul.jenis',
                'ekskul.pembina_nama',
                'ekskul_anggota.status',
            ])
            ->map(fn ($r) => [
                'nama_ekskul'  => (string) $r->nama_ekskul,
                'jenis'        => $r->jenis,
                'pembina_nama' => $r->pembina_nama,
                'status'       => (string) ($r->status ?: 'aktif'),
            ])
            ->all();
    }

    public function ekskul()
    {
        return $this->belongsTo(Ekskul::class, 'ekskul_id');
    }

    public function siswa()
    {
        return $this->belongsTo(PesertaDidik::class, 'peserta_didik_id', 'peserta_didik_id');
    }
}
