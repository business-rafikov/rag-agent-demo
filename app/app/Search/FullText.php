<?php

declare(strict_types=1);

namespace App\Search;

use Illuminate\Support\Facades\DB;

/** Full-text search in docs.search_text, limited to the documents that the user has selected. */
final readonly class FullText
{
    public function __construct(private Filters $filters) {}

    /**
     * @param  bool  $natural  prefers rare words and knows no operators
     * @return list<int> passages, best first
     */
    public function find(string $column, string $against, bool $natural = false): array
    {
        $mode = $natural ? 'NATURAL LANGUAGE' : 'BOOLEAN';

        // Raw SQL: Laravel can filter by a full-text match, but not sort by it.
        return $this->filters
            ->apply(
                DB::table('docs.search_text as s')
                    ->join('docs.chunks as c', 'c.id', '=', 's.chunk_id')
                    ->join('docs.documents as d', 'd.id', '=', 'c.document_id'),
            )
            ->whereFullText("s.$column", $against, ['mode' => strtolower($mode)])
            ->orderByRaw("MATCH(s.$column) AGAINST (? IN $mode MODE) DESC", [$against])
            ->orderBy('c.id')
            ->limit(config('demo.search.candidates'))
            ->pluck('c.id')
            ->all();
    }

    /**
     * For results from another index, which knows no filters.
     *
     * @param  list<int>  $ids
     * @return list<int> the selected ones of these passages in the same order
     */
    public function filterIds(array $ids): array
    {
        $allowed = $this->filters
            ->apply(DB::table('docs.chunks as c')->join('docs.documents as d', 'd.id', '=', 'c.document_id'))
            ->whereIn('c.id', $ids)
            ->pluck('c.id')
            ->flip();

        return array_slice(
            array_values(array_filter($ids, fn($id) => isset($allowed[$id]))),
            0,
            config('demo.search.candidates'),
        );
    }
}
