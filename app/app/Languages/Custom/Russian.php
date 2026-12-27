<?php

declare(strict_types=1);

namespace App\Languages\Custom;

use App\Languages\Keywords\KeywordSearch;
use App\Search\FullText;
use App\Support\Text;

/**
 * Prepares Russian for keyword search, because words change their endings: "цена", "цены", "цену".
 * Rules: claude/features/language-search.md.
 */
final class Russian extends KeywordSearch
{
    /** Endings of nouns, adjectives and participles */
    private const array ENDINGS = [
        ...['иями', 'ями', 'ами', 'ыми', 'ими', 'ием', 'иям', 'иях', 'ией'],
        ...['его', 'ого', 'ему', 'ому', 'ов', 'ев', 'ей', 'ой', 'ий', 'ый'],
        ...['ая', 'яя', 'ое', 'ее', 'ие', 'ые', 'ую', 'юю', 'ою', 'ею'],
        ...['ом', 'ем', 'ам', 'ям', 'ах', 'ях', 'ым', 'им', 'ых', 'их'],
        ...['ия', 'ию', 'ии', 'ья', 'ью', 'ье', 'ьи'],
        ...['а', 'я', 'о', 'е', 'и', 'ы', 'у', 'ю', 'ь', 'й'],
    ];

    /** Letters that always stay, so that short words do not become equal */
    private const int SHORTEST = 3;

    public function getVersion(): int
    {
        return 1;
    }

    public function getColumns(string $text): array
    {
        return $this->concerns($text) ? ['russian_stems' => implode(' ', self::getStems($text))] : [];
    }

    public function find(string $question, FullText $index): array
    {
        $stems = array_slice(array_values(array_unique(self::getStems($question))), 0, config('demo.search.words.max'));

        return $stems ? $index->find('russian_stems', implode(' ', $stems)) : [];
    }

    /** @return list<string> the words of a text without their endings */
    private static function getStems(string $text): array
    {
        preg_match_all('/\p{Cyrillic}{' . self::SHORTEST . ',}/u', mb_strtolower(Text::clean($text)), $words);
        // The shortest possible beginning leaves the longest ending.
        $ending = '/^(.{' . self::SHORTEST . ',}?)(?:' . implode('|', self::ENDINGS) . ')$/u';

        return preg_replace($ending, '$1', str_replace('ё', 'е', $words[0]));
    }
}
