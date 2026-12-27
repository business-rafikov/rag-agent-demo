<?php

declare(strict_types=1);

namespace App\Support;

use App\Languages\Language;
use Normalizer;

/** Small helpers for text in all languages of config/languages.php. */
final class Text
{
    /**
     * Invisible characters by the Unicode property "Default_Ignorable_Code_Point": direction marks, word joiners, variation
     * selectors and "tag" characters, which can carry a hidden text. Three stay, because words are written with them: the
     * zero-width space, the non-joiner and the joiner.
     */
    private const INVISIBLE = '/(?![\x{200b}-\x{200d}])\p{Default_Ignorable_Code_Point}/u';

    public static function clean(string $text): string
    {
        $text = mb_scrub($text, 'UTF-8');
        $text = Normalizer::normalize($text, Normalizer::NFC) ?: $text;
        $text = preg_replace(self::INVISIBLE, '', $text);

        return preg_replace('/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/', '', str_replace(["\r\n", "\r"], "\n", $text));
    }

    public static function convertDigits(string $text): string
    {
        static $map = null;
        if ($map === null) {
            foreach (Language::getDigits() as $digits) {
                foreach (mb_str_split($digits) as $value => $digit) {
                    $map[$digit] = (string) $value;
                }
            }
        }

        return strtr($text, $map);
    }

    /** A number as people write it: "1,234.50", "1 234,50" or "12,34,567.50". Null if it is not a number or too large. */
    public static function parseNumber(?string $text): ?float
    {
        $text = self::convertDigits(trim((string) $text));
        $text = strtr($text, array_merge(...array_values(Language::getAll('number_marks'))));
        $text = preg_replace('/[\s\x{00a0}\x{202f}’\']/u', '', $text);
        $currency = implode('|', [config('company.currency'), ...array_values(Language::getAll('currency'))]);
        // A dot after the number is the end of a sentence or a spot on a scan.
        $text = rtrim(preg_replace("/^(?:$currency)|(?:$currency)$/iu", '', $text), '.,');
        if (!preg_match('/^-?\d[\d.,]*$/', $text)) {
            return null;
        }
        $last = max((int) strrpos($text, '.'), (int) strrpos($text, ','));
        if ($last > 0) {
            $decimals = strlen($text) - $last - 1;
            $same = substr_count($text, $text[$last]);
            $whole = preg_replace('/[.,]/', '', substr($text, 0, $last));
            // Three digits after the mark are thousands, except in "0.500".
            $isDecimal = $same === 1 && ($decimals !== 3 || in_array($whole, ['0', '-0'], true));
            $text = $isDecimal ? $whole . '.' . substr($text, $last + 1) : $whole . substr($text, $last + 1);
        }

        return abs((float) $text) <= config('company.largest_number') ? (float) $text : null;
    }

    /** All dates in a text, in reading order. Dates of other calendars are skipped, because the forms also show the common one. */
    public static function findDates(string $text): array
    {
        $text = self::convertDigits($text);
        $months = array_merge(...array_values(Language::getAll('months')));
        $text = preg_replace(array_values(Language::getAll('ignored_dates')), '', $text);
        // Dates written in the way of one language get the common form first.
        $text = preg_replace_callback(
            array_values(Language::getAll('dates')),
            fn(array $m) => sprintf('%04d-%02d-%02d', $m['y'], $m['m'], $m['d']),
            $text,
        );
        preg_match_all(
            '#(?<y>\d{4})-(?<m>\d{2})-(?<d>\d{2})|(?<d2>\d{1,2})[./-](?<m2>\d{1,2})[./-](?<y2>\d{4})|(?<d4>\d{1,2})\s+(?<m4>\p{L}{3,9})\.?\s+(?<y4>\d{4})#u',
            $text,
            $matches,
            PREG_SET_ORDER,
        );
        $dates = [];
        foreach ($matches as $m) {
            if (($m['y'] ?? '') !== '') {
                $date = [$m['y'], $m['m'], $m['d']];
            } elseif (($m['y2'] ?? '') !== '') {
                $date = [$m['y2'], $m['m2'], $m['d2']];
            } else {
                $name = mb_strtolower($m['m4']);
                $month = $months[mb_substr($name, 0, 4)] ?? ($months[mb_substr($name, 0, 3)] ?? 0);
                $date = [$m['y4'], $month, $m['d4']];
            }
            if (checkdate((int) $date[1], (int) $date[2], (int) $date[0])) {
                $dates[] = sprintf('%04d-%02d-%02d', ...$date);
            }
        }

        return $dates;
    }

    /** Similarity of two short texts, from 0 to 1, counted in characters. */
    public static function calculateSimilarity(string $a, string $b): float
    {
        $a = mb_str_split(self::getKey($a));
        $b = mb_str_split(self::getKey($b));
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
    public static function getKey(string $text): string
    {
        $text = Normalizer::normalize($text, Normalizer::NFKD) ?: $text;
        $text = preg_replace('/[\x{0300}-\x{036f}\x{064b}-\x{065f}\x{0640}]/u', '', $text);

        return mb_strtolower(preg_replace('/[^\p{L}\p{M}\p{N}]+/u', '', self::convertDigits($text)));
    }
}
