<?php

namespace App\Services;

use ZipArchive;

/**
 * Ekspor "FORMAT IMPORT PELENGKAP DATA SISWA, JENJANG SMK" (format eRapor).
 *
 * Layout file mengikuti contoh resmi eRapor secara persis:
 *  - A1 judul (tebal 13pt)
 *  - baris 2 tersembunyi: B2 = jumlah baris data, C2 = token UUID, D2 = "SMK"
 *  - baris 3 header (biru #4F81BD, teks putih tebal, border, tinggi 30)
 *  - kolom B (PDID) disembunyikan
 *
 * ponytail: generator OpenXML sendiri (tanpa phpoffice), karena butuh layout
 * konkret + baris tersembunyi. Kalau butuh fitur Excel lain (formula, gambar),
 * ganti ke PhpSpreadsheet.
 */
class PelengkapSiswaXlsx
{
    private const HEADERS = [
        'NO', 'PDID', 'NAMA SISWA', 'KELAS', 'NISN', 'ALAMAT SISWA',
        'STATUS DLM KELUARGA', 'ANAK KE', 'ASAL SEKOLAH', 'DITERIMA DI KELAS',
        'PEKERJAAN AYAH', 'PEKERJAAN IBU', 'ALAMAT ORTU', 'TELEPON ORTU',
        'PEKERJAAN WALI', 'ALAMAT WALI', 'TELEPON WALI',
    ];

    /**
     * @param string $filePath     Path tujuan .xlsx
     * @param array  $rows         Rows siap pakai, urut sesuai self::HEADERS
     * @param string $token        UUID template (C2), boleh apa saja
     * @param string $jenjang      Nilai D2, default "SMK"
     */
    public static function export(string $filePath, array $rows, string $token = '', string $jenjang = 'SMK'): bool
    {
        $zip = new ZipArchive();
        if ($zip->open($filePath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            return false;
        }

        $esc = fn($v) => htmlspecialchars(
            preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', (string) ($v ?? '')),
            ENT_XML1 | ENT_QUOTES,
            'UTF-8'
        );

        $col = function (int $n): string {
            $s = '';
            while ($n > 0) {
                $n--;
                $s = chr(65 + $n % 26) . $s;
                $n = intdiv($n, 26);
            }
            return $s;
        };

        $count = count($rows);
        $lastRow = 3 + $count;
        $widths = [5, 0, 43, 15, 15, 80, 25, 10, 30, 20, 30, 30, 80, 23, 30, 70, 23];

        $sheet = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<dimension ref="A1:' . $col(count(self::HEADERS)) . $lastRow . '"/>'
            . '<sheetViews><sheetView tabSelected="1" zoomScale="70" zoomScaleNormal="70" workbookViewId="0"/></sheetViews>'
            . '<sheetFormatPr defaultRowHeight="15"/>'
            . '<cols>';
        foreach ($widths as $i => $w) {
            $n = $i + 1;
            $sheet .= '<col min="' . $n . '" max="' . $n . '" width="' . $w . '" customWidth="1"'
                . ($w === 0 ? ' hidden="1"' : '') . '/>';
        }
        $sheet .= '</cols><sheetData>';

        // Baris 1: judul
        $sheet .= '<row r="1" spans="1:17" ht="17.25"><c r="A1" s="1" t="inlineStr"><is><t>'
            . 'FORMAT IMPORT PELENGKAP DATA SISWA , JENJANG SMK</t></is></c></row>';

        // Baris 2: tersembunyi (jumlah baris, token, jenjang)
        $sheet .= '<row r="2" spans="1:17" ht="0" hidden="1" customHeight="1">'
            . '<c r="B2"><v>' . $count . '</v></c>'
            . '<c r="C2" t="inlineStr"><is><t>' . $esc($token) . '</t></is></c>'
            . '<c r="D2" t="inlineStr"><is><t>' . $esc($jenjang) . '</t></is></c></row>';

        // Baris 3: header
        $sheet .= '<row r="3" spans="1:17" ht="30" customHeight="1">';
        foreach (self::HEADERS as $i => $h) {
            $sheet .= '<c r="' . $col($i + 1) . '3" s="2" t="inlineStr"><is><t>' . $h . '</t></is></c>';
        }
        $sheet .= '</row>';

        // Baris data
        $r = 4;
        foreach ($rows as $row) {
            $vals = array_values($row);
            $sheet .= '<row r="' . $r . '" spans="1:17">';
            foreach (self::HEADERS as $i => $_) {
                $ref = $col($i + 1) . $r;
                $v = $vals[$i] ?? '';
                // NO & ANAK KE & PDID numerik, sisanya string
                if (in_array($i, [0, 7], true) && $v !== '' && is_numeric($v)) {
                    $sheet .= '<c r="' . $ref . '" s="4"><v>' . (int) $v . '</v></c>';
                } else {
                    $sheet .= '<c r="' . $ref . '" s="4" t="inlineStr"><is><t>' . $esc($v) . '</t></is></c>';
                }
            }
            $sheet .= '</row>';
            $r++;
        }
        $sheet .= '</sheetData></worksheet>';

        $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '</Types>';

        $rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';

        $wbRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>';

        $wb = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            . 'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets><sheet name="Worksheet" sheetId="1" r:id="rId1"/></sheets></workbook>';

        // Styles: 0 normal, 1 judul, 2 header, 3 sel teks, 4 sel center
        $styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="3">'
            . '<font><sz val="11"/><color rgb="FF000000"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="13"/><color rgb="FF000000"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="12"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            . '</fonts>'
            . '<fills count="3">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF4F81BD"/><bgColor rgb="FF000000"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="2">'
            . '<border><left/><right/><top/><bottom/><diagonal/></border>'
            . '<border><left style="thin"><color rgb="FF000000"/></left><right style="thin"><color rgb="FF000000"/></right>'
            . '<top style="thin"><color rgb="FF000000"/></top><bottom style="thin"><color rgb="FF000000"/></bottom><diagonal/></border>'
            . '</borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="5">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            . '<xf numFmtId="0" fontId="2" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment vertical="top"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="top"/></xf>'
            . '</cellXfs>'
            . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            . '</styleSheet>';

        $zip->addFromString('[Content_Types].xml', $contentTypes);
        $zip->addFromString('_rels/.rels', $rels);
        $zip->addFromString('xl/_rels/workbook.xml.rels', $wbRels);
        $zip->addFromString('xl/workbook.xml', $wb);
        $zip->addFromString('xl/styles.xml', $styles);
        $zip->addFromString('xl/worksheets/sheet1.xml', $sheet);
        $zip->close();

        return true;
    }
}
