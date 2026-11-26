<?php

namespace App\Services;

use ZipArchive;

/**
 * Builds a simple Excel (.xlsx) file: one sheet, a bold header row that stays on top when scrolling,
 * filter buttons, and column widths that fit the text so Excel never shows "####".
 */
class XlsxWriter
{
    public static function available(): bool
    {
        return class_exists(ZipArchive::class);
    }

    /**
     * @param array<int, array<int, mixed>> $rows first row = the headings; returns the path of a temporary file
     * @param int $textRows empty rows under the data that are formatted as Text (for templates, so 09xxxxxxxxx keeps its 0)
     * @param array<int, int> $minChars column index => how many characters wide the column must at least be (for templates with no data yet)
     */
    public static function build(array $rows, string $sheetName = 'Sheet1', int $textRows = 0, array $minChars = []): string
    {
        $cols = 0;
        $width = [];
        foreach ($rows as $row) {
            $cols = max($cols, count($row));
            foreach (array_values($row) as $c => $v) {
                $longest = 0;
                foreach (preg_split('/\R/u', (string) $v) as $line) {
                    $longest = max($longest, mb_strlen($line));
                }
                $width[$c] = max($width[$c] ?? 0, $longest);
            }
        }
        foreach ($minChars as $c => $n) { $width[$c] = max($width[$c] ?? 0, $n); $cols = max($cols, $c + 1); }
        $cols = max(1, $cols);

        $colXml = '';
        for ($c = 0; $c < $cols; $c++) {
            $w = min(60, max(10, ($width[$c] ?? 0) * 1.15 + 3));      // wide enough for the text; very long text wraps
            $colXml .= '<col min="' . ($c + 1) . '" max="' . ($c + 1) . '" width="' . round($w, 1) . '" customWidth="1"/>';
        }

        $sheetData = '';
        foreach ($rows as $r => $row) {
            $sheetData .= '<row r="' . ($r + 1) . '">';
            foreach (array_values($row) as $c => $v) {
                $ref = self::col($c) . ($r + 1);
                $style = $r === 0 ? 1 : 2;
                if ($r > 0 && is_int($v)) {
                    $sheetData .= '<c r="' . $ref . '" s="' . $style . '"><v>' . $v . '</v></c>';
                } else {
                    $sheetData .= '<c r="' . $ref . '" s="' . $style . '" t="inlineStr"><is><t xml:space="preserve">' . self::esc((string) $v) . '</t></is></c>';
                }
            }
            $sheetData .= '</row>';
        }

        for ($r = count($rows); $r < count($rows) + $textRows; $r++) {
            $sheetData .= '<row r="' . ($r + 1) . '">';
            for ($c = 0; $c < $cols; $c++) {
                $sheetData .= '<c r="' . self::col($c) . ($r + 1) . '" s="3"/>';
            }
            $sheetData .= '</row>';
        }

        $last = self::col($cols - 1) . max(1, count($rows));
        $sheet = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
            . '<cols>' . $colXml . '</cols>'
            . '<sheetData>' . $sheetData . '</sheetData>'
            . '<autoFilter ref="A1:' . $last . '"/>'
            . '</worksheet>';

        $styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><color rgb="FFFFFFFF"/><sz val="11"/><name val="Calibri"/></font></fonts>'
            . '<fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF012A5E"/><bgColor indexed="64"/></patternFill></fill></fills>'
            . '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="4">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0" applyAlignment="1"><alignment vertical="top" wrapText="1"/></xf>'
            . '<xf numFmtId="49" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'
            . '</cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>';

        $name = self::esc(mb_substr(preg_replace('/[\[\]\*\?\/\\\\:]/u', ' ', $sheetName), 0, 31));
        $files = [
            '[Content_Types].xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
                . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
                . '<Default Extension="xml" ContentType="application/xml"/>'
                . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
                . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
                . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
                . '</Types>',
            '_rels/.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
                . '</Relationships>',
            'xl/workbook.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
                . '<sheets><sheet name="' . $name . '" sheetId="1" r:id="rId1"/></sheets></workbook>',
            'xl/_rels/workbook.xml.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
                . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
                . '</Relationships>',
            'xl/styles.xml' => $styles,
            'xl/worksheets/sheet1.xml' => $sheet,
        ];

        $path = tempnam(sys_get_temp_dir(), 'fxx');
        $zip = new ZipArchive();
        $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        foreach ($files as $n => $content) {
            $zip->addFromString($n, $content);
        }
        $zip->close();
        return $path;
    }

    /** 0 -> A, 25 -> Z, 26 -> AA */
    private static function col(int $i): string
    {
        $s = '';
        for ($i++; $i > 0; $i = intdiv($i - 1, 26)) {
            $s = chr(65 + ($i - 1) % 26) . $s;
        }
        return $s;
    }

    private static function esc(string $v): string
    {
        $v = preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', $v) ?? '';   // characters XML cannot hold
        return htmlspecialchars($v, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}