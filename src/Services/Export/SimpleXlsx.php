<?php

namespace MiningManager\Services\Export;

/**
 * Writes one sheet as an .xlsx file.
 *
 * A CSV opens in Excel only where the list separator is a comma, which is
 * not the case in much of Europe, and Excel guesses each column's type. An
 * .xlsx carries its own types, so ISK stays a number to sort and sum. This
 * covers what an export needs, a bold frozen header, a filter, number and
 * text cells, rather than pulling in a spreadsheet library for it.
 */
class SimpleXlsx
{
    /** Text, left as it is. */
    public const TEXT = 'text';

    /** A whole number, shown with thousands separators. */
    public const NUMBER = 'number';

    /** A number with one decimal place. */
    public const DECIMAL = 'decimal';

    public static function available(): bool
    {
        return class_exists(\ZipArchive::class);
    }

    /**
     * @param array<int, array{title: string, type?: string, width?: int}> $columns
     * @param array<int, array<int, mixed>> $rows cells in column order; null leaves a cell empty
     * @return string the path of the file written, in the system temp folder
     */
    public static function write(string $sheetName, array $columns, array $rows): string
    {
        $path = tempnam(sys_get_temp_dir(), 'mm-xlsx-');
        if ($path === false) {
            throw new \RuntimeException('Could not create a temporary file for the spreadsheet.');
        }

        $zip = new \ZipArchive();
        if ($zip->open($path, \ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('Could not open the spreadsheet for writing.');
        }

        $zip->addFromString('[Content_Types].xml', self::contentTypes());
        $zip->addFromString('_rels/.rels', self::rootRels());
        $zip->addFromString('xl/workbook.xml', self::workbook($sheetName));
        $zip->addFromString('xl/_rels/workbook.xml.rels', self::workbookRels());
        $zip->addFromString('xl/styles.xml', self::styles());
        $zip->addFromString('xl/worksheets/sheet1.xml', self::sheet($columns, $rows));
        $zip->close();

        return $path;
    }

    /** A1-style letters for a 0-based column index. */
    public static function column(int $index): string
    {
        $letters = '';
        for ($n = $index + 1; $n > 0; $n = intdiv($n - 1, 26)) {
            $letters = chr(65 + (($n - 1) % 26)) . $letters;
        }

        return $letters;
    }

    protected static function sheet(array $columns, array $rows): string
    {
        $last = self::column(max(0, count($columns) - 1));
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
            . '<cols>';

        foreach ($columns as $i => $column) {
            $width = (int) ($column['width'] ?? 16);
            $xml .= '<col min="' . ($i + 1) . '" max="' . ($i + 1) . '" width="' . $width . '" customWidth="1"/>';
        }

        $xml .= '</cols><sheetData><row r="1">';
        foreach ($columns as $i => $column) {
            $xml .= self::textCell(self::column($i) . '1', (string) $column['title'], 1);
        }
        $xml .= '</row>';

        foreach (array_values($rows) as $r => $cells) {
            $line = $r + 2;
            $xml .= '<row r="' . $line . '">';
            foreach ($columns as $i => $column) {
                $value = $cells[$i] ?? null;
                if ($value === null || $value === '') {
                    continue;
                }

                $ref = self::column($i) . $line;
                $type = $column['type'] ?? self::TEXT;

                if ($type !== self::TEXT && is_numeric($value) && is_finite((float) $value)) {
                    $number = $type === self::DECIMAL ? round((float) $value, 1) : round((float) $value);
                    $xml .= '<c r="' . $ref . '" s="' . ($type === self::DECIMAL ? 3 : 2) . '"><v>' . self::number($number) . '</v></c>';
                } else {
                    $xml .= self::textCell($ref, (string) $value, 0);
                }
            }
            $xml .= '</row>';
        }

        $xml .= '</sheetData>';
        if ($columns) {
            $xml .= '<autoFilter ref="A1:' . $last . (count($rows) + 1) . '"/>';
        }

        return $xml . '</worksheet>';
    }

    protected static function textCell(string $ref, string $text, int $style): string
    {
        return '<c r="' . $ref . '" t="inlineStr"' . ($style ? ' s="' . $style . '"' : '') . '>'
            . '<is><t xml:space="preserve">' . self::escape($text) . '</t></is></c>';
    }

    protected static function escape(string $text): string
    {
        // XML 1.0 refuses most control characters outright, and one in a
        // structure name would leave Excel unable to open the file.
        $text = preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', $text) ?? '';

        return htmlspecialchars($text, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    protected static function number(float $value): string
    {
        $text = rtrim(rtrim(sprintf('%.6F', $value), '0'), '.');

        return $text === '-0' || $text === '' ? '0' : $text;
    }

    protected static function contentTypes(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '</Types>';
    }

    protected static function rootRels(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';
    }

    protected static function workbook(string $sheetName): string
    {
        // Excel refuses a sheet name over 31 characters or holding any of these.
        $name = mb_substr(str_replace(['\\', '/', '?', '*', '[', ']', ':'], ' ', $sheetName), 0, 31) ?: 'Sheet1';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets><sheet name="' . self::escape($name) . '" sheetId="1" r:id="rId1"/></sheets>'
            . '</workbook>';
    }

    protected static function workbookRels(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>';
    }

    protected static function styles(): string
    {
        // Cell styles: 0 plain, 1 bold header, 2 whole number with thousands
        // separators (built-in format 3), 3 one decimal place (format 164).
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<numFmts count="1"><numFmt numFmtId="164" formatCode="0.0"/></numFmts>'
            . '<fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts>'
            . '<fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills>'
            . '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="4">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            . '<xf numFmtId="3" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'
            . '<xf numFmtId="164" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'
            . '</cellXfs>'
            . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            . '</styleSheet>';
    }
}
