<?php

declare(strict_types=1);

namespace App\Support;

/** Finds a quote in a text, although spaces, line breaks or kinds of quotation marks may differ. */
final class Highlight
{
    /** @return array{int, int}|null start and length in characters */
    public static function find(string $text, string $quote): ?array
    {
        [$plain, $positions] = self::reduce($text);
        [$wanted] = self::reduce($quote);
        if ($wanted === '') {
            return null;
        }
        $at = mb_strpos($plain, $wanted);
        // A number must not be found inside a longer one: "4.60" is not a quote from "14.60".
        while ($at !== false) {
            $end = $at + mb_strlen($wanted);
            if (!self::cutsNumber($text, $positions, $at) && !self::cutsNumber($text, $positions, $end)) {
                return [$positions[$at], $positions[$end - 1] - $positions[$at] + 1];
            }
            $at = mb_strpos($plain, $wanted, $at + 1);
        }

        return null;
    }

    /**
     * Rectangles of a part of a page, one per line.
     *
     * @param  list<array{int, int, float, float, float, float}>  $words  start, length, left, top, right, bottom
     * @return list<array{float, float, float, float}>
     */
    public static function getRectangles(array $words, int $start, int $length): array
    {
        $lines = [];
        foreach ($words as [$from, $count, $left, $top, $right, $bottom]) {
            if ($from + $count <= $start || $from >= $start + $length) {
                continue;
            }
            $last = count($lines) - 1;
            $middle = ($top + $bottom) / 2;
            if ($last >= 0 && $middle > $lines[$last][1] && $middle < $lines[$last][3]) {
                $lines[$last] = [
                    min($lines[$last][0], $left),
                    min($lines[$last][1], $top),
                    max($lines[$last][2], $right),
                    max($lines[$last][3], $bottom),
                ];
            } else {
                $lines[] = [$left, $top, $right, $bottom];
            }
        }

        return $lines;
    }

    private static function cutsNumber(string $text, array $positions, int $at): bool
    {
        if ($at === 0 || $at >= count($positions) || $positions[$at] !== $positions[$at - 1] + 1) {
            return false;
        }

        return (bool) preg_match('/^(?:\d[\d]|\d[.,]|[.,]\d)$/u', mb_substr($text, $positions[$at] - 1, 2))
            && preg_match('/\d/u', mb_substr($text, $positions[$at], 2));
    }

    /** @return array{string, list<int>} the text without spaces and table lines, and the original position of each character */
    private static function reduce(string $text): array
    {
        static $same = [
            '“' => '"',
            '”' => '"',
            '„' => '"',
            '«' => '"',
            '»' => '"',
            '’' => "'",
            '‘' => "'",
            '–' => '-',
            '—' => '-',
            '−' => '-',
            '‑' => '-',
        ];
        $plain = '';
        $positions = [];
        foreach (mb_str_split($text) as $i => $char) {
            if (preg_match('/^[\s|>*\x{00a0}\x{200b}\x{200e}\x{200f}\x{202a}-\x{202e}\x{2066}-\x{2069}]$/u', $char)) {
                continue;
            }
            $plain .= mb_strtolower($same[$char] ?? $char);
            $positions[] = $i;
        }

        return [$plain, $positions];
    }
}
