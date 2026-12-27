<?php

declare(strict_types=1);

namespace App\Languages\Keywords;

use App\Languages\Language;
use App\Search\FullText;

/** Languages with spaces between words. */
final class SpacedWords extends KeywordSearch
{
    public function find(string $question, FullText $index): array
    {
        $others = Language::getLetterOf(array_diff_key(config('languages'), $this->languages));
        $words = $this->getWords(preg_replace("/$others+/u", ' ', Language::normalise($question)));

        return $words ? $index->find('body', implode(' ', array_map($this->getPattern(...), $words))) : [];
    }

    /** Long words also match other endings, as in Russian or French. */
    private function getPattern(string $word): string
    {
        if (mb_strlen($word) < config('demo.search.words.cut_from') || !preg_match('/^\p{L}+$/u', $word)) {
            return $word;
        }

        return mb_substr($word, 0, (int) ceil(mb_strlen($word) * config('demo.search.words.cut_to'))) . '*';
    }

    /** @return list<string> */
    private function getWords(string $text): array
    {
        preg_match_all('/[\p{L}\p{M}\d]+/u', $text, $matches);

        return array_slice(
            array_values(
                array_unique(
                    array_filter(
                        $matches[0],
                        fn($w) => mb_strlen($w) >= config('demo.search.words.min') || preg_match('/^\d+$/', $w),
                    ),
                ),
            ),
            0,
            config('demo.search.words.max'),
        );
    }
}
