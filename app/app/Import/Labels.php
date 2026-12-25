<?php

declare(strict_types=1);

namespace App\Import;

use App\Enums\FormLabel;
use App\Enums\TableColumn;
use App\Languages\Language;
use App\Support\Text;

/** Recognises the labels and column headings of forms in all languages, also with small mistakes. */
final class Labels
{
    /** @var list<array{string, string}> meaning and word */
    private array $labels;

    /** @var list<array{string, string}> */
    private array $columns;

    public function __construct()
    {
        $this->labels = $this->pairs(config('forms.labels'));
        $this->columns = $this->pairs(config('forms.columns'));
    }

    /** @param list<FormLabel>|null $only */
    public function label(string $text, bool $scan, ?array $only = null): ?FormLabel
    {
        $names = $only ? array_column($only, 'value') : FormLabel::values();

        return FormLabel::tryFrom(
            (string) $this->meaning(
                $text,
                $scan,
                array_filter($this->labels, fn($pair) => in_array($pair[0], $names, true)),
            ),
        );
    }

    public function column(string $text, bool $scan): ?TableColumn
    {
        return TableColumn::tryFrom((string) $this->meaning($text, $scan, $this->columns));
    }

    /**
     * The meaning of the most similar word, or null.
     *
     * @param  array<array{string, string}>  $pairs
     */
    private function meaning(string $text, bool $scan, array $pairs): ?string
    {
        $best = config($scan ? 'reading.similarity.label_in_scan' : 'reading.similarity.label');
        $meaning = null;
        foreach ($this->parts($text, $scan) as $key) {
            foreach ($pairs as [$name, $word]) {
                $score = $this->score($key, $word);
                if ($score > $best) {
                    [$best, $meaning] = [$score, $name];
                }
            }
        }

        return $meaning;
    }

    private function score(string $key, string $word): float
    {
        if ($key === $word) {
            return 1.0;
        }

        return mb_strlen($word) >= config('reading.label.compare_from') ? Text::similarity($key, $word) : 0.0;
    }

    /**
     * The text and its parts. Labels in two languages look like "វិក្កយបត្រ / Invoice".
     *
     * @return list<string>
     */
    private function parts(string $text, bool $scan): array
    {
        $parts = [$text, ...preg_split('#\s*/\s*#u', $text)];
        if ($scan) {
            // The dash between two languages is often lost in a scan, so both scripts are also tried alone.
            $parts[] = preg_replace(Language::otherScripts(), ' ', $text);
            $parts[] = preg_replace(Language::mainScript(), ' ', $text);
        }

        return array_filter(
            array_map($this->key(...), $parts),
            fn($key) => $key !== '' && mb_strlen($key) <= config('reading.label.max'),
        );
    }

    /** Like Text::key, but "№" and "N°" stay different from an empty text. */
    private function key(string $text): string
    {
        return Text::key(
            str_replace(
                ['№', 'N°', 'N º', 'No.', '(' . config('company.currency') . ')', '%'],
                ['numero', 'numero', 'numero', 'numero', '', ''],
                $text,
            ),
        );
    }

    /**
     * @param  array<string, list<string>>  $groups
     * @return list<array{string, string}>
     */
    private function pairs(array $groups): array
    {
        $pairs = [];
        foreach ($groups as $name => $words) {
            array_push($pairs, ...array_map(fn($word) => [$name, $this->key($word)], $words));
        }

        return $pairs;
    }
}
