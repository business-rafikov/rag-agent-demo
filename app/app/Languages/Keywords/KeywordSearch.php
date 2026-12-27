<?php

declare(strict_types=1);

namespace App\Languages\Keywords;

use App\Languages\Language;
use App\Search\FullText;

/**
 * Keyword search for a group of languages. config/languages.php names the class for each language;
 * how to add one: claude/i18n/languages.md.
 */
abstract class KeywordSearch
{
    /** @param array<string, array<string, mixed>> $languages code => settings of the languages with this class */
    public function __construct(protected array $languages) {}

    /** @return list<int> passages that contain words of the question, best first */
    abstract public function find(string $question, FullText $index): array;

    /** @return array<string, string> own columns of the table docs.search_text => prepared text of a passage */
    public function getColumns(string $text): array
    {
        return [];
    }

    /** Increase the number after a change of the rules in getColumns(); the columns are then filled again. */
    public function getVersion(): int
    {
        return 0;
    }

    /**
     * Fills an index outside docs.search_text after an import.
     *
     * @return array{added: int, removed: int}
     */
    public function synchronise(): array
    {
        return ['added' => 0, 'removed' => 0];
    }

    /** Whether the text contains letters of these languages. */
    protected function concerns(string $text): bool
    {
        return (bool) preg_match('/' . Language::getLetterOf($this->languages) . '/u', $text);
    }
}
