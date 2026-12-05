<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EkskulPertemuan extends Model
{
    protected $table = 'ekskul_pertemuan';

    protected $fillable = [
        'ekskul_id',
        'pertemuan_ke',
        'tanggal',
        'jam_mulai',
        'jam_selesai',
        'materi',
        'uraian',
        'catatan',
        'created_by',
    ];

    protected $casts = [
        'tanggal' => 'date',
        'pertemuan_ke' => 'integer',
    ];

    public function ekskul()
    {
        return $this->belongsTo(Ekskul::class, 'ekskul_id');
    }

    public function presensi()
    {
        return $this->hasMany(EkskulPresensi::class, 'pertemuan_id');
    }
}
