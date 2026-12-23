<?php

namespace App\Support;

/**
 * A small Excel (.xlsx) writer in plain PHP, used for the NGO and parent exports.
 * Each sheet can start with a report title and subtitle lines, then a bold
 * column-heading row that stays at the top when scrolling. Rows can be styled
 * as a group heading (control break), section heading, sub-header or a bold
 * total line: pass ['__style' => 'total'|'group'|'section'|'header', 'cells' => [...]].
 * Numbers stay numbers; options 'percent' / 'decimal' format columns as 0% / 0.0.
 * Needs PHP's zip extension (on by default in XAMPP and Laragon); without it,
 * toCsv() gives a CSV that Excel opens too.
 */
class SimpleXlsx
{
    /** @var array<string, array{header: array, rows: array, opt: array}> */
    private array $sheets = [];

    /**
     * $opt: title (string), subtitle (string|string[]), notes (string[] shown under the table),
     * percent (column indexes holding fractions, shown as 0%), decimal (column indexes shown as 0.0),
     * filter (bool, auto-filter on the heading row; default: only when there are no styled rows).
     */
    public function addSheet(string $name, array $header, array $rows, array $opt = []): void
    {
        $name = mb_substr(preg_replace('/[\\\\\/\?\*\[\]:]/', ' ', $name), 0, 31);
        $this->sheets[$name] = ['header' => $header, 'rows' => $rows, 'opt' => $opt];
    }

    /** A styled row for addSheet(): total, group, section or header. */
    public static function styled(string $style, array $cells): array
    {
        return ['__style' => $style, 'cells' => $cells];
    }

    public static function zipAvailable(): bool
    {
        return class_exists(\ZipArchive::class);
    }

    /** The finished .xlsx file as a string. */
    public function output(): string
    {
        $tmp = tempnam(sys_get_temp_dir(), 'xlsx');
        $zip = new \ZipArchive();
        $zip->open($tmp, \ZipArchive::OVERWRITE);

        $names = array_keys($this->sheets);
        $zip->addFromString('[Content_Types].xml', $this->contentTypes(count($names)));
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>');
        $zip->addFromString('xl/workbook.xml', $this->workbook($names));
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->workbookRels(count($names)));
        $zip->addFromString('xl/styles.xml', $this->styles());

        $i = 0;
        foreach ($this->sheets as $sheet) {
            $zip->addFromString('xl/worksheets/sheet' . (++$i) . '.xml', $this->sheetXml($sheet['header'], $sheet['rows'], $sheet['opt']));
        }
        $zip->close();

        $data = file_get_contents($tmp);
        @unlink($tmp);

        return $data;
    }

    /** The first sheet as CSV (UTF-8 with BOM so Excel shows Malay and Chinese text correctly). */
    public function toCsv(): string
    {
        $sheet = reset($this->sheets) ?: ['header' => [], 'rows' => []];
        $fh = fopen('php://temp', 'r+');
        fwrite($fh, "\xEF\xBB\xBF");
        fputcsv($fh, $sheet['header']);
        foreach ($sheet['rows'] as $row) {
            fputcsv($fh, array_values(isset($row['__style']) ? $row['cells'] : $row));
        }
        rewind($fh);

        return stream_get_contents($fh);
    }

    // ------------------------------------------------------------ XML parts

    // Style indexes in styles(): see cellXfs there.
    private const S = ['normal' => 0, 'header' => 1, 'title' => 2, 'subtitle' => 3, 'total' => 4, 'section' => 5, 'group' => 6,
        'pct' => 7, 'pct_total' => 8, 'dec' => 9, 'dec_total' => 10, 'pct_group' => 11, 'dec_group' => 12];

    private function sheetXml(array $header, array $rows, array $opt = []): string
    {
        // Build the list of [style, cells] lines: title, subtitle, blank, heading row, data, notes.
        $lines = [];
        if (! empty($opt['title'])) {
            $lines[] = ['title', [$opt['title']]];
        }
        foreach ((array) ($opt['subtitle'] ?? []) as $sub) {
            $lines[] = ['subtitle', [$sub]];
        }
        if ($lines) {
            $lines[] = ['normal', []];
        }
        $headerRow = count($lines) + 1;                 // 1-based row of the column headings
        $lines[] = ['header', $header];
        $styledRows = false;
        foreach ($rows as $row) {
            if (isset($row['__style'])) {
                $lines[] = [$row['__style'], array_values($row['cells'])];
                $styledRows = true;
            } else {
                $lines[] = ['data', array_values($row)];
            }
        }
        $lastData = count($lines);
        if (! empty($opt['notes'])) {
            $lines[] = ['normal', []];
            foreach ($opt['notes'] as $note) {
                $lines[] = ['subtitle', [$note]];
            }
        }

        $pct = array_flip($opt['percent'] ?? []);
        $dec = array_flip($opt['decimal'] ?? []);

        // Column widths from headings and data (not from title / notes lines).
        $widths = [];
        foreach ($lines as [$style, $cells]) {
            if (in_array($style, ['title', 'subtitle'], true)) {
                continue;
            }
            foreach ($cells as $c => $v) {
                $len = is_float($v) ? 6 : mb_strlen((string) $v);
                $widths[$c] = min(60, max($widths[$c] ?? 8, $len + 2));
            }
        }
        $cols = '';
        foreach ($widths as $c => $w) {
            $cols .= sprintf('<col min="%d" max="%d" width="%d" customWidth="1"/>', $c + 1, $c + 1, $w);
        }

        $xml = '';
        foreach ($lines as $r => [$style, $cells]) {
            $rowNo = $r + 1;
            $xml .= '<row r="' . $rowNo . '">';
            foreach ($cells as $c => $v) {
                $ref = self::column($c) . $rowNo;
                $base = $style === 'data' ? 'normal' : $style;
                $s = self::S[$base] ?? 0;
                $isNum = (is_int($v) || is_float($v)) && ! in_array($style, ['header', 'title', 'subtitle'], true);
                if ($isNum && isset($pct[$c])) {
                    $s = self::S[$style === 'total' ? 'pct_total' : ($style === 'group' ? 'pct_group' : 'pct')];
                } elseif ($isNum && isset($dec[$c])) {
                    $s = self::S[$style === 'total' ? 'dec_total' : ($style === 'group' ? 'dec_group' : 'dec')];
                }
                $attr = $s ? " s=\"$s\"" : '';
                if ($isNum) {
                    $xml .= "<c r=\"$ref\"$attr><v>$v</v></c>";
                } elseif ($v === null || $v === '') {
                    $xml .= $s ? "<c r=\"$ref\"$attr/>" : '';
                } else {
                    $xml .= "<c r=\"$ref\" t=\"inlineStr\"$attr><is><t xml:space=\"preserve\">" . $this->esc((string) $v) . '</t></is></c>';
                }
            }
            // Fill the whole width of styled lines so headings and totals read as bands.
            if (in_array($style, ['header', 'total', 'group'], true)) {
                for ($c = count($cells); $c < count($header); $c++) {
                    $xml .= '<c r="' . self::column($c) . $rowNo . '" s="' . self::S[$style] . '"/>';
                }
            }
            $xml .= '</row>';
        }

        $lastCol = self::column(max(0, count($header) - 1));
        $filter = ($opt['filter'] ?? ! $styledRows) && count($header) && $lastData > $headerRow;
        $topLeft = 'A' . ($headerRow + 1);

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<sheetPr><pageSetUpPr fitToPage="1"/></sheetPr>'
            . '<sheetViews><sheetView workbookViewId="0"><pane ySplit="' . $headerRow . '" topLeftCell="' . $topLeft . '" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
            . ($cols ? "<cols>$cols</cols>" : '')
            . "<sheetData>$xml</sheetData>"
            . ($filter ? "<autoFilter ref=\"A{$headerRow}:{$lastCol}{$lastData}\"/>" : '')
            . '<pageSetup orientation="landscape" fitToWidth="1" fitToHeight="0"/>'
            . '</worksheet>';
    }

    private function workbook(array $names): string
    {
        $sheets = '';
        foreach ($names as $i => $name) {
            $sheets .= sprintf('<sheet name="%s" sheetId="%d" r:id="rId%d"/>', $this->esc($name), $i + 1, $i + 1);
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . "<sheets>$sheets</sheets></workbook>";
    }

    private function workbookRels(int $count): string
    {
        $rels = '';
        for ($i = 1; $i <= $count; $i++) {
            $rels .= "<Relationship Id=\"rId$i\" Type=\"http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet\" Target=\"worksheets/sheet$i.xml\"/>";
        }
        $rels .= '<Relationship Id="rId' . ($count + 1) . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . "<Relationships xmlns=\"http://schemas.openxmlformats.org/package/2006/relationships\">$rels</Relationships>";
    }

    private function contentTypes(int $count): string
    {
        $sheets = '';
        for ($i = 1; $i <= $count; $i++) {
            $sheets .= "<Override PartName=\"/xl/worksheets/sheet$i.xml\" ContentType=\"application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml\"/>";
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . $sheets . '</Types>';
    }

    private function styles(): string
    {
        $fonts = '<font><sz val="11"/><name val="Calibri"/></font>'                                   // 0 normal
            . '<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'             // 1 header
            . '<font><b/><sz val="15"/><color rgb="FF1E4E9C"/><name val="Calibri"/></font>'             // 2 title
            . '<font><i/><sz val="10"/><color rgb="FF6B7785"/><name val="Calibri"/></font>'             // 3 subtitle / notes
            . '<font><b/><sz val="11"/><name val="Calibri"/></font>'                                    // 4 bold
            . '<font><b/><sz val="12"/><color rgb="FF1E4E9C"/><name val="Calibri"/></font>';            // 5 section
        $fills = '<fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF1E4E9C"/><bgColor indexed="64"/></patternFill></fill>'   // 2 blue
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFF2F4F7"/><bgColor indexed="64"/></patternFill></fill>'   // 3 light grey
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFE8EEF8"/><bgColor indexed="64"/></patternFill></fill>';  // 4 light blue
        $borders = '<border><left/><right/><top/><bottom/><diagonal/></border>'
            . '<border><left/><right/><top style="thin"><color rgb="FF1F2A37"/></top><bottom style="double"><color rgb="FF1F2A37"/></bottom><diagonal/></border>';
        $xf = fn ($num, $font, $fill, $border) => "<xf numFmtId=\"$num\" fontId=\"$font\" fillId=\"$fill\" borderId=\"$border\" xfId=\"0\" applyNumberFormat=\"1\" applyFont=\"1\" applyFill=\"1\" applyBorder=\"1\"/>";
        $xfs = $xf(0, 0, 0, 0)          // 0 normal
            . $xf(0, 1, 2, 0)           // 1 header
            . $xf(0, 2, 0, 0)           // 2 title
            . $xf(0, 3, 0, 0)           // 3 subtitle
            . $xf(0, 4, 3, 1)           // 4 total
            . $xf(0, 5, 0, 0)           // 5 section
            . $xf(0, 4, 4, 0)           // 6 group (control break)
            . $xf(9, 0, 0, 0)           // 7 percent
            . $xf(9, 4, 3, 1)           // 8 percent total
            . $xf(164, 0, 0, 0)         // 9 0.0
            . $xf(164, 4, 3, 1)         // 10 0.0 total
            . $xf(9, 4, 4, 0)           // 11 percent group
            . $xf(164, 4, 4, 0);        // 12 0.0 group

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<numFmts count="1"><numFmt numFmtId="164" formatCode="0.0"/></numFmts>'
            . "<fonts count=\"6\">$fonts</fonts><fills count=\"5\">$fills</fills><borders count=\"2\">$borders</borders>"
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . "<cellXfs count=\"13\">$xfs</cellXfs>"
            . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            . '</styleSheet>';
    }

    private static function column(int $index): string
    {
        $name = '';
        for ($n = $index + 1; $n > 0; $n = intdiv($n - 1, 26)) {
            $name = chr(65 + ($n - 1) % 26) . $name;
        }

        return $name;
    }

    private function esc(string $s): string
    {
        $s = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $s);

        return htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
