<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Search\Filters;
use App\Search\Search;
use Illuminate\Console\Command;

/** Answers searches given on standard input. The questions and the right answers stay outside the app. */
class SearchCheck extends Command
{
    protected $signature = 'demo:search {--mode=all : all, meaning or keywords} {--limit=30}';

    protected $description = 'Reads searches as a JSON list from standard input and prints the passages found';

    public function handle(Search $search): int
    {
        $results = [];
        foreach (json_decode(stream_get_contents(STDIN), true) as $query) {
            $filters = Filters::make([]);
            $start = microtime(true);
            $rows = match ($this->option('mode')) {
                'keywords' => $search->getDetails(
                    $search->merge($search->getKeywordLists($query, $filters)),
                    (int) $this->option('limit'),
                    null,
                ),
                'meaning' => $search->getDetails(
                    $search->merge([[1.0, $search->findByMeaning($query, $filters)]]),
                    (int) $this->option('limit'),
                    null,
                ),
                default => $search->find($query, $filters, (int) $this->option('limit')),
            };
            $results[] = [
                'ms' => round((microtime(true) - $start) * 1000),
                'found' => $rows->map(fn($r) => ['chunk' => $r->id, 'path' => $r->path])->all(),
            ];
        }
        $this->output->write(json_encode($results));

        return self::SUCCESS;
    }
}
