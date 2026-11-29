<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class SertifikatAkreditasi extends Model
{
    protected $table = 'sertifikat_akreditasi';

    protected $fillable = [
        'judul',
        'nomor_sertifikat',
        'lembaga',
        'peringkat',
        'tahun_akreditasi',
        'tanggal_mulai',
        'tanggal_berakhir',
        'keterangan',
        'file_path',
        'file_name_original',
        'file_size',
        'file_mime',
        'diunduh',
        'is_active',
        'uploaded_by',
    ];

    protected $casts = [
        'tahun_akreditasi' => 'integer',
        'tanggal_mulai' => 'date',
        'tanggal_berakhir' => 'date',
        'file_size' => 'integer',
        'diunduh' => 'integer',
        'is_active' => 'boolean',
    ];

    /**
     * Hanya sertifikat yang sudah dipublikasikan.
     */
    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Label ukuran berkas yang ramah dibaca.
     */
    public function getUkuranLabelAttribute(): string
    {
        $bytes = (int) ($this->file_size ?? 0);
        if ($bytes <= 0) {
            return '-';
        }
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2, ',', '.') . ' MB';
        }

        return number_format($bytes / 1024, 0, ',', '.') . ' KB';
    }

    /**
     * Label masa berlaku sertifikat.
     */
    public function getMasaBerlakuLabelAttribute(): string
    {
        if ($this->tanggal_mulai && $this->tanggal_berakhir) {
            return $this->tanggal_mulai->translatedFormat('d M Y') . ' s.d. ' . $this->tanggal_berakhir->translatedFormat('d M Y');
        }
        if ($this->tanggal_berakhir) {
            if ($this->tanggal_mulai) {
                return $this->tanggal_mulai->translatedFormat('d M Y') . ' s.d. ' . $this->tanggal_berakhir->translatedFormat('d M Y');
            }
            return 's.d. ' . $this->tanggal_berakhir->translatedFormat('d M Y');
        }
        if ($this->tanggal_mulai) {
            return 'Mulai ' . $this->tanggal_mulai->translatedFormat('d M Y');
        }

        return $this->tahun_akreditasi ? 'Tahun ' . $this->tahun_akreditasi : '-';
    }

    /**
     * URL thumbnail berkas (hanya untuk berkas gambar).
     */
    public function getThumbnailUrlAttribute(): ?string
    {
        if ($this->file_mime && str_starts_with($this->file_mime, 'image/')) {
            return asset('storage/' . ltrim($this->file_path, '/'));
        }

        return null;
    }

    /**
     * Apakah sertifikat sudah melewati tanggal berakhir.
     */
    public function getKedaluwarsaAttribute(): bool
    {
        return $this->tanggal_berakhir !== null && $this->tanggal_berakhir->isPast();
    }

    /**
     * Varian warna badge peringkat mengikuti token tema.
     *
     * @return array{label: string, bg: string, color: string}
     */
    public function getPeringkatBadgeAttribute(): array
    {
        $peringkat = strtoupper(trim((string) $this->peringkat));

        return match (true) {
            str_starts_with($peringkat, 'A'),
            str_contains($peringkat, 'UNGGUL') => [
                'label' => $this->peringkat ?: 'A',
                'bg' => 'rgba(16, 185, 129, 0.15)',
                'color' => 'var(--success)',
            ],
            str_starts_with($peringkat, 'B') => [
                'label' => $this->peringkat ?: 'B',
                'bg' => 'rgba(59, 130, 246, 0.15)',
                'color' => 'var(--primary)',
            ],
            str_starts_with($peringkat, 'C') => [
                'label' => $this->peringkat ?: 'C',
                'bg' => 'rgba(245, 158, 11, 0.15)',
                'color' => 'var(--warning)',
            ],
            default => [
                'label' => $this->peringkat ?: 'Belum Ditentukan',
                'bg' => 'rgba(100, 116, 139, 0.15)',
                'color' => 'var(--text-muted)',
            ],
        };
    }
}
