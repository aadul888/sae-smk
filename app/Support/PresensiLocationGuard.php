<?php

namespace App\Support;

/**
 * Validasi jejak GPS presensi mandiri peserta didik.
 *
 * Browser tidak bisa dipercaya penuh soal lokasi, jadi server memeriksa
 * sampel lokasi beberapa detik terakhir: akurasi, kesegaran, konsistensi
 * pergerakan, dan pola koordinat diam yang khas lokasi tiruan.
 */
class PresensiLocationGuard
{
    public const MIN_SAMPLES = 3;
    public const MAX_SAMPLES = 10;
    public const MIN_SPAN_MS = 1500;
    public const MAX_SPAN_MS = 30000;
    public const MAX_PAST_AGE_MS = 45000;
    public const MAX_FUTURE_SKEW_MS = 15000;
    public const MAX_SPEED_MPS = 60.0;

    /**
     * Batas akurasi GPS (meter) yang masih layak untuk radius sekolah.
     */
    public static function maxAccuracy(float $radiusMeter): float
    {
        $radius = max(10.0, $radiusMeter > 0 ? $radiusMeter : 100.0);

        return max(15.0, min(100.0, $radius * 0.5));
    }

    /**
     * @param mixed $samples Daftar sampel: lat, lon, accuracy, ts (epoch ms).
     * @return array{ok:bool,title?:string,message?:string,lat?:float,lon?:float,accuracy?:float}
     */
    public static function validate(
        $samples,
        ?float $targetLat,
        ?float $targetLon,
        int $radiusMeter,
        ?int $nowMs = null
    ): array {
        if (!is_array($samples)) {
            return self::fail('Data lokasi GPS tidak ditemukan. Muat ulang halaman lalu coba lagi.');
        }

        $count = count($samples);
        if ($count < self::MIN_SAMPLES || $count > self::MAX_SAMPLES) {
            return self::fail('Data lokasi GPS belum lengkap. Tunggu deteksi GPS sebentar lalu coba lagi.');
        }

        $normalized = [];
        foreach ($samples as $sample) {
            if (!is_array($sample)) {
                return self::fail('Format data lokasi GPS tidak valid.');
            }

            $lat = $sample['lat'] ?? null;
            $lon = $sample['lon'] ?? null;
            $accuracy = $sample['accuracy'] ?? null;
            $ts = $sample['ts'] ?? null;

            if (!self::isNumber($lat) || !self::isNumber($lon) || !self::isNumber($accuracy) || !self::isNumber($ts)) {
                return self::fail('Format data lokasi GPS tidak valid.');
            }

            $lat = (float) $lat;
            $lon = (float) $lon;
            $accuracy = (float) $accuracy;
            $ts = (float) $ts;

            if ($lat < -90 || $lat > 90 || $lon < -180 || $lon > 180) {
                return self::fail('Koordinat GPS tidak valid.');
            }
            if ($accuracy < 0.5 || $accuracy > 100000) {
                return self::fail('Akurasi GPS tidak wajar. Pastikan GPS aktif lalu coba lagi.');
            }
            if ($ts <= 0) {
                return self::fail('Data waktu GPS tidak valid.');
            }

            $normalized[] = [
                'lat' => $lat,
                'lon' => $lon,
                'accuracy' => round($accuracy, 2),
                'ts' => $ts,
            ];
        }

        usort($normalized, static fn ($a, $b) => $a['ts'] <=> $b['ts']);

        for ($i = 1; $i < $count; $i++) {
            if ($normalized[$i]['ts'] <= $normalized[$i - 1]['ts']) {
                return self::fail('Data waktu GPS tidak konsisten.');
            }
        }

        $now = $nowMs ?? (int) round(microtime(true) * 1000);
        $first = $normalized[0];
        $last = $normalized[$count - 1];

        if ($last['ts'] > $now + self::MAX_FUTURE_SKEW_MS) {
            return self::fail('Waktu perangkat tidak sinkron dengan server. Perbaiki jam perangkat lalu coba lagi.');
        }
        if ($last['ts'] < $now - self::MAX_PAST_AGE_MS) {
            return self::fail('Lokasi GPS sudah kedaluwarsa. Tunggu pembaruan lokasi lalu coba lagi.');
        }

        $span = $last['ts'] - $first['ts'];
        if ($span < self::MIN_SPAN_MS || $span > self::MAX_SPAN_MS) {
            return self::fail('Sampel lokasi GPS terlalu singkat atau terlalu lama. Tunggu sebentar lalu coba lagi.');
        }

        $maxAccuracy = self::maxAccuracy((float) $radiusMeter);
        foreach ($normalized as $sample) {
            if ($sample['accuracy'] > $maxAccuracy) {
                return self::fail(sprintf(
                    'Akurasi GPS terlalu rendah (sekitar %d m, maksimal %d m). Pindah ke area terbuka lalu coba lagi.',
                    (int) round($sample['accuracy']),
                    (int) round($maxAccuracy)
                ));
            }
        }

        // Koordinat yang benar-benar diam pada semua sampel adalah ciri khas lokasi palsu statis.
        $firstKey = sprintf('%.6f|%.6f', $first['lat'], $first['lon']);
        $allStatic = true;
        foreach ($normalized as $sample) {
            if (sprintf('%.6f|%.6f', $sample['lat'], $sample['lon']) !== $firstKey) {
                $allStatic = false;
                break;
            }
        }
        if ($allStatic) {
            return self::fail('Lokasi GPS tidak berubah selama pemantauan. Matikan aplikasi lokasi tiruan / fake GPS lalu coba lagi.');
        }

        for ($i = 1; $i < $count; $i++) {
            $prev = $normalized[$i - 1];
            $cur = $normalized[$i];
            $dtSec = ($cur['ts'] - $prev['ts']) / 1000;
            $distance = self::distanceMeters($prev['lat'], $prev['lon'], $cur['lat'], $cur['lon']);
            $allowance = max(25.0, $prev['accuracy'] + $cur['accuracy']) + (self::MAX_SPEED_MPS * $dtSec);
            if ($distance > $allowance) {
                return self::fail('Pergerakan lokasi GPS tidak wajar. Matikan aplikasi lokasi tiruan / fake GPS lalu coba lagi.');
            }
        }

        if ($targetLat !== null && $targetLon !== null) {
            $radius = max(1, $radiusMeter);
            $lastIndex = $count - 1;
            foreach ($normalized as $i => $sample) {
                if ($i === $lastIndex) {
                    // Posisi terbaru tetap divalidasi ketat oleh checkLocationRadius().
                    continue;
                }
                $distance = self::distanceMeters($targetLat, $targetLon, $sample['lat'], $sample['lon']);
                $limit = $radius + max(50.0, $sample['accuracy'] * 2.0);
                if ($distance > $limit) {
                    return self::fail('Riwayat lokasi GPS tidak konsisten dengan area sekolah. Tunggu deteksi ulang lalu coba lagi.');
                }
            }
        }

        return [
            'ok' => true,
            'lat' => $last['lat'],
            'lon' => $last['lon'],
            'accuracy' => $last['accuracy'],
        ];
    }

    private static function isNumber($value): bool
    {
        if (!is_int($value) && !is_float($value) && !(is_string($value) && is_numeric($value))) {
            return false;
        }

        return is_finite((float) $value);
    }

    private static function distanceMeters(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadius = 6371000.0;
        $latFrom = deg2rad($lat1);
        $lonFrom = deg2rad($lon1);
        $latTo = deg2rad($lat2);
        $lonTo = deg2rad($lon2);
        $dLat = $latTo - $latFrom;
        $dLon = $lonTo - $lonFrom;
        $angle = 2 * asin(sqrt(pow(sin($dLat / 2), 2) + cos($latFrom) * cos($latTo) * pow(sin($dLon / 2), 2)));

        return $angle * $earthRadius;
    }

    private static function fail(string $message): array
    {
        return [
            'ok' => false,
            'title' => 'Verifikasi Lokasi Gagal',
            'message' => $message,
        ];
    }
}
