<?php

namespace App\Search;

use App\Support\Text;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Throwable;

/** Search by meaning (embeddings) and by keyword, merged by rank. */
class Search
{
    private const CANDIDATES = 30;

    /** Reduces the advantage of the first places when lists are merged; 60 is the usual value. */
    private const RANK_CONSTANT = 60;

    /** Set if the last search had to work without embeddings. */
    public bool $keywordsOnly = false;

    public function __construct(private Embedder $embedder) {}

    /**
     * @return Collection<int, object> passages with the details of their documents, best first
     */
    public function find(string $query, Filters $filters, int $limit = 8, ?string $validOn = null): Collection
    {
        $lists = $this->keywordLists($query, $filters);
        $this->keywordsOnly = false;
        try {
            // Meaning counts twice as much as one keyword list: it works across languages.
            array_unshift($lists, [2.0, $this->byMeaning($query, $filters)]);
        } catch (Throwable $e) {
            report($e);
            $this->keywordsOnly = true;
        }

        return $this->details($this->merge($lists), $limit, $validOn);
    }

    /** @return list<int> */
    public function byMeaning(string $query, Filters $filters): array
    {
        $vector = bin2hex($this->embedder->embed([$query], 20)[0]);
        $base = fn () => $filters->apply(DB::table(Index::VECTORS.' as e')->join('docs.chunks as c', 'c.id', '=', 'e.chunk_id')->join('docs.documents as d', 'd.id', '=', 'c.document_id'));
        if (! $filters->isEmpty()) {
            // With filters all remaining passages are compared, so that none is missed.
            return $base()->orderByRaw('VEC_DISTANCE_COSINE(e.embedding, UNHEX(?)) + 0', [$vector])->limit(self::CANDIDATES)->pluck('c.id')->all();
        }

        return DB::table(Index::VECTORS)->orderByRaw('VEC_DISTANCE_COSINE(embedding, UNHEX(?))', [$vector])->limit(self::CANDIDATES)->pluck('chunk_id')->all();
    }

    /**
     * One list per index whose script occurs in the search words.
     *
     * @return list<array{float, list<int>}> weight and passage IDs, best first
     */
    public function keywordLists(string $query, Filters $filters): array
    {
        $lists = [];
        $text = fn (string $column, string $against, string $mode = 'BOOLEAN') => $filters->apply(
            DB::table('docs.search_text as s')->join('docs.chunks as c', 'c.id', '=', 's.chunk_id')->join('docs.documents as d', 'd.id', '=', 'c.document_id')
        )->whereRaw("MATCH(s.$column) AGAINST (? IN $mode MODE)", [$against])->orderByRaw("MATCH(s.$column) AGAINST (? IN $mode MODE) DESC", [$against])->orderBy('c.id')->limit(self::CANDIDATES)->pluck('c.id')->all();

        $normal = Index::normalise($query);
        // Codes such as "PO-2024-4667" are searched as a phrase and count most.
        preg_match_all('/[\p{L}\d]+(?:[-\/.][\p{L}\d]+)+/u', $normal, $codes);
        $phrases = array_filter($codes[0], fn ($c) => preg_match('/\d/', $c));
        if ($phrases) {
            $lists[] = [3.0, $text('body', implode(' ', array_map(fn ($c) => '"'.preg_replace('/[^\p{L}\p{M}\d]+/u', ' ', $c).'"', $phrases)))];
        }
        $words = $this->words(preg_replace('/[\p{Han}\p{Khmer}\p{Ethiopic}]+/u', ' ', $normal));
        if ($words) {
            // Long words also match other endings, as in Russian or French.
            $lists[] = [1.0, $text('body', implode(' ', array_map(fn ($w) => mb_strlen($w) >= 6 && preg_match('/^\p{L}+$/u', $w) ? mb_substr($w, 0, (int) ceil(mb_strlen($w) * 0.75)).'*' : $w, $words)))];
        }
        if (preg_match('/\p{Ethiopic}/u', $query)) {
            $exact = array_filter($text('amharic_exact', Amharic::exact($query)));
            $loose = $text('amharic_loose', Amharic::loose($query), 'NATURAL LANGUAGE');
            // Exact matches always stand above loose ones.
            $lists[] = [1.0, array_values(array_unique([...$exact, ...$loose]))];
        }
        if ($pieces = self::spacelessPieces($query)) {
            $against = '*D+ '.implode(' OR ', array_map(fn ($p) => '"'.$p.'"', $pieces));
            $ids = DB::table('docs.search_asian_spaceless')->whereRaw('MATCH(body) AGAINST (? IN BOOLEAN MODE)', [$against])
                ->orderByRaw('MATCH(body) AGAINST (? IN BOOLEAN MODE) DESC', [$against])->limit(200)->pluck('chunk_id')->all();
            // Mroonga cannot join efficiently; the filters are applied to its result.
            $allowed = $filters->apply(DB::table('docs.chunks as c')->join('docs.documents as d', 'd.id', '=', 'c.document_id'))->whereIn('c.id', $ids)->pluck('c.id')->flip();
            $lists[] = [1.0, array_slice(array_values(array_filter($ids, fn ($id) => isset($allowed[$id]))), 0, self::CANDIDATES)];
        }

        return $lists;
    }

    /**
     * Pieces of a Chinese or Khmer question. Without spaces the words are unknown, so short overlapping pieces are searched;
     * passages with more and rarer pieces come first.
     *
     * @return list<string>
     */
    public static function spacelessPieces(string $query): array
    {
        $pieces = [];
        preg_match_all('/\p{Han}+/u', Text::clean($query), $chinese);
        foreach ($chinese[0] as $run) {
            $letters = mb_str_split($run);
            for ($i = 0; $i < max(1, count($letters) - 1); $i++) {
                $pieces[] = implode('', array_slice($letters, $i, 2));
            }
        }
        preg_match_all('/[\p{Khmer}]+/u', Text::clean($query), $khmer);
        foreach ($khmer[0] as $run) {
            // Whole letter groups; cutting inside a group would create other words.
            preg_match_all('/\X(?:\x{17D2}\X)*/u', $run, $groups);
            for ($i = 0; $i < max(1, count($groups[0]) - 2); $i++) {
                $pieces[] = implode('', array_slice($groups[0], $i, 3));
            }
        }

        return array_slice(array_values(array_unique($pieces)), 0, 60);
    }

    /** @return list<string> */
    private function words(string $text): array
    {
        preg_match_all('/[\p{L}\p{M}\d]+/u', $text, $matches);

        return array_slice(array_values(array_unique(array_filter($matches[0], fn ($w) => mb_strlen($w) >= 3 || preg_match('/^\d+$/', $w)))), 0, 40);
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
                $scores[$id] = ($scores[$id] ?? 0) + $weight / (self::RANK_CONSTANT + $rank + 1);
            }
        }
        arsort($scores);

        return $scores;
    }

    /** @param array<int, float> $scores */
    public function details(array $scores, int $limit, ?string $validOn): Collection
    {
        $rows = DB::table('docs.chunks as c')->join('docs.documents as d', 'd.id', '=', 'c.document_id')->leftJoin('company.suppliers as s', 's.id', '=', 'd.supplier_id')
            ->whereIn('c.id', array_slice(array_keys($scores), 0, 60))
            ->get(['c.id', 'c.document_id', 'c.page', 'c.kind', 'c.text', 'c.start_char', 'd.path', 'd.type', 'd.title', 'd.doc_number', 'd.doc_date', 'd.valid_from', 'd.valid_to', 'd.version', 'd.is_draft', 'd.languages', 'd.supplier_id', 's.name as supplier', 'd.ocr_confidence']);
        foreach ($rows as $row) {
            $row->score = $scores[$row->id];
            $row->notes = [];
            if ($row->is_draft) {
                $row->notes[] = 'draft, not signed';
                $row->score *= 0.6;
            }
            if ($validOn && $row->valid_from && ($row->valid_from > $validOn || ($row->valid_to && $row->valid_to < $validOn))) {
                $row->notes[] = "not valid on $validOn";
                $row->score *= 0.6;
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
            if (! in_array($row->type, ['contract', 'price_list', 'rule'], true) || ($row->supplier_id === null && $row->type !== 'rule')) {
                continue;
            }
            $others = DB::table('docs.documents')->where('type', $row->type)->where('id', '<>', $row->document_id)->where('status', 'ready')
                ->when($row->type !== 'rule', fn ($q) => $q->where('supplier_id', $row->supplier_id), fn ($q) => $q->where('title', $row->title))->limit(5)->get(['id', 'path', 'valid_from']);
            foreach ($others as $other) {
                $row->notes[] = "see also document {$other->id} ({$other->path}".($other->valid_from ? ", valid from {$other->valid_from}" : '').')';
            }
        }
    }
}
