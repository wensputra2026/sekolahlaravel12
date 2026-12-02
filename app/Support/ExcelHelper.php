<?php

namespace App\Support;

use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use ZipArchive;

class ExcelHelper
{
    /**
     * Generate a genuine OOXML Microsoft Excel (.xlsx) file and stream as download.
     *
     * @param  string       $filename    Target filename (auto-ensures .xlsx extension)
     * @param  array        $headers     Header labels for the table
     * @param  iterable     $rows        Row arrays (each row is an indexed list of cell values)
     * @param  string|null  $sheetName   Worksheet tab title (max 31 chars)
     * @param  string|null  $reportTitle Optional title banner row above the table
     */
    public static function download(
        string $filename,
        array $headers,
        iterable $rows,
        ?string $sheetName = 'Data',
        ?string $reportTitle = null,
        array $kopLines = []
    ): BinaryFileResponse {
        $filename = preg_replace('/\.(csv|xls|xlsx)$/i', '', $filename) . '.xlsx';
        $tmpPath = self::buildXlsxFile($headers, $rows, $sheetName, $reportTitle, $kopLines);

        return response()
            ->download($tmpPath, $filename, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])
            ->deleteFileAfterSend(true);
    }

    /**
     * Build a genuine .xlsx OOXML ZIP archive at a temporary path and return its path.
     */
    public static function buildXlsxFile(
        array $headers,
        iterable $rows,
        ?string $sheetName = 'Data',
        ?string $reportTitle = null,
        array $kopLines = []
    ): string {
        $safeSheet = preg_replace('/[\\\\\/\?\*\[\]\:]/', '', (string) ($sheetName ?: 'Data'));
        $safeSheet = mb_substr(trim($safeSheet) ?: 'Data', 0, 31);

        $dataRows = [];
        foreach ($rows as $r) {
            $dataRows[] = array_values(is_array($r) ? $r : (array) $r);
        }

        $colCount = max(count($headers), 1);
        $colWidths = array_fill(0, $colCount, 12);
        foreach ($headers as $ci => $h) {
            $colWidths[$ci] = max($colWidths[$ci] ?? 12, mb_strlen((string) $h) + 5);
        }
        foreach ($dataRows as $r) {
            foreach ($r as $ci => $v) {
                $len = mb_strlen((string) ($v ?? ''));
                $colWidths[$ci] = min(48, max($colWidths[$ci] ?? 12, $len + 4));
            }
        }

        // Build worksheet XML
        $sheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $sheetXml .= '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">';

        // Column widths
        $sheetXml .= '<cols>';
        foreach ($colWidths as $ci => $w) {
            $colNum = $ci + 1;
            $sheetXml .= '<col min="' . $colNum . '" max="' . $colNum . '" width="' . number_format((float) $w, 2, '.', '') . '" customWidth="1"/>';
        }
        $sheetXml .= '</cols>';

        $sheetXml .= '<sheetData>';
        $rowIndex = 1;
        $mergeRefs = [];
        $lastCol = self::colLetter($colCount - 1);

        // Optional Kop Sekolah header lines
        if (!empty($kopLines)) {
            foreach ($kopLines as $ki => $line) {
                $styleId = $ki === 0 ? 3 : 4;
                $ht = $ki === 0 ? 24 : 18;
                $sheetXml .= '<row r="' . $rowIndex . '" ht="' . $ht . '" customHeight="1">'
                    . self::cellXml(0, $rowIndex, (string) $line, $styleId)
                    . '</row>';
                if ($colCount > 1) {
                    $mergeRefs[] = 'A' . $rowIndex . ':' . $lastCol . $rowIndex;
                }
                $rowIndex++;
            }
            $rowIndex++; // blank spacer row after kop
        }

        // Optional Report Title + Indonesian print date banner
        if (!empty($reportTitle)) {
            $sheetXml .= '<row r="' . $rowIndex . '" ht="24" customHeight="1">'
                . self::cellXml(0, $rowIndex, $reportTitle, 3)
                . '</row>';
            if ($colCount > 1) {
                $mergeRefs[] = 'A' . $rowIndex . ':' . $lastCol . $rowIndex;
            }
            $rowIndex++;

            $printed = function_exists('formatTanggalIndonesia') ? 'Dicetak: ' . formatTanggalIndonesia() : 'Dicetak: ' . date('Y-m-d');
            $sheetXml .= '<row r="' . $rowIndex . '" ht="18" customHeight="1">'
                . self::cellXml(0, $rowIndex, $printed, 4)
                . '</row>';
            if ($colCount > 1) {
                $mergeRefs[] = 'A' . $rowIndex . ':' . $lastCol . $rowIndex;
            }
            $rowIndex++;
            $rowIndex++; // blank spacer row
        }

        // Header row (style 1: TailAdmin Brand Blue fill + bold white text + border)
        $sheetXml .= '<row r="' . $rowIndex . '" ht="24" customHeight="1">';
        foreach (array_values($headers) as $ci => $h) {
            $sheetXml .= self::cellXml($ci, $rowIndex, (string) $h, 1, true);
        }
        $sheetXml .= '</row>';
        $rowIndex++;

        // Data rows (style 2: thin border + wrapped text; style 5: zebra tint)
        foreach ($dataRows as $ri => $r) {
            $style = ($ri % 2 === 1) ? 5 : 2;
            $sheetXml .= '<row r="' . $rowIndex . '">';
            for ($ci = 0; $ci < $colCount; $ci++) {
                $val = $r[$ci] ?? '';
                $sheetXml .= self::cellXml($ci, $rowIndex, $val, $style);
            }
            $sheetXml .= '</row>';
            $rowIndex++;
        }

        $sheetXml .= '</sheetData>';

        if (!empty($mergeRefs)) {
            $sheetXml .= '<mergeCells count="' . count($mergeRefs) . '">';
            foreach ($mergeRefs as $ref) {
                $sheetXml .= '<mergeCell ref="' . $ref . '"/>';
            }
            $sheetXml .= '</mergeCells>';
        }

        $sheetXml .= '</worksheet>';

        $contentTypesXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '</Types>';

        $relsXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';

        $workbookXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets><sheet name="' . self::xmlEscape($safeSheet) . '" sheetId="1" r:id="rId1"/></sheets>'
            . '</workbook>';

        $workbookRelsXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>';

        // Styles:
        // 0 = default
        // 1 = table header (bold white on #465FFF, thin borders, center-v)
        // 2 = normal data cell (thin borders)
        // 3 = title banner (14pt bold dark navy)
        // 4 = subtitle/date (9pt italic gray)
        // 5 = zebra data cell (light #F8FAFC fill + thin borders)
        $stylesXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="4">'
            . '<font><sz val="10"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="14"/><color rgb="FF101828"/><name val="Calibri"/></font>'
            . '<font><i/><sz val="9"/><color rgb="FF667085"/><name val="Calibri"/></font>'
            . '</fonts>'
            . '<fills count="4">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF465FFF"/><bgColor indexed="64"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFF8FAFC"/><bgColor indexed="64"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="2">'
            . '<border><left/><right/><top/><bottom/><diagonal/></border>'
            . '<border>'
            . '<left style="thin"><color rgb="FFD0D5DD"/></left>'
            . '<right style="thin"><color rgb="FFD0D5DD"/></right>'
            . '<top style="thin"><color rgb="FFD0D5DD"/></top>'
            . '<bottom style="thin"><color rgb="FFD0D5DD"/></bottom>'
            . '<diagonal/>'
            . '</border>'
            . '</borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="6">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf>'
            . '<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="3" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="3" borderId="1" xfId="0" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf>'
            . '</cellXfs>'
            . '</styleSheet>';

        $tmpDir = storage_path('app/tmp_excel');
        if (!is_dir($tmpDir)) {
            mkdir($tmpDir, 0755, true);
        }
        $tmpPath = $tmpDir . DIRECTORY_SEPARATOR . 'export_' . Str::random(12) . '.xlsx';

        $zip = new ZipArchive();
        if ($zip->open($tmpPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('Gagal membuat arsip file Excel (.xlsx).');
        }
        $zip->addFromString('[Content_Types].xml', $contentTypesXml);
        $zip->addFromString('_rels/.rels', $relsXml);
        $zip->addFromString('xl/workbook.xml', $workbookXml);
        $zip->addFromString('xl/_rels/workbook.xml.rels', $workbookRelsXml);
        $zip->addFromString('xl/styles.xml', $stylesXml);
        $zip->addFromString('xl/worksheets/sheet1.xml', $sheetXml);
        $zip->close();

        return $tmpPath;
    }

    /**
     * Read available worksheet names from an uploaded .xlsx or SpreadsheetML .xls file.
     *
     * @return array<int, string>
     */
    public static function readSheetNames(string $filePath, ?string $extension = null): array
    {
        $ext = strtolower($extension ?: pathinfo($filePath, PATHINFO_EXTENSION));
        if ($ext === 'xlsx') {
            $zip = new ZipArchive();
            if ($zip->open($filePath) !== true) {
                return [];
            }
            $names = [];
            $wbXml = $zip->getFromName('xl/workbook.xml');
            if ($wbXml !== false) {
                $wb = @simplexml_load_string($wbXml);
                foreach ($wb->sheets->sheet ?? [] as $s) {
                    $names[] = (string) $s['name'];
                }
            }
            $zip->close();
            return $names;
        }

        $head = @file_get_contents($filePath, false, null, 0, 512) ?: '';
        if (str_contains($head, 'urn:schemas-microsoft-com:office:spreadsheet') || str_contains($head, '<Workbook')) {
            $raw = @file_get_contents($filePath) ?: '';
            if (preg_match_all('/<Worksheet\b[^>]*ss:Name="([^"]+)"/i', $raw, $m)) {
                return $m[1];
            }
        }

        return ['Sheet1'];
    }

    /**
     * Read rows from an uploaded .xlsx, SpreadsheetML .xls, HTML .xls, or .csv file into a 2D array of strings.
     *
     * @return array<int, array<int, string>>
     */
    public static function readRows(string $filePath, ?string $extension = null, ?string $sheetName = null): array
    {
        $ext = strtolower($extension ?: pathinfo($filePath, PATHINFO_EXTENSION));

        // Inspect magic bytes in case .xls is actually OOXML ZIP, SpreadsheetML XML, or HTML table
        $head = @file_get_contents($filePath, false, null, 0, 512) ?: '';
        if ($ext === 'xlsx' || str_starts_with($head, "PK\x03\x04")) {
            return self::readXlsx($filePath, $sheetName);
        }

        if (str_contains($head, 'urn:schemas-microsoft-com:office:spreadsheet') || str_contains($head, '<Workbook')) {
            return self::readSpreadsheetMl($filePath, $sheetName);
        }

        if (stripos($head, '<html') !== false || stripos($head, '<table') !== false) {
            return self::readHtmlTable($filePath);
        }

        // Fallback: CSV / TXT (supports both comma and semicolon delimiters)
        $lines = @file($filePath, FILE_IGNORE_NEW_LINES);
        if (!$lines) {
            return [];
        }
        $first = ltrim((string) ($lines[0] ?? ''), "\xEF\xBB\xBF");
        $delimiter = (substr_count($first, ';') > substr_count($first, ',')) ? ';' : ',';
        $rows = [];
        foreach ($lines as $i => $line) {
            if ($i === 0) {
                $line = ltrim($line, "\xEF\xBB\xBF");
            }
            if (trim($line) === '') {
                continue;
            }
            $rows[] = array_map(fn ($v) => trim((string) $v), str_getcsv($line, $delimiter));
        }

        return $rows;
    }

    /**
     * Parse SpreadsheetML 2003 XML (.xls exported by classic Dapodik) with tolerant tag parsing.
     *
     * @return array<int, array<int, string>>
     */
    private static function readSpreadsheetMl(string $filePath, ?string $sheetName = null): array
    {
        $raw = @file_get_contents($filePath);
        if ($raw === false || $raw === '') {
            return [];
        }

        $targetBody = $raw;
        $wsParts = explode('<Worksheet', $raw);
        if (count($wsParts) > 1) {
            array_shift($wsParts);
            $targetBody = $wsParts[0];
            if ($sheetName !== null && $sheetName !== '') {
                $want = mb_strtolower(trim($sheetName));
                foreach ($wsParts as $part) {
                    $gtPos = strpos($part, '>');
                    $attrs = $gtPos !== false ? substr($part, 0, $gtPos) : '';
                    if (preg_match('/ss:Name="([^"]+)"/i', $attrs, $nm) && mb_strtolower(trim($nm[1])) === $want) {
                        $targetBody = $part;
                        break;
                    }
                }
            }
        }

        $chunks = explode('<Row', $targetBody);
        if (count($chunks) <= 1) {
            return [];
        }
        array_shift($chunks);

        $rows = [];
        foreach ($chunks as $chunk) {
            $endRow = strpos($chunk, '</Row>');
            if ($endRow === false) {
                continue;
            }
            $rowXml = substr($chunk, 0, $endRow);
            $cellChunks = explode('<Cell', $rowXml);
            array_shift($cellChunks);

            $rowData = [];
            $colIdx = 0;
            $maxCol = -1;
            foreach ($cellChunks as $cChunk) {
                $gtPos = strpos($cChunk, '>');
                if ($gtPos === false) {
                    continue;
                }
                $cAttrs = substr($cChunk, 0, $gtPos);
                $cBody = substr($cChunk, $gtPos + 1);
                if (str_contains($cAttrs, 'ss:Index="')) {
                    if (preg_match('/ss:Index="(\d+)"/i', $cAttrs, $im)) {
                        $colIdx = ((int) $im[1]) - 1;
                    }
                }
                $val = '';
                $dStart = stripos($cBody, '<Data');
                if ($dStart !== false) {
                    $dGt = strpos($cBody, '>', $dStart);
                    $dEnd = stripos($cBody, '</Data>', $dGt ?: $dStart);
                    if ($dGt !== false && $dEnd !== false) {
                        $inner = substr($cBody, $dGt + 1, $dEnd - $dGt - 1);
                        $val = trim(html_entity_decode(strip_tags($inner), ENT_QUOTES | ENT_XML1, 'UTF-8'));
                    }
                }
                $rowData[$colIdx] = $val;
                if ($colIdx > $maxCol) {
                    $maxCol = $colIdx;
                }
                $mergeAcross = 0;
                if (str_contains($cAttrs, 'ss:MergeAcross="') && preg_match('/ss:MergeAcross="(\d+)"/i', $cAttrs, $mm)) {
                    $mergeAcross = (int) $mm[1];
                }
                $colIdx += 1 + $mergeAcross;
            }
            if ($maxCol >= 0) {
                $normalized = [];
                for ($c = 0; $c <= $maxCol; $c++) {
                    $normalized[] = $rowData[$c] ?? '';
                }
                $rows[] = $normalized;
            }
        }

        return $rows;
    }

    /**
     * Parse HTML-table .xls export into rows.
     *
     * @return array<int, array<int, string>>
     */
    private static function readHtmlTable(string $filePath): array
    {
        $raw = @file_get_contents($filePath);
        if (!$raw || !preg_match_all('/<tr[^>]*>(.*?)<\/tr>/is', $raw, $trMatches)) {
            return [];
        }
        $rows = [];
        foreach ($trMatches[1] as $tr) {
            preg_match_all('/<t[dh][^>]*>(.*?)<\/t[dh]>/is', $tr, $tdMatches);
            $cells = array_map(
                fn ($x) => trim(html_entity_decode(strip_tags((string) $x), ENT_QUOTES, 'UTF-8')),
                $tdMatches[1]
            );
            if ($cells !== []) {
                $rows[] = $cells;
            }
        }
        return $rows;
    }

    /**
     * Parse a worksheet (by sheet name or defaults to sheet 1) from a genuine .xlsx OOXML archive.
     *
     * @return array<int, array<int, string>>
     */
    private static function readXlsx(string $filePath, ?string $sheetName = null): array
    {
        $zip = new ZipArchive();
        if ($zip->open($filePath) !== true) {
            return [];
        }

        // Read shared strings table if present
        $sharedStrings = [];
        $ssXml = $zip->getFromName('xl/sharedStrings.xml');
        if ($ssXml !== false) {
            $ss = @simplexml_load_string($ssXml);
            if ($ss) {
                foreach ($ss->si as $si) {
                    if (isset($si->t)) {
                        $sharedStrings[] = (string) $si->t;
                    } else {
                        $text = '';
                        foreach ($si->r as $run) {
                            $text .= (string) ($run->t ?? '');
                        }
                        $sharedStrings[] = $text;
                    }
                }
            }
        }

        // Resolve requested worksheet path via workbook.xml + workbook.xml.rels
        $targetXmlPath = null;
        if ($sheetName !== null && $sheetName !== '') {
            $wbRaw = $zip->getFromName('xl/workbook.xml');
            $relRaw = $zip->getFromName('xl/_rels/workbook.xml.rels');
            $rels = [];
            if ($relRaw !== false) {
                $relXml = @simplexml_load_string($relRaw);
                foreach ($relXml->Relationship ?? [] as $r) {
                    $rels[(string) $r['Id']] = (string) $r['Target'];
                }
            }
            if ($wbRaw !== false) {
                $wbXml = @simplexml_load_string($wbRaw);
                $nsR = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
                $want = mb_strtolower(trim($sheetName));
                foreach ($wbXml->sheets->sheet ?? [] as $s) {
                    if (mb_strtolower(trim((string) $s['name'])) === $want) {
                        $rid = (string) $s->attributes($nsR)['id'];
                        $target = $rels[$rid] ?? ('worksheets/sheet' . (string) $s['sheetId'] . '.xml');
                        $targetXmlPath = str_starts_with($target, 'xl/') ? $target : 'xl/' . ltrim($target, '/');
                        break;
                    }
                }
            }
        }

        $sheetXml = $targetXmlPath ? $zip->getFromName($targetXmlPath) : false;
        if ($sheetXml === false && $sheetName === null) {
            $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
            if ($sheetXml === false) {
                for ($i = 0; $i < $zip->numFiles; $i++) {
                    $name = $zip->getNameIndex($i);
                    if (preg_match('#^xl/worksheets/sheet\d+\.xml$#i', $name)) {
                        $sheetXml = $zip->getFromIndex($i);
                        break;
                    }
                }
            }
        }
        $zip->close();

        if ($sheetXml === false) {
            return [];
        }

        $xml = @simplexml_load_string($sheetXml);
        if (!$xml || !isset($xml->sheetData)) {
            return [];
        }

        $rows = [];
        foreach ($xml->sheetData->row as $rowNode) {
            $rowData = [];
            $maxCol = -1;
            foreach ($rowNode->c as $cell) {
                $ref = (string) $cell['r'];
                $colIdx = $ref !== '' ? self::colIndexFromRef($ref) : ($maxCol + 1);
                $type = (string) $cell['t'];
                $val = '';
                if ($type === 's') {
                    $idx = (int) ($cell->v ?? 0);
                    $val = $sharedStrings[$idx] ?? '';
                } elseif ($type === 'inlineStr') {
                    $val = (string) ($cell->is->t ?? '');
                } else {
                    $val = (string) ($cell->v ?? '');
                }
                $rowData[$colIdx] = trim($val);
                if ($colIdx > $maxCol) {
                    $maxCol = $colIdx;
                }
            }
            if ($maxCol >= 0) {
                $normalized = [];
                for ($c = 0; $c <= $maxCol; $c++) {
                    $normalized[] = $rowData[$c] ?? '';
                }
                $rows[] = $normalized;
            }
        }

        return $rows;
    }

    private static function cellXml(int $colIndex, int $rowNumber, mixed $value, int $styleIndex, bool $forceString = false): string
    {
        $ref = self::colLetter($colIndex) . $rowNumber;
        if ($value === null || $value === '') {
            return '<c r="' . $ref . '" s="' . $styleIndex . '"/>';
        }

        // Keep long IDs (NIP/NISN/phone/leading zeros) strictly as strings so Excel never mangles them!
        $strVal = (string) $value;
        $isPureNumber = !$forceString
            && (is_int($value) || is_float($value) || preg_match('/^-?(0|[1-9]\d{0,9})(\.\d+)?$/', $strVal));

        if ($isPureNumber) {
            return '<c r="' . $ref . '" s="' . $styleIndex . '"><v>' . $strVal . '</v></c>';
        }

        return '<c r="' . $ref . '" s="' . $styleIndex . '" t="inlineStr"><is><t xml:space="preserve">'
            . self::xmlEscape($strVal)
            . '</t></is></c>';
    }

    private static function colLetter(int $index): string
    {
        $letter = '';
        $n = $index + 1;
        while ($n > 0) {
            $rem = ($n - 1) % 26;
            $letter = chr(65 + $rem) . $letter;
            $n = intdiv($n - 1, 26);
        }
        return $letter;
    }

    private static function colIndexFromRef(string $ref): int
    {
        preg_match('/^([A-Z]+)/i', $ref, $m);
        $letters = strtoupper($m[1] ?? 'A');
        $index = 0;
        for ($i = 0; $i < strlen($letters); $i++) {
            $index = $index * 26 + (ord($letters[$i]) - 64);
        }
        return $index - 1;
    }

    private static function xmlEscape(string $value): string
    {
        // Strip invalid XML control characters
        $clean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value) ?? $value;
        return htmlspecialchars($clean, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
