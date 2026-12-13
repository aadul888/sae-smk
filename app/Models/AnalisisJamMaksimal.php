<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Batas jam maksimal per mapel, per tingkat, per jurusan.
 *
 * `jurusan_id` NULL berarti batas berlaku untuk semua jurusan pada tingkat itu.
 */
class AnalisisJamMaksimal extends Model
{
    protected $table = 'analisis_jam_maksimal';

    protected $fillable = [
        'tingkat_pendidikan_id',
        'jurusan_id',
        'mata_pelajaran_id',
        'nama_mata_pelajaran',
        'jam_maksimal',
    ];

    protected $casts = [
        'jam_maksimal' => 'integer',
    ];
}
