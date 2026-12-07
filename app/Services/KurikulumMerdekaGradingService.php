<?php

namespace App\Services;

/**
 * Kurikulum Merdeka Daily Assessment & Final Rapor Processing Service.
 *
 * Compliant with:
 * - Permendikbudristek No. 21 Tahun 2022 (Standar Penilaian Pendidikan)
 * - Panduan Pembelajaran dan Asesmen (PPA) Kurikulum Merdeka Edisi Revisi 2024/2025
 * - e-Rapor SMA v2025.1 official import validation formula (L7: Nilai 1..100 + T/R rules)
 */
class KurikulumMerdekaGradingService
{
    public const KATEGORI_FORMATIF = 'formatif';
    public const KATEGORI_SUMATIF_LM = 'sumatif_lm';
    public const KATEGORI_STS = 'sts';
    public const KATEGORI_SAS = 'sas';

    public const KATEGORI_LABELS = [
        self::KATEGORI_FORMATIF => 'Asesmen Formatif (Proses — Tidak Masuk Angka Rapor)',
        self::KATEGORI_SUMATIF_LM => 'Sumatif Lingkup Materi (S-LM)',
        self::KATEGORI_STS => 'Sumatif Tengah Semester (STS)',
        self::KATEGORI_SAS => 'Sumatif Akhir Semester (SAS / ASAS)',
    ];

    public const TEKNIK_LABELS = [
        'tes_tertulis' => 'Tes Tertulis',
        'praktik' => 'Praktik / Kinerja',
        'proyek' => 'Proyek',
        'produk' => 'Produk',
        'portofolio' => 'Portofolio',
        'tugas' => 'Tugas Terstruktur',
        'kuis' => 'Kuis',
        'observasi' => 'Observasi / Umpan Balik',
    ];

    public function defaultSkema(int $kkmFallback = 75): object
    {
        return (object) [
            'kktp' => max(50, min(95, $kkmFallback ?: 75)),
            'mode_hitung' => 'rata_rata',
            'bobot_sumatif' => 60,
            'bobot_sts' => 20,
            'bobot_sas' => 20,
            'include_sts' => true,
            'remedial_policy' => 'terbaik',
        ];
    }

    /**
     * Classify legacy `penilaian_siswa.jenis_nilai` into Kurikulum Merdeka kategori & teknik.
     *
     * @return array{kategori: string, teknik: string}
     */
    public function classifyAssessment(?string $kategori, ?string $teknik, ?string $jenisNilai): array
    {
        $validKategori = [self::KATEGORI_FORMATIF, self::KATEGORI_SUMATIF_LM, self::KATEGORI_STS, self::KATEGORI_SAS];
        $k = strtolower(trim((string) $kategori));
        $t = strtolower(trim((string) $teknik));
        $j = strtolower(trim((string) $jenisNilai));

        if (!in_array($k, $validKategori, true)) {
            if (str_contains($j, 'formatif') || str_contains($j, 'kuis') || str_contains($j, 'observasi') || str_contains($j, 'diagnostik')) {
                $k = self::KATEGORI_FORMATIF;
            } elseif (str_contains($j, 'sts') || str_contains($j, 'uts') || str_contains($j, 'tengah semester') || str_contains($j, 'pts')) {
                $k = self::KATEGORI_STS;
            } elseif (str_contains($j, 'sas') || str_contains($j, 'uas') || str_contains($j, 'pas') || str_contains($j, 'akhir semester') || str_contains($j, 'asas')) {
                $k = self::KATEGORI_SAS;
            } else {
                $k = self::KATEGORI_SUMATIF_LM;
            }
        }

        if ($t === '' || !array_key_exists($t, self::TEKNIK_LABELS)) {
            $t = match (true) {
                str_contains($j, 'praktik') => 'praktik',
                str_contains($j, 'proyek') => 'proyek',
                str_contains($j, 'produk') => 'produk',
                str_contains($j, 'portofolio') => 'portofolio',
                str_contains($j, 'kuis') => 'kuis',
                str_contains($j, 'observasi') => 'observasi',
                str_contains($j, 'tugas') => 'tugas',
                default => 'tes_tertulis',
            };
        }

        return ['kategori' => $k, 'teknik' => $t];
    }

    /**
     * Resolve effective score for an assessment considering remedial score & KKTP policy.
     */
    public function resolveEffectiveScore(float $rawScore, ?float $remedialScore, int $kktp = 75, string $policy = 'terbaik'): float
    {
        $raw = max(0.0, min(100.0, $rawScore));
        if ($remedialScore === null) {
            return round($raw, 2);
        }

        $rem = max(0.0, min(100.0, $remedialScore));
        if ($policy === 'maks_kktp') {
            $effective = $raw < $kktp ? min((float) $kktp, max($raw, $rem)) : max($raw, $rem);
        } else {
            $effective = max($raw, $rem);
        }

        return round(max(0.0, min(100.0, $effective)), 2);
    }

    /**
     * Compute Kurikulum Merdeka final rapor score (integer 1..100) from Sumatif components ONLY.
     * Asesmen Formatif is strictly kept out of numeric final score per PPA Revisi 2024/2025.
     *
     * @param  array<int, float>  $sumatifLmScores
     * @return array{rata_sumatif_lm: ?float, nilai_sts: ?float, nilai_sas: ?float, nilai_akhir: ?int}
     */
    public function calculateFinalScore(array $sumatifLmScores, ?float $stsScore, ?float $sasScore, object $skema): array
    {
        $cleanLm = array_values(array_map(fn ($v) => max(0.0, min(100.0, (float) $v)), $sumatifLmScores));
        $rataLm = !empty($cleanLm) ? round(array_sum($cleanLm) / count($cleanLm), 2) : null;
        $includeSts = (bool) ($skema->include_sts ?? true);
        $stsVal = ($includeSts && $stsScore !== null) ? round(max(0.0, min(100.0, $stsScore)), 2) : null;
        $sasVal = $sasScore !== null ? round(max(0.0, min(100.0, $sasScore)), 2) : null;

        $mode = (string) ($skema->mode_hitung ?? 'rata_rata');
        $rawFinal = null;

        if ($mode === 'pembobotan') {
            $wLm = max(0, (int) ($skema->bobot_sumatif ?? 60));
            $wSts = $includeSts ? max(0, (int) ($skema->bobot_sts ?? 20)) : 0;
            $wSas = max(0, (int) ($skema->bobot_sas ?? 20));

            $weightedSum = 0.0;
            $usedWeight = 0;

            if ($rataLm !== null && $wLm > 0) {
                $weightedSum += $rataLm * $wLm;
                $usedWeight += $wLm;
            }
            if ($stsVal !== null && $wSts > 0) {
                $weightedSum += $stsVal * $wSts;
                $usedWeight += $wSts;
            }
            if ($sasVal !== null && $wSas > 0) {
                $weightedSum += $sasVal * $wSas;
                $usedWeight += $wSas;
            }

            if ($usedWeight > 0) {
                $rawFinal = $weightedSum / $usedWeight;
            }
        } else {
            // Mode 'rata_rata' (PPA Revisi 2024/2025 equal-weight average across Sumatif LM + STS(opt) + SAS)
            $components = $cleanLm;
            if ($stsVal !== null) {
                $components[] = $stsVal;
            }
            if ($sasVal !== null) {
                $components[] = $sasVal;
            }
            if (!empty($components)) {
                $rawFinal = array_sum($components) / count($components);
            }
        }

        $nilaiAkhir = $rawFinal !== null
            ? max(1, min(100, (int) round($rawFinal)))
            : null;

        return [
            'rata_sumatif_lm' => $rataLm,
            'nilai_sts' => $stsVal,
            'nilai_sas' => $sasVal,
            'nilai_akhir' => $nilaiAkhir,
        ];
    }

    /**
     * Suggest T (Tercapai Optimal / OP) and R (Perlu Peningkatan / TR) marks per TP
     * that strictly satisfy e-Rapor SMA v2025.1 formula L7 ("Valid").
     *
     * Rules enforced from official template:
     * - If nilaiAkhir == 100: R count MUST be 0, T count MUST be >= 1.
     * - If nilaiAkhir in 1..99: R count MUST be >= 1, and when TP count >= 2, T count >= 1 as well.
     *
     * @param  array<int|string, float>  $tpAverageScores  map of tp_id => average score
     * @param  array<int, int|string>    $orderedTpIds     all active TP IDs for this mapel/class
     * @return array<string, string>  map of (string) tp_id => 'T'|'R'|''
     */
    public function suggestTpCapaian(?int $nilaiAkhir, array $tpAverageScores, array $orderedTpIds, int $kktp = 75): array
    {
        $ids = array_values(array_map('strval', $orderedTpIds));
        if ($nilaiAkhir === null || empty($ids)) {
            return [];
        }

        $marks = array_fill_keys($ids, '');
        $scores = [];
        foreach ($ids as $idx => $tpId) {
            $scores[$tpId] = array_key_exists($tpId, $tpAverageScores)
                ? (float) $tpAverageScores[$tpId]
                : (array_key_exists((int) $tpId, $tpAverageScores) ? (float) $tpAverageScores[(int) $tpId] : null);
        }

        // Case 1: Nilai Rapor = 100 -> 0 'R', at least 1 'T'
        if ($nilaiAkhir >= 100) {
            $hasAnyScore = count(array_filter($scores, fn ($v) => $v !== null)) > 0;
            if (!$hasAnyScore) {
                $marks[$ids[0]] = 'T';
                return $marks;
            }
            $maxVal = max(array_filter($scores, fn ($v) => $v !== null));
            foreach ($ids as $tpId) {
                if ($scores[$tpId] !== null && $scores[$tpId] >= $maxVal) {
                    $marks[$tpId] = 'T';
                }
            }
            if (!in_array('T', $marks, true)) {
                $marks[$ids[0]] = 'T';
            }
            return $marks;
        }

        // Case 2: Nilai Rapor 1..99 with only 1 TP -> must be 'R' for e-Rapor L7 === "Valid"
        if (count($ids) === 1) {
            $marks[$ids[0]] = 'R';
            return $marks;
        }

        // Case 3: Nilai Rapor 1..99 with >= 2 TPs -> at least 1 'T' (highest) and at least 1 'R' (lowest)
        $scored = array_filter($scores, fn ($v) => $v !== null);

        if (empty($scored)) {
            // Fallback when teacher only entered STS/SAS without TP-linked sumatif yet
            $marks[$ids[0]] = 'T';
            $marks[$ids[count($ids) - 1]] = 'R';
            return $marks;
        }

        // Sort scored TP IDs descending to find best & weakest deterministically
        $sortedDesc = $scored;
        arsort($sortedDesc, SORT_NUMERIC);
        $bestTpId = (string) array_key_first($sortedDesc);

        $sortedAsc = $scored;
        asort($sortedAsc, SORT_NUMERIC);
        $weakestTpId = (string) array_key_first($sortedAsc);

        if ($bestTpId === $weakestTpId) {
            // All scored TPs have the exact same score (or only 1 TP was scored): pick a different TP for 'R'
            foreach (array_reverse($ids) as $candidate) {
                if ($candidate !== $bestTpId) {
                    $weakestTpId = $candidate;
                    break;
                }
            }
        }

        $marks[$bestTpId] = 'T';
        $marks[$weakestTpId] = 'R';

        // Also flag clearly below-KKTP TPs as 'R' and clearly high TPs as 'T' (keeping best/weakest intact)
        $highThreshold = max($kktp + 10, 85);
        foreach ($ids as $tpId) {
            if ($tpId === $bestTpId || $tpId === $weakestTpId) {
                continue;
            }
            $val = $scores[$tpId];
            if ($val === null) {
                continue;
            }
            if ($val < $kktp) {
                $marks[$tpId] = 'R';
            } elseif ($val >= $highThreshold) {
                $marks[$tpId] = 'T';
            }
        }

        return $marks;
    }

    /**
     * Exact PHP equivalent of e-Rapor SMA v2025.1 Excel cell L7 validation formula:
     * IF(G="","",IF(G=100,IF(R>0,"Tidak Valid",IF((R+T)>0,"Valid","Tidak Valid")),IF(R=0,"Tidak Valid",IF((R+T)>0,"Valid","Tidak Valid"))))
     *
     * @param  array<string|int, string>  $tpMarks
     * @return array{valid: bool, status: string, reason: string, count_t: int, count_r: int}
     */
    public function validateEraporRowRule(?int $nilaiAkhir, array $tpMarks): array
    {
        $countT = 0;
        $countR = 0;
        foreach ($tpMarks as $mark) {
            $m = strtoupper(trim((string) $mark));
            if ($m === 'T') {
                $countT++;
            } elseif ($m === 'R') {
                $countR++;
            }
        }

        if ($nilaiAkhir === null) {
            return [
                'valid' => false,
                'status' => '',
                'reason' => 'Nilai akhir rapor belum tersedia (belum ada nilai sumatif).',
                'count_t' => $countT,
                'count_r' => $countR,
            ];
        }

        if ($nilaiAkhir < 1 || $nilaiAkhir > 100) {
            return [
                'valid' => false,
                'status' => 'Tidak Valid',
                'reason' => 'Nilai rapor harus bilangan bulat antara 1 sampai 100.',
                'count_t' => $countT,
                'count_r' => $countR,
            ];
        }

        if ($nilaiAkhir === 100) {
            if ($countR > 0) {
                return [
                    'valid' => false,
                    'status' => 'Tidak Valid',
                    'reason' => 'Nilai 100 tidak boleh memiliki TP bertanda R (Perlu Peningkatan).',
                    'count_t' => $countT,
                    'count_r' => $countR,
                ];
            }
            if ($countT <= 0) {
                return [
                    'valid' => false,
                    'status' => 'Tidak Valid',
                    'reason' => 'Nilai 100 wajib memilih minimal 1 TP bertanda T (Tercapai Optimal).',
                    'count_t' => $countT,
                    'count_r' => $countR,
                ];
            }
            return [
                'valid' => true,
                'status' => 'Valid',
                'reason' => '',
                'count_t' => $countT,
                'count_r' => $countR,
            ];
        }

        // Nilai 1..99
        if ($countR === 0) {
            return [
                'valid' => false,
                'status' => 'Tidak Valid',
                'reason' => 'Nilai di bawah 100 wajib memilih minimal 1 TP bertanda R (Perlu Peningkatan) agar Valid di e-Rapor.',
                'count_t' => $countT,
                'count_r' => $countR,
            ];
        }

        return [
            'valid' => true,
            'status' => 'Valid',
            'reason' => $countT === 0 && count($tpMarks) > 1
                ? 'Valid secara rumus e-Rapor, namun disarankan juga memilih minimal 1 TP bertanda T (Optimal).'
                : '',
            'count_t' => $countT,
            'count_r' => $countR,
        ];
    }

    /**
     * Generate Kurikulum Merdeka 2-paragraph preview descriptions matching e-Rapor logic.
     *
     * @param  array<string|int, string>  $tpMarks
     * @param  array<string|int, string>  $tpTextById
     * @return array{deskripsi_tertinggi: string, deskripsi_terendah: string}
     */
    public function buildDescriptions(?int $nilaiAkhir, array $tpMarks, array $tpTextById): array
    {
        $optimalTexts = [];
        $remedialTexts = [];

        foreach ($tpMarks as $tpId => $mark) {
            $m = strtoupper(trim((string) $mark));
            $text = trim((string) ($tpTextById[$tpId] ?? $tpTextById[(int) $tpId] ?? ''));
            if ($text === '') {
                continue;
            }
            // Lowercase first letter cleanly when embedding after prefix phrase
            $clean = rtrim($text, '. ');
            $formatted = mb_strtolower(mb_substr($clean, 0, 1)) . mb_substr($clean, 1);
            if ($m === 'T') {
                $optimalTexts[] = $formatted;
            } elseif ($m === 'R') {
                $remedialTexts[] = $formatted;
            }
        }

        $prefixT = ($nilaiAkhir !== null && $nilaiAkhir >= 90)
            ? 'Menunjukkan penguasaan yang sangat baik dalam '
            : 'Menunjukkan penguasaan yang baik dalam ';

        $descT = !empty($optimalTexts)
            ? $prefixT . $this->joinIndonesianList($optimalTexts) . '.'
            : '';

        $descR = !empty($remedialTexts)
            ? 'Perlu peningkatan dalam ' . $this->joinIndonesianList($remedialTexts) . '.'
            : '';

        return [
            'deskripsi_tertinggi' => $descT,
            'deskripsi_terendah' => $descR,
        ];
    }

    /**
     * Map Tingkat (10/11/12) to Kurikulum Merdeka SMA Fase (E/F).
     */
    public function resolveFaseFromTingkat(int|string|null $tingkat): string
    {
        $raw = strtoupper(trim((string) $tingkat));
        if (in_array($raw, ['10', 'X'], true)) {
            return 'E';
        }
        return 'F';
    }

    /**
     * Normalize Roman/numeric tingkat (X/XI/XII or 10/11/12) to integer 10/11/12.
     */
    public function normalizeTingkat(int|string|null $tingkat): int
    {
        $raw = strtoupper(trim((string) $tingkat));
        return match (true) {
            $raw === '10' || $raw === 'X' || str_starts_with($raw, 'X ') || str_starts_with($raw, 'X-') => 10,
            $raw === '11' || $raw === 'XI' || str_starts_with($raw, 'XI ') || str_starts_with($raw, 'XI-') => 11,
            $raw === '12' || $raw === 'XII' || str_starts_with($raw, 'XII ') || str_starts_with($raw, 'XII-') => 12,
            default => 10,
        };
    }

    private function joinIndonesianList(array $items): string
    {
        $count = count($items);
        if ($count === 0) {
            return '';
        }
        if ($count === 1) {
            return $items[0];
        }
        if ($count === 2) {
            return $items[0] . ' serta ' . $items[1];
        }
        $last = array_pop($items);
        return implode(', ', $items) . ', serta ' . $last;
    }
}
