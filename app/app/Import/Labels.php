<?php

declare(strict_types=1);

namespace App\Import;

use App\Enums\FormLabel;
use App\Enums\ProductTableColumn;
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
        $this->labels = $this->getPairs('labels', FormLabel::getValues());
        $this->columns = $this->getPairs('columns', ProductTableColumn::getValues());
    }

    /** @param list<FormLabel>|null $only */
    public function findLabel(string $text, bool $isScan, ?array $only = null): ?FormLabel
    {
        $names = $only ? array_column($only, 'value') : FormLabel::getValues();

        return FormLabel::tryFrom(
            (string) $this->findMeaning(
                $text,
                $isScan,
                array_filter($this->labels, fn($pair) => in_array($pair[0], $names, true)),
            ),
        );
    }

    public function findColumn(string $text, bool $isScan): ?ProductTableColumn
    {
        return ProductTableColumn::tryFrom((string) $this->findMeaning($text, $isScan, $this->columns));
    }

    /**
     * The meaning of the most similar word, or null.
     *
     * @param  array<array{string, string}>  $pairs
     */
    private function findMeaning(string $text, bool $isScan, array $pairs): ?string
    {
        $best = config($isScan ? 'reading.similarity.label_in_scan' : 'reading.similarity.label');
        $meaning = null;
        foreach ($this->getParts($text, $isScan) as $key) {
            foreach ($pairs as [$name, $word]) {
                $score = $this->calculateScore($key, $word);
                if ($score > $best) {
                    [$best, $meaning] = [$score, $name];
                }
            }
        }

        return $meaning;
    }

    private function calculateScore(string $key, string $word): float
    {
        if ($key === $word) {
            return 1.0;
        }

        return mb_strlen($word) >= config('reading.label.compare_from') ? Text::calculateSimilarity($key, $word) : 0.0;
    }

    /**
     * The text and its parts. Labels in two languages look like "វិក្កយបត្រ / Invoice".
     *
     * @return list<string>
     */
    private function getParts(string $text, bool $isScan): array
    {
        $parts = [$text, ...preg_split('#\s*/\s*#u', $text)];
        if ($isScan) {
            // The dash between two languages is often lost in a scan, so both scripts are also tried alone.
            $parts[] = preg_replace(Language::getOtherScripts(), ' ', $text);
            $parts[] = preg_replace(Language::getMainScript(), ' ', $text);
        }

        return array_filter(
            array_map($this->getKey(...), $parts),
            fn($key) => $key !== '' && mb_strlen($key) <= config('reading.label.max'),
        );
    }

    /** Like Text::key, but "№" and "N°" stay different from an empty text. */
    private function getKey(string $text): string
    {
        return Text::getKey(
            strtr($text, config('forms.signs') + ['(' . config('company.currency') . ')' => '']),
        );
    }

    /**
     * @param  list<string>  $names
     * @return list<array{string, string}>
     */
    private function getPairs(string $group, array $names): array
    {
        $pairs = [];
        foreach ($names as $name) {
            $words = Language::getFormWords($group, $name);
            array_push($pairs, ...array_map(fn($word) => [$name, $this->getKey($word)], $words));
        }

        return $pairs;
    }
}
