<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class JadwalPengaturan extends Model
{
    use HasFactory;

    protected $table = 'jadwal_pengaturan';

    protected $fillable = [
        'status_jadwal',
        'mode_pemberlakuan',
        'is_diberlakukan',
        'diberlakukan_pada',
        'diberlakukan_oleh',
        'catatan_pemberlakuan',
        'jam_mulai_kbm',
        'durasi_per_jp',
        'total_slot_jp',
        'skema_hari',
        'max_jp_per_sesi',
        'slot_harian',
        'slot_tingkat_harian',
        'jp_tingkat',
        'hari_aktif',
        'istirahat',
        'upacara',
        'pembiasaan',
    ];

    protected $casts = [
        'is_diberlakukan' => 'boolean',
        'diberlakukan_pada' => 'datetime',
        'durasi_per_jp' => 'integer',
        'total_slot_jp' => 'integer',
        'max_jp_per_sesi' => 'integer',
        'slot_harian' => 'array',
        'slot_tingkat_harian' => 'array',
        'jp_tingkat' => 'array',
        'hari_aktif' => 'array',
        'istirahat' => 'array',
        'upacara' => 'array',
        'pembiasaan' => 'array',
    ];

    protected static function booted()
    {
        static::saved(function ($model) {
            static::$settingsCache = null;
            static::syncToPresensiPengaturan();
        });

        static::deleted(function ($model) {
            static::$settingsCache = null;
        });
    }

    /** Cache instance pengaturan per proses (request). */
    protected static ?self $settingsCache = null;

    /**
     * Cek apakah Jadwal KBM saat ini resmi diberlakukan ke Guru & Siswa.
     * Jika $mode diberikan ('otomatis' atau 'manual'), cek apakah mode tersebut yang aktif.
     */
    public static function isDiberlakukan(?string $mode = null): bool
    {
        $setting = self::getSettings();
        if ($setting->status_jadwal === 'draft' || empty($setting->is_diberlakukan)) {
            return false;
        }

        $activeMode = $setting->mode_pemberlakuan ?: 'otomatis';
        if ($activeMode === 'draft') {
            return false;
        }

        if ($mode !== null) {
            return $activeMode === $mode;
        }

        return true;
    }

    /**
     * Ambil mode jadwal yang saat ini aktif diberlakukan ('otomatis', 'manual', atau null jika draft)
     */
    public static function getModeAktif(): ?string
    {
        $setting = self::getSettings();
        if ($setting->status_jadwal === 'draft' || empty($setting->is_diberlakukan)) {
            return null;
        }

        $mode = $setting->mode_pemberlakuan ?: 'otomatis';
        return ($mode === 'draft') ? null : $mode;
    }

    /**
     * Ambil mode pemberlakuan ('otomatis', 'manual', atau 'draft')
     */
    public static function getModePemberlakuan(): string
    {
        $setting = self::getSettings();
        if ($setting->status_jadwal === 'draft' || empty($setting->is_diberlakukan)) {
            return 'draft';
        }
        return $setting->mode_pemberlakuan ?: 'otomatis';
    }

    /**
     * Ambil status pemberlakuan jadwal (aktif / draft)
     */
    public static function getStatusJadwal(): string
    {
        $setting = self::getSettings();
        return $setting->status_jadwal ?: ($setting->is_diberlakukan ? 'aktif' : 'draft');
    }

    /**
     * Ambil instance konfigurasi jadwal (Singleton row ID: 1)
     */
    public static function getSettings(): self
    {
        if (self::$settingsCache instanceof self) {
            return self::$settingsCache;
        }

        $setting = self::find(1);
        if (!$setting) {
            $setting = self::create([
                'id' => 1,
                'jam_mulai_kbm' => '07:15:00',
                'durasi_per_jp' => 45,
                'total_slot_jp' => 10,
                'slot_harian' => [
                    'Senin'  => ['total_jp' => 10],
                    'Selasa' => ['total_jp' => 10],
                    'Rabu'   => ['total_jp' => 10],
                    'Kamis'  => ['total_jp' => 10],
                    'Jumat'  => ['total_jp' => 5],
                    'Sabtu'  => ['total_jp' => 5],
                ],
                'jp_tingkat' => [
                    '10' => 50,
                    '11' => 48,
                    '12' => 46,
                ],
                'hari_aktif' => ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'],
                'istirahat' => [
                    ['aktif' => true, 'jam_ke' => 5, 'durasi_menit' => 30, 'nama' => 'Istirahat'],
                    ['aktif' => false, 'jam_ke' => 8, 'durasi_menit' => 30, 'nama' => 'Istirahat'],
                ],
                'upacara' => [
                    'aktif' => true,
                    'hari' => 'Senin',
                    'jam_ke' => 1,
                    'durasi_menit' => 45,
                    'nama' => 'Upacara Bendera',
                ],
                'pembiasaan' => [
                    'aktif' => true,
                    'jam_ke' => 1,
                    'durasi_menit' => 40,
                    'items' => [
                        ['hari' => 'Jumat', 'nama' => 'Pembiasaan', 'aktif' => true],
                    ],
                ],
            ]);
        }

        // Inisialisasi slot_harian jika masih null
        if (empty($setting->slot_harian)) {
            $baseJp = (int) ($setting->total_slot_jp ?: 10);
            $setting->slot_harian = [
                'Senin'  => ['total_jp' => $baseJp],
                'Selasa' => ['total_jp' => $baseJp],
                'Rabu'   => ['total_jp' => $baseJp],
                'Kamis'  => ['total_jp' => $baseJp],
                'Jumat'  => ['total_jp' => min(5, $baseJp)],
                'Sabtu'  => ['total_jp' => min(5, $baseJp)],
            ];
            $setting->save();
        }

        // Inisialisasi jp_tingkat standar SMK jika masih null
        if (empty($setting->jp_tingkat)) {
            $setting->jp_tingkat = [
                '10' => 50,
                '11' => 48,
                '12' => 46,
            ];
            $setting->save();
        }

        if (empty($setting->max_jp_per_sesi)) {
            $setting->max_jp_per_sesi = 3;
            $setting->save();
        }

        return self::$settingsCache = $setting;
    }

    /**
     * Kosongkan cache pengaturan per proses (dipakai saat pengujian / setelah update).
     */
    public static function flushSettingsCache(): void
    {
        self::$settingsCache = null;
    }

    /**
     * Ambil pemetaan target JP per tingkat (SMK: X=50, XI=48, XII=46)
     */
    public static function getJpTingkat(): array
    {
        $setting = self::getSettings();
        $defaults = [
            '10' => 50,
            '11' => 48,
            '12' => 46,
        ];
        if (!empty($setting->jp_tingkat) && is_array($setting->jp_tingkat)) {
            foreach ($setting->jp_tingkat as $k => $v) {
                $defaults[(string) $k] = (int) $v;
            }
        }
        return $defaults;
    }

    /**
     * Dapatkan default distribusi slot harian per tingkat berdasarkan skema hari
     */
    public static function getDefaultTingkatDailySlots(string $skema = '5_hari'): array
    {
        if ($skema === '6_hari') {
            return [
                '10' => ['Senin' => 11, 'Selasa' => 10, 'Rabu' => 10, 'Kamis' => 10, 'Jumat' => 6, 'Sabtu' => 10],
                '11' => ['Senin' => 11, 'Selasa' => 10, 'Rabu' => 9,  'Kamis' => 9,  'Jumat' => 6, 'Sabtu' => 10],
                '12' => ['Senin' => 10, 'Selasa' => 9,  'Rabu' => 9,  'Kamis' => 9,  'Jumat' => 6, 'Sabtu' => 10],
            ];
        }

        // Skema 5 Hari Sekolah (SMK: X=50 JP, XI=48 JP, XII=46 JP)
        return [
            '10' => ['Senin' => 13, 'Selasa' => 12, 'Rabu' => 12, 'Kamis' => 12, 'Jumat' => 7, 'Sabtu' => 0],
            '11' => ['Senin' => 13, 'Selasa' => 12, 'Rabu' => 11, 'Kamis' => 11, 'Jumat' => 7, 'Sabtu' => 0],
            '12' => ['Senin' => 12, 'Selasa' => 11, 'Rabu' => 11, 'Kamis' => 11, 'Jumat' => 7, 'Sabtu' => 0],
        ];
    }

    /**
     * Ambil pemetaan alokasi slot harian per tingkat (gabungan default + kustom setting)
     */
    public static function getTingkatDailySlotCounts(?string $skema = null): array
    {
        $setting = self::getSettings();
        $activeSkema = $skema ?: ($setting->skema_hari ?? '5_hari');
        $defaults = self::getDefaultTingkatDailySlots($activeSkema);

        if (!empty($setting->slot_tingkat_harian) && is_array($setting->slot_tingkat_harian)) {
            foreach (['10', '11', '12'] as $t) {
                if (isset($setting->slot_tingkat_harian[$t]) && is_array($setting->slot_tingkat_harian[$t])) {
                    foreach ($setting->slot_tingkat_harian[$t] as $h => $val) {
                        $valInt = ($val === '' || $val === null) ? 0 : max(0, min(16, (int) $val));
                        $defaults[$t][$h] = $valInt;
                    }
                }
            }
        }

        return $defaults;
    }

    /**
     * Dapatkan preset distribusi slot harian berdasarkan skema hari (5 hari atau 6 hari)
     */
    public static function getPresetSlotHarian(string $skema = '5_hari'): array
    {
        if ($skema === '6_hari') {
            return [
                'Senin'  => ['total_jp' => 11],
                'Selasa' => ['total_jp' => 10],
                'Rabu'   => ['total_jp' => 10],
                'Kamis'  => ['total_jp' => 10],
                'Jumat'  => ['total_jp' => 6],
                'Sabtu'  => ['total_jp' => 10],
            ];
        }

        // 5 Hari (Full Day): Senin 13, Sel-Kam 12, Jumat 7 (1 Pembiasaan + 6 KBM), Sabtu 0
        return [
            'Senin'  => ['total_jp' => 13],
            'Selasa' => ['total_jp' => 12],
            'Rabu'   => ['total_jp' => 12],
            'Kamis'  => ['total_jp' => 12],
            'Jumat'  => ['total_jp' => 7],
            'Sabtu'  => ['total_jp' => 0],
        ];
    }

    /**
     * Dapatkan daftar hari aktif berdasarkan skema
     */
    public static function getPresetHariAktif(string $skema = '5_hari'): array
    {
        if ($skema === '6_hari') {
            return ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        }
        return ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'];
    }

    /**
     * Dapatkan daftar hari aktif belajar sekolah secara resmi
     */
    public static function getHariAktifList(): array
    {
        $setting = self::getSettings();
        if (!empty($setting->hari_aktif) && is_array($setting->hari_aktif)) {
            return $setting->hari_aktif;
        }
        return self::getPresetHariAktif($setting->skema_hari ?? '5_hari');
    }

    /**
     * Periksa apakah suatu tanggal merupakan hari aktif belajar sekolah (bukan akhir pekan/libur skema)
     */
    public static function isHariAktif(?Carbon $date = null): bool
    {
        $date = $date ?: Carbon::now();
        $namaHariIndo = match ($date->dayOfWeekIso) {
            1 => 'Senin',
            2 => 'Selasa',
            3 => 'Rabu',
            4 => 'Kamis',
            5 => 'Jumat',
            6 => 'Sabtu',
            7 => 'Minggu',
            default => '',
        };

        $hariAktif = self::getHariAktifList();
        return in_array($namaHariIndo, $hariAktif, true);
    }

    /**
     * Sinkronkan konfigurasi hari aktif ke PresensiPengaturan
     */
    public static function syncToPresensiPengaturan(): void
    {
        try {
            if (class_exists(PresensiPengaturan::class)) {
                $hariAktif = self::getHariAktifList();
                $pp = PresensiPengaturan::getPengaturan();
                if ($pp && $pp->hari_aktif !== $hariAktif) {
                    $pp->update(['hari_aktif' => $hariAktif]);
                }
            }
        } catch (\Throwable $e) {
            // Abaikan jika tabel belum siap
        }
    }

    /**
     * Ambil pemetaan jumlah slot JP aktif per hari
     */
    public static function getDailySlotCounts(): array
    {
        $setting = self::getSettings();
        $baseJp = max(0, min(16, (int) $setting->total_slot_jp));
        $defaults = [
            'Senin'  => $baseJp,
            'Selasa' => $baseJp,
            'Rabu'   => $baseJp,
            'Kamis'  => $baseJp,
            'Jumat'  => min(6, max(0, $baseJp - 4)), // Standar Jumat pulang sebelum/saat Dhuhur
            'Sabtu'  => min(6, max(0, $baseJp - 4)),
        ];

        if (is_array($setting->slot_harian)) {
            foreach ($setting->slot_harian as $h => $cfg) {
                if (isset($cfg['total_jp'])) {
                    $raw = $cfg['total_jp'];
                    $defaults[$h] = ($raw === '' || $raw === null) ? 0 : max(0, min(16, (int) $raw));
                }
            }
        }

        return $defaults;
    }

    public const HARI_SEKOLAH = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

    /**
     * Daftar jam istirahat aktif (mendukung lebih dari satu istirahat).
     */
    public static function getIstirahatList(): array
    {
        $setting = self::getSettings();
        $list = [];
        if (is_array($setting->istirahat)) {
            foreach ($setting->istirahat as $ist) {
                if (!is_array($ist)) {
                    continue;
                }
                $aktif = !array_key_exists('aktif', $ist) || !empty($ist['aktif']);
                $jamKe = (int) ($ist['jam_ke'] ?? $ist['setelah_jp'] ?? 0);
                if (!$aktif || $jamKe < 1) {
                    continue;
                }
                $list[] = [
                    'aktif'        => true,
                    'jam_ke'       => $jamKe,
                    'durasi_menit' => max(5, min(90, (int) ($ist['durasi_menit'] ?? 30))),
                    'nama'         => !empty($ist['nama']) ? (string) $ist['nama'] : 'Istirahat',
                ];
            }
        }

        return $list;
    }

    /**
     * Nomor jam istirahat aktif (unik, terurut).
     *
     * @return int[]
     */
    public static function getIstirahatJamKeList(): array
    {
        $list = array_column(self::getIstirahatList(), 'jam_ke');
        $list = array_values(array_unique(array_map('intval', $list)));
        sort($list);

        return $list;
    }

    /**
     * Daftar program pembiasaan aktif. Mendukung format baru (items per hari)
     * maupun format lama (satu hari saja).
     */
    public static function getPembiasaanList(): array
    {
        $setting = self::getSettings();
        $cfg = $setting->pembiasaan ?? [];
        if (!is_array($cfg) || empty($cfg)) {
            return [];
        }

        $out = [];
        if (!empty($cfg['items']) && is_array($cfg['items'])) {
            if (array_key_exists('aktif', $cfg) && empty($cfg['aktif'])) {
                return [];
            }
            $jamDefault = max(1, (int) ($cfg['jam_ke'] ?? 1));
            $durDefault = max(10, min(90, (int) ($cfg['durasi_menit'] ?? 40)));
            foreach ($cfg['items'] as $key => $it) {
                if (!is_array($it)) {
                    continue;
                }
                if (array_key_exists('aktif', $it) && empty($it['aktif'])) {
                    continue;
                }
                $hari = $it['hari'] ?? (is_string($key) ? $key : null);
                if (!$hari || !in_array($hari, self::HARI_SEKOLAH, true)) {
                    continue;
                }
                $nama = trim((string) ($it['nama'] ?? ''));
                $out[] = [
                    'aktif'        => true,
                    'hari'         => $hari,
                    'jam_ke'       => max(1, (int) ($it['jam_ke'] ?? $jamDefault)),
                    'durasi_menit' => max(10, min(90, (int) ($it['durasi_menit'] ?? $durDefault))),
                    'nama'         => $nama !== '' ? $nama : 'Pembiasaan',
                ];
            }

            return $out;
        }

        // Format lama: aktif/hari/jam_ke/durasi_menit/nama
        if (empty($cfg['aktif'])) {
            return [];
        }
        $hari = $cfg['hari'] ?? 'Jumat';
        if (!in_array($hari, self::HARI_SEKOLAH, true)) {
            return [];
        }
        $nama = trim((string) ($cfg['nama'] ?? ''));

        return [[
            'aktif'        => true,
            'hari'         => $hari,
            'jam_ke'       => max(1, (int) ($cfg['jam_ke'] ?? 1)),
            'durasi_menit' => max(10, min(90, (int) ($cfg['durasi_menit'] ?? 40))),
            'nama'         => $nama !== '' ? $nama : 'Pembiasaan',
        ]];
    }

    /**
     * Program pembiasaan aktif pada hari tertentu: [jam_ke => item].
     */
    public static function getPembiasaanForHari(?string $hari): array
    {
        if (!$hari) {
            return [];
        }
        $map = [];
        foreach (self::getPembiasaanList() as $it) {
            if ($it['hari'] === $hari) {
                $map[$it['jam_ke']] = $it;
            }
        }
        ksort($map);

        return $map;
    }

    /**
     * Menghitung seluruh slot jam pelajaran beserta jam mulai dan selesainya (Bisa spesifik per hari)
     */
    public static function getSlots(?string $hari = null): array
    {
        $setting = self::getSettings();
        
        if ($hari) {
            $dailyCounts = self::getDailySlotCounts();
            $totalSlots = $dailyCounts[$hari] ?? (int) $setting->total_slot_jp;
        } else {
            $totalSlots = (int) $setting->total_slot_jp;
        }

        // Pastikan tidak ada jam jadwal KBM aktif di database (misal kelas XII / PKL) yang terpotong
        try {
            $queryMax = DB::table('jadwal_kbm')->where('is_active', true);
            if ($hari) {
                $queryMax->where('hari', $hari);
            }
            $maxDbSlot = (int) $queryMax->max('jam_ke_selesai');
            if ($maxDbSlot > $totalSlots) {
                $totalSlots = min(16, $maxDbSlot);
            }
        } catch (\Throwable $e) {
            // Abaikan jika query belum dapat dieksekusi
        }

        $totalSlots = max(0, min(16, (int) $totalSlots));
        if ($totalSlots <= 0) {
            return [];
        }

        $durasi = max(20, min(90, (int) $setting->durasi_per_jp));
        $jamMulai = $setting->jam_mulai_kbm ? substr($setting->jam_mulai_kbm, 0, 5) : '07:15';

        $istirahatMap = [];
        foreach (self::getIstirahatList() as $ist) {
            $istirahatMap[$ist['jam_ke']] = [
                'durasi' => $ist['durasi_menit'],
                'nama'   => $ist['nama'],
            ];
        }

        // Konfigurasi Rutin Pagi (Upacara & Pembiasaan)
        $upacaraConfig = $setting->upacara ?? [];
        $isUpacaraAktif = !empty($upacaraConfig['aktif']);
        $upacaraHari = $upacaraConfig['hari'] ?? 'Senin';
        $upacaraJamKe = (int) ($upacaraConfig['jam_ke'] ?? 1);
        $upacaraDurasi = max(10, min(90, (int) ($upacaraConfig['durasi_menit'] ?? 45)));

        $pembiasaanHariMap = self::getPembiasaanForHari($hari);

        $slots = [];
        $current = Carbon::createFromFormat('H:i', $jamMulai);

        for ($ke = 1; $ke <= $totalSlots; $ke++) {
            $isBreak = isset($istirahatMap[$ke]);
            $isUpacara = ($hari === $upacaraHari && $isUpacaraAktif && $ke === $upacaraJamKe);
            $pembiasaanItem = $pembiasaanHariMap[$ke] ?? null;
            $isPembiasaan = $pembiasaanItem !== null;
            $slotDurasi = $durasi;

            if ($isUpacara) {
                $slotDurasi = $upacaraDurasi;
            } elseif ($isPembiasaan) {
                $slotDurasi = $pembiasaanItem['durasi_menit'];
            } elseif ($isBreak) {
                $slotDurasi = $istirahatMap[$ke]['durasi'];
            }

            $startStr = $current->format('H:i');
            $end = $current->copy()->addMinutes($slotDurasi);
            $endStr = $end->format('H:i');

            $label = "Jam Ke-{$ke}";
            if ($isBreak) {
                $label .= ' (Istirahat)';
            } elseif ($isUpacara) {
                $label .= ' (Upacara)';
            } elseif ($isPembiasaan) {
                $label .= ' (Pembiasaan)';
            }

            $slots[$ke] = [
                'ke'             => $ke,
                'jam_ke'         => $ke,
                'mulai'          => $startStr,
                'jam_mulai'      => strlen($startStr) === 5 ? $startStr . ':00' : $startStr,
                'selesai'        => $endStr,
                'jam_selesai'    => strlen($endStr) === 5 ? $endStr . ':00' : $endStr,
                'label'          => $label,
                'is_break'       => $isBreak,
                'is_upacara'     => $isUpacara,
                'is_pembiasaan'  => $isPembiasaan,
                'schedulable'    => !$isBreak && !$isUpacara && !$isPembiasaan,
                'break_duration' => $isBreak ? $istirahatMap[$ke]['durasi'] : 0,
                'break_name'     => $isBreak ? $istirahatMap[$ke]['nama'] : '',
                'pembiasaan_name'=> $isPembiasaan ? $pembiasaanItem['nama'] : '',
            ];

            // Majukan waktu untuk jam pelajaran berikutnya
            $current = $end->copy();
        }

        return $slots;
    }

    /**
     * Hitung jam selesai perkiraan untuk jumlah slot dan hari tertentu
     */
    public static function calculateJamSelesai(int $totalJp, ?string $jamMulai = null, ?int $durasiPerJp = null, ?string $hari = null): string
    {
        if ($totalJp <= 0) {
            return '-';
        }

        $setting = self::getSettings();
        $start = $jamMulai ?: ($setting->jam_mulai_kbm ? substr($setting->jam_mulai_kbm, 0, 5) : '07:15');
        $dur = $durasiPerJp ?: (int)$setting->durasi_per_jp;

        $istirahatMap = [];
        foreach (self::getIstirahatList() as $ist) {
            $istirahatMap[$ist['jam_ke']] = $ist['durasi_menit'];
        }

        $upacaraConfig = $setting->upacara ?? [];
        $isUpacaraAktif = !empty($upacaraConfig['aktif']);
        $upacaraHari = $upacaraConfig['hari'] ?? 'Senin';
        $upacaraJamKe = (int) ($upacaraConfig['jam_ke'] ?? 1);
        $upacaraDurasi = max(10, min(90, (int) ($upacaraConfig['durasi_menit'] ?? 45)));

        $pembiasaanHariMap = self::getPembiasaanForHari($hari);

        $current = Carbon::createFromFormat('H:i', $start);
        for ($k = 1; $k <= $totalJp; $k++) {
            $slotDur = $dur;
            if ($hari === $upacaraHari && $isUpacaraAktif && $k === $upacaraJamKe) {
                $slotDur = $upacaraDurasi;
            } elseif (isset($pembiasaanHariMap[$k])) {
                $slotDur = $pembiasaanHariMap[$k]['durasi_menit'];
            } elseif (isset($istirahatMap[$k])) {
                $slotDur = $istirahatMap[$k];
            }
            $current->addMinutes($slotDur);
        }

        return $current->format('H:i');
    }

    /**
     * Sinkronkan kegiatan rutin sekolah (Upacara Bendera, Pembiasaan & Istirahat) ke seluruh kelas reguler
     */
    public static function syncRoutineActivities(?string $targetSumber = null): void
    {
        $setting = self::getSettings();
        $regRombels = \App\Support\RombelScope::query()
            ->select('rombongan_belajar_id', 'nama', 'semester_id')
            ->get();

        $slots = self::getSlots();
        $dailySlots = self::getDailySlotCounts();
        $sumbers = $targetSumber ? [$targetSumber] : ['otomatis', 'manual'];

        // 1. Sinkronisasi Upacara Bendera Otomatis
        $upacara = $setting->upacara;
        $uHari = $upacara['hari'] ?? 'Senin';
        $maxSlotUpacara = $dailySlots[$uHari] ?? (int)$setting->total_slot_jp;
        if (!empty($upacara['aktif']) && $maxSlotUpacara > 0) {
            $uJamKe = max(1, (int)($upacara['jam_ke'] ?? 1));
            $daySlotsU = self::getSlots($uHari);
            $uSlot = $daySlotsU[$uJamKe] ?? ($slots[$uJamKe] ?? ['mulai' => '07:15', 'selesai' => '08:00']);
            $uNama = !empty($upacara['nama']) ? $upacara['nama'] : 'Upacara Bendera';

            // Bersihkan jika hari upacara berubah
            \App\Models\JadwalKbm::where('mata_pelajaran_id', 'UPACARA')
                ->where('hari', '!=', $uHari)
                ->when($targetSumber, fn($q) => $q->where('sumber', $targetSumber))
                ->delete();

            foreach ($regRombels as $r) {
                foreach ($sumbers as $sumber) {
                    \App\Models\JadwalKbm::updateOrCreate(
                        [
                            'rombongan_belajar_id' => $r->rombongan_belajar_id,
                            'mata_pelajaran_id'    => 'UPACARA',
                            'hari'                 => $uHari,
                            'sumber'               => $sumber,
                        ],
                        [
                            'nama_mata_pelajaran'  => $uNama,
                            'pembelajaran_id'      => 'ROUTINE_UPACARA',
                            'ptk_id'               => null,
                            'hari'                 => $uHari,
                            'jam_ke_mulai'         => $uJamKe,
                            'jam_ke_selesai'       => $uJamKe,
                            'jam_mulai'            => (strlen($uSlot['mulai']) === 5 ? $uSlot['mulai'] . ':00' : $uSlot['mulai']),
                            'jam_selesai'          => (strlen($uSlot['selesai']) === 5 ? $uSlot['selesai'] . ':00' : $uSlot['selesai']),
                            'ruangan'              => 'Lapangan Upacara',
                            'semester_id'          => $r->semester_id ?? null,
                            'sumber'               => $sumber,
                            'is_active'            => true,
                            'keterangan'           => 'Kegiatan Rutin Sekolah (Upacara Bendera)',
                        ]
                    );
                }
            }
        } else {
            \App\Models\JadwalKbm::where('mata_pelajaran_id', 'UPACARA')
                ->when($targetSumber, fn($q) => $q->where('sumber', $targetSumber))
                ->delete();
        }

        // 2. Sinkronisasi Pembiasaan Rutin (bisa setiap hari, program berbeda per hari)
        $pembiasaanMap = [];
        foreach (self::getPembiasaanList() as $item) {
            $h = $item['hari'];
            $maxSlot = $dailySlots[$h] ?? (int) $setting->total_slot_jp;
            if ($maxSlot <= 0 || $item['jam_ke'] > $maxSlot) {
                continue;
            }
            $pembiasaanMap[$h] = $item;
        }

        \App\Models\JadwalKbm::where('mata_pelajaran_id', 'PEMBIASAAN')
            ->when($targetSumber, fn($q) => $q->where('sumber', $targetSumber))
            ->whereNotIn('hari', array_keys($pembiasaanMap) ?: ['__none__'])
            ->delete();

        foreach ($pembiasaanMap as $pHari => $item) {
            $pJamKe = $item['jam_ke'];
            $daySlotsP = self::getSlots($pHari);
            $pSlot = $daySlotsP[$pJamKe] ?? ($slots[$pJamKe] ?? ['mulai' => '07:15', 'selesai' => '08:00']);
            $pNama = $item['nama'];

            foreach ($regRombels as $r) {
                foreach ($sumbers as $sumber) {
                    \App\Models\JadwalKbm::updateOrCreate(
                        [
                            'rombongan_belajar_id' => $r->rombongan_belajar_id,
                            'mata_pelajaran_id'    => 'PEMBIASAAN',
                            'hari'                 => $pHari,
                            'sumber'               => $sumber,
                        ],
                        [
                            'nama_mata_pelajaran'  => $pNama,
                            'pembelajaran_id'      => 'ROUTINE_PEMBIASAAN',
                            'ptk_id'               => null,
                            'hari'                 => $pHari,
                            'jam_ke_mulai'         => $pJamKe,
                            'jam_ke_selesai'       => $pJamKe,
                            'jam_mulai'            => (strlen($pSlot['mulai']) === 5 ? $pSlot['mulai'] . ':00' : $pSlot['mulai']),
                            'jam_selesai'          => (strlen($pSlot['selesai']) === 5 ? $pSlot['selesai'] . ':00' : $pSlot['selesai']),
                            'ruangan'              => 'Masjid / Lapangan / Kelas',
                            'semester_id'          => $r->semester_id ?? null,
                            'sumber'               => $sumber,
                            'is_active'            => true,
                            'keterangan'           => 'Kegiatan Rutin Sekolah (Pembiasaan)',
                        ]
                    );
                }
            }
        }

        // 3. Sinkronisasi Waktu Istirahat Otomatis (mendukung lebih dari satu istirahat)
        $breaks = self::getIstirahatList();
        $hariAktif = $setting->hari_aktif ?: ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'];

        \App\Models\JadwalKbm::where('mata_pelajaran_id', 'ISTIRAHAT')
            ->when($targetSumber, fn($q) => $q->where('sumber', $targetSumber))
            ->delete();

        foreach ($hariAktif as $h) {
            $maxSlotsForDay = $dailySlots[$h] ?? (int) $setting->total_slot_jp;
            if ($maxSlotsForDay <= 0) {
                continue;
            }
            $daySlots = self::getSlots($h);
            foreach (array_values($breaks) as $idx => $b) {
                $bJamKe = $b['jam_ke'];
                if ($bJamKe > $maxSlotsForDay) {
                    continue;
                }
                $bSlot = $daySlots[$bJamKe] ?? ['mulai' => '10:15', 'selesai' => '10:45'];
                $bNama = $b['nama'];
                $pid = 'ROUTINE_ISTIRAHAT_' . ($idx + 1);

                foreach ($regRombels as $r) {
                    foreach ($sumbers as $sumber) {
                        $hasAnyLessonsOnDay = \App\Models\JadwalKbm::where('rombongan_belajar_id', $r->rombongan_belajar_id)
                            ->where('hari', $h)
                            ->where('sumber', $sumber)
                            ->whereNotIn('mata_pelajaran_id', ['UPACARA', 'PEMBIASAAN', 'ISTIRAHAT'])
                            ->exists();

                        if ($hasAnyLessonsOnDay) {
                            $hasAfternoon = \App\Models\JadwalKbm::where('rombongan_belajar_id', $r->rombongan_belajar_id)
                                ->where('hari', $h)
                                ->where('sumber', $sumber)
                                ->whereNotIn('mata_pelajaran_id', ['UPACARA', 'PEMBIASAAN', 'ISTIRAHAT'])
                                ->where('jam_ke_mulai', '>', $bJamKe)
                                ->exists();

                            $morningReachedBreak = \App\Models\JadwalKbm::where('rombongan_belajar_id', $r->rombongan_belajar_id)
                                ->where('hari', $h)
                                ->where('sumber', $sumber)
                                ->whereNotIn('mata_pelajaran_id', ['UPACARA', 'PEMBIASAAN', 'ISTIRAHAT'])
                                ->where('jam_ke_selesai', '>=', $bJamKe - 1)
                                ->exists();

                            if (!$hasAfternoon && !$morningReachedBreak) {
                                continue;
                            }
                        }

                        \App\Models\JadwalKbm::create([
                            'rombongan_belajar_id' => $r->rombongan_belajar_id,
                            'nama_mata_pelajaran'  => $bNama,
                            'pembelajaran_id'      => $pid,
                            'mata_pelajaran_id'    => 'ISTIRAHAT',
                            'ptk_id'               => null,
                            'hari'                 => $h,
                            'jam_ke_mulai'         => $bJamKe,
                            'jam_ke_selesai'       => $bJamKe,
                            'jam_mulai'            => (strlen($bSlot['mulai']) === 5 ? $bSlot['mulai'] . ':00' : $bSlot['mulai']),
                            'jam_selesai'          => (strlen($bSlot['selesai']) === 5 ? $bSlot['selesai'] . ':00' : $bSlot['selesai']),
                            'ruangan'              => 'Kantin / Area Sekolah',
                            'semester_id'          => $r->semester_id ?? null,
                            'sumber'               => $sumber,
                            'is_active'            => true,
                            'keterangan'           => 'Waktu Istirahat Sekolah',
                        ]);
                    }
                }
            }
        }
    }
}
