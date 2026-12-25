<?php

namespace App\Search;

use App\Enums\DocumentStatus;
use App\Enums\DocumentType;
use App\Enums\KeywordIndex;
use App\Languages\Language;
use App\Support\Text;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Throwable;

/** Search by meaning (embeddings) and by keyword, merged by rank. */
class Search
{
    /** Set if the last search had to work without embeddings. */
    public bool $keywordsOnly = false;

    public function __construct(private Embedder $embedder) {}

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
        $base = fn () => $filters->apply(DB::table(config('demo.embeddings.table').' as e')->join('docs.chunks as c', 'c.id', '=', 'e.chunk_id')->join('docs.documents as d', 'd.id', '=', 'c.document_id'));
        if (! $filters->isEmpty()) {
            // With filters all remaining passages are compared, so that none is missed. Raw SQL: "+ 0" keeps MariaDB from using the vector index.
            return $base()->orderByRaw('VEC_DISTANCE_COSINE(e.embedding, UNHEX(?)) + 0', [bin2hex($vector)])->limit($this->candidates())->pluck('c.id')->all();
        }

        return DB::table(config('demo.embeddings.table'))->orderByVectorDistance('embedding', array_values(unpack('g*', $vector)))->limit($this->candidates())->pluck('chunk_id')->all();
    }

    /**
     * One list per index whose script occurs in the search words.
     *
     * @return list<array{float, list<int>}> weight and passage IDs, best first
     */
    public function keywordLists(string $query, Filters $filters): array
    {
        $lists = [];
        // Raw SQL: Laravel can filter by a full-text match, but not sort by it.
        $text = fn (string $column, string $against, string $mode = 'BOOLEAN') => $filters->apply(
            DB::table('docs.search_text as s')->join('docs.chunks as c', 'c.id', '=', 's.chunk_id')->join('docs.documents as d', 'd.id', '=', 'c.document_id')
        )->whereFullText("s.$column", $against, ['mode' => strtolower($mode)])->orderByRaw("MATCH(s.$column) AGAINST (? IN $mode MODE) DESC", [$against])->orderBy('c.id')->limit($this->candidates())->pluck('c.id')->all();

        $weight = config('demo.search.weights.words');
        $normal = Index::normalise($query);
        // Codes such as "PO-2024-4667" are searched as a phrase.
        preg_match_all('/[\p{L}\d]+(?:[-\/.][\p{L}\d]+)+/u', $normal, $codes);
        $phrases = array_filter($codes[0], fn ($c) => preg_match('/\d/', $c));
        if ($phrases) {
            $lists[] = [config('demo.search.weights.codes'), $text('body', implode(' ', array_map(fn ($c) => '"'.preg_replace('/[^\p{L}\p{M}\d]+/u', ' ', $c).'"', $phrases)))];
        }
        $words = $this->words(preg_replace('/'.Language::letterOf(Language::inIndex(KeywordIndex::Spaceless) + Language::inIndex(KeywordIndex::Custom)).'+/u', ' ', $normal));
        if ($words) {
            // Long words also match other endings, as in Russian or French.
            $lists[] = [$weight, $text('body', implode(' ', array_map(fn ($w) => mb_strlen($w) >= config('demo.search.words.cut_from') && preg_match('/^\p{L}+$/u', $w) ? mb_substr($w, 0, (int) ceil(mb_strlen($w) * config('demo.search.words.cut_to'))).'*' : $w, $words)))];
        }
        foreach (Language::custom() as $script => $language) {
            if (preg_match("/\\p{{$script}}/u", $query)) {
                $lists[] = [$weight, $language->find($query, fn (string $column, string $words, bool $natural) => $text($column, $words, $natural ? 'NATURAL LANGUAGE' : 'BOOLEAN'))];
            }
        }
        if ($pieces = self::spacelessPieces($query)) {
            $against = '*D+ '.implode(' OR ', array_map(fn ($p) => '"'.$p.'"', $pieces));
            // The number decides between equal matches; without it the order changes from one search to the next.
            $ids = DB::table('docs.search_asian_spaceless')->whereFullText('body', $against, ['mode' => 'boolean'])
                ->orderByRaw('MATCH(body) AGAINST (? IN BOOLEAN MODE) DESC', [$against])->orderBy('chunk_id')->limit(config('demo.search.piece_results'))->pluck('chunk_id')->all();
            // Mroonga cannot join efficiently; the filters are applied to its result.
            $allowed = $filters->apply(DB::table('docs.chunks as c')->join('docs.documents as d', 'd.id', '=', 'c.document_id'))->whereIn('c.id', $ids)->pluck('c.id')->flip();
            $lists[] = [$weight, array_slice(array_values(array_filter($ids, fn ($id) => isset($allowed[$id]))), 0, $this->candidates())];
        }

        return $lists;
    }

    /**
     * Pieces of a question in a language such as Chinese or Khmer. Without spaces the words are unknown, so short overlapping pieces are searched;
     * passages with more and rarer pieces come first.
     *
     * @return list<string>
     */
    public static function spacelessPieces(string $query): array
    {
        $pieces = [];
        foreach (Language::inIndex(KeywordIndex::Spaceless) as $language) {
            preg_match_all("/\\p{{$language['script']}}+/u", Text::clean($query), $runs);
            foreach ($runs[0] as $run) {
                preg_match_all($language['piece'], $run, $letters);
                for ($i = 0; $i < max(1, count($letters[0]) - $language['piece_length'] + 1); $i++) {
                    $pieces[] = implode('', array_slice($letters[0], $i, $language['piece_length']));
                }
            }
        }

        return array_slice(array_values(array_unique($pieces)), 0, config('demo.search.pieces'));
    }

    private function candidates(): int
    {
        return config('demo.search.candidates');
    }

    /** @return list<string> */
    private function words(string $text): array
    {
        preg_match_all('/[\p{L}\p{M}\d]+/u', $text, $matches);

        return array_slice(array_values(array_unique(array_filter($matches[0], fn ($w) => mb_strlen($w) >= config('demo.search.words.min') || preg_match('/^\d+$/', $w)))), 0, config('demo.search.words.max'));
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
        $rows = DB::table('docs.chunks as c')->join('docs.documents as d', 'd.id', '=', 'c.document_id')->leftJoin('company.suppliers as s', 's.id', '=', 'd.supplier_id')
            ->whereIn('c.id', array_slice(array_keys($scores), 0, config('demo.search.merged')))
            ->get(['c.id', 'c.document_id', 'c.page', 'c.kind', 'c.text', 'c.start_char', 'd.path', 'd.type', 'd.title', 'd.doc_number', 'd.doc_date', 'd.valid_from', 'd.valid_to', 'd.version', 'd.is_draft', 'd.languages', 'd.supplier_id', 's.name as supplier', 'd.ocr_confidence']);
        foreach ($rows as $row) {
            $row->score = $scores[$row->id];
            $row->notes = [];
            if ($row->is_draft) {
                $row->notes[] = 'draft, not signed';
                $row->score *= config('demo.search.doubtful');
            }
            if ($validOn && $row->valid_from && ($row->valid_from > $validOn || ($row->valid_to && $row->valid_to < $validOn))) {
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
            if (! DocumentType::from($row->type)->hasVersions() || ($row->supplier_id === null && $row->type !== DocumentType::Rule->value)) {
                continue;
            }
            $others = DB::table('docs.documents')->where('type', $row->type)->where('id', '<>', $row->document_id)->where('status', DocumentStatus::Ready)
                ->when($row->type !== DocumentType::Rule->value, fn ($q) => $q->where('supplier_id', $row->supplier_id), fn ($q) => $q->where('title', $row->title))->limit(5)->get(['id', 'path', 'valid_from']);
            foreach ($others as $other) {
                $row->notes[] = "see also document {$other->id} ({$other->path}".($other->valid_from ? ", valid from {$other->valid_from}" : '').')';
            }
        }
    }
}
