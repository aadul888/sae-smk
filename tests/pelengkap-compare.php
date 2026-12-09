<?php
// Bandingkan urutan & isi NISN/Nama export kita vs file contoh eRapor.
$src = __DIR__ . '/../vendor/autoload.php';
require $src;

$read = function (string $path): array {
    $zip = new ZipArchive();
    $zip->open($path);
    $sst = [];
    if (($ss = $zip->getFromName('xl/sharedStrings.xml')) !== false) {
        preg_match_all('/<si>.*?<\/si>/s', $ss, $m);
        foreach ($m[0] as $si) {
            preg_match_all('/<t[^>]*>(.*?)<\/t>/s', $si, $t);
            $sst[] = html_entity_decode(implode('', $t[1]), ENT_XML1 | ENT_QUOTES, 'UTF-8');
        }
    }
    $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
    $zip->close();

    $rows = [];
    preg_match_all('/<row r="(\d+)"[^>]*>(.*?)<\/row>/s', $sheet, $rm, PREG_SET_ORDER);
    foreach ($rm as $r) {
        $cells = [];
        preg_match_all('/<c r="([A-Z]+)\d+"([^>]*)>(.*?)<\/c>/s', $r[2], $cm, PREG_SET_ORDER);
        foreach ($cm as $c) {
            $ref = $c[1];
            $attr = $c[2];
            $inner = $c[3];
            if (str_contains($attr, 't="s"')) {
                preg_match('/<v>(\d+)<\/v>/', $inner, $v);
                $cells[$ref] = $sst[(int) ($v[1] ?? 0)] ?? '';
            } elseif (str_contains($attr, 't="inlineStr"')) {
                preg_match('/<t[^>]*>(.*?)<\/t>/s', $inner, $v);
                $cells[$ref] = html_entity_decode($v[1] ?? '', ENT_XML1 | ENT_QUOTES, 'UTF-8');
            } else {
                preg_match('/<v>(.*?)<\/v>/', $inner, $v);
                $cells[$ref] = $v[1] ?? '';
            }
        }
        $rows[(int) $r[1]] = $cells;
    }
    ksort($rows);
    return $rows;
};

$ref = $read('C:\Users\ZIES\AppData\Local\Temp\opencode\xlsx\a.zip');
$ours = $read('C:\Users\ZIES\AppData\Local\Temp\opencode\tkj2_export.xlsx');

echo "header ref: " . implode(' | ', array_values($ref[3])) . "\n";
echo "header our: " . implode(' | ', array_values($ours[3])) . "\n";
assert(array_values($ref[3]) === array_values($ours[3]), 'header harus identik');

$refNames = []; $refNisn = [];
foreach ($ref as $n => $r) { if ($n >= 4) { $refNames[] = $r['B'] ?? ''; $refNisn[] = $r['E'] ?? ''; } }
$ourNames = []; $ourNisn = [];
foreach ($ours as $n => $r) { if ($n >= 4) { $ourNames[] = $r['B'] ?? ''; $ourNisn[] = $r['E'] ?? ''; } }
echo "ref rows: " . count($refNames) . " | ours rows: " . count($ourNames) . "\n";
echo "ref B2/our B2: " . ($ref[2]['B'] ?? '-') . '/' . ($ours[2]['B'] ?? '-') . "\n";

$sameOrder = $refNames === $ourNames;
echo "urutan nama identik: " . ($sameOrder ? 'YA' : 'TIDAK') . "\n";
if (!$sameOrder) {
    $only = array_diff($refNames, $ourNames);
    $extra = array_diff($ourNames, $refNames);
    echo "  hanya di ref: " . count($only) . " (" . implode(', ', array_slice($only, 0, 5)) . ")\n";
    echo "  hanya di ours: " . count($extra) . " (" . implode(', ', array_slice($extra, 0, 5)) . ")\n";
}
echo "OK\n";