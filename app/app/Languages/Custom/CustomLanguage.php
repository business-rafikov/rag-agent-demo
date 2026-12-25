<?php

namespace App\Languages\Custom;

use Closure;

/**
 * Keyword search for a language that the normal indexes cannot handle. Each such language has one class in this folder,
 * named in config/languages.php, and its own columns in the table docs.search_text.
 */
interface CustomLanguage
{
    /** Increase the number after a change of the rules; the columns are then filled again. */
    public function version(): int;

    /** @return array<string, string> column => prepared text of a passage */
    public function columns(string $text): array;

    /**
     * Searches for the words of a question.
     *
     * @param  Closure(string $column, string $words, bool $natural): list<int>  $match  finds passages; "natural" prefers rare words
     * @return list<int> passages, best first
     */
    public function find(string $question, Closure $match): array;
}
