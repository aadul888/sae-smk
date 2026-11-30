<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Riwayat berkas Verval PD — PER PESERTA DIDIK (kunci NISN).
     *
     * Berbeda dari `admin_aktivitas` yang mencatat "siapa melakukan apa",
     * tabel ini menjawab "siswa mana yang punya jejak apa": upload, verifikasi,
     * hapus dokumen, dan konfirmasi identitas. Append-only, jadi tetap utuh
     * walau dokumennya diunggah ulang/dihapus. Satu NISN = satu rangkaian riwayat.
     */
    public function up(): void
    {
        if (!Schema::hasTable('verval_pd_berkas_riwayat')) {
            Schema::create('verval_pd_berkas_riwayat', function (Blueprint $table) {
                $table->id();
                $table->string('kunci', 190)->index();              // NISN, atau "N:<nama>" bila NISN kosong
                $table->string('nisn', 30)->nullable()->index();
                $table->string('nama', 150)->nullable();
                $table->string('peserta_didik_id', 50)->nullable()->index();
                $table->string('jenis_berkas', 50)->nullable();
                $table->string('jenis_label', 120)->nullable();
                $table->string('aksi', 20)->default('upload')->index(); // upload | verifikasi | hapus | konfirmasi
                $table->string('status_lama', 30)->nullable();
                $table->string('status_baru', 30)->nullable();
                $table->text('catatan')->nullable();
                $table->string('admin_name', 150)->nullable();
                $table->string('sumber', 60)->nullable();            // modul asal aksi
                $table->timestamps();

                $table->index('created_at');
            });
        }

        // Backfill: jejak dari dokumen yang sudah ada agar tab Riwayat tidak kosong
        // tepat setelah migrasi. Upload + verifikasi (bila sudah pernah divalidasi).
        if (Schema::hasTable('peserta_didik_berkas') && Schema::hasTable('peserta_didik')
            && DB::table('verval_pd_berkas_riwayat')->count() === 0) {
            $labelMap = [
                'akta_kelahiran' => 'Akta Kelahiran',
                'kartu_keluarga' => 'Kartu Keluarga',
                'ijazah_smp' => 'Ijazah SMP',
                'ktp_orang_tua' => 'KTP Orang Tua',
                'kip_pip' => 'KIP / PIP',
                'lainnya' => 'Kartu Indonesia Sehat (KIS)',
            ];

            $pdMap = DB::table('peserta_didik')
                ->get(['peserta_didik_id', 'nisn', 'nama'])
                ->keyBy('peserta_didik_id');

            $now = now();
            $payload = [];

            foreach (DB::table('peserta_didik_berkas')->orderBy('id')->get() as $r) {
                $pd = $pdMap->get($r->peserta_didik_id);
                if (!$pd) {
                    continue;
                }

                $nisn = trim((string) $pd->nisn);
                $nama = trim((string) $pd->nama);
                if ($nisn === '' && $nama === '') {
                    continue;
                }

                $label = $labelMap[$r->jenis_berkas]
                    ?? ucwords(str_replace('_', ' ', (string) $r->jenis_berkas));

                $base = [
                    'kunci' => $nisn !== '' ? $nisn : 'N:' . $nama,
                    'nisn' => $nisn !== '' ? $nisn : null,
                    'nama' => $nama !== '' ? $nama : null,
                    'peserta_didik_id' => $r->peserta_didik_id,
                    'jenis_berkas' => $r->jenis_berkas,
                    'jenis_label' => $label,
                    'admin_name' => $r->uploaded_by ?: ($r->verified_by ?: null),
                    'sumber' => 'Backfill',
                ];

                if (!empty($r->file_path)) {
                    $payload[] = $base + [
                        'aksi' => 'upload',
                        'status_lama' => null,
                        'status_baru' => 'menunggu',
                        'catatan' => 'Dokumen digital sudah tersimpan sebelum riwayat per siswa diaktifkan.',
                        'created_at' => $r->uploaded_at ?: ($r->created_at ?: $now),
                        'updated_at' => $now,
                    ];
                }

                if (in_array($r->status, ['valid', 'tidak_valid'], true) && !empty($r->verified_at)) {
                    $payload[] = $base + [
                        'aksi' => 'verifikasi',
                        'status_lama' => 'menunggu',
                        'status_baru' => $r->status,
                        'catatan' => $r->status === 'tidak_valid'
                            ? ('Ditolak: ' . ($r->catatan_penolakan ?: '-'))
                            : 'Dokumen dinyatakan valid.',
                        'created_at' => $r->verified_at,
                        'updated_at' => $now,
                    ];
                }
            }

            foreach (array_chunk($payload, 500) as $chunk) {
                DB::table('verval_pd_berkas_riwayat')->insert($chunk);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('verval_pd_berkas_riwayat');
    }
};
