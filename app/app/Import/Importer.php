<?php

declare(strict_types=1);

namespace App\Import;

use App\Enums\DocumentStatus;
use App\Enums\DocumentType;
use App\Languages\Language;
use App\Search\Index;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

/** Imports one file: everything in one transaction, or only the error. */
final class Importer
{
    public function __construct(private Index $index) {}

    public static function root(): string
    {
        return config('demo.import.dataset') . '/documents';
    }

    private static function type(string $path): DocumentType
    {
        return config('documents.folders')[explode('/', $path)[0]] ?? DocumentType::Other;
    }

    /** @return bool true if the file was read */
    public function import(string $path): bool
    {
        $file = self::root() . '/' . $path;
        $base = [
            'path' => $path,
            'hash' => hash_file('sha256', $file),
            'reader_version' => config('demo.import.version'),
            'type' => self::type($path),
            'format' => strtolower(pathinfo($path, PATHINFO_EXTENSION)),
        ];
        try {
            $content = new Reader()->read($file);
            if (trim($content->text()) === '') {
                throw new RuntimeException('No text was found in the file');
            }
            $fields = new FieldReader(new Catalog())->read($content, $base['type'], $path);
            $chunks = new Chunker()->split($content, $base['type']);
        } catch (Throwable $e) {
            $this->fail($base, $e->getMessage());

            return false;
        }

        // Files are imported in parallel. If two transactions block each other, the database stops one and it is repeated.
        DB::transaction(function () use ($base, $content, $fields, $chunks): void {
            self::remove($base['path']);
            $document = $base +
                $fields['document'] + [
                    'status' => DocumentStatus::Ready,
                    'languages' =>
                        $content->language ?? implode(',', Language::detect($content->ownWords ?? $content->text())),
                    'pages' => count($content->pages),
                    'ocr_confidence' => $content->ocrConfidence,
                ];
            $id = DB::table('docs.documents')->insertGetId($document);
            foreach ($content->pages as $n => $page) {
                DB::table('docs.pages')->insert([
                    'document_id' => $id,
                    'number' => $n + 1,
                    'text' => $page['text'],
                    'width' => $page['width'],
                    'height' => $page['height'],
                    'words' => $page['words'] === null ? null : json_encode($page['words']),
                ]);
            }
            foreach ($chunks as $chunk) {
                $hash = hash(
                    'sha256',
                    Index::embeddingText((object) (['type' => $base['type']->value] + $document), $chunk['text']),
                );
                $chunkId = DB::table('docs.chunks')->insertGetId(
                    $chunk + ['document_id' => $id, 'content_hash' => $hash],
                );
                DB::table('docs.search_text')->insert($this->index->row($chunkId, $chunk['text']));
            }
            foreach ($fields['parties'] as $row) {
                DB::table('docs.doc_parties')->insert($row + ['document_id' => $id]);
            }
            foreach ($fields['lines'] as $row) {
                DB::table('docs.doc_lines')->insert($row + ['document_id' => $id]);
            }
            if ($fields['totals']) {
                DB::table('docs.doc_totals')->insert($fields['totals'] + ['document_id' => $id]);
            }
        }, attempts: config('demo.database.attempts'));

        return true;
    }

    /** Deletes a document with everything read from it. Call it inside a transaction. */
    public static function remove(string $path): void
    {
        $chunks = DB::table('docs.chunks as c')
            ->join('docs.documents as d', 'd.id', '=', 'c.document_id')
            ->where('d.path', $path)
            ->pluck('c.id');
        DB::table(config('demo.embeddings.table'))->whereIn('chunk_id', $chunks)->delete();
        DB::table('docs.documents')->where('path', $path)->delete();
    }

    /** Remembers why a file could not be read. An older version of the document is removed, because it is no longer in the folder. */
    public function fail(array|string $base, string $error): void
    {
        if (is_string($base)) {
            $base = [
                'path' => $base,
                'hash' => hash_file('sha256', self::root() . '/' . $base),
                'reader_version' => config('demo.import.version'),
                'type' => self::type($base),
                'format' => strtolower(pathinfo($base, PATHINFO_EXTENSION)),
            ];
        }
        DB::transaction(function () use ($base, $error): void {
            self::remove($base['path']);
            DB::table('docs.documents')->insert(
                $base + ['status' => DocumentStatus::Failed, 'error' => mb_substr(mb_scrub($error), 0, config('demo.lengths.error'))],
            );
        }, attempts: config('demo.database.attempts'));
    }
}
