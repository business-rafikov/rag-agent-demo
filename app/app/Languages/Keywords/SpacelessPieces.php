<?php

declare(strict_types=1);

namespace App\Languages\Keywords;

use App\Search\FullText;
use App\Support\Text;
use Illuminate\Support\Facades\DB;

/**
 * Asian languages without spaces between words. The words are unknown, so short overlapping pieces are searched
 * in a Mroonga table; passages with more and rarer pieces come first.
 */
final class SpacelessPieces extends KeywordSearch
{
    private const string TABLE = 'docs.search_asian_spaceless';

    public function find(string $question, FullText $index): array
    {
        $pieces = $this->getPieces($question);
        if (!$pieces) {
            return [];
        }
        $against = '*D+ ' . implode(' OR ', array_map(fn($piece) => "\"$piece\"", $pieces));
        // Raw SQL: Laravel cannot sort by a full-text match.
        // The number decides between equal matches; without it the order changes from one search to the next.
        $ids = DB::table(self::TABLE)
            ->whereFullText('body', $against, ['mode' => 'boolean'])
            ->orderByRaw('MATCH(body) AGAINST (? IN BOOLEAN MODE) DESC', [$against])
            ->orderBy('chunk_id')
            ->limit(config('demo.search.piece_results'))
            ->pluck('chunk_id')
            ->all();

        // Mroonga cannot join efficiently; the filters are applied to its result.
        return $index->filterIds($ids);
    }

    /** @return list<string> */
    public function getPieces(string $question): array
    {
        $pieces = [];
        foreach ($this->languages as $language) {
            preg_match_all("/\\p{{$language['script']}}+/u", Text::clean($question), $runs);
            foreach ($runs[0] as $run) {
                array_push($pieces, ...$this->getPiecesOf($run, $language['piece'], $language['piece_length']));
            }
        }

        return array_slice(array_values(array_unique($pieces)), 0, config('demo.search.pieces'));
    }

    /**
     * Makes the Mroonga table equal to the passages. Mroonga cannot roll back, so it is filled after the transaction.
     */
    public function synchronise(): array
    {
        $db = DB::connection('app');
        $wanted = [];
        foreach ($db->table('docs.chunks')->select('id', 'text')->orderBy('id')->cursor() as $chunk) {
            if ($this->concerns($chunk->text)) {
                $wanted[$chunk->id] = hash('xxh128', Text::clean($chunk->text));
            }
        }
        $existing = [];
        foreach ($db->table(self::TABLE)->select('chunk_id', 'body')->cursor() as $row) {
            $existing[$row->chunk_id] = hash('xxh128', $row->body);
        }
        $remove = array_keys(array_diff_assoc($existing, $wanted));
        $add = array_keys(array_diff_assoc($wanted, $existing));
        foreach ($remove as $id) {
            $db->table(self::TABLE)->where('chunk_id', $id)->delete();
        }
        foreach (array_chunk($add, config('demo.database.batch')) as $ids) {
            foreach ($db->table('docs.chunks')->whereIn('id', $ids)->pluck('text', 'id') as $id => $text) {
                $db->table(self::TABLE)->insert(['chunk_id' => $id, 'body' => Text::clean($text)]);
            }
        }

        return ['added' => count($add), 'removed' => count($remove)];
    }

    /** @return list<string> */
    private function getPiecesOf(string $run, string $letter, int $length): array
    {
        preg_match_all($letter, $run, $letters);

        return array_map(
            fn($start) => implode('', array_slice($letters[0], $start, $length)),
            range(0, max(0, count($letters[0]) - $length)),
        );
    }
}
