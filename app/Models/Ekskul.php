<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Ekskul extends Model
{
    protected $table = 'ekskul';

    protected $fillable = [
        'nama_ekskul',
        'jenis',
        'pembina_user_id',
        'pembina_ptk_id',
        'pembina_nama',
        'prasarana_ruang_id',
        'nomor_sk',
        'tanggal_sk',
        'jam_per_minggu',
        'keterangan',
        'created_by',
        'is_active',
    ];

    protected $casts = [
        'tanggal_sk' => 'date',
        'jam_per_minggu' => 'integer',
        'is_active' => 'boolean',
    ];

    public function anggota()
    {
        return $this->hasMany(EkskulAnggota::class, 'ekskul_id');
    }

    public function pembina()
    {
        return $this->belongsTo(User::class, 'pembina_user_id', 'pengguna_id');
    }
}
