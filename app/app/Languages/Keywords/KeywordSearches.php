<?php

declare(strict_types=1);

namespace App\Languages\Keywords;

use Illuminate\Support\Collection;

/** All classes for keyword search that the configured languages use. Built by the LanguageServiceProvider. */
final readonly class KeywordSearches
{
    /** @param Collection<int, KeywordSearch> $all */
    public function __construct(public Collection $all) {}

    /** @return array<string, string> own columns of all classes for one passage */
    public function getColumns(string $text): array
    {
        return $this->all->flatMap(fn(KeywordSearch $search) => $search->getColumns($text))->all();
    }

    /** Changes when the rules of any class change. */
    public function getVersion(): int
    {
        return $this->all->sum(fn(KeywordSearch $search) => $search->getVersion());
    }

    /** @return array{added: int, removed: int} */
    public function synchronise(): array
    {
        $changes = $this->all->map(fn(KeywordSearch $search) => $search->synchronise());

        return ['added' => $changes->sum('added'), 'removed' => $changes->sum('removed')];
    }
}
