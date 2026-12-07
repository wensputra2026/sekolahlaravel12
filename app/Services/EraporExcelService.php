<?php

namespace App\Services;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use RuntimeException;

/**
 * Official e-Rapor SMA v2025.1 Excel Template Parser & Filler.
 *
 * Strictly preserves 100% of official e-Rapor template internals:
 * - Sheet name ('Worksheet') & sheetProtection (password=E249)
 * - Hidden columns B/C/D (NILRPT signature, anggota_rombel_id UUID, peserta_didik_id UUID, flag)
 * - Metadata row 1-2 (B1 total cols, B2 student count, C2 rombel UUID / mapel code, D2 mapel code / SMA)
 * - Row 4-6 dynamic TP columns (UUID TP, Teks TP, Kode TP)
 * - All Excel DataValidations (1..100, T/R, 10/11/12, E/F, 1/2, LEN<=100)
 * - Validation formulas in TR, OP, NILAI columns with updated cached values
 *
 * NEVER connects to e-Rapor DB, API, or modifies e-Rapor source code.
 */
class EraporExcelService
{
    public function __construct(private readonly KurikulumMerdekaGradingService $gradingService)
    {
    }

    /**
     * Inspect an uploaded official `f_nilai_*.xlsx` template from e-Rapor SMA v2025.1.
     */
    public function inspectNilaiTemplate(string $filePath): array
    {
        if (!is_file($filePath)) {
            throw new RuntimeException('File template e-Rapor Nilai tidak ditemukan.');
        }

        $spreadsheet = IOFactory::load($filePath);
        $sheet = $spreadsheet->getSheetByName('Worksheet') ?? $spreadsheet->getActiveSheet();

        $sigB = strtoupper(trim((string) $sheet->getCell('B3')->getValue()));
        $sigC = strtoupper(trim((string) $sheet->getCell('C3')->getValue()));
        $sigD = strtoupper(trim((string) $sheet->getCell('D3')->getValue()));
        $headerG = strtoupper(trim((string) $sheet->getCell('G3')->getValue()));

        if ($sigB !== 'NILRPT' || $sigC !== 'NILRPT' || $sigD !== 'NILRPT') {
            throw new RuntimeException('File bukan template resmi Format Import Nilai Rapor e-Rapor SMA (tanda NILRPT di B3:D3 tidak ditemukan).');
        }

        $title = trim((string) $sheet->getCell('A1')->getValue());
        $totalCols = (int) $sheet->getCell('B1')->getValue();
        $totalStudents = (int) $sheet->getCell('B2')->getValue();
        $rombelUuid = trim((string) $sheet->getCell('C2')->getValue());
        $mapelCode = trim((string) $sheet->getCell('D2')->getValue());

        // Locate dynamic TP columns starting at H (col 8) up to 'TR' in Row 6
        $highestColIdx = Coordinate::columnIndexFromString($sheet->getHighestColumn());
        $tpCols = [];
        $trColIdx = null;
        $opColIdx = null;
        $validColIdx = null;

        for ($col = 8; $col <= max($highestColIdx, $totalCols); $col++) {
            $colLetter = Coordinate::stringFromColumnIndex($col);
            $r6 = strtoupper(trim((string) $sheet->getCell($colLetter . '6')->getValue()));
            if ($r6 === 'TR') {
                $trColIdx = $col;
                $opColIdx = $col + 1;
                $validColIdx = $col + 2;
                break;
            }
            $tpUuid = trim((string) $sheet->getCell($colLetter . '4')->getValue());
            $tpText = trim((string) $sheet->getCell($colLetter . '5')->getValue());
            $tpCode = trim((string) $sheet->getCell($colLetter . '6')->getValue());

            if ($tpUuid !== '' || $tpCode !== '' || $tpText !== '') {
                $tpCols[] = [
                    'col_index' => $col,
                    'col_letter' => $colLetter,
                    'uuid' => $tpUuid,
                    'code' => $tpCode,
                    'text' => $tpText,
                ];
            }
        }

        if (empty($tpCols) || $trColIdx === null) {
            throw new RuntimeException('Struktur kolom TP / Validasi (TR, OP, NILAI) pada template e-Rapor tidak dikenali.');
        }

        // Read students starting from Row 7 until empty / KETERANGAN section
        $students = [];
        $highestRow = $sheet->getHighestRow();
        for ($r = 7; $r <= $highestRow; $r++) {
            $noRaw = trim((string) $sheet->getCell('A' . $r)->getValue());
            $anggotaUuid = trim((string) $sheet->getCell('B' . $r)->getValue());
            $pdUuid = trim((string) $sheet->getCell('C' . $r)->getValue());
            $nisn = trim((string) $sheet->getCell('E' . $r)->getValue());
            $nama = trim((string) $sheet->getCell('F' . $r)->getValue());

            if ($noRaw === '' || !ctype_digit($noRaw) || ($anggotaUuid === '' && $nama === '')) {
                break;
            }

            $students[] = [
                'row' => $r,
                'no' => (int) $noRaw,
                'anggota_rombel_uuid' => $anggotaUuid,
                'peserta_didik_uuid' => $pdUuid,
                'nisn' => $nisn,
                'nama' => $nama,
            ];
        }

        return [
            'template_type' => 'nilai',
            'title' => $title,
            'header_g' => $headerG,
            'total_cols' => $totalCols,
            'last_student_row' => $totalStudents,
            'total_students' => count($students),
            'rombel_uuid' => $rombelUuid,
            'mapel_code' => $mapelCode,
            'tr_col' => Coordinate::stringFromColumnIndex($trColIdx),
            'op_col' => Coordinate::stringFromColumnIndex($opColIdx),
            'valid_col' => Coordinate::stringFromColumnIndex($validColIdx),
            'tps' => $tpCols,
            'students' => $students,
        ];
    }

    /**
     * Fill an official `f_nilai_*.xlsx` template with validated student final scores & T/R TP marks.
     *
     * @param  array<int, array{
     *     nisn?: ?string,
     *     nama: string,
     *     nilai_akhir: ?int,
     *     tp_marks_by_uuid?: array<string, string>,
     *     tp_marks_by_code?: array<string, string>,
     *     tp_marks_by_text?: array<string, string>,
     *     tp_marks_by_index?: array<int, string>
     * }>  $studentPayloads
     */
    public function fillNilaiTemplate(string $templatePath, string $outputPath, array $studentPayloads): array
    {
        $meta = $this->inspectNilaiTemplate($templatePath);

        $spreadsheet = IOFactory::load($templatePath);
        $sheet = $spreadsheet->getSheetByName('Worksheet') ?? $spreadsheet->getActiveSheet();

        // Build lookup maps by normalized NISN and normalized Nama
        $byNisn = [];
        $byName = [];
        foreach ($studentPayloads as $payload) {
            $nisnKey = $this->normalizeNisn($payload['nisn'] ?? '');
            if ($nisnKey !== '') {
                $byNisn[$nisnKey] = $payload;
            }
            $nameKey = $this->normalizeName($payload['nama'] ?? '');
            if ($nameKey !== '') {
                $byName[$nameKey] = $payload;
            }
        }

        $matchedCount = 0;
        $validCount = 0;
        $invalidRows = [];
        $unmatchedStudents = [];

        $trCol = $meta['tr_col'];
        $opCol = $meta['op_col'];
        $validCol = $meta['valid_col'];
        $firstTpCol = $meta['tps'][0]['col_letter'];
        $lastTpCol = $meta['tps'][count($meta['tps']) - 1]['col_letter'];

        foreach ($meta['students'] as $st) {
            $r = (int) $st['row'];
            $nisnKey = $this->normalizeNisn($st['nisn']);
            $nameKey = $this->normalizeName($st['nama']);

            $payload = ($nisnKey !== '' && isset($byNisn[$nisnKey]))
                ? $byNisn[$nisnKey]
                : ($byName[$nameKey] ?? null);

            if (!$payload || !isset($payload['nilai_akhir']) || $payload['nilai_akhir'] === null) {
                $unmatchedStudents[] = [
                    'row' => $r,
                    'nisn' => $st['nisn'],
                    'nama' => $st['nama'],
                ];
                continue;
            }

            $matchedCount++;
            $nilai = max(1, min(100, (int) round((float) $payload['nilai_akhir'])));
            $sheet->setCellValueExplicit('G' . $r, $nilai, DataType::TYPE_NUMERIC);

            $appliedMarks = [];
            foreach ($meta['tps'] as $tpIdx => $tp) {
                $colL = $tp['col_letter'];
                $mark = '';

                if ($tp['uuid'] !== '' && isset($payload['tp_marks_by_uuid'][$tp['uuid']])) {
                    $mark = (string) $payload['tp_marks_by_uuid'][$tp['uuid']];
                } elseif ($tp['code'] !== '' && isset($payload['tp_marks_by_code'][$tp['code']])) {
                    $mark = (string) $payload['tp_marks_by_code'][$tp['code']];
                } elseif ($tp['text'] !== '' && isset($payload['tp_marks_by_text'][$this->normalizeText($tp['text'])])) {
                    $mark = (string) $payload['tp_marks_by_text'][$this->normalizeText($tp['text'])];
                } elseif (isset($payload['tp_marks_by_index'][$tpIdx])) {
                    $mark = (string) $payload['tp_marks_by_index'][$tpIdx];
                }

                $mark = strtoupper(trim($mark));
                if (!in_array($mark, ['T', 'R'], true)) {
                    $mark = '';
                }

                $appliedMarks[$colL] = $mark;
                if ($mark !== '') {
                    $sheet->setCellValueExplicit($colL . $r, $mark, DataType::TYPE_STRING);
                } else {
                    $sheet->setCellValue($colL . $r, null);
                }
            }

            // Guarantee formulas remain intact on TR, OP, NILAI columns
            $sheet->setCellValue($trCol . $r, "=COUNTIF({$firstTpCol}{$r}:{$lastTpCol}{$r},\"R\")");
            $sheet->setCellValue($opCol . $r, "=COUNTIF({$firstTpCol}{$r}:{$lastTpCol}{$r},\"T\")");
            $sheet->setCellValue(
                $validCol . $r,
                "=IF(G{$r}=\"\",\"\",IF(G{$r}=100,IF({$trCol}{$r}>0,\"Tidak Valid\",IF(({$trCol}{$r}+{$opCol}{$r})>0,\"Valid\",\"Tidak Valid\")),IF({$trCol}{$r}=0,\"Tidak Valid\",IF(({$trCol}{$r}+{$opCol}{$r})>0,\"Valid\",\"Tidak Valid\"))))"
            );

            $check = $this->gradingService->validateEraporRowRule($nilai, $appliedMarks);
            if ($check['valid']) {
                $validCount++;
            } else {
                $invalidRows[] = [
                    'row' => $r,
                    'nisn' => $st['nisn'],
                    'nama' => $st['nama'],
                    'nilai' => $nilai,
                    'reason' => $check['reason'],
                ];
            }
        }

        $dir = dirname($outputPath);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $writer = new Xlsx($spreadsheet);
        $writer->setPreCalculateFormulas(true);
        $writer->save($outputPath);

        return [
            'output_path' => $outputPath,
            'total_template_students' => count($meta['students']),
            'matched_students' => $matchedCount,
            'valid_rows' => $validCount,
            'invalid_rows' => $invalidRows,
            'unmatched_students' => $unmatchedStudents,
        ];
    }

    /**
     * Inspect an uploaded official `f_tp_*.xlsx` template from e-Rapor SMA v2025.1.
     */
    public function inspectTpTemplate(string $filePath): array
    {
        if (!is_file($filePath)) {
            throw new RuntimeException('File template e-Rapor TP tidak ditemukan.');
        }

        $spreadsheet = IOFactory::load($filePath);
        $sheet = $spreadsheet->getSheetByName('Worksheet') ?? $spreadsheet->getActiveSheet();

        $hA = strtoupper(trim((string) $sheet->getCell('A3')->getValue()));
        $hB = strtoupper(trim((string) $sheet->getCell('B3')->getValue()));
        $hC = strtoupper(trim((string) $sheet->getCell('C3')->getValue()));
        $hD = strtoupper(trim((string) $sheet->getCell('D3')->getValue()));
        $hE = strtoupper(trim((string) $sheet->getCell('E3')->getValue()));

        if ($hA !== 'NO' || $hB !== 'TINGKAT' || $hC !== 'FASE' || $hD !== 'SEMESTER' || !str_contains($hE, 'TUJUAN PEMBELAJARAN')) {
            throw new RuntimeException('File bukan template resmi Format Import TP e-Rapor SMA (header A3:E3 tidak sesuai).');
        }

        return [
            'template_type' => 'tp',
            'title' => trim((string) $sheet->getCell('A1')->getValue()),
            'mapel_code' => trim((string) $sheet->getCell('C2')->getValue()),
            'jenjang' => trim((string) $sheet->getCell('D2')->getValue()),
            'max_rows' => 100,
        ];
    }

    /**
     * Fill an official `f_tp_*.xlsx` template preserving sheetProtection (E249), C2/D2 metadata,
     * and all 400 cell DataValidations (10/11/12, E/F, 1/2, LEN<=100).
     *
     * @param  array<int, array{tingkat: int|string, fase?: string, semester: int|string, deskripsi: string}>  $tpRows
     */
    public function fillTpTemplate(string $templatePath, string $outputPath, array $tpRows): array
    {
        $this->inspectTpTemplate($templatePath);

        $spreadsheet = IOFactory::load($templatePath);
        $sheet = $spreadsheet->getSheetByName('Worksheet') ?? $spreadsheet->getActiveSheet();

        // Clear existing data cells B4:E103 while keeping A4:A103 numbering & all validations/styles
        for ($r = 4; $r <= 103; $r++) {
            $sheet->setCellValue('B' . $r, null);
            $sheet->setCellValue('C' . $r, null);
            $sheet->setCellValue('D' . $r, null);
            $sheet->setCellValue('E' . $r, null);
        }

        $written = 0;
        $truncated = 0;
        $rowNum = 4;

        foreach ($tpRows as $tp) {
            if ($rowNum > 103) {
                break;
            }
            $desc = trim(preg_replace('/\s+/u', ' ', (string) ($tp['deskripsi'] ?? '')));
            if ($desc === '') {
                continue;
            }
            if (mb_strlen($desc) > 100) {
                $desc = rtrim(mb_substr($desc, 0, 100));
                $truncated++;
            }

            $tingkat = $this->gradingService->normalizeTingkat($tp['tingkat'] ?? 10);
            $fase = strtoupper(trim((string) ($tp['fase'] ?? '')));
            if (!in_array($fase, ['E', 'F'], true)) {
                $fase = $this->gradingService->resolveFaseFromTingkat($tingkat);
            }
            $semester = (int) ($tp['semester'] ?? 1);
            $semester = $semester === 2 ? 2 : 1;

            $sheet->setCellValueExplicit('B' . $rowNum, $tingkat, DataType::TYPE_NUMERIC);
            $sheet->setCellValueExplicit('C' . $rowNum, $fase, DataType::TYPE_STRING);
            $sheet->setCellValueExplicit('D' . $rowNum, $semester, DataType::TYPE_NUMERIC);
            $sheet->setCellValueExplicit('E' . $rowNum, $desc, DataType::TYPE_STRING);

            $written++;
            $rowNum++;
        }

        $dir = dirname($outputPath);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $writer = new Xlsx($spreadsheet);
        $writer->save($outputPath);

        return [
            'output_path' => $outputPath,
            'written_count' => $written,
            'truncated_count' => $truncated,
        ];
    }

    /**
     * Generate a clean, pre-filled Kurikulum Merdeka Daily Assessment Excel template
     * for fast bulk entry (Formatif, Sumatif Lingkup Materi per TP, Praktik/Proyek, STS, SAS & Remedial).
     *
     * @param  array{
     *     kelas: string,
     *     mapel: string,
     *     tahun_ajaran: string,
     *     kktp: int,
     *     include_sts: bool,
     *     tps: array<int, array{id: int, kode_tp: string, tingkat: int, fase: string, semester: int, deskripsi: string}>,
     *     students: array<int, array{id: int, nisn: ?string, nama: string}>,
     *     existing_scores?: array<string, array<int, array{nilai: ?float, remedial: ?float}>>
     * }  $context
     */
    public function generateDailyGradesTemplate(string $outputPath, array $context): string
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Nilai Harian');

        $kelas = (string) ($context['kelas'] ?? '-');
        $mapel = (string) ($context['mapel'] ?? '-');
        $ta = (string) ($context['tahun_ajaran'] ?? '-');
        $kktp = (int) ($context['kktp'] ?? 75);
        $includeSts = (bool) ($context['include_sts'] ?? true);
        $tps = $context['tps'] ?? [];
        $students = $context['students'] ?? [];
        $existing = $context['existing_scores'] ?? [];
        $existingDates = $context['existing_dates'] ?? [];

        // Build dynamic assessment columns
        $columns = [
            ['code' => 'formatif|tugas|0', 'label' => 'Formatif 1 (Tugas)', 'bg' => 'E2E8F0', 'fg' => '1E293B', 'is_rem' => false],
            ['code' => 'formatif|kuis|0', 'label' => 'Formatif 2 (Kuis)', 'bg' => 'E2E8F0', 'fg' => '1E293B', 'is_rem' => false],
        ];

        if (!empty($tps)) {
            foreach ($tps as $idx => $tp) {
                $tpId = (int) $tp['id'];
                $tpKode = trim((string) ($tp['kode_tp'] ?? '')) ?: ('TP.' . ($idx + 1));
                $columns[] = ['code' => "sumatif_lm|tes_tertulis|{$tpId}", 'label' => "Sumatif {$tpKode}", 'bg' => '1E40AF', 'fg' => 'FFFFFF', 'is_rem' => false];
                $columns[] = ['code' => "sumatif_lm_rem|tes_tertulis|{$tpId}", 'label' => "Remedial {$tpKode}", 'bg' => 'FEF3C7', 'fg' => '92400E', 'is_rem' => true];
            }
        } else {
            for ($i = 1; $i <= 3; $i++) {
                $columns[] = ['code' => 'sumatif_lm|tes_tertulis|0', 'label' => "Sumatif LM {$i}", 'bg' => '1E40AF', 'fg' => 'FFFFFF', 'is_rem' => false];
                $columns[] = ['code' => 'sumatif_lm_rem|tes_tertulis|0', 'label' => "Remedial LM {$i}", 'bg' => 'FEF3C7', 'fg' => '92400E', 'is_rem' => true];
            }
        }

        // Extra Praktik / Proyek column (Sumatif LM)
        $columns[] = ['code' => 'sumatif_lm|praktik|0', 'label' => 'Sumatif Praktik / Proyek', 'bg' => '0F766E', 'fg' => 'FFFFFF', 'is_rem' => false];

        if ($includeSts) {
            $columns[] = ['code' => 'sts|tes_tertulis|0', 'label' => 'STS (Tengah Semester)', 'bg' => 'B45309', 'fg' => 'FFFFFF', 'is_rem' => false];
            $columns[] = ['code' => 'sts_rem|tes_tertulis|0', 'label' => 'Remedial STS', 'bg' => 'FEF3C7', 'fg' => '92400E', 'is_rem' => true];
        }

        $columns[] = ['code' => 'sas|tes_tertulis|0', 'label' => 'SAS (Akhir Semester)', 'bg' => '6D28D9', 'fg' => 'FFFFFF', 'is_rem' => false];
        $columns[] = ['code' => 'sas_rem|tes_tertulis|0', 'label' => 'Remedial SAS', 'bg' => 'FEF3C7', 'fg' => '92400E', 'is_rem' => true];

        $lastColIdx = 3 + count($columns);
        $lastColLetter = Coordinate::stringFromColumnIndex($lastColIdx);

        // Title & Guide rows
        $sheet->mergeCells("A1:{$lastColLetter}1");
        $sheet->setCellValue('A1', "TEMPLATE IMPORT NILAI HARIAN KURIKULUM MERDEKA — {$mapel} (KELAS {$kelas})");
        $sheet->getStyle('A1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 13, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '071B4D']],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'horizontal' => Alignment::HORIZONTAL_LEFT],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(28);

        $sheet->mergeCells("A2:{$lastColLetter}2");
        $sheet->setCellValue('A2', "TA: {$ta} | KKTP: {$kktp} | Isi nilai 0-100 (kosongkan jika belum ikut). Isi Tanggal Asesmen (YYYY-MM-DD) di Baris 5. Jangan ubah kolom NISN & Baris 3.");
        $sheet->getStyle('A2')->applyFromArray([
            'font' => ['italic' => true, 'size' => 9.5, 'color' => ['rgb' => '334155']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'EFF4FF']],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(2)->setRowHeight(20);

        // Row 3 (system codes — subtle muted strip), Row 4 (human headers), Row 5 (Tanggal Asesmen)
        $sheet->setCellValue('A3', 'NO');
        $sheet->setCellValue('B3', 'NISN');
        $sheet->setCellValue('C3', 'NAMA');
        $sheet->setCellValue('A4', 'NO');
        $sheet->setCellValue('B4', 'NISN');
        $sheet->setCellValue('C4', 'NAMA SISWA');
        $sheet->mergeCells('A5:C5');
        $sheet->setCellValue('A5', 'TANGGAL ASESMEN (YYYY-MM-DD)');

        foreach (['A', 'B', 'C'] as $fixedCol) {
            $sheet->getStyle("{$fixedCol}3")->applyFromArray([
                'font' => ['size' => 8, 'color' => ['rgb' => '64748B']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F1F5F9']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            ]);
            $sheet->getStyle("{$fixedCol}4")->applyFromArray([
                'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '0B3D91']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
            ]);
        }
        $sheet->getStyle('A5:C5')->applyFromArray([
            'font' => ['bold' => true, 'size' => 8.5, 'color' => ['rgb' => '1E3A8A']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'DBEAFE']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_RIGHT, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);

        foreach ($columns as $i => $colMeta) {
            $colL = Coordinate::stringFromColumnIndex(4 + $i);
            $sheet->setCellValueExplicit($colL . '3', $colMeta['code'], DataType::TYPE_STRING);
            $sheet->setCellValueExplicit($colL . '4', $colMeta['label'], DataType::TYPE_STRING);

            $dateVal = !$colMeta['is_rem'] ? ($existingDates[$colMeta['code']] ?? '') : '';
            if ($dateVal !== '') {
                $sheet->setCellValueExplicit($colL . '5', (string) $dateVal, DataType::TYPE_STRING);
            } elseif ($colMeta['is_rem']) {
                $sheet->setCellValueExplicit($colL . '5', 'Opsional', DataType::TYPE_STRING);
            }

            $sheet->getStyle($colL . '3')->applyFromArray([
                'font' => ['size' => 8, 'color' => ['rgb' => '64748B']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F1F5F9']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            ]);
            $sheet->getStyle($colL . '4')->applyFromArray([
                'font' => ['bold' => true, 'size' => 9.5, 'color' => ['rgb' => $colMeta['fg']]],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $colMeta['bg']]],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
            ]);
            $sheet->getStyle($colL . '5')->applyFromArray([
                'font' => ['size' => 8.5, 'italic' => $colMeta['is_rem'], 'color' => ['rgb' => $colMeta['is_rem'] ? '92400E' : '1E3A8A']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $colMeta['is_rem'] ? 'FEF9C3' : 'EFF6FF']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            ]);
            $sheet->getColumnDimension($colL)->setWidth(16.5);
        }

        $sheet->getRowDimension(3)->setRowHeight(16);
        $sheet->getRowDimension(4)->setRowHeight(30);
        $sheet->getRowDimension(5)->setRowHeight(20);
        $sheet->getColumnDimension('A')->setWidth(5);
        $sheet->getColumnDimension('B')->setWidth(15);
        $sheet->getColumnDimension('C')->setWidth(32);

        // Pre-fill students starting Row 6
        $rowNum = 6;
        foreach ($students as $idx => $st) {
            $sid = (int) $st['id'];
            $sheet->setCellValueExplicit('A' . $rowNum, $idx + 1, DataType::TYPE_NUMERIC);
            $sheet->setCellValueExplicit('B' . $rowNum, (string) ($st['nisn'] ?? ''), DataType::TYPE_STRING);
            $sheet->setCellValueExplicit('C' . $rowNum, (string) ($st['nama'] ?? ''), DataType::TYPE_STRING);

            foreach ($columns as $i => $colMeta) {
                $colL = Coordinate::stringFromColumnIndex(4 + $i);
                $lookupKey = $colMeta['code'];
                $baseKey = str_replace('_rem|', '|', $lookupKey);

                $prefill = null;
                if ($colMeta['is_rem'] && isset($existing[$baseKey][$sid]['remedial'])) {
                    $prefill = $existing[$baseKey][$sid]['remedial'];
                } elseif (!$colMeta['is_rem'] && isset($existing[$lookupKey][$sid]['nilai'])) {
                    $prefill = $existing[$lookupKey][$sid]['nilai'];
                }

                if ($prefill !== null && $prefill !== '') {
                    $sheet->setCellValueExplicit($colL . $rowNum, (float) $prefill, DataType::TYPE_NUMERIC);
                }

                // Soft 0..100 warning validation (allows typing S/I/A/Belum for absent students while warning on typo numbers)
                $dv = $sheet->getCell($colL . $rowNum)->getDataValidation();
                $dv->setType(DataValidation::TYPE_DECIMAL);
                $dv->setErrorStyle(DataValidation::STYLE_WARNING);
                $dv->setAllowBlank(true);
                $dv->setShowErrorMessage(true);
                $dv->setErrorTitle('Periksa Isian Nilai');
                $dv->setError('Isi angka 0-100, atau ketik S / I / A / Belum jika siswa belum mengikuti asesmen (perlu susulan).');
                $dv->setOperator(DataValidation::OPERATOR_BETWEEN);
                $dv->setFormula1('0');
                $dv->setFormula2('100');
            }

            if ($idx % 2 === 1) {
                $sheet->getStyle("A{$rowNum}:C{$rowNum}")->getFill()
                    ->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F8FAFC');
            }
            $rowNum++;
        }

        $lastRow = max(6, $rowNum - 1);
        $sheet->getStyle("A3:{$lastColLetter}{$lastRow}")->applyFromArray([
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => 'CBD5E1'],
                ],
            ],
        ]);
        $sheet->getStyle("A6:A{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("B6:B{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("D6:{$lastColLetter}{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->freezePane('D6');

        // Sheet 2: Panduan & Daftar TP
        $guide = $spreadsheet->createSheet();
        $guide->setTitle('Panduan & Daftar TP');
        $guide->setCellValue('A1', 'PANDUAN PENGISIAN TEMPLATE NILAI HARIAN KURIKULUM MERDEKA');
        $guide->getStyle('A1')->getFont()->setBold(true)->setSize(12);
        $guideLines = [
            '1. Isi angka 0 sampai 100 pada kolom nilai di sheet "Nilai Harian" (mulai Baris 6). Kolom kosong akan dilewati (tidak menghapus data lain).',
            '2. Isi Tanggal Asesmen di Baris 5 (format YYYY-MM-DD, mis. 2026-08-14, atau 14/08/2026) sesuai hari pelaksanaan penilaian di kelas.',
            '3. Jika siswa tidak hadir pada tanggal asesmen (Sakit/Izin/Alfa), biarkan kosong atau ketik "S", "I", "A", atau "Belum" agar tercatat "Belum Ikut (Perlu Susulan)" bukan nilai 0.',
            '4. Kolom Formatif (abu-abu) untuk pemantauan proses belajar & TIDAK masuk hitungan Nilai Akhir Rapor sesuai PPA Kurikulum Merdeka 2024/2025.',
            '5. Kolom Sumatif Lingkup Materi (biru/hijau), STS (oranye), dan SAS (ungu) otomatis membentuk Nilai Akhir Rapor & saran tanda T/R e-Rapor.',
            '6. Kolom Remedial (kuning muda) bersifat opsional — isi hanya untuk siswa yang mengikuti remedial pada penilaian terkait.',
            '7. Anda boleh mengubah nama penilaian di Baris 4 (misal: "Sumatif Bab 1: Citra Allah"), namun JANGAN ubah kode sistem di Baris 3.',
        ];
        foreach ($guideLines as $idx => $line) {
            $guide->setCellValue('A' . (3 + $idx), $line);
        }

        $tpStart = 11;
        $guide->setCellValue('A' . $tpStart, 'DAFTAR TUJUAN PEMBELAJARAN (TP) AKTIF');
        $guide->getStyle('A' . $tpStart)->getFont()->setBold(true);
        $guide->setCellValue('A' . ($tpStart + 1), 'ID TP');
        $guide->setCellValue('B' . ($tpStart + 1), 'Kode TP');
        $guide->setCellValue('C' . ($tpStart + 1), 'Tingkat/Fase');
        $guide->setCellValue('D' . ($tpStart + 1), 'Deskripsi Tujuan Pembelajaran');
        $guide->getStyle("A" . ($tpStart + 1) . ":D" . ($tpStart + 1))->getFont()->setBold(true);

        $r = $tpStart + 2;
        foreach ($tps as $tp) {
            $guide->setCellValue('A' . $r, (int) $tp['id']);
            $guide->setCellValue('B' . $r, (string) ($tp['kode_tp'] ?? '-'));
            $guide->setCellValue('C' . $r, ($tp['tingkat'] ?? '-') . ' / Fase ' . ($tp['fase'] ?? '-'));
            $guide->setCellValue('D' . $r, (string) ($tp['deskripsi'] ?? '-'));
            $r++;
        }
        $guide->getColumnDimension('A')->setWidth(10);
        $guide->getColumnDimension('B')->setWidth(14);
        $guide->getColumnDimension('C')->setWidth(16);
        $guide->getColumnDimension('D')->setWidth(95);

        $spreadsheet->setActiveSheetIndex(0);

        $dir = dirname($outputPath);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $writer = new Xlsx($spreadsheet);
        $writer->save($outputPath);

        return $outputPath;
    }

    /**
     * Parse an uploaded Daily Grades Excel template (`Nilai Harian` sheet) into structured
     * assessment columns + per-student scores & remedial values.
     */
    public function parseDailyGradesImport(string $filePath): array
    {
        if (!is_file($filePath)) {
            throw new RuntimeException('File Excel nilai harian tidak ditemukan.');
        }

        $spreadsheet = IOFactory::load($filePath);
        $sheet = $spreadsheet->getSheetByName('Nilai Harian') ?? $spreadsheet->getActiveSheet();

        $hB = strtoupper(trim((string) $sheet->getCell('B4')->getValue()));
        $hC = strtoupper(trim((string) $sheet->getCell('C4')->getValue()));
        if (!str_contains($hB, 'NISN') && !str_contains($hC, 'NAMA')) {
            throw new RuntimeException('Format Excel tidak sesuai template Nilai Harian (header B4=NISN, C4=NAMA SISWA tidak ditemukan).');
        }

        $highestColIdx = Coordinate::columnIndexFromString($sheet->getHighestColumn());
        $highestRow = $sheet->getHighestRow();

        // Detect whether Row 5 is the dedicated `TANGGAL ASESMEN` strip (v2) or student data (v1 backward-compatible)
        $row5A = strtoupper(trim((string) $sheet->getCell('A5')->getValue()));
        $row5C = strtoupper(trim((string) $sheet->getCell('C5')->getValue()));
        $hasDateRow = str_contains($row5A, 'TANGGAL') || str_contains($row5C, 'TANGGAL');
        $dataStartRow = $hasDateRow ? 6 : 5;

        // Parse columns D..lastCol; pair `_rem` columns onto their parent column
        $assessments = [];
        $remColMap = []; // colIdx => parentAssessmentIdx
        $parentLookup = []; // "kategori|teknik|tp_id" => last assessmentIdx

        for ($col = 4; $col <= $highestColIdx; $col++) {
            $colL = Coordinate::stringFromColumnIndex($col);
            $codeRaw = trim((string) $sheet->getCell($colL . '3')->getValue());
            $labelRaw = trim((string) $sheet->getCell($colL . '4')->getValue());

            if ($codeRaw === '' && $labelRaw === '') {
                continue;
            }

            $isRem = false;
            $kategori = null;
            $teknik = null;
            $tpId = null;

            if ($codeRaw !== '' && str_contains($codeRaw, '|')) {
                $parts = explode('|', $codeRaw);
                $rawKat = strtolower(trim((string) ($parts[0] ?? '')));
                if (str_ends_with($rawKat, '_rem')) {
                    $isRem = true;
                    $rawKat = substr($rawKat, 0, -4);
                }
                $kategori = $rawKat;
                $teknik = strtolower(trim((string) ($parts[1] ?? '')));
                $tpIdVal = (int) ($parts[2] ?? 0);
                $tpId = $tpIdVal > 0 ? $tpIdVal : null;
            } elseif (str_contains(mb_strtolower($labelRaw), 'remedial')) {
                $isRem = true;
            }

            if ($isRem) {
                $lookupKey = ($kategori ?? '') . '|' . ($teknik ?? '') . '|' . ($tpId ?? 0);
                if (isset($parentLookup[$lookupKey])) {
                    $remColMap[$col] = $parentLookup[$lookupKey];
                } elseif (!empty($assessments)) {
                    // Fallback: attach to immediately preceding assessment column
                    $remColMap[$col] = array_key_last($assessments);
                }
                continue;
            }

            $cls = $this->gradingService->classifyAssessment($kategori, $teknik, $labelRaw);
            $judul = $labelRaw !== '' ? mb_substr($labelRaw, 0, 160) : ('Penilaian ' . $colL);
            $tanggalCol = $hasDateRow ? $this->parseExcelDateValue($this->safeCellValue($sheet, $colL . '5')) : null;

            $idx = count($assessments);
            $assessments[$idx] = [
                'col_index' => $col,
                'col_letter' => $colL,
                'kategori' => $cls['kategori'],
                'teknik' => $cls['teknik'],
                'tp_id' => $tpId,
                'judul' => $judul,
                'tanggal' => $tanggalCol,
                'rows' => [], // [ ['row' => ..., 'nisn' => ..., 'nama' => ..., 'nilai' => ?float, 'remedial' => ?float, 'status_peserta' => ?string] ]
            ];
            $parentLookup[$cls['kategori'] . '|' . $cls['teknik'] . '|' . ($tpId ?? 0)] = $idx;
        }

        if (empty($assessments)) {
            throw new RuntimeException('Tidak ada kolom penilaian yang terdeteksi pada file Excel.');
        }

        $ignoredFooterLabels = ['RATA-RATA', 'RATA RATA', 'AVERAGE', 'JUMLAH', 'TOTAL', 'TERTINGGI', 'TERENDAH', 'MIN', 'MAX', 'KKTP', 'KKM'];

        // Read student rows from $dataStartRow downward
        for ($r = $dataStartRow; $r <= $highestRow; $r++) {
            $nisnRaw = $this->safeCellValue($sheet, 'B' . $r);
            $nisn = is_numeric($nisnRaw) && !is_string($nisnRaw)
                ? sprintf('%.0f', (float) $nisnRaw)
                : trim((string) $nisnRaw);
            $nama = trim((string) $this->safeCellValue($sheet, 'C' . $r));
            if ($nisn === '' && $nama === '') {
                continue;
            }
            if ($nisn === '' && in_array(strtoupper($nama), $ignoredFooterLabels, true)) {
                continue;
            }

            // First gather remedial values for this row
            $remByAssessment = [];
            foreach ($remColMap as $remColIdx => $parentIdx) {
                $colL = Coordinate::stringFromColumnIndex($remColIdx);
                $parsedRem = $this->parseDailyCellValue($this->safeCellValue($sheet, $colL . $r));
                if ($parsedRem['score'] !== null) {
                    $remByAssessment[$parentIdx] = $parsedRem['score'];
                }
            }

            foreach ($assessments as $aIdx => &$asm) {
                $colL = $asm['col_letter'];
                $parsedCell = $this->parseDailyCellValue($this->safeCellValue($sheet, $colL . $r));
                $score = $parsedCell['score'];
                $statusPeserta = $parsedCell['status_peserta'];
                $rem = $remByAssessment[$aIdx] ?? null;

                if ($score === null && $rem === null && $statusPeserta === null) {
                    continue;
                }

                $asm['rows'][] = [
                    'row' => $r,
                    'nisn' => $nisn,
                    'nama' => $nama,
                    'nilai' => $score,
                    'remedial' => $rem,
                    'status_peserta' => $statusPeserta,
                ];
            }
            unset($asm);
        }

        return [
            'has_date_row' => $hasDateRow,
            'assessments' => $assessments,
        ];
    }

    private function safeCellValue($sheet, string $coordinate): mixed
    {
        $cell = $sheet->getCell($coordinate);
        $raw = $cell->getValue();
        if (is_string($raw) && str_starts_with($raw, '=')) {
            try {
                return $cell->getCalculatedValue();
            } catch (\Throwable $e) {
                return $cell->getOldCalculatedValue();
            }
        }
        return $raw;
    }

    /**
     * Parse a grade cell safely: supports numbers, Indonesian decimal commas (`85,5`),
     * and absent markers (`S`, `I`, `A`, `Belum`, `Susulan`, `TH`).
     *
     * @return array{score: ?float, status_peserta: ?string}
     */
    private function parseDailyCellValue(mixed $val): array
    {
        if ($val === null || $val === '') {
            return ['score' => null, 'status_peserta' => null];
        }

        if (is_int($val) || is_float($val)) {
            return ['score' => max(0.0, min(100.0, round((float) $val, 2))), 'status_peserta' => 'hadir'];
        }

        $str = trim((string) $val);
        if ($str === '' || $str === '-' || str_starts_with($str, '#')) {
            return ['score' => null, 'status_peserta' => null];
        }

        // Handle Indonesian decimal comma like "85,5"
        $normalizedNum = str_replace(',', '.', $str);
        if (is_numeric($normalizedNum)) {
            return ['score' => max(0.0, min(100.0, round((float) $normalizedNum, 2))), 'status_peserta' => 'hadir'];
        }

        $upper = strtoupper($str);
        if (in_array($upper, ['S', 'I', 'A', 'SAKIT', 'IZIN', 'ALFA', 'ALPA', 'TH', 'TIDAK HADIR', 'BELUM', 'BELUM IKUT', 'SUSULAN'], true)) {
            return ['score' => null, 'status_peserta' => 'belum_ikut'];
        }

        return ['score' => null, 'status_peserta' => null];
    }

    /**
     * Parse an Excel date cell (serial number, YYYY-MM-DD, DD/MM/YYYY, DD-MM-YYYY) into `Y-m-d` or null.
     */
    public function parseExcelDateValue(mixed $val): ?string
    {
        if ($val === null || $val === '') {
            return null;
        }

        if (is_numeric($val)) {
            $num = (float) $val;
            if ($num > 20000 && $num < 80000) {
                try {
                    return \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($num)->format('Y-m-d');
                } catch (\Throwable $e) {
                    return null;
                }
            }
            return null;
        }

        $str = trim((string) $val);
        if ($str === '' || strcasecmp($str, 'opsional') === 0 || $str === '-') {
            return null;
        }

        if (preg_match('/^(\d{4})[-\/.](\d{1,2})[-\/.](\d{1,2})$/', $str, $m)) {
            $y = (int) $m[1];
            $mo = (int) $m[2];
            $d = (int) $m[3];
            return checkdate($mo, $d, $y) ? sprintf('%04d-%02d-%02d', $y, $mo, $d) : null;
        }

        if (preg_match('/^(\d{1,2})[-\/.](\d{1,2})[-\/.](\d{4})$/', $str, $m)) {
            $d = (int) $m[1];
            $mo = (int) $m[2];
            $y = (int) $m[3];
            return checkdate($mo, $d, $y) ? sprintf('%04d-%02d-%02d', $y, $mo, $d) : null;
        }

        try {
            $ts = strtotime($str);
            return $ts !== false ? date('Y-m-d', $ts) : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    public function normalizeNisn(?string $nisn): string
    {
        return preg_replace('/[^0-9]/', '', (string) $nisn) ?? '';
    }

    public function normalizeName(?string $name): string
    {
        $clean = mb_strtolower(trim((string) $name));
        $clean = preg_replace('/[^a-z0-9\s]/u', ' ', $clean) ?? $clean;
        return trim(preg_replace('/\s+/u', ' ', $clean) ?? $clean);
    }

    public function normalizeText(?string $text): string
    {
        $clean = mb_strtolower(trim((string) $text));
        return trim(preg_replace('/\s+/u', ' ', $clean) ?? $clean);
    }
}
