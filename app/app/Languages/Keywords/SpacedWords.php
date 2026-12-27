<?php

declare(strict_types=1);

namespace App\Languages\Keywords;

use Amaccis\Stemmer\Stemmer;
use App\Languages\Language;
use App\Search\FullText;

/**
 * Languages with spaces between words. The Snowball library removes the endings of words, so that "цена" also finds "цены".
 * Rules: claude/features/language-search.md.
 */
final class SpacedWords extends KeywordSearch
{
    /** @var array<string, Stemmer> name of the algorithm => stemmer */
    private array $stemmers = [];

    public function getVersion(): int
    {
        return 1;
    }

    public function getColumns(string $text): array
    {
        return ['stems' => $this->getStems($this->getWords($text))];
    }

    public function find(string $question, FullText $index): array
    {
        $words = array_filter(
            $this->getWords($question),
            fn($word) => mb_strlen($word) >= config('demo.search.words.min') || ctype_digit($word),
        );
        $words = array_slice(array_unique($words), 0, config('demo.search.words.max'));

        return $words ? $index->find('stems', $this->getStems($words)) : [];
    }

    /** @return list<string> words without those in the script of a language with another class */
    private function getWords(string $text): array
    {
        $others = Language::getLetterOf(array_diff_key(config('languages'), $this->languages));
        $text = preg_replace("/$others+/u", ' ', mb_strtolower(Language::normalise($text)));
        preg_match_all('/[\p{L}\p{M}\d]+/u', $text, $matches);

        return $matches[0];
    }

    /** @param array<string> $words */
    private function getStems(array $words): string
    {
        return implode(' ', array_merge(...array_map($this->getStemsOfWord(...), array_values($words))));
    }

    /** @return array<string> one stem for each language with this script, because a passage can mix languages */
    private function getStemsOfWord(string $word): array
    {
        $stems = [];
        foreach ($this->languages as $language) {
            $script = $language['script'] ?? config('reading.detection.main_script');
            if (isset($language['stemmer']) && preg_match("/^\\p{{$script}}/u", $word)) {
                $stems[] = $this->getStemmer($language['stemmer'])->stemWord($word);
            }
        }

        return array_unique($stems ?: [$word]);
    }

    private function getStemmer(string $algorithm): Stemmer
    {
        return $this->stemmers[$algorithm] ??= new Stemmer($algorithm);
    }
}
