<?php

declare(strict_types=1);

namespace App\Search;

use App\Languages\Keywords\KeywordSearches;
use App\Languages\Language;
use Illuminate\Support\Facades\DB;

/** Fills the search tables. */
final readonly class Index
{
    public function __construct(private KeywordSearches $languages) {}

    /** Text sent to the embedding model: the passage with a short description of its document. */
    public static function getEmbeddingText(object $document, string $passage): string
    {
        $about = array_filter([
            str_replace('_', ' ', $document->type),
            $document->title,
            $document->doc_number,
            $document->doc_date,
        ]);

        return implode(', ', $about) . "\n" . $passage;
    }

    /** The row of a passage in docs.search_text. */
    public function getRow(int $chunk, string $text): array
    {
        return [
            'chunk_id' => $chunk,
            'body' => Language::normalise($text),
            'rules_version' => $this->languages->getVersion(),
            ...$this->languages->getColumns($text),
        ];
    }

    /** Fills the search columns again if the rules of a language have changed. */
    public function refreshRules(): int
    {
        $db = DB::connection('app');
        $count = 0;
        $db->table('docs.search_text')
            ->where('rules_version', '<>', $this->languages->getVersion())
            ->orderBy('chunk_id')
            ->pluck('chunk_id')
            ->chunk(config('storage.database.batch'))
            ->each(function ($ids) use ($db, &$count): void {
                foreach ($db->table('docs.chunks')->whereIn('id', $ids)->pluck('text', 'id') as $id => $text) {
                    $db->table('docs.search_text')->where('chunk_id', $id)->update($this->getRow($id, $text));
                    $count++;
                }
            });

        return $count;
    }
}
