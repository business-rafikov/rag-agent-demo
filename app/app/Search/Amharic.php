<?php

namespace App\Search;

use App\Support\Text;

/**
 * Prepares Amharic for keyword search, because words change form and some letters have several spellings.
 * Rules: claude/features/language-search.md. Increase VERSION after a change; the search columns are then rebuilt.
 */
final class Amharic
{
    public const VERSION = 1;

    /** Letters that sound the same, as rows of eight in the Unicode table: from => to */
    private const SAME = [0x1210 => 0x1200, 0x1280 => 0x1200, 0x1220 => 0x1230, 0x12D0 => 0x12A0, 0x1340 => 0x1338];

    /** Whole words. */
    public static function exact(string $text): string
    {
        return implode(' ', array_map(fn ($word) => 'e'.implode('', array_map(fn ($c) => dechex($c), $word)), self::words($text)));
    }

    /** Pairs of neighbouring consonants without vowels. */
    public static function loose(string $text): string
    {
        $pieces = [];
        foreach (self::words($text) as $word) {
            $word = array_map(fn ($c) => $c & ~7, $word);
            for ($i = 0; $i < count($word) - 1; $i++) {
                $pieces[] = 'l'.dechex($word[$i]).dechex($word[$i + 1]);
            }
        }

        return implode(' ', $pieces);
    }

    /** @return list<list<int>> words as lists of letter codes */
    private static function words(string $text): array
    {
        preg_match_all('/[\x{1200}-\x{135A}]+/u', Text::clean($text), $matches);

        return array_map(fn ($word) => array_map(function ($letter) {
            $code = mb_ord($letter);

            return isset(self::SAME[$code & ~7]) ? self::SAME[$code & ~7] + ($code & 7) : $code;
        }, mb_str_split($word)), $matches[0]);
    }
}
