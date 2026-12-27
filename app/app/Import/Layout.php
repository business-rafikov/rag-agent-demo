<?php

declare(strict_types=1);

namespace App\Import;

use App\Languages\Language;

/**
 * Turns words with positions into text lines and table rows. Used for PDF files and for scans.
 * A word is [text, left, top, right, bottom], measured from the top left corner of the page.
 */
final class Layout
{
    /**
     * Text in the order of the file, which follows columns and table cells correctly.
     *
     * @param  list<array>  $words  the sixth value of a word is its number
     * @param  bool  $isScan  scans have no useful order across table cells, so whole rows are used
     * @return array{string, list<array{int, int}>, list<int>} text, place of each word in it, number of each word
     */
    public static function getText(array $words, bool $isScan = false): array
    {
        $lines = [];
        if ($isScan) {
            $lines = self::groupRows($words);
            $words = [];
        }
        $line = [];
        foreach ($words as $word) {
            $last = end($line);
            if ($last && !(self::isSameRow($last, $word) && self::continues($line, $word))) {
                $lines[] = $line;
                $line = [];
            }
            $line[] = $word;
        }
        if ($line) {
            $lines[] = $line;
        }

        $text = '';
        $positions = $numbers = [];
        foreach ($lines as $line) {
            $text .= $text === '' ? '' : "\n";
            foreach (self::splitCells($line) as $n => $cell) {
                $text .= $n ? ' | ' : '';
                foreach ($cell as $i => $word) {
                    $text .= $i ? ' ' : '';
                    $positions[] = [mb_strlen($text), mb_strlen($word[0])];
                    $numbers[] = $word[5] ?? 0;
                    $text .= $word[0];
                }
            }
        }

        return [$text, $positions, $numbers];
    }

    /**
     * Rows by position on the page, for reading tables.
     *
     * @return list<list<array{text: string, left: float, right: float, top: float, bottom: float}>>
     */
    public static function getRows(array $words): array
    {
        return array_map(
            fn($row) => array_map(
                fn($cell) => [
                    'text' => implode(' ', array_column($cell, 0)),
                    'left' => min(array_column($cell, 1)),
                    'right' => max(array_column($cell, 3)),
                    'top' => min(array_column($cell, 2)),
                    'bottom' => max(array_column($cell, 4)),
                ],
                self::splitCells($row),
            ),
            self::groupRows($words),
        );
    }

    /** @return list<list<array>> */
    private static function groupRows(array $words): array
    {
        usort($words, fn($a, $b) => $a[2] + $a[4] <=> $b[2] + $b[4]);
        ['row_distance' => $distance, 'row_height' => $highest] = config('reading.layout');
        $rows = [];
        foreach ($words as $word) {
            $isPlaced = false;
            for ($i = count($rows) - 1; $i >= max(0, count($rows) - 3); $i--) {
                // Compared with the average of the row, because letters and digits have different heights.
                $middle =
                    (array_sum(array_column($rows[$i], 2)) + array_sum(array_column($rows[$i], 4))) /
                    2 /
                    count($rows[$i]);
                $height = max($word[4] - $word[2], $rows[$i][0][4] - $rows[$i][0][2]);
                if (abs(($word[2] + $word[4]) / 2 - $middle) < $distance * min($height, $highest)) {
                    $rows[$i][] = $word;
                    $isPlaced = true;
                    break;
                }
            }
            $isPlaced || ($rows[] = [$word]);
        }

        return $rows;
    }

    private static function isSameRow(array $a, array $b): bool
    {
        $overlap = min($a[4], $b[4]) - max($a[2], $b[2]);

        return $overlap > config('reading.layout.same_row') * min($a[4] - $a[2], $b[4] - $b[2]);
    }

    /** False when the next word starts further back, which means a new column or cell above. */
    private static function continues(array $line, array $word): bool
    {
        $below = config('reading.layout.below');
        $overlapping = array_filter(
            $line,
            fn($w) => min($w[3], $word[3]) - max($w[1], $word[1]) > $below * min($w[3] - $w[1], $word[3] - $word[1]),
        );

        return !$overlapping;
    }

    /**
     * Splits a row at wide gaps and puts cells and words into reading order.
     *
     * @return list<list<array>>
     */
    private static function splitCells(array $row): array
    {
        $rtl = 0;
        foreach ($row as $word) {
            $rtl += self::isRtl($word[0]) ? 1 : 0;
        }
        usort($row, fn($a, $b) => $a[1] <=> $b[1]);
        $cells = [];
        foreach ($row as $word) {
            $last = $cells ? end($cells[count($cells) - 1]) : null;
            if (
                $last === null
                || config('reading.layout.cell_gap') * max(8.0, $word[4] - $word[2], $last[4] - $last[2]) <
                    $word[1] - $last[3]
            ) {
                $cells[] = [];
            }
            $cells[count($cells) - 1][] = $word;
        }
        $cells = array_map(
            fn($cell) => array_filter($cell, fn($w) => self::isRtl($w[0])) ? self::orderRightToLeft($cell) : $cell,
            $cells,
        );

        return $rtl ? array_reverse($cells) : $cells;
    }

    /** Right-to-left order in which neighbouring Latin words and numbers keep their own order. */
    private static function orderRightToLeft(array $cell): array
    {
        $result = [];
        $run = [];
        foreach (array_reverse($cell) as $word) {
            if (self::isRtl($word[0]) || !preg_match('/[\p{L}\p{N}]/u', $word[0])) {
                array_push($result, ...array_reverse($run));
                $run = [];
                $result[] = $word;
            } else {
                $run[] = $word;
            }
        }
        array_push($result, ...array_reverse($run));

        return $result;
    }

    /** Pattern for a letter of a script that is written from right to left. Digits run from left to right there too. */
    private static function getRtlLetters(): string
    {
        static $pattern = null;

        return $pattern ??=
            '/(?![' .
            implode('', Language::getDigits()) .
            '])' .
            Language::getLetterOf(array_filter(config('languages'), fn($l) => $l['direction'] === 'rtl')) .
            '/u';
    }

    public static function isRtl(string $text): bool
    {
        return (bool) preg_match(self::getRtlLetters(), $text);
    }
}
