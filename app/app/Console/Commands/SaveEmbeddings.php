<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Search\SavedEmbeddings;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SaveEmbeddings extends Command
{
    protected $signature = 'demo:save-embeddings';

    protected $description = 'Writes all embeddings to the folder "embeddings", so that they can be added to the repository';

    public function handle(SavedEmbeddings $saved): int
    {
        $vectors = (function () {
            foreach (
                DB::table(config('demo.embeddings.table'))
                    ->orderBy('content_hash')
                    ->get(['content_hash', 'embedding'])
                    ->unique('content_hash') as $row
            ) {
                yield $row->content_hash => $row->embedding;
            }
        })();
        $this->info($saved->save($vectors) . ' embeddings saved');

        return self::SUCCESS;
    }
}
