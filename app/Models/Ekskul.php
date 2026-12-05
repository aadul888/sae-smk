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

    /**
     * Query ekskul yang boleh diakses pengguna: admin melihat semua,
     * pembina hanya ekskul yang ia bina (berdasarkan user_id / ptk_id).
     */
    public static function forUser(mixed $user)
    {
        $role = is_array($user) ? ($user['role'] ?? '') : ($user->role ?? '');
        $query = static::query();

        if ($role === 'admin') {
            return $query;
        }

        $uid = is_array($user) ? ($user['id'] ?? ($user['pengguna_id'] ?? null)) : ($user->id ?? ($user->pengguna_id ?? null));
        $ptkId = is_array($user) ? ($user['ptk_id'] ?? null) : ($user->ptk_id ?? null);
        $uid = $uid ? (string) $uid : null;
        $ptkId = $ptkId ? (string) $ptkId : null;

        return $query->where(function ($w) use ($uid, $ptkId) {
            $has = false;
            if ($uid) {
                $w->where('pembina_user_id', $uid);
                $has = true;
            }
            if ($ptkId) {
                $has ? $w->orWhere('pembina_ptk_id', $ptkId) : $w->where('pembina_ptk_id', $ptkId);
            }
            if (!$has && !$ptkId) {
                $w->whereRaw('1 = 0');
            }
        });
    }

    public function anggota()
    {
        return $this->hasMany(EkskulAnggota::class, 'ekskul_id');
    }

    public function pertemuan()
    {
        return $this->hasMany(EkskulPertemuan::class, 'ekskul_id');
    }

    public function pembina()
    {
        return $this->belongsTo(User::class, 'pembina_user_id', 'pengguna_id');
    }
}
