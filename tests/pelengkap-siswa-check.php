<?php
// Self-check: generate xlsx eRapor-style, lalu cek struktur zip + atribut kunci.
require __DIR__ . '/../vendor/autoload.php';

use App\Services\PelengkapSiswaXlsx;

$tmp = sys_get_temp_dir() . '/pelengkap_check.xlsx';
$rows = [
    [1, 'ff79aa37-d11d-4450-ae0a-5d177ed3f013', 'AI ZENIA NURAENI', 'XII TKJ 2', '3099354938', 'KP. PASIRMUNDING', '-', 2, 'MTSS AL-MANSHURIYAH', '12', 'Wiraswasta', 'Tidak bekerja', 'KP. PASIRMUNDING', '085715972614', '', '', ''],
    [2, 'ebf5bf54-3782-11e5-82de-cf85f76e705e', 'ANA JULIA', 'XII TKJ 2', '0087090839', '', '-', '', '', '', '', '', '', '', '', '', ''],
];
assert(PelengkapSiswaXlsx::export($tmp, $rows, 'c0462e60-0db2-499c-ae9c-6e1c77dadc6a', 'SMK') === true);

$zip = new ZipArchive();
assert($zip->open($tmp) === true);
$need = ['[Content_Types].xml', '_rels/.rels', 'xl/workbook.xml', 'xl/styles.xml', 'xl/worksheets/sheet1.xml'];
foreach ($need as $n) assert($zip->locateName($n) !== false, "missing $n");

$sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
$styles = $zip->getFromName('xl/styles.xml');

assert(str_contains($sheet, 'FORMAT IMPORT PELENGKAP DATA SISWA , JENJANG SMK'));
assert(str_contains($sheet, '<c r="B2"><v>2</v></c>'), 'B2 harus jumlah baris');
assert(str_contains($sheet, '<row r="2" spans="1:17" ht="0" hidden="1"'), 'baris 2 tersembunyi');
assert(str_contains($sheet, 'c0462e60-0db2-499c-ae9c-6e1c77dadc6a'), 'token di C2');
assert(str_contains($sheet, '<col min="2" max="2" width="0" customWidth="1" hidden="1"/>'), 'kolom B disembunyikan');
assert(str_contains($sheet, '>PEKERJAAN WALI<'));
assert(str_contains($sheet, 'AI ZENIA NURAENI'));
assert(str_contains($sheet, '<dimension ref="A1:Q5"/>'), 'dimension: 17 kolom, 2 data => baris 5');
assert(str_contains($styles, 'FF4F81BD'), 'header biru eRapor');

// Semua part harus well-formed XML.
foreach ($need as $n) {
    $xml = $zip->getFromName($n);
    assert(@simplexml_load_string($xml) !== false, "invalid xml: $n");
}
$zip->close();
@unlink($tmp);
echo "OK: pelengkap xlsx valid\n";
