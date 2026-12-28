<?php

namespace Tests\Unit;

use App\Support\PresensiLocationGuard;
use PHPUnit\Framework\TestCase;

class PresensiLocationGuardTest extends TestCase
{
    private const SCHOOL_LAT = -6.200000;
    private const SCHOOL_LON = 106.800000;
    private const RADIUS = 100;

    private function validSamples(int $now): array
    {
        return [
            ['lat' => -6.200010, 'lon' => 106.800010, 'accuracy' => 8, 'ts' => $now - 2000],
            ['lat' => -6.200006, 'lon' => 106.800004, 'accuracy' => 9, 'ts' => $now - 1000],
            ['lat' => -6.200001, 'lon' => 106.800002, 'accuracy' => 7, 'ts' => $now - 100],
        ];
    }

    private function validate(array $samples, int $nowMs)
    {
        return PresensiLocationGuard::validate(
            $samples,
            self::SCHOOL_LAT,
            self::SCHOOL_LON,
            self::RADIUS,
            $nowMs
        );
    }

    public function test_lokasi_valid_diterima(): void
    {
        $now = 1_800_000_000_000;
        $result = $this->validate($this->validSamples($now), $now);

        $this->assertTrue($result['ok']);
        $this->assertEqualsWithDelta(-6.200001, $result['lat'], 0.0000001);
        $this->assertEqualsWithDelta(106.800002, $result['lon'], 0.0000001);
        $this->assertSame(7.0, $result['accuracy']);
    }

    public function test_sampel_kurang_dari_tiga_ditolak(): void
    {
        $now = 1_800_000_000_000;
        $samples = array_slice($this->validSamples($now), 0, 2);

        $result = $this->validate($samples, $now);

        $this->assertFalse($result['ok']);
        $this->assertStringContainsString('belum lengkap', $result['message']);
    }

    public function test_lokasi_basi_ditolak(): void
    {
        $now = 1_800_000_000_000;
        $samples = $this->validSamples($now - 60000);

        $result = $this->validate($samples, $now);

        $this->assertFalse($result['ok']);
        $this->assertStringContainsString('kedaluwarsa', $result['message']);
    }

    public function test_akurasi_terlalu_rendah_ditolak(): void
    {
        $now = 1_800_000_000_000;
        $samples = $this->validSamples($now);
        $samples[2]['accuracy'] = 80;

        $result = $this->validate($samples, $now);

        $this->assertFalse($result['ok']);
        $this->assertStringContainsString('Akurasi GPS terlalu rendah', $result['message']);
    }

    public function test_akurasi_nol_ditolak(): void
    {
        $now = 1_800_000_000_000;
        $samples = $this->validSamples($now);
        $samples[0]['accuracy'] = 0;

        $result = $this->validate($samples, $now);

        $this->assertFalse($result['ok']);
        $this->assertStringContainsString('tidak wajar', $result['message']);
    }

    public function test_koordinat_diam_identik_ditolak(): void
    {
        $now = 1_800_000_000_000;
        $samples = $this->validSamples($now);
        foreach ($samples as $i => $s) {
            $samples[$i]['lat'] = -6.2;
            $samples[$i]['lon'] = 106.8;
        }

        $result = $this->validate($samples, $now);

        $this->assertFalse($result['ok']);
        $this->assertStringContainsString('tidak berubah', $result['message']);
    }

    public function test_teleportasi_koordinat_ditolak(): void
    {
        $now = 1_800_000_000_000;
        $samples = [
            ['lat' => -6.200000, 'lon' => 106.800000, 'accuracy' => 5, 'ts' => $now - 2000],
            ['lat' => -6.201500, 'lon' => 106.800000, 'accuracy' => 5, 'ts' => $now - 1000],
            ['lat' => -6.200001, 'lon' => 106.800000, 'accuracy' => 5, 'ts' => $now - 100],
        ];

        $result = $this->validate($samples, $now);

        $this->assertFalse($result['ok']);
        $this->assertStringContainsString('tidak wajar', $result['message']);
    }

    public function test_riwayat_jauh_dari_sekolah_ditolak(): void
    {
        $now = 1_800_000_000_000;
        $samples = [
            ['lat' => -6.220010, 'lon' => 106.800000, 'accuracy' => 5, 'ts' => $now - 2000],
            ['lat' => -6.220004, 'lon' => 106.800002, 'accuracy' => 5, 'ts' => $now - 1000],
            ['lat' => -6.220001, 'lon' => 106.800001, 'accuracy' => 5, 'ts' => $now - 100],
        ];

        $result = $this->validate($samples, $now);

        $this->assertFalse($result['ok']);
        $this->assertStringContainsString('tidak konsisten', $result['message']);
    }
}
