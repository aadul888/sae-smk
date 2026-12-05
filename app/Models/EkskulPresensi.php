<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EkskulPresensi extends Model
{
    protected $table = 'ekskul_presensi';

    protected $fillable = [
        'pertemuan_id',
        'ekskul_id',
        'peserta_didik_id',
        'status',
        'keterangan',
    ];

    public function pertemuan()
    {
        return $this->belongsTo(EkskulPertemuan::class, 'pertemuan_id');
    }

    public function siswa()
    {
        return $this->belongsTo(PesertaDidik::class, 'peserta_didik_id', 'peserta_didik_id');
    }
}
