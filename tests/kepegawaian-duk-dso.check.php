<?php
// Self-check layanan laporan DUK & DSO.
// Jalankan dari root proyek: php tests/kepegawaian-duk-dso.check.php

require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Gtk;
use App\Models\JadwalPengaturan;
use App\Services\KepegawaianLaporanService;
use Illuminate\Support\Facades\DB;

$assert = function (bool $ok, string $message) {
    if (!$ok) {
        fwrite(STDERR, "FAIL: {$message}\n");
        exit(1);
    }
    echo "OK: {$message}\n";
};

$service = app(KepegawaianLaporanService::class);

// DUK: default PNS, urut pangkat tidak menaik, field lengkap.
$pns = $service->duk('PNS');
$allPns = Gtk::where('status_kepegawaian_id_str', 'PNS')->count();
$assert($pns->count() === $allPns, "DUK PNS memuat seluruh {$allPns} data PNS");

$prev = PHP_INT_MAX;
foreach ($pns as $row) {
    $assert($row->pangkat_key <= $prev, 'urutan DUK pangkat tidak menaik');
    $prev = $row->pangkat_key;
    $assert($row->status === 'PNS', 'status baris DUK PNS konsisten');
    if ($row->usia !== null) {
        $assert($row->usia >= 0 && $row->usia < 100, 'usia wajar');
    }
    break;
}

$all = $service->duk('semua');
$assert($all->count() === Gtk::count(), 'DUK semua status memuat seluruh GTK');

// Kepala Sekolah selalu nomor 1, lalu kelompok status: PNS -> PPPK -> PPPK PW -> Non-ASN.
$kepsek = $all->first(fn ($r) => $r->is_kepsek);
if ($kepsek) {
    $assert($all->first()->ptk_id === $kepsek->ptk_id, 'Kepala Sekolah berada pada urutan nomor 1');
}
$prevGroup = 0;
$prevPendidikan = PHP_INT_MAX;
foreach ($all as $row) {
    if ($row->is_kepsek) {
        continue;
    }
    if ($row->status_group !== $prevGroup) {
        $prevPendidikan = PHP_INT_MAX;
    }
    $assert($row->status_group >= $prevGroup, 'urutan kelompok status DUK tidak menurun');
    $assert($row->pendidikan_key <= $prevPendidikan, 'urutan pendidikan dalam kelompok DUK tidak menurun');
    $prevGroup = $row->status_group;
    $prevPendidikan = $row->pendidikan_key;
}

// Pencarian DUK memfilter nama/NIP.
$sample = Gtk::first();
if ($sample) {
    $needle = mb_substr($sample->nama, 0, 4);
    $found = $service->duk('semua', $needle);
    $assert($found->contains(fn ($r) => $r->ptk_id === $sample->ptk_id), 'pencarian DUK menemukan nama terkait');
}

// DSO: total konsisten dengan tabel.
$dso = $service->dso();
$totalGtk = Gtk::count();
$assert($dso['total'] === $totalGtk, 'DSO total = jumlah GTK');
$assert($dso['laki'] + $dso['perempuan'] <= $dso['total'], 'DSO gender tidak melebihi total');
$assert($dso['asn'] + $dso['non_asn'] === $dso['total'], 'DSO ASN + Non-ASN = total');

foreach ($dso['tables'] as $key => $table) {
    $sum = array_sum(array_column($table['rows'], 'jumlah'));
    $assert($sum === $dso['total'], "DSO tabel {$key} berjumlah total");
    foreach ($table['rows'] as $row) {
        $assert(($row['persen'] ?? 0) >= 0 && ($row['persen'] ?? 0) <= 100, "persentase {$key} valid");
        if (!empty($table['gender'])) {
            $assert(($row['l'] ?? 0) + ($row['p'] ?? 0) <= $row['jumlah'], "gender {$key} konsisten");
        }
    }
}

// Analisis kebutuhan guru & tenaga kependidikan.
$analysis = $dso['analysis'] ?? [];
$assert(isset($analysis['mapel'], $analysis['beban_guru'], $analysis['lainnya'], $analysis['ringkasan']), 'DSO memuat analisis kebutuhan');

$modeAktif = JadwalPengaturan::getModeAktif();
$assert($analysis['mode'] === $modeAktif, 'analisis memakai mode jadwal yang diberlakukan');

$expectedJp = $modeAktif === null ? 0 : (int) DB::table('jadwal_kbm')
    ->where('is_active', 1)
    ->where('sumber', $modeAktif)
    ->whereNotNull('ptk_id')
    ->where('pembelajaran_id', 'not like', 'ROUTINE_%')
    ->sum(DB::raw('GREATEST(1, jam_ke_selesai - jam_ke_mulai + 1)'));
$actualJp = array_sum(array_column($analysis['mapel'], 'total_jp'));
$assert($actualJp === $expectedJp, 'total JP analisis = JP jadwal yang diberlakukan');

foreach ($analysis['mapel'] as $row) {
    $assert($row['kebutuhan'] === (int) ceil($row['total_jp'] / 24), 'kebutuhan guru per mapel = ceil(JP/24)');
    $assert($row['selisih'] === $row['tersedia'] - $row['kebutuhan'], 'selisih guru per mapel konsisten');
    $expected = $row['selisih'] < 0 ? 'kurang' : ($row['selisih'] > 0 ? 'lebih' : 'cukup');
    $assert($row['status'] === $expected, 'status mapel konsisten');
}

$jumlahGuru = Gtk::where('jenis_ptk_id_str', 'Guru')->count();
$assert(count($analysis['beban_guru']) === $jumlahGuru, 'analisis beban memuat seluruh guru');
foreach ($analysis['beban_guru'] as $row) {
    $expected = $row['jp'] < 24 ? 'kurang' : ($row['jp'] > 40 ? 'lebih' : 'cukup');
    $assert($row['status'] === $expected, 'status beban guru konsisten');
}
$r = $analysis['ringkasan'];
$assert($r['guru_kurang'] + $r['guru_cukup'] + $r['guru_lebih'] === $jumlahGuru, 'ringkasan beban guru berjumlah total');

$kepsek = collect($analysis['lainnya'])->firstWhere('kategori', 'Kepala Sekolah');
$assert($kepsek !== null && $kepsek['kebutuhan'] === 1, 'analisis memuat kebutuhan Kepala Sekolah');
foreach ($analysis['lainnya'] as $row) {
    $assert($row['selisih'] === $row['tersedia'] - $row['kebutuhan'], 'selisih tenaga lainnya konsisten');
}

echo "ALL DUK/DSO CHECKS PASSED\n";
