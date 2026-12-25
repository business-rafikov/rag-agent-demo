<?php

declare(strict_types=1);

namespace App\Search;

use App\Enums\DocumentStatus;
use App\Enums\DocumentType;
use App\Languages\Keywords\KeywordSearches;
use App\Languages\Language;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Throwable;

/** Search by meaning (embeddings) and by keyword, merged by rank. */
class Search
{
    /** Set if the last search had to work without embeddings. */
    public bool $keywordsOnly = false;

    public function __construct(private Embedder $embedder, private KeywordSearches $languages) {}

    /**
     * @return Collection<int, object> passages with the details of their documents, best first
     */
    public function find(string $query, Filters $filters, ?int $limit = null, ?string $validOn = null): Collection
    {
        $lists = $this->keywordLists($query, $filters);
        $this->keywordsOnly = false;
        try {
            array_unshift($lists, [config('demo.search.weights.meaning'), $this->byMeaning($query, $filters)]);
        } catch (Throwable $e) {
            report($e);
            $this->keywordsOnly = true;
        }

        return $this->details($this->merge($lists), $limit ?? config('demo.search.results'), $validOn);
    }

    /** @return list<int> */
    public function byMeaning(string $query, Filters $filters): array
    {
        $vector = $this->embedder->embed([$query], config('demo.embeddings.search_seconds'))[0];
        $base = fn() => $filters->apply(
            DB::table(config('demo.embeddings.table') . ' as e')
                ->join('docs.chunks as c', 'c.id', '=', 'e.chunk_id')
                ->join('docs.documents as d', 'd.id', '=', 'c.document_id'),
        );
        if (!$filters->isEmpty()) {
            // With filters all remaining passages are compared, so that none is missed. Raw SQL: "+ 0" keeps MariaDB from using the vector index.
            return $base()
                ->orderByRaw('VEC_DISTANCE_COSINE(e.embedding, UNHEX(?)) + 0', [bin2hex($vector)])
                ->limit($this->candidates())
                ->pluck('c.id')
                ->all();
        }

        return DB::table(config('demo.embeddings.table'))
            ->orderByVectorDistance('embedding', array_values(unpack('g*', $vector)))
            ->limit($this->candidates())
            ->pluck('chunk_id')
            ->all();
    }

    /**
     * One list for codes and one for each kind of language that occurs in the search words.
     *
     * @return list<array{float, list<int>}> weight and passage IDs, best first
     */
    public function keywordLists(string $query, Filters $filters): array
    {
        $index = new FullText($filters);
        $lists = [[config('demo.search.weights.codes'), $this->byCode($query, $index)]];
        foreach ($this->languages->all as $language) {
            $lists[] = [config('demo.search.weights.words'), $language->find($query, $index)];
        }

        return $lists;
    }

    /** Codes such as "PO-2024-4667" are searched as a phrase. */
    private function byCode(string $query, FullText $index): array
    {
        preg_match_all('/[\p{L}\d]+(?:[-\/.][\p{L}\d]+)+/u', Language::normalise($query), $codes);
        $phrases = array_map(
            fn($code) => '"' . preg_replace('/[^\p{L}\p{M}\d]+/u', ' ', $code) . '"',
            array_filter($codes[0], fn($code) => preg_match('/\d/', $code)),
        );

        return $phrases ? $index->find('body', implode(' ', $phrases)) : [];
    }

    private function candidates(): int
    {
        return config('demo.search.candidates');
    }

    /**
     * @param  list<array{float, list<int>}>  $lists
     * @return array<int, float> passage => score, best first
     */
    public function merge(array $lists): array
    {
        $scores = [];
        foreach ($lists as [$weight, $ids]) {
            foreach ($ids as $rank => $id) {
                $scores[$id] = ($scores[$id] ?? 0) + $weight / (config('demo.search.rank_constant') + $rank + 1);
            }
        }
        arsort($scores);

        return $scores;
    }

    /** @param array<int, float> $scores */
    public function details(array $scores, int $limit, ?string $validOn): Collection
    {
        $rows = DB::table('docs.chunks as c')
            ->join('docs.documents as d', 'd.id', '=', 'c.document_id')
            ->leftJoin('company.suppliers as s', 's.id', '=', 'd.supplier_id')
            ->whereIn('c.id', array_slice(array_keys($scores), 0, config('demo.search.merged')))
            ->get([
                'c.id',
                'c.document_id',
                'c.page',
                'c.kind',
                'c.text',
                'c.start_char',
                'd.path',
                'd.type',
                'd.title',
                'd.doc_number',
                'd.doc_date',
                'd.valid_from',
                'd.valid_to',
                'd.version',
                'd.is_draft',
                'd.languages',
                'd.supplier_id',
                's.name as supplier',
                'd.ocr_confidence',
            ]);
        foreach ($rows as $row) {
            $row->score = $scores[$row->id];
            $row->notes = [];
            if ($row->is_draft) {
                $row->notes[] = 'draft, not signed';
                $row->score *= config('demo.search.doubtful');
            }
            if (
                $validOn
                && $row->valid_from
                && ($row->valid_from > $validOn || ($row->valid_to && $row->valid_to < $validOn))
            ) {
                $row->notes[] = "not valid on $validOn";
                $row->score *= config('demo.search.doubtful');
            }
            if ($row->ocr_confidence !== null) {
                $row->notes[] = "scan, text recognised with {$row->ocr_confidence}% confidence";
            }
        }
        $rows = $rows->sortByDesc('score')->values()->take($limit);
        $this->markVersions($rows);

        return $rows;
    }

    /** Points out that other versions of a contract, rule or price list exist. */
    private function markVersions(Collection $rows): void
    {
        foreach ($rows as $row) {
            if (
                !DocumentType::from($row->type)->hasVersions()
                || ($row->supplier_id === null && $row->type !== DocumentType::Rule->value)
            ) {
                continue;
            }
            $others = DB::table('docs.documents')
                ->where('type', $row->type)
                ->where('id', '<>', $row->document_id)
                ->where('status', DocumentStatus::Ready)
                ->when(
                    $row->type !== DocumentType::Rule->value,
                    fn($q) => $q->where('supplier_id', $row->supplier_id),
                    fn($q) => $q->where('title', $row->title),
                )
                ->limit(config('demo.search.versions'))
                ->get(['id', 'path', 'valid_from']);
            foreach ($others as $other) {
                $row->notes[] =
                    "see also document {$other->id} ({$other->path}" .
                    ($other->valid_from ? ", valid from {$other->valid_from}" : '') .
                    ')';
            }
        }
    }
}
