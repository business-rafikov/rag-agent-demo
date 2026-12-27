<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\DocumentFormat;
use App\Enums\DocumentStatus;
use App\Import\Importer;
use App\Import\ProductLinker;
use App\Languages\Keywords\KeywordSearches;
use App\Search\Embedder;
use App\Search\Index;
use App\Search\SavedEmbeddings;
use FilesystemIterator;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Symfony\Component\Process\Exception\ProcessTimedOutException;
use Symfony\Component\Process\Process;

class Import extends Command
{
    protected $signature = 'demo:import {--no-embeddings : Skip the embeddings}';

    protected $description = 'Imports new and changed documents, removes deleted ones and computes missing embeddings';

    public function handle(Importer $importer, Index $index, KeywordSearches $languages): int
    {
        // Two imports at the same time would disturb each other. Raw SQL: the lock of the database ends by itself if the
        // import crashes; a lock of Laravel would stay until its time is over.
        if ((int) DB::scalar('SELECT GET_LOCK("demo-import", 0)') !== 1) {
            $this->warn('Another import is running');

            return self::FAILURE;
        }
        $files = $this->findFiles();
        $known = DB::table('docs.documents')
            ->get(['path', 'hash', 'reader_version', 'status'])
            ->keyBy('path');
        foreach ($known->keys()->diff($files) as $path) {
            DB::transaction(fn() => Importer::remove($path));
            $this->line("Removed $path");
        }
        // Records of the company can change which supplier a document belongs to, so their hash counts too.
        $records = DB::table('docs.import_state')->where('name', 'company_records')->value('value');
        $hasSameRecords =
            $records === DB::table('docs.import_state')->where('name', 'documents_read_with_records')->value('value');
        $todo = array_values(
            array_filter(
                $files,
                fn($path) => !$hasSameRecords
                    || !isset($known[$path])
                    || $known[$path]->status === DocumentStatus::Failed->value
                    || (int) $known[$path]->reader_version !== config('import.version')
                    || $known[$path]->hash !== hash_file('sha256', Importer::getRoot() . '/' . $path),
            ),
        );
        $this->saveState('documents_total', count($files));
        // An import that was interrupted after its last file has still to connect the products.
        $isUnfinished = $todo || DB::table('docs.import_state')->where('name', 'documents_left')->value('value') > 0;
        $this->saveState('documents_left', count($todo) ?: (int) $isUnfinished);
        $this->info(count($files) . ' documents, ' . count($todo) . ' to read');

        $failed = $this->readAll($todo, $importer);
        $this->saveState('documents_read_with_records', (string) $records);
        if ($isUnfinished) {
            $this->info(new ProductLinker()->linkProducts() . ' product lines connected');
        }
        $this->saveState('documents_left', 0);
        $index->refreshRules();
        $changes = $languages->synchronise();
        $this->info(
            "Keyword search for languages without spaces: {$changes['added']} passages added, {$changes['removed']} removed",
        );
        $isComplete = $this->option('no-embeddings') || $this->embed();
        $this->info('Import finished' . ($failed ? ", $failed files could not be read" : ''));

        return $failed || !$isComplete ? self::FAILURE : self::SUCCESS;
    }

    /** @return list<string> paths relative to the folder with the documents */
    private function findFiles(): array
    {
        $root = Importer::getRoot();
        $files = [];
        foreach (
            new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)) as $file
        ) {
            if ($file->isFile() && !$file->isLink() && DocumentFormat::findByFile($file->getFilename())) {
                $files[] = substr($file->getPathname(), strlen($root) + 1);
            }
        }
        sort($files);

        return $files;
    }

    /** One process per file: a damaged file can crash or block only its own process. */
    private function readAll(array $todo, Importer $importer): int
    {
        $running = [];
        $failed = $done = 0;
        while ($todo || $running) {
            while ($todo && count($running) < config('import.parallel')) {
                $path = array_shift($todo);
                $process = new Process(
                    [PHP_BINARY, '-d', 'ffi.enable=1', base_path('artisan'), 'demo:import-file', $path],
                    // Files cannot be trusted, so the program that reads them gets no keys.
                    env: ['APP_KEY' => false, 'AI_API_KEY' => false],
                    timeout: config('import.seconds_per_file'),
                );
                $process->start();
                $running[$path] = $process;
            }
            foreach ($running as $path => $process) {
                $error = $this->checkTimeout($process);
                if ($error === null && $process->isRunning()) {
                    continue;
                }
                unset($running[$path]);
                $failed += (int) $this->isFailed($path, $process, $error, $importer);
                // The last one is ready only when the products are connected.
                $this->saveState('documents_left', count($todo) + count($running) ?: 1);
                if (++$done % config('import.progress_files') === 0) {
                    $this->line("$done files read");
                }
            }
            usleep(config('import.look_milliseconds') * 1000);
        }

        return $failed;
    }

    private function checkTimeout(Process $process): ?string
    {
        try {
            $process->checkTimeout();

            return null;
        } catch (ProcessTimedOutException) {
            return 'Reading the file took too long';
        }
    }

    private function isFailed(string $path, Process $process, ?string $error, Importer $importer): bool
    {
        if ($process->isSuccessful()) {
            return false;
        }
        $isStored = DB::table('docs.documents')
            ->where('path', $path)
            ->where('status', DocumentStatus::Failed)
            ->where('hash', hash_file('sha256', Importer::getRoot() . '/' . $path))
            ->exists();
        if (!$isStored || $error) {
            $importer->saveError(
                $path,
                $error ??
                    'The program for reading files stopped: ' .
                        trim($process->getErrorOutput() . $process->getOutput()),
            );
        }
        $this->error("Failed: $path");

        return true;
    }

    private function embed(): bool
    {
        $missing = DB::table('docs.chunks as c')
            ->join('docs.documents as d', 'd.id', '=', 'c.document_id')
            ->leftJoin(config('embeddings.table') . ' as e', 'e.chunk_id', '=', 'c.id')
            ->whereNull('e.chunk_id')
            ->orderBy('c.id')
            ->get(['c.id', 'c.text', 'c.content_hash', 'd.type', 'd.title', 'd.doc_number', 'd.doc_date']);
        if ($missing->isEmpty()) {
            return true;
        }
        $saved = new SavedEmbeddings()->load();
        [$found, $missing] = $missing->partition(fn($c) => isset($saved[$c->content_hash]));
        foreach ($found as $chunk) {
            $this->saveEmbedding($chunk, $saved[$chunk->content_hash]);
        }
        $this->info(count($found) . ' embeddings loaded, ' . count($missing) . ' to compute');
        if ($missing->isEmpty()) {
            return true;
        }
        $embedder = app(Embedder::class);
        // The model is downloaded on the first start, which can take some time.
        $end = now()->addMinutes(config('embeddings.download_minutes'));
        while (!$embedder->isReady()) {
            if (now() > $end) {
                $this->error('The embedding model is not available. Search uses keywords only until the next import');

                return false;
            }
            sleep(config('embeddings.look_seconds'));
        }
        foreach ($missing->chunk(config('embeddings.group')) as $group) {
            $group = $group->values();
            $vectors = $embedder->embed(
                $group->map(fn($c) => Index::getEmbeddingText($c, $c->text))->all(),
                config('embeddings.import_seconds'),
            );
            foreach ($group as $i => $chunk) {
                $this->saveEmbedding($chunk, $vectors[$i]);
            }
        }

        return true;
    }

    private function saveEmbedding(object $chunk, string $vector): void
    {
        // Raw SQL: vectors are bytes, which cannot be sent as text.
        DB::table(config('embeddings.table'))->insert([
            'chunk_id' => $chunk->id,
            'content_hash' => $chunk->content_hash,
            'embedding' => DB::raw("x'" . bin2hex($vector) . "'"),
        ]);
    }

    private function saveState(string $name, string|int $value): void
    {
        DB::table('docs.import_state')->updateOrInsert(['name' => $name], ['value' => $value]);
    }
}
