<?php

namespace Tests\Feature;

use App\Models\JadwalPengaturan;
use App\Services\AutoSchedulerSupport;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class JadwalRutinMultiTest extends TestCase
{
    public function test_dua_istirahat_dan_pembiasaan_per_hari(): void
    {
        DB::beginTransaction();
        try {
            $setting = JadwalPengaturan::getSettings();
            $setting->forceFill([
                'istirahat' => [
                    ['aktif' => true, 'jam_ke' => 5, 'durasi_menit' => 30, 'nama' => 'Istirahat 1'],
                    ['aktif' => true, 'jam_ke' => 8, 'durasi_menit' => 20, 'nama' => 'Istirahat 2'],
                    ['aktif' => false, 'jam_ke' => 10, 'durasi_menit' => 30, 'nama' => 'Nonaktif'],
                ],
                'pembiasaan' => [
                    'aktif' => true,
                    'jam_ke' => 1,
                    'durasi_menit' => 30,
                    'items' => [
                        ['hari' => 'Senin', 'nama' => 'Literasi', 'aktif' => true],
                        ['hari' => 'Jumat', 'nama' => 'Duha Bersama', 'aktif' => true],
                        ['hari' => 'Selasa', 'nama' => 'Kebersihan', 'aktif' => false],
                    ],
                ],
            ])->save();
            JadwalPengaturan::flushSettingsCache();

            $this->assertSame([5, 8], JadwalPengaturan::getIstirahatJamKeList());
            $this->assertSame('Literasi', JadwalPengaturan::getPembiasaanForHari('Senin')[1]['nama']);
            $this->assertSame('Duha Bersama', JadwalPengaturan::getPembiasaanForHari('Jumat')[1]['nama']);
            $this->assertSame([], JadwalPengaturan::getPembiasaanForHari('Selasa'));

            $slots = JadwalPengaturan::getSlots('Senin');
            $this->assertTrue($slots[5]['is_break']);
            $this->assertTrue($slots[8]['is_break']);
            $this->assertTrue($slots[1]['is_pembiasaan']);
            $this->assertSame('Literasi', $slots[1]['pembiasaan_name']);

            // Jumat: jam 1 pembiasaan (30), jam 2-7 JP (6x30), jam 8 istirahat (20).
            $this->assertSame('10:50', JadwalPengaturan::calculateJamSelesai(8, '07:00', 30, 'Jumat'));
        } finally {
            DB::rollBack();
            JadwalPengaturan::flushSettingsCache();
        }
    }

    public function test_simpan_pengaturan_dan_sinkron_rutinitas_multi(): void
    {
        DB::beginTransaction();
        try {
            $request = \Illuminate\Http\Request::create('/x', 'POST', [
                'jam_mulai_kbm' => '07:15',
                'durasi_per_jp' => 45,
                'total_slot_jp' => 13,
                'skema_hari' => '5_hari',
                'istirahat' => [
                    ['aktif' => 1, 'jam_ke' => 5, 'durasi_menit' => 30, 'nama' => 'Istirahat'],
                    ['aktif' => 1, 'jam_ke' => 8, 'durasi_menit' => 30, 'nama' => 'Istirahat'],
                ],
                'upacara' => ['aktif' => 1, 'hari' => 'Senin', 'jam_ke' => 1, 'durasi_menit' => 45],
                'pembiasaan' => [
                    'aktif' => 1,
                    'jam_ke' => 1,
                    'durasi_menit' => 30,
                    'items' => [
                        'Senin' => ['aktif' => 1, 'hari' => 'Senin', 'nama' => 'Literasi'],
                        'Jumat' => ['aktif' => 1, 'hari' => 'Jumat', 'nama' => 'Duha Bersama'],
                    ],
                ],
            ]);

            app(\App\Services\JadwalPengaturanService::class)->simpanPengaturan($request);
            JadwalPengaturan::flushSettingsCache();

            $this->assertSame([1 => 'Literasi'], collect(JadwalPengaturan::getPembiasaanForHari('Senin'))->map(fn($i) => $i['nama'])->all());
            $this->assertSame('Duha Bersama', JadwalPengaturan::getPembiasaanForHari('Jumat')[1]['nama']);

            $pem = \App\Models\JadwalKbm::where('mata_pelajaran_id', 'PEMBIASAAN')->where('sumber', 'otomatis')->get();
            $this->assertTrue($pem->contains(fn($j) => $j->hari === 'Senin' && $j->nama_mata_pelajaran === 'Literasi'));
            $this->assertTrue($pem->contains(fn($j) => $j->hari === 'Jumat' && $j->nama_mata_pelajaran === 'Duha Bersama'));

            $ist = \App\Models\JadwalKbm::where('mata_pelajaran_id', 'ISTIRAHAT')->where('sumber', 'otomatis')->get();
            $this->assertTrue($ist->contains(fn($j) => $j->jam_ke_mulai === 5));
            $this->assertTrue($ist->contains(fn($j) => $j->jam_ke_mulai === 8));
        } finally {
            DB::rollBack();
            JadwalPengaturan::flushSettingsCache();
        }
    }

    public function test_helper_istirahat(): void
    {
        $this->assertSame([5, 8], AutoSchedulerSupport::normalizeBreakSlots([8, 5, 5, 0]));
        $this->assertSame([], AutoSchedulerSupport::normalizeBreakSlots(null));
        $this->assertTrue(AutoSchedulerSupport::rangeHasBreak(3, 5, [5, 8]));
        $this->assertFalse(AutoSchedulerSupport::rangeHasBreak(6, 7, [5, 8]));
    }
}
