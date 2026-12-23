<?php

namespace App\Support;

/**
 * A small PDF writer in plain PHP (no packages to install), used for the
 * downloadable screening and NGO reports. A4 portrait, the built-in Helvetica
 * fonts, text, lines, filled boxes, tables and automatic page breaks.
 *
 * Text is converted to Windows-1252, so letters outside it (e.g. Chinese) are
 * shown as "?" – names in Malay and English print normally.
 */
class SimplePdf
{
    public const W = 595.28;   // A4 width in points
    public const H = 841.89;   // A4 height in points
    public const MARGIN = 48;

    private const WIDTHS = [278,278,355,556,556,889,667,191,333,333,389,584,278,333,278,278,556,556,556,556,556,556,556,556,556,556,278,278,584,584,584,556,1015,667,667,722,722,667,611,778,722,278,500,667,556,833,722,778,667,778,722,667,611,722,667,944,667,667,611,278,278,278,469,556,333,556,556,500,556,556,278,556,556,222,222,500,222,833,556,556,556,556,333,500,278,556,500,722,500,500,500,334,260,334,584];
    private const WIDTHS_BOLD = [278,333,474,556,556,889,722,238,333,333,389,584,278,333,278,278,556,556,556,556,556,556,556,556,556,556,333,333,584,584,584,611,975,722,722,722,722,667,611,778,722,278,556,722,611,833,722,778,667,778,722,667,611,722,667,944,667,667,611,333,278,333,584,556,333,556,611,556,611,556,333,611,611,278,278,556,278,889,611,611,611,611,389,556,333,611,556,778,556,556,500,389,280,389,584];

    /** @var string[] page content streams */
    private array $pages = [];
    private int $page = -1;
    private float $y = 0;
    private string $title;
    private string $footer;

    public function __construct(string $title = 'Report', string $footer = '')
    {
        $this->title = $title;
        $this->footer = $footer;
        $this->addPage();
    }

    // ------------------------------------------------------------ page flow

    public function addPage(): void
    {
        $this->pages[] = '';
        $this->page = count($this->pages) - 1;
        $this->y = self::MARGIN;
    }

    /** Current distance from the top of the page, in points. */
    public function getY(): float
    {
        return $this->y;
    }

    public function setY(float $y): void
    {
        $this->y = $y;
    }

    public function moveDown(float $points): void
    {
        $this->y += $points;
    }

    /** Starts a new page if fewer than $points are left above the bottom margin. */
    public function ensureSpace(float $points): void
    {
        if ($this->y + $points > self::H - self::MARGIN - 20) {
            $this->addPage();
        }
    }

    // ------------------------------------------------------------ drawing

    /** Writes one line of text with its top-left corner at ($x, $y-from-top). */
    public function text(float $x, float $y, string $text, float $size = 10, bool $bold = false, array $rgb = [0.12, 0.16, 0.22]): void
    {
        $font = $bold ? 'F2' : 'F1';
        $baseline = self::H - $y - $size * 0.8;
        $this->out(sprintf("BT %s rg /%s %.2F Tf %.2F %.2F Td (%s) Tj ET",
            $this->rgb($rgb), $font, $size, $x, $baseline, $this->escape($this->encode($text))));
    }

    public function line(float $x1, float $y1, float $x2, float $y2, array $rgb = [0.85, 0.88, 0.92], float $width = 0.8): void
    {
        $this->out(sprintf("%s RG %.2F w %.2F %.2F m %.2F %.2F l S",
            $this->rgb($rgb), $width, $x1, self::H - $y1, $x2, self::H - $y2));
    }

    public function rect(float $x, float $y, float $w, float $h, array $fill): void
    {
        $this->out(sprintf("%s rg %.2F %.2F %.2F %.2F re f", $this->rgb($fill), $x, self::H - $y - $h, $w, $h));
    }

    /** Width of a string in points. */
    public function textWidth(string $text, float $size = 10, bool $bold = false): float
    {
        $table = $bold ? self::WIDTHS_BOLD : self::WIDTHS;
        $sum = 0;
        foreach (str_split($this->encode($text)) as $ch) {
            $o = ord($ch);
            $sum += ($o >= 32 && $o <= 126) ? $table[$o - 32] : 556;
        }

        return $sum * $size / 1000;
    }

    /** Splits text into lines that fit $width. */
    public function wrap(string $text, float $width, float $size = 10, bool $bold = false): array
    {
        $lines = [];
        foreach (preg_split('/\R/', $text) as $paragraph) {
            $line = '';
            foreach (preg_split('/\s+/', trim($paragraph)) as $word) {
                $try = $line === '' ? $word : $line . ' ' . $word;
                if ($line !== '' && $this->textWidth($try, $size, $bold) > $width) {
                    $lines[] = $line;
                    $line = $word;
                } else {
                    $line = $try;
                }
            }
            $lines[] = $line;
        }

        return $lines;
    }

    /** A wrapped paragraph at the current position; moves the cursor down. */
    public function paragraph(string $text, float $size = 10, bool $bold = false, array $rgb = [0.12, 0.16, 0.22], ?float $x = null, ?float $width = null): void
    {
        $x ??= self::MARGIN;
        $width ??= self::W - 2 * self::MARGIN - ($x - self::MARGIN);
        foreach ($this->wrap($text, $width, $size, $bold) as $line) {
            $this->ensureSpace($size * 1.4);
            $this->text($x, $this->y, $line, $size, $bold, $rgb);
            $this->y += $size * 1.4;
        }
    }

    /** A section heading with a rule underneath. */
    public function heading(string $text, float $size = 13): void
    {
        $this->ensureSpace($size * 3 + 70);   // keep the heading with the start of its content
        $this->y += 6;
        $this->text(self::MARGIN, $this->y, $text, $size, true, [0.118, 0.306, 0.612]);
        $this->y += $size * 1.5;
        $this->line(self::MARGIN, $this->y, self::W - self::MARGIN, $this->y, [0.118, 0.306, 0.612], 1);
        $this->y += 8;
    }

    /** Label: value rows in two columns. */
    public function keyValues(array $rows, float $labelWidth = 150): void
    {
        foreach ($rows as $label => $value) {
            $lines = $this->wrap((string) $value, self::W - 2 * self::MARGIN - $labelWidth, 10);
            $this->ensureSpace(14 * count($lines) + 4);
            $this->text(self::MARGIN, $this->y, (string) $label, 10, true, [0.29, 0.33, 0.39]);
            foreach ($lines as $i => $line) {
                $this->text(self::MARGIN + $labelWidth, $this->y + $i * 14, $line, 10);
            }
            $this->y += 14 * count($lines) + 4;
        }
    }

    /**
     * A table with a shaded header row. $widths are fractions of the page width
     * (summing to 1). Long cells wrap; rows never split across pages.
     * $rowColors may give a fill colour per row index.
     */
    /**
     * $rowColors / $boldRows are keyed by row index (bold = group footers, totals, control-break headings).
     * A row given as ['__span' => 'text'] is one cell across the full table width.
     */
    public function table(array $header, array $rows, array $widths, array $rowColors = [], array $boldRows = []): void
    {
        $total = self::W - 2 * self::MARGIN;
        $cols = array_map(fn ($f) => $f * $total, $widths);
        $pad = 5;
        $size = 9;

        $drawHeader = function () use ($header, $cols, $pad) {
            $this->rect(self::MARGIN, $this->y, array_sum($cols), 20, [0.93, 0.95, 0.98]);
            $x = self::MARGIN;
            foreach ($header as $i => $cell) {
                $this->text($x + $pad, $this->y + 6, (string) $cell, 8.5, true, [0.29, 0.33, 0.39]);
                $x += $cols[$i];
            }
            $this->y += 20;
        };

        $this->ensureSpace(44);
        $drawHeader();

        foreach ($rows as $r => $row) {
            $wrapped = [];
            $height = 0;
            $span = is_array($row) && array_key_exists('__span', $row);
            $cells = $span ? [(string) $row['__span']] : array_values($row);
            foreach ($cells as $i => $cell) {
                $width = $span ? array_sum($cols) : $cols[$i];
                $wrapped[$i] = $this->wrap((string) $cell, $width - 2 * $pad, $size);
                $height = max($height, count($wrapped[$i]) * 12 + 8);
            }
            if ($this->y + $height > self::H - self::MARGIN - 20) {
                $this->addPage();
                $drawHeader();
            }
            if (isset($rowColors[$r])) {
                $this->rect(self::MARGIN, $this->y, array_sum($cols), $height, $rowColors[$r]);
            }
            $x = self::MARGIN;
            foreach ($wrapped as $i => $lines) {
                foreach ($lines as $l => $line) {
                    $this->text($x + $pad, $this->y + 5 + $l * 12, $line, $size, isset($boldRows[$r]));
                }
                $x += $cols[$i];
            }
            $this->y += $height;
            $this->line(self::MARGIN, $this->y, self::MARGIN + array_sum($cols), $this->y);
        }
        $this->y += 10;
    }

    // ------------------------------------------------------------ output

    /** The finished PDF file as a string. */
    public function output(): string
    {
        $count = count($this->pages);
        $objects = [];
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $kids = [];
        $next = 5;
        $pageObjects = [];
        foreach ($this->pages as $i => $content) {
            $content .= $this->footerStream($i + 1, $count);
            $pageId = $next++;
            $contentId = $next++;
            $kids[] = "$pageId 0 R";
            $pageObjects[$pageId] = sprintf('<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.2F %.2F] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents %d 0 R >>',
                self::W, self::H, $contentId);
            $stream = gzcompress($content);
            $pageObjects[$contentId] = "<< /Length " . strlen($stream) . " /Filter /FlateDecode >>\nstream\n" . $stream . "\nendstream";
        }
        $objects[2] = '<< /Type /Pages /Kids [' . implode(' ', $kids) . "] /Count $count >>";
        $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';
        $objects += $pageObjects;
        $infoId = $next;
        $objects[$infoId] = sprintf('<< /Title (%s) /Producer (AESSS) /CreationDate (D:%s) >>',
            $this->escape($this->encode($this->title)), date('YmdHis'));
        ksort($objects);

        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [];
        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= "$id 0 obj\n$body\nendobj\n";
        }
        $xref = strlen($pdf);
        $max = max(array_keys($objects));
        $pdf .= "xref\n0 " . ($max + 1) . "\n0000000000 65535 f \n";
        for ($id = 1; $id <= $max; $id++) {
            $pdf .= isset($offsets[$id]) ? sprintf("%010d 00000 n \n", $offsets[$id]) : "0000000000 65535 f \n";
        }
        $pdf .= "trailer\n<< /Size " . ($max + 1) . " /Root 1 0 R /Info $infoId 0 R >>\nstartxref\n$xref\n%%EOF\n";

        return $pdf;
    }

    // ------------------------------------------------------------ helpers

    private function footerStream(int $page, int $count): string
    {
        $left = $this->escape($this->encode($this->footer));
        $right = "Page $page of $count";
        $rw = $this->textWidth($right, 8);

        return sprintf("\n0.85 0.88 0.92 RG 0.6 w %.2F 34 m %.2F 34 l S\n", self::MARGIN, self::W - self::MARGIN)
            . sprintf("BT 0.5 0.55 0.6 rg /F1 8 Tf %.2F 20 Td (%s) Tj ET\n", self::MARGIN, $left)
            . sprintf("BT 0.5 0.55 0.6 rg /F1 8 Tf %.2F 20 Td (%s) Tj ET\n", self::W - self::MARGIN - $rw, $right);
    }

    private function out(string $op): void
    {
        $this->pages[$this->page] .= $op . "\n";
    }

    private function rgb(array $c): string
    {
        return sprintf('%.3F %.3F %.3F', $c[0], $c[1], $c[2]);
    }

    private function encode(string $text): string
    {
        $text = strtr($text, ['–' => '-', '—' => '-', '·' => '-', '’' => "'", '‘' => "'", '“' => '"', '”' => '"', '•' => '-', '…' => '...']);
        $converted = @iconv('UTF-8', 'Windows-1252//TRANSLIT', $text);

        return $converted === false ? preg_replace('/[^\x20-\x7E]/', '?', $text) : $converted;
    }

    private function escape(string $text): string
    {
        return str_replace(['\\', '(', ')', "\r", "\n"], ['\\\\', '\\(', '\\)', '', ' '], $text);
    }
}
