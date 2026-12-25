<?php

namespace App\Support;

use Normalizer;

/** Small helpers for text in all eight languages. */
final class Text
{
    /** Marks that only control the writing direction. */
    private const DIRECTION = '/[\x{200e}\x{200f}\x{202a}-\x{202e}\x{2066}-\x{2069}\x{feff}]/u';

    private const DIGITS = ['٠١٢٣٤٥٦٧٨٩', '۰۱۲۳۴۵۶۷۸۹', '០១២៣៤៥៦៧៨៩', '०१२३४५६७८९'];

    public static function clean(string $text): string
    {
        $text = mb_scrub($text, 'UTF-8');
        $text = Normalizer::normalize($text, Normalizer::NFC) ?: $text;
        $text = preg_replace(self::DIRECTION, '', $text);

        return preg_replace('/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/', '', str_replace(["\r\n", "\r"], "\n", $text));
    }

    public static function asciiDigits(string $text): string
    {
        static $map = null;
        if ($map === null) {
            foreach (self::DIGITS as $digits) {
                foreach (mb_str_split($digits) as $value => $digit) {
                    $map[$digit] = (string) $value;
                }
            }
        }

        return strtr($text, $map);
    }

    /** A number as people write it: "1,234.50", "1 234,50" or "12,34,567.50". Null if it is not a number. */
    public static function number(?string $text): ?float
    {
        $text = self::asciiDigits(trim((string) $text));
        $text = preg_replace('/[\s\x{00a0}\x{202f}\x{066c}’\']/u', '', $text);
        $text = preg_replace('/(VCR|crowns?|крон\w*|元)$/iu', '', str_replace('٫', '.', $text));
        if (! preg_match('/^-?\d[\d.,]*$/', $text)) {
            return null;
        }
        $last = max((int) strrpos($text, '.'), (int) strrpos($text, ','));
        if ($last > 0) {
            $decimals = strlen($text) - $last - 1;
            $same = substr_count($text, $text[$last]);
            $isDecimal = $decimals !== 3 && $same === 1;
            $whole = preg_replace('/[.,]/', '', substr($text, 0, $last));
            $text = $isDecimal ? $whole.'.'.substr($text, $last + 1) : $whole.substr($text, $last + 1);
        }

        return (float) $text;
    }

    /** All dates in a text, in reading order. Ethiopian dates are skipped, because the forms also show the common calendar. */
    public static function dates(string $text): array
    {
        $text = self::asciiDigits($text);
        $months = ['jan' => 1, 'feb' => 2, 'fév' => 2, 'fev' => 2, 'mar' => 3, 'apr' => 4, 'avr' => 4, 'may' => 5, 'mai' => 5, 'jun' => 6, 'juin' => 6, 'jul' => 7, 'juil' => 7, 'aug' => 8, 'aoû' => 8, 'aou' => 8, 'sep' => 9, 'oct' => 10, 'nov' => 11, 'dec' => 12, 'déc' => 12];
        $text = preg_replace('#\d{1,2}/\d{1,2}/\d{4}\s*ዓ\s*[.፡]?\s*ም\s*\.?#u', '', $text);
        preg_match_all('#(?<y>\d{4})-(?<m>\d{2})-(?<d>\d{2})|(?<d2>\d{1,2})[./-](?<m2>\d{1,2})[./-](?<y2>\d{4})|(?<y3>\d{4})\s*年\s*(?<m3>\d{1,2})\s*月\s*(?<d3>\d{1,2})\s*日|(?<d4>\d{1,2})\s+(?<m4>\p{L}{3,9})\.?\s+(?<y4>\d{4})#u', $text, $matches, PREG_SET_ORDER);
        $dates = [];
        foreach ($matches as $m) {
            if (($m['y'] ?? '') !== '') {
                $date = [$m['y'], $m['m'], $m['d']];
            } elseif (($m['y2'] ?? '') !== '') {
                $date = [$m['y2'], $m['m2'], $m['d2']];
            } elseif (($m['y3'] ?? '') !== '') {
                $date = [$m['y3'], $m['m3'], $m['d3']];
            } else {
                $name = mb_strtolower($m['m4']);
                $month = $months[mb_substr($name, 0, 4)] ?? $months[mb_substr($name, 0, 3)] ?? 0;
                $date = [$m['y4'], $month, $m['d4']];
            }
            if (checkdate((int) $date[1], (int) $date[2], (int) $date[0])) {
                $dates[] = sprintf('%04d-%02d-%02d', ...$date);
            }
        }

        return $dates;
    }

    /** Similarity of two short texts, from 0 to 1, counted in characters. */
    public static function similarity(string $a, string $b): float
    {
        $a = mb_str_split(self::key($a));
        $b = mb_str_split(self::key($b));
        $longest = max(count($a), count($b));
        if ($longest === 0) {
            return 0.0;
        }
        $row = range(0, count($b));
        foreach ($a as $i => $x) {
            $previous = $row;
            $row[0] = $i + 1;
            foreach ($b as $j => $y) {
                $row[$j + 1] = min($previous[$j + 1] + 1, $row[$j] + 1, $previous[$j] + ($x === $y ? 0 : 1));
            }
        }

        return 1 - end($row) / $longest;
    }

    /** Lower case letters and digits only, to compare names and labels. */
    public static function key(string $text): string
    {
        $text = Normalizer::normalize($text, Normalizer::NFKD) ?: $text;
        $text = preg_replace('/[\x{0300}-\x{036f}\x{064b}-\x{065f}\x{0640}]/u', '', $text);

        return mb_strtolower(preg_replace('/[^\p{L}\p{M}\p{N}]+/u', '', self::asciiDigits($text)));
    }
}
