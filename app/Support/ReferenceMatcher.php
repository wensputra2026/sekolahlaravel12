<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ReferenceMatcher
{
    /**
     * Extract flat string option values from mixed collections/arrays of strings or objects.
     *
     * @return array<int, string>
     */
    private static function extractOptionStrings(iterable $options): array
    {
        $out = [];
        foreach ($options as $key => $val) {
            if (is_array($val)) {
                $s = (string) ($val['value'] ?? $val['label'] ?? '');
            } elseif (is_object($val)) {
                $s = (string) ($val->nama ?? $val->label ?? $val->value ?? '');
            } elseif (is_string($key) && !is_numeric($key) && is_string($val)) {
                $s = $key;
            } else {
                $s = (string) $val;
            }
            $s = trim($s);
            if ($s !== '') {
                $out[] = $s;
            }
        }
        return array_values(array_unique($out));
    }

    /**
     * Match an agama string (e.g. "Kristen", "Katholik", "Buddha") to the canonical option in $options.
     */
    public static function matchAgama(?string $raw, iterable $options = []): string
    {
        $clean = trim((string) $raw);
        if ($clean === '' || $clean === '-') {
            return '';
        }

        $candidates = self::extractOptionStrings($options);
        if (empty($candidates) && Schema::hasTable('agama')) {
            $candidates = DB::table('agama')->orderBy('nama')->pluck('nama')->map(fn ($v) => (string) $v)->all();
        }
        if (empty($candidates)) {
            $candidates = ['Islam', 'Kristen / Protestan', 'Katolik', 'Hindu', 'Budha', 'Khong Hu Chu'];
        }

        $lower = strtolower($clean);

        // 1. Exact case-insensitive match
        foreach ($candidates as $opt) {
            if (strtolower($opt) === $lower) {
                return $opt;
            }
        }

        // 2. Canonical Indonesian Dapodik/BDC religion alias matching
        $needleGroup = match (true) {
            str_contains($lower, 'kristen') || str_contains($lower, 'protestan') => ['kristen', 'protestan'],
            str_contains($lower, 'katolik') || str_contains($lower, 'katholik') => ['katolik', 'katholik'],
            str_contains($lower, 'islam') => ['islam'],
            str_contains($lower, 'hindu') => ['hindu'],
            str_contains($lower, 'budha') || str_contains($lower, 'buddha') => ['budha', 'buddha'],
            str_contains($lower, 'kong') || str_contains($lower, 'khong') => ['kong', 'khong'],
            str_contains($lower, 'kepercayaan') || str_contains($lower, 'penghayat') => ['kepercayaan', 'penghayat'],
            default => [],
        };

        foreach ($needleGroup as $needle) {
            foreach ($candidates as $opt) {
                if (str_contains(strtolower($opt), $needle)) {
                    return $opt;
                }
            }
        }

        return $clean;
    }

    /**
     * Normalize citizenship strings ("Indonesia", "WNI", "ID") to "Indonesia (WNI)" / "Asing (WNA)".
     */
    public static function matchKewarganegaraan(?string $raw): string
    {
        $clean = trim((string) $raw);
        if ($clean === '' || $clean === '-') {
            return 'Indonesia (WNI)';
        }

        $lower = strtolower($clean);
        if (
            in_array($lower, ['indonesia', 'wni', 'id', 'idn', 'indonesia (wni)'], true)
            || str_contains($lower, 'indonesia')
            || str_contains($lower, 'wni')
        ) {
            return 'Indonesia (WNI)';
        }
        if (in_array($lower, ['wna', 'asing', 'asing (wna)'], true) || str_contains($lower, 'asing') || str_contains($lower, 'wna')) {
            return 'Asing (WNA)';
        }

        return $clean;
    }

    /**
     * Match Pangkat/Golongan codes like "IV/b" or "Juru Muda - I/a" against reference options like "IV/b - Pembina Tk. I".
     */
    public static function matchPangkatGolongan(?string $raw, iterable $options = []): string
    {
        $clean = trim((string) $raw);
        if ($clean === '' || $clean === '-') {
            return '';
        }

        $matched = self::matchOption($clean, $options);
        $candidates = self::extractOptionStrings($options);
        if (in_array($matched, $candidates, true)) {
            return $matched;
        }

        // Extract roman rank code such as IV/b, III/d, I/a
        if (preg_match('/\b(IV|III|II|I)\s*\/\s*([a-e])\b/i', $clean, $m)) {
            $codeLower = strtolower($m[1] . '/' . $m[2]);
            foreach ($candidates as $opt) {
                $optLower = strtolower($opt);
                if (str_starts_with($optLower, $codeLower . ' ') || str_starts_with($optLower, $codeLower . '-') || $optLower === $codeLower) {
                    return $opt;
                }
            }
        }

        return $clean;
    }

    /**
     * Case-insensitive, punctuation-insensitive, and alias-aware match against reference options.
     */
    public static function matchOption(?string $raw, iterable $options, array $aliases = []): string
    {
        $clean = trim((string) $raw);
        if ($clean === '' || $clean === '-') {
            return '';
        }

        $candidates = self::extractOptionStrings($options);
        if (empty($candidates)) {
            return $clean;
        }

        $lower = strtolower($clean);
        if (isset($aliases[$lower])) {
            $aliasTarget = strtolower((string) $aliases[$lower]);
            foreach ($candidates as $opt) {
                if (strtolower($opt) === $aliasTarget) {
                    return $opt;
                }
            }
        }

        foreach ($candidates as $opt) {
            if (strtolower($opt) === $lower) {
                return $opt;
            }
        }

        $norm = static fn (string $s): string => (string) preg_replace('/[^a-z0-9]/', '', strtolower($s));
        $cleanNorm = $norm($clean);
        if ($cleanNorm !== '') {
            foreach ($candidates as $opt) {
                if ($norm($opt) === $cleanNorm) {
                    return $opt;
                }
            }
        }

        return $clean;
    }
}
