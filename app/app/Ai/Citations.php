<?php

declare(strict_types=1);

namespace App\Ai;

use App\Company\AgentViews;
use App\Support\Highlight;
use Illuminate\Support\Facades\DB;

/** Checks every source that the AI model names. Sources that cannot be verified are removed from the answer. */
final class Citations
{
    /** @var list<array<string, mixed>> */
    public array $verified = [];

    public int $rejected = 0;

    public function __construct(private Run $run) {}

    /** Replaces the citation tags by markers such as [[1]] and collects the verified citations. */
    public function replaceTags(string $answer): string
    {
        // Small models forget to close the tag. Texts are read in whole pieces up to the next "<": letter by letter, PHP runs
        // out of memory for patterns at long quotes.
        $answer = preg_replace(
            '#(<cite\s[^>]*>\s*<q>[^<]*+(?:<(?!cite|/cite>|/q>)[^<]*+)*+</q>(?:\s*<t>[^<]*+(?:<(?!cite|/cite>|/t>)[^<]*+)*+</t>)?)(?!\s*(?:<t>|</cite>))#su',
            '$1</cite>',
            $answer,
        );
        // Both kinds of tags in one pass, so that the numbers follow the text.
        $answer = preg_replace_callback(
            '#<cite\s+id=["\']?(?:PASSAGE_ID_)?(\d+)["\']?\s*>(.*?)</cite>|<record\s+table="?([a-z_]+)"?\s+id="?(\d+)"?\s*/?>(?:\s*</record>)?#su',
            function ($m) {
                if (isset($m[3])) {
                    return $this->addSource($this->findRecord($m[3], (int) $m[4]));
                }
                $quote = preg_match('#<q>(.*?)</q>#su', $m[2], $q)
                    ? $this->removeMarkup($q[1])
                    : $this->removeMarkup(preg_replace('#<t>.*?</t>#su', '', $m[2]));
                $translation = preg_match('#<t>(.*?)</t>#su', $m[2], $t) ? $this->removeMarkup($t[1]) : null;

                return $this->addSource($this->findPassage((int) $m[1], $quote), ['translation' => $translation ?: null]);
            },
            $answer,
        );

        // Whatever is left of the tags is damaged.
        $answer = preg_replace('#<t>[^<]*+(?:<(?!t>|/t>)[^<]*+)*+</t>#su', '', $answer);

        $answer = preg_replace('#</?(?:cite|record|q|t)\b[^>]*>#u', '', $answer);

        // Answers are Markdown. Some models put the text into tags of their own, and removed sources leave empty brackets.
        return trim(preg_replace('#</?[a-z_]+\s*/?>|\h*\(\s*\)#u', '', $answer));
    }

    /** @return array{chunk_id: int, document_id: int, document_path: string, quote: string}|null */
    public function findPassage(int $id, string $quote): ?array
    {
        if (mb_strlen(trim($quote)) < config('tools.quote_min')) {
            return null;
        }
        // Models sometimes name a neighbouring passage. The quote decides, but only among passages seen in this run.
        $seen = array_keys($this->run->passages);
        $chunks = DB::table('docs.chunks as c')
            ->join('docs.documents as d', 'd.id', '=', 'c.document_id')
            ->whereIn('c.id', $seen)
            ->get(['c.id', 'c.document_id', 'c.text', 'd.path'])
            ->sortByDesc(fn($c) => $c->id === $id);
        foreach ($chunks as $chunk) {
            // A very short quote stands in many passages; then the number must be right.
            if (
                ($chunk->id === $id || mb_strlen($quote) >= config('tools.quote_chars'))
                && Highlight::find($chunk->text, $quote) !== null
            ) {
                return [
                    'chunk_id' => $chunk->id,
                    'document_id' => $chunk->document_id,
                    'document_path' => $chunk->path,
                    'quote' => $quote,
                ];
            }
        }

        return null;
    }

    /** @return array{record_table: string, record_id: int}|null */
    public function findRecord(string $table, int $id): ?array
    {
        if (!isset($this->run->tables[$table]) || !AgentViews::isCitable($table)) {
            return null;
        }

        return DB::connection('agent')->table($table)->where('id', $id)->exists()
            ? ['record_table' => $table, 'record_id' => $id]
            : null;
    }

    private function addSource(?array $source, array $more = []): string
    {
        if ($source === null) {
            $this->rejected++;

            return '';
        }
        foreach ($this->verified as $i => $known) {
            if (array_intersect_key($known, $source) === $source) {
                return '[[' . ($i + 1) . ']]';
            }
        }
        $this->verified[] = $source + $more;

        return '[[' . count($this->verified) . ']]';
    }

    private function removeMarkup(string $text): string
    {
        // Models see line breaks as \n in the results of tools, and some copy them like that.
        return trim(
            html_entity_decode(strip_tags(str_replace(['\\n', '\\"'], ["\n", '"'], $text)), ENT_QUOTES | ENT_HTML5),
        );
    }
}
