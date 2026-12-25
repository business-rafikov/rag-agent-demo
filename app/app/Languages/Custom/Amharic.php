<?php

declare(strict_types=1);

namespace App\Languages\Custom;

use App\Languages\Keywords\KeywordSearch;
use App\Search\FullText;
use App\Support\Text;

/**
 * Prepares Amharic for keyword search, because words change form and some letters have several spellings.
 * Rules: claude/features/language-search.md.
 */
final class Amharic extends KeywordSearch
{
    /** Letters that sound the same, as rows of eight in the Unicode table: from => to */
    private const array SAME = [
        0x1210 => 0x1200,
        0x1280 => 0x1200,
        0x1220 => 0x1230,
        0x12d0 => 0x12a0,
        0x1340 => 0x1338,
    ];

    public function version(): int
    {
        return 1;
    }

    public function columns(string $text): array
    {
        if (!$this->concerns($text)) {
            return [];
        }

        return ['amharic_exact' => self::exact($text), 'amharic_loose' => self::loose($text)];
    }

    public function find(string $question, FullText $index): array
    {
        if (!$this->concerns($question)) {
            return [];
        }

        // Exact matches always stand above loose ones.
        return array_values(
            array_unique([
                ...$index->find('amharic_exact', self::exact($question)),
                ...$index->find('amharic_loose', self::loose($question), natural: true),
            ]),
        );
    }

    /** Whole words. */
    private static function exact(string $text): string
    {
        return implode(
            ' ',
            array_map(fn($word) => 'e' . implode('', array_map(fn($c) => dechex($c), $word)), self::words($text)),
        );
    }

    /** Pairs of neighbouring consonants without vowels. */
    private static function loose(string $text): string
    {
        $pieces = [];
        foreach (self::words($text) as $word) {
            $word = array_map(fn($c) => $c & ~7, $word);
            for ($i = 0; $i < count($word) - 1; $i++) {
                $pieces[] = 'l' . dechex($word[$i]) . dechex($word[$i + 1]);
            }
        }

        return implode(' ', $pieces);
    }

    /** @return list<list<int>> words as lists of letter codes */
    private static function words(string $text): array
    {
        preg_match_all('/[\x{1200}-\x{135A}]+/u', Text::clean($text), $matches);

        return array_map(
            fn($word) => array_map(function ($letter) {
                $code = mb_ord($letter);

                return isset(self::SAME[$code & ~7]) ? self::SAME[$code & ~7] + ($code & 7) : $code;
            }, mb_str_split($word)),
            $matches[0],
        );
    }
}
