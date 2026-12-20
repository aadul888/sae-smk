<?php

namespace App\Services;

use App\Models\KartuPelajarPembayaran;
use App\Models\KartuPelajarPengaturan;
use App\Models\KartuPelajarRequest;
use App\Models\PesertaDidikMeta;
use App\Support\Table;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * Layanan Portal Peserta Didik untuk pengajuan cetak kartu pelajar.
 *
 * Alur wajib: peserta didik mengajukan request cetak + unggah bukti pembayaran
 * (hanya QRIS atau e-wallet) dan foto usulan (wajib bila foto resmi belum ada).
 * Bukti pembayaran & foto usulan diverifikasi admin sebelum dipakai.
 */
class KartuPelajarPesertaDidikService
{
    public const METODE_PORTAL = [
        'qris'     => 'QRIS',
        'transfer' => 'Transfer Bank / E-Wallet',
    ];

    public const BUKTI_DIR = 'kartu-pelajar/bukti';
    public const FOTO_USULAN_DIR = 'kartu-pelajar/foto-usulan';

    public function __construct(
        protected ImageOptimizerService $optimizer
    ) {}

    /**
     * Metode pembayaran portal yang tersedia sesuai pengaturan sekolah.
     * QRIS tampil bila gambar QRIS tersedia; transfer bank/e-wallet tampil bila
     * data rekening bank sudah lengkap diisi admin.
     */
    public function getMetodeTersedia(?KartuPelajarPengaturan $settings = null): array
    {
        $settings = $settings ?: KartuPelajarPengaturan::getSettings();
        $methods = [];

        if (!empty($settings->qris_image_path)) {
            $methods['qris'] = self::METODE_PORTAL['qris'];
        }

        $bankLengkap = !empty(trim((string) $settings->bank_nama))
            && !empty(trim((string) $settings->bank_rekening))
            && !empty(trim((string) $settings->bank_atas_nama));

        if ($bankLengkap) {
            $methods['transfer'] = self::METODE_PORTAL['transfer'];
        }

        return $methods;
    }

    /**
     * Data halaman portal kartu pelajar untuk satu peserta didik.
     */
    public function getPortalIndexData(mixed $siswa, Request $request): array
    {
        $settings = KartuPelajarPengaturan::getSettings();
        $pdId = $siswa->peserta_didik_id;

        $meta = Table::exists('peserta_didik_meta')
            ? PesertaDidikMeta::where('peserta_didik_id', $pdId)->first()
            : null;
        $fotoPath = $meta?->foto_path ?: ($siswa->foto_path ?? null);
        $fotoResmiUrl = !empty($fotoPath) ? asset('storage/' . ltrim($fotoPath, '/')) : null;

        $pembayaran = KartuPelajarPembayaran::where('peserta_didik_id', $pdId)->first();

        $statusCetak = $pembayaran->status_cetak ?? 'belum_cetak';
        $statusBayar = $pembayaran->status_pembayaran ?? 'belum_bayar';
        $statusVerifikasi = $pembayaran->status_verifikasi_pembayaran ?? 'belum_upload';
        $metodePembayaran = $pembayaran->metode_pembayaran ?? null;
        $metodeDetail = $pembayaran->metode_detail ?? null;
        $buktiPembayaranUrl = !empty($pembayaran?->bukti_pembayaran_path)
            ? asset('storage/' . ltrim($pembayaran->bukti_pembayaran_path, '/'))
            : null;
        $tanggalBayar = $pembayaran?->tanggal_bayar;
        $tanggalCetak = $pembayaran?->tanggal_cetak;

        // Garansi
        $kuotaFull = (int) ($settings->kuota_ganti_kartu_full ?? 1);
        $kuotaStiker = (int) ($settings->kuota_ganti_stiker ?? 3);
        $klaimFull = (int) ($pembayaran->klaim_ganti_kartu ?? 0);
        $klaimStiker = (int) ($pembayaran->klaim_stiker ?? 0);
        $sisaFull = max(0, $kuotaFull - $klaimFull);
        $sisaStiker = max(0, $kuotaStiker - $klaimStiker);

        $garansiLogs = Table::exists('kartu_pelajar_garansi_log')
            ? DB::table('kartu_pelajar_garansi_log')
                ->where('peserta_didik_id', $pdId)
                ->orderByDesc('tanggal_klaim')
                ->limit(20)
                ->get()
            : collect();

        // Riwayat request portal
        $perPage = 10;
        $requestList = null;
        if (Table::exists('kartu_pelajar_request')) {
            $requestList = KartuPelajarRequest::where('peserta_didik_id', $pdId)
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->paginate($perPage, ['*'], 'request_page')
                ->withQueryString();

            $requestList->getCollection()->transform(function ($item) {
                $item->foto_usulan_url = !empty($item->foto_usulan_path)
                    ? asset('storage/' . ltrim($item->foto_usulan_path, '/'))
                    : null;
                return $item;
            });
        }

        $requestAktif = Table::exists('kartu_pelajar_request')
            ? KartuPelajarRequest::where('peserta_didik_id', $pdId)
                ->whereIn('status', ['menunggu', 'diproses'])
                ->latest('id')
                ->first()
            : null;

        $fotoUsulanPending = Table::exists('kartu_pelajar_request')
            ? KartuPelajarRequest::where('peserta_didik_id', $pdId)
                ->where('foto_usulan_status', 'menunggu')
                ->whereNotNull('foto_usulan_path')
                ->latest('id')
                ->first()
            : null;

        $fotoUsulanPendingUrl = $fotoUsulanPending && !empty($fotoUsulanPending->foto_usulan_path)
            ? asset('storage/' . ltrim($fotoUsulanPending->foto_usulan_path, '/'))
            : null;

        $metodeTersedia = $this->getMetodeTersedia($settings);

        $punyaFotoResmi = !empty($fotoPath);
        $bolehAjukan = !$requestAktif && $statusVerifikasi !== 'menunggu' && !empty($metodeTersedia);

        return [
            'siswa'                 => $siswa,
            'settings'              => $settings,
            'pembayaran'            => $pembayaran,
            'statusCetak'           => $statusCetak,
            'statusBayar'           => $statusBayar,
            'statusVerifikasi'      => $statusVerifikasi,
            'metodePembayaran'      => $metodePembayaran,
            'metodeDetail'          => $metodeDetail,
            'buktiPembayaranUrl'    => $buktiPembayaranUrl,
            'tanggalBayar'          => $tanggalBayar,
            'tanggalCetak'          => $tanggalCetak,
            'fotoResmiUrl'          => $fotoResmiUrl,
            'punyaFotoResmi'        => $punyaFotoResmi,
            'fotoUsulanPending'     => $fotoUsulanPending,
            'fotoUsulanPendingUrl'  => $fotoUsulanPendingUrl,
            'kuotaFull'             => $kuotaFull,
            'kuotaStiker'           => $kuotaStiker,
            'klaimFull'             => $klaimFull,
            'klaimStiker'           => $klaimStiker,
            'sisaFull'              => $sisaFull,
            'sisaStiker'            => $sisaStiker,
            'garansiLogs'           => $garansiLogs,
            'requestList'           => $requestList,
            'requestAktif'          => $requestAktif,
            'bolehAjukan'           => $bolehAjukan,
            'metodePortal'          => self::METODE_PORTAL,
            'metodeTersedia'        => $metodeTersedia,
        ];
    }

    /**
     * Ajukan request cetak kartu pelajar melalui portal peserta didik.
     */
    public function ajukanRequest(mixed $siswa, array $data, Request $request, mixed $user): array
    {
        $pdId = $siswa->peserta_didik_id;
        $meta = Table::exists('peserta_didik_meta')
            ? PesertaDidikMeta::where('peserta_didik_id', $pdId)->first()
            : null;
        $punyaFotoResmi = !empty($meta?->foto_path);
        $fotoFile = $request->file('foto');
        $buktiFile = $request->file('bukti_pembayaran');

        $settings = KartuPelajarPengaturan::getSettings();
        $metodeTersedia = $this->getMetodeTersedia($settings);
        $metodeDipilih = $data['metode_pembayaran'] ?? '';

        if (!array_key_exists($metodeDipilih, $metodeTersedia)) {
            return [
                'success'     => false,
                'message'     => 'Metode pembayaran yang dipilih tidak tersedia. Silakan pilih metode yang tersedia.',
                'status_code' => 422,
            ];
        }

        if (!$buktiFile instanceof UploadedFile) {
            return [
                'success'     => false,
                'message'     => 'Bukti pembayaran QRIS / transfer bank / e-wallet wajib diunggah.',
                'status_code' => 422,
            ];
        }

        if (!$punyaFotoResmi && !$fotoFile instanceof UploadedFile) {
            return [
                'success'     => false,
                'message'     => 'Foto peserta didik belum tersedia. Wajib unggah foto terlebih dahulu.',
                'status_code' => 422,
            ];
        }

        if (Table::exists('kartu_pelajar_request')) {
            $adaAktif = KartuPelajarRequest::where('peserta_didik_id', $pdId)
                ->whereIn('status', ['menunggu', 'diproses'])
                ->exists();
            if ($adaAktif) {
                return [
                    'success'     => false,
                    'message'     => 'Masih ada pengajuan cetak kartu yang sedang diproses. Tunggu hingga selesai atau hubungi admin.',
                    'status_code' => 422,
                ];
            }
        }

        $pembayaranLama = KartuPelajarPembayaran::where('peserta_didik_id', $pdId)->first();
        if ($pembayaranLama && ($pembayaranLama->status_verifikasi_pembayaran ?? null) === 'menunggu') {
            return [
                'success'     => false,
                'message'     => 'Bukti pembayaran sebelumnya masih menunggu verifikasi admin.',
                'status_code' => 422,
            ];
        }

        $prefix = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) ($siswa->nisn ?: $pdId)) ?: 'siswa';

        $buktiRel = null;
        $fotoRel = null;

        try {
            $hasilBukti = $this->optimizer->optimizeAndSaveImage(
                $buktiFile,
                storage_path('app/public/' . self::BUKTI_DIR),
                'bukti_' . $prefix,
                1600,
                80
            );
            $buktiRel = self::BUKTI_DIR . '/' . $hasilBukti['filename'];

            if ($fotoFile instanceof UploadedFile) {
                $hasilFoto = $this->optimizer->optimizeAndSaveImage(
                    $fotoFile,
                    storage_path('app/public/' . self::FOTO_USULAN_DIR),
                    'foto_usulan_' . $prefix,
                    1000,
                    85
                );
                $fotoRel = self::FOTO_USULAN_DIR . '/' . $hasilFoto['filename'];
            }
        } catch (Throwable $e) {
            if ($buktiRel) {
                $this->optimizer->deleteFile($buktiRel);
            }
            if ($fotoRel) {
                $this->optimizer->deleteFile($fotoRel);
            }

            return [
                'success'     => false,
                'message'     => 'Gagal memproses berkas unggahan: ' . $e->getMessage(),
                'status_code' => 422,
            ];
        }

        $actorName = $siswa->nama ?? 'Peserta Didik';
        if (is_array($user) && !empty($user['nama'])) {
            $actorName = $user['nama'];
        } elseif (is_object($user) && !empty($user->nama)) {
            $actorName = $user->nama;
        }

        $oldBuktiPath = $pembayaranLama?->bukti_pembayaran_path;

        try {
            $req = DB::transaction(function () use ($siswa, $data, $pdId, $settings, $buktiRel, $fotoRel, $actorName) {
                $adaAktif = KartuPelajarRequest::where('peserta_didik_id', $pdId)
                    ->whereIn('status', ['menunggu', 'diproses'])
                    ->lockForUpdate()
                    ->exists();
                if ($adaAktif) {
                    throw new RuntimeException('ACTIVE_REQUEST');
                }

                $record = KartuPelajarPembayaran::firstOrNew(['peserta_didik_id' => $pdId]);
                $record->nisn = $siswa->nisn;
                $record->nominal = (int) ($settings->biaya_standar ?? 25000);
                $record->status_pembayaran = 'belum_bayar';
                $record->tanggal_bayar = null;
                $record->metode_pembayaran = $data['metode_pembayaran'];
                $record->metode_detail = $data['metode_detail'] ?? null;
                $record->bukti_pembayaran_path = $buktiRel;
                $record->status_verifikasi_pembayaran = 'menunggu';
                $record->catatan_verifikasi = null;
                $record->diverifikasi_oleh = null;
                $record->diverifikasi_at = null;
                if (empty($record->created_by)) {
                    $record->created_by = $actorName;
                }
                $record->save();

                return KartuPelajarRequest::create([
                    'peserta_didik_id'             => $pdId,
                    'nisn'                         => $siswa->nisn,
                    'jenis_request'                => $data['jenis_request'],
                    'alasan'                       => !empty($data['alasan']) ? trim((string) $data['alasan']) : null,
                    'status'                       => 'menunggu',
                    'request_date'                 => now()->toDateString(),
                    'metode_pembayaran'            => $data['metode_pembayaran'],
                    'diminta_oleh'                 => $actorName,
                    'sumber_request'               => 'portal',
                    'foto_usulan_path'             => $fotoRel,
                    'foto_usulan_status'           => $fotoRel ? 'menunggu' : 'tidak_ada',
                ]);
            });
        } catch (Throwable $e) {
            if ($buktiRel) {
                $this->optimizer->deleteFile($buktiRel);
            }
            if ($fotoRel) {
                $this->optimizer->deleteFile($fotoRel);
            }

            $message = $e->getMessage() === 'ACTIVE_REQUEST'
                ? 'Masih ada pengajuan cetak kartu yang sedang diproses.'
                : 'Pengajuan gagal disimpan. Silakan coba lagi atau hubungi admin.';

            return [
                'success'     => false,
                'message'     => $message,
                'status_code' => 422,
            ];
        }

        if (!empty($oldBuktiPath) && $oldBuktiPath !== $buktiRel) {
            $this->optimizer->deleteFile($oldBuktiPath);
        }

        return [
            'success'     => true,
            'message'     => $fotoRel
                ? 'Pengajuan cetak kartu berhasil dikirim. Bukti pembayaran & foto menunggu verifikasi admin.'
                : 'Pengajuan cetak kartu berhasil dikirim. Bukti pembayaran menunggu verifikasi admin.',
            'data'        => [
                'request_id' => $req->id,
                'status'     => $req->status,
            ],
        ];
    }

    /**
     * Verifikasi bukti pembayaran portal oleh admin.
     */
    public function verifikasiPembayaran(string $pesertaDidikId, string $keputusan, ?string $catatan, mixed $user): array
    {
        if (!in_array($keputusan, ['disetujui', 'ditolak'], true)) {
            return ['success' => false, 'message' => 'Keputusan verifikasi tidak valid.', 'status_code' => 422];
        }

        $record = KartuPelajarPembayaran::where('peserta_didik_id', $pesertaDidikId)->first();
        if (!$record) {
            return ['success' => false, 'message' => 'Data pembayaran peserta didik tidak ditemukan.', 'status_code' => 404];
        }

        if (($record->status_verifikasi_pembayaran ?? 'belum_upload') !== 'menunggu') {
            return ['success' => false, 'message' => 'Tidak ada bukti pembayaran yang menunggu verifikasi.', 'status_code' => 422];
        }

        $actorName = is_array($user) ? ($user['nama'] ?? 'Admin') : ($user->nama ?? 'Admin');
        $catatan = $catatan !== null ? trim($catatan) : null;
        if ($catatan === '') {
            $catatan = null;
        }

        DB::transaction(function () use ($record, $keputusan, $catatan, $actorName) {
            $record->status_verifikasi_pembayaran = $keputusan;
            $record->catatan_verifikasi = $catatan;
            $record->diverifikasi_oleh = $actorName;
            $record->diverifikasi_at = now();

            if ($keputusan === 'disetujui') {
                $record->status_pembayaran = 'lunas';
                $record->tanggal_bayar = now()->toDateString();
            } else {
                $record->status_pembayaran = 'belum_bayar';
                $record->tanggal_bayar = null;

                KartuPelajarRequest::where('peserta_didik_id', $record->peserta_didik_id)
                    ->whereIn('status', ['menunggu', 'diproses'])
                    ->update([
                        'status'        => 'ditolak',
                        'catatan_admin' => 'Pembayaran ditolak admin.' . ($catatan ? (' ' . $catatan) : ''),
                    ]);
            }

            $record->save();
        });

        return [
            'success' => true,
            'message' => $keputusan === 'disetujui'
                ? 'Bukti pembayaran disetujui. Status pembayaran menjadi LUNAS.'
                : 'Bukti pembayaran ditolak. Peserta didik dapat mengunggah ulang bukti.',
            'data' => [
                'status_pembayaran'    => $record->status_pembayaran,
                'status_verifikasi'    => $record->status_verifikasi_pembayaran,
            ],
        ];
    }

    /**
     * Verifikasi foto usulan portal oleh admin.
     * Bila disetujui, foto usulan dipromosikan menjadi foto resmi peserta didik.
     */
    public function verifikasiFotoUsulan(int $requestId, string $keputusan, ?string $catatan, mixed $user): array
    {
        if (!in_array($keputusan, ['disetujui', 'ditolak'], true)) {
            return ['success' => false, 'message' => 'Keputusan verifikasi tidak valid.', 'status_code' => 422];
        }

        $req = KartuPelajarRequest::find($requestId);
        if (!$req) {
            return ['success' => false, 'message' => 'Request cetak tidak ditemukan.', 'status_code' => 404];
        }

        if (empty($req->foto_usulan_path) || ($req->foto_usulan_status ?? 'tidak_ada') !== 'menunggu') {
            return ['success' => false, 'message' => 'Tidak ada foto usulan yang menunggu verifikasi.', 'status_code' => 422];
        }

        $actorName = is_array($user) ? ($user['nama'] ?? 'Admin') : ($user->nama ?? 'Admin');
        $catatan = $catatan !== null ? trim($catatan) : null;
        if ($catatan === '') {
            $catatan = null;
        }

        if ($keputusan === 'ditolak') {
            $req->foto_usulan_status = 'ditolak';
            $req->foto_usulan_catatan = $catatan;
            $req->foto_usulan_diverifikasi_oleh = $actorName;
            $req->foto_usulan_diverifikasi_at = now();
            $req->save();

            return [
                'success' => true,
                'message' => 'Foto usulan ditolak. Foto resmi peserta didik tidak berubah.',
            ];
        }

        $sourceRel = $req->foto_usulan_path;
        $sourceFull = storage_path('app/public/' . ltrim($sourceRel, '/'));
        if (!File::exists($sourceFull)) {
            return ['success' => false, 'message' => 'Berkas foto usulan tidak ditemukan di penyimpanan.', 'status_code' => 422];
        }

        $ext = strtolower(pathinfo($sourceFull, PATHINFO_EXTENSION)) ?: 'png';
        $officialRelDir = ImageOptimizerService::ASSET_DIR_FOTO_PESERTA_DIDIK;
        $officialDir = storage_path('app/public/' . $officialRelDir);
        if (!File::isDirectory($officialDir)) {
            File::makeDirectory($officialDir, 0755, true, true);
        }

        $safeNisn = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) ($req->nisn ?: $req->peserta_didik_id)) ?: 'siswa';
        $newFilename = 'foto_' . $safeNisn . '_' . Str::random(8) . '.' . $ext;
        $destFull = $officialDir . DIRECTORY_SEPARATOR . $newFilename;
        $newRel = $officialRelDir . '/' . $newFilename;

        if (!@copy($sourceFull, $destFull)) {
            return ['success' => false, 'message' => 'Gagal menyalin foto usulan ke folder foto resmi.', 'status_code' => 500];
        }

        $oldPathToDelete = null;

        try {
            DB::transaction(function () use ($req, $newRel, $destFull, $catatan, $actorName, &$oldPathToDelete) {
                $meta = PesertaDidikMeta::firstOrNew(['peserta_didik_id' => $req->peserta_didik_id]);
                $oldPathToDelete = $meta->foto_path;

                clearstatcache(true, $destFull);
                $size = @filesize($destFull);
                $dims = @getimagesize($destFull);

                $meta->nisn = $meta->nisn ?: $req->nisn;
                $meta->foto_path = $newRel;
                $meta->foto_size = $size !== false ? (int) $size : null;
                $meta->foto_width = $dims[0] ?? null;
                $meta->foto_height = $dims[1] ?? null;
                $meta->save();

                DB::table('pengguna')
                    ->where('peserta_didik_id', $req->peserta_didik_id)
                    ->update(['foto_path' => $newRel]);

                $req->foto_usulan_status = 'disetujui';
                $req->foto_usulan_catatan = $catatan;
                $req->foto_usulan_diverifikasi_oleh = $actorName;
                $req->foto_usulan_diverifikasi_at = now();
                $req->save();
            });
        } catch (Throwable $e) {
            @unlink($destFull);

            return [
                'success'     => false,
                'message'     => 'Gagal menyimpan foto resmi peserta didik.',
                'status_code' => 500,
            ];
        }

        if (!empty($oldPathToDelete) && $oldPathToDelete !== $newRel) {
            $this->optimizer->deleteFile($oldPathToDelete);
        }

        // Perbarui sesi pengguna bila yang login adalah peserta didik terkait.
        $sessUser = session('user');
        if (is_array($sessUser) && (($sessUser['peserta_didik_id'] ?? null) === $req->peserta_didik_id || ($sessUser['pengguna_id'] ?? null) === $req->peserta_didik_id)) {
            $sessUser['foto_path'] = $newRel;
            session(['user' => $sessUser]);
        }

        return [
            'success' => true,
            'message' => 'Foto usulan disetujui dan telah dijadikan foto resmi peserta didik.',
            'data'    => ['foto_path' => $newRel],
        ];
    }
}
