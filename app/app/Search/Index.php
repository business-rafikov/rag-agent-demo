<?php

namespace App\Search;

use App\Enums\KeywordIndex;
use App\Languages\Language;
use App\Support\Text;
use Illuminate\Support\Facades\DB;

/** Fills the search tables. */
final class Index
{
    /** Text sent to the embedding model: the passage with a short description of its document. */
    public static function embeddingText(object $document, string $passage): string
    {
        $about = array_filter([str_replace('_', ' ', $document->type), $document->title, $document->doc_number, $document->doc_date]);

        return implode(', ', $about)."\n".$passage;
    }

    public static function row(int $chunk, string $text): array
    {
        $row = ['chunk_id' => $chunk, 'body' => self::normalise($text), 'rules_version' => self::rulesVersion()];
        foreach (Language::custom() as $script => $language) {
            $row += preg_match("/\\p{{$script}}/u", $text) ? $language->columns($text) : [];
        }

        return $row;
    }

    /** Changes when the rules of any language with its own code change. */
    private static function rulesVersion(): int
    {
        return array_sum(array_map(fn ($language) => $language->version(), Language::custom()));
    }

    /** The same preparation for passages and for search words. */
    public static function normalise(string $text): string
    {
        $text = Text::asciiDigits(Text::clean($text));
        $text = strtr($text, array_merge(...array_values(Language::all('same_letters'))));

        return preg_replace(array_values(Language::all('ignored_letters')), '', $text);
    }

    public static function isSpaceless(string $text): bool
    {
        return (bool) preg_match('/'.Language::letterOf(Language::inIndex(KeywordIndex::Spaceless)).'/u', $text);
    }

    /**
     * Makes the Mroonga table equal to the passages. Mroonga cannot roll back, so it is filled after the transaction.
     *
     * @return array{added: int, removed: int}
     */
    public static function syncSpaceless(): array
    {
        $db = DB::connection('app');
        $wanted = [];
        foreach ($db->table('docs.chunks')->select('id', 'text')->orderBy('id')->cursor() as $chunk) {
            if (self::isSpaceless($chunk->text)) {
                $wanted[$chunk->id] = hash('xxh128', Text::clean($chunk->text));
            }
        }
        $existing = [];
        foreach ($db->table('docs.search_asian_spaceless')->select('chunk_id', 'body')->cursor() as $row) {
            $existing[$row->chunk_id] = hash('xxh128', $row->body);
        }
        $remove = array_keys(array_diff_assoc($existing, $wanted));
        $add = array_keys(array_diff_assoc($wanted, $existing));
        foreach ($remove as $id) {
            $db->table('docs.search_asian_spaceless')->where('chunk_id', $id)->delete();
        }
        foreach (array_chunk($add, 200) as $ids) {
            foreach ($db->table('docs.chunks')->whereIn('id', $ids)->pluck('text', 'id') as $id => $text) {
                $db->table('docs.search_asian_spaceless')->insert(['chunk_id' => $id, 'body' => Text::clean($text)]);
            }
        }

        return ['added' => count($add), 'removed' => count($remove)];
    }

    /** Fills the search columns again if the rules of a language have changed. */
    public static function refreshRules(): int
    {
        $db = DB::connection('app');
        $count = 0;
        $db->table('docs.search_text')->where('rules_version', '<>', self::rulesVersion())->orderBy('chunk_id')->pluck('chunk_id')->chunk(200)->each(function ($ids) use ($db, &$count) {
            foreach ($db->table('docs.chunks')->whereIn('id', $ids)->pluck('text', 'id') as $id => $text) {
                $db->table('docs.search_text')->where('chunk_id', $id)->update(self::row($id, $text));
                $count++;
            }
        });

        return $count;
    }
}
