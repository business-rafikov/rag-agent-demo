<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Company\AgentViews;
use App\Enums\DocumentFormat;
use App\Enums\DocumentStatus;
use App\Languages\TextForAi;
use App\Search\Filters;
use App\Support\Highlight;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class DocumentController extends Controller
{
    public function index(Request $request): array
    {
        $query = Filters::make($request->query())->apply(DB::table('docs.documents as d'));
        if (is_string($request->query('name')) && $request->query('name') !== '') {
            $like = '%' . addcslashes(mb_substr($request->query('name'), 0, config('demo.lengths.search_name')), '%_\\') . '%';
            $query->where(
                fn($q) => $q
                    ->where('d.path', 'like', $like)
                    ->orWhere('d.title', 'like', $like)
                    ->orWhere('d.doc_number', 'like', $like),
            );
        }
        // Raw SQL: Laravel has no method for the first value that is not empty.
        $page = $query
            ->orderByDesc(DB::raw('COALESCE(d.doc_date, d.valid_from)'))
            ->orderBy('d.id')
            ->paginate(config('demo.interface.rows'), [
                'd.id',
                'd.path',
                'd.type',
                'd.title',
                'd.doc_number',
                'd.doc_date',
                'd.languages',
                'd.is_draft',
            ]);

        return ['total' => $page->total(), 'pages' => $page->lastPage(), 'documents' => $page->items()];
    }

    public function show(int $id): array
    {
        return $this->getDocument($id);
    }

    public function getFile(int $id): BinaryFileResponse
    {
        $document =
            DB::table('docs.documents')
                ->where('id', $id)
                ->first(['path', 'format']) ?? abort(404);
        $root = realpath(config('demo.import.dataset') . '/documents');
        $file = realpath("$root/{$document->path}");
        abort_unless(
            $file !== false
                && str_starts_with($file, $root . '/')
                && ($format = DocumentFormat::tryFrom($document->format)),
            404,
        );
        $response = response()->file($file, [
            'Content-Type' => $format->getMime(),
            'Cache-Control' => 'private, max-age=' . config('demo.interface.file_cache_seconds'),
        ]);

        // Only PDF is shown in the browser. Other formats are saved, never opened as a page of this site.
        return $response->setContentDisposition(
            $format === DocumentFormat::Pdf ? 'inline' : 'attachment',
            basename($document->path),
        );
    }

    public function getCitation(Request $request, int $id): array
    {
        $citation =
            DB::table('citations as c')
                ->join('messages as m', 'm.id', '=', 'c.message_id')
                ->join('conversations as v', 'v.id', '=', 'm.conversation_id')
                ->where('v.user_id', $request->user()->id)
                ->where('c.id', $id)
                ->first(['c.*']) ?? abort(404);

        return $this->getSource($citation);
    }

    public function getEvidence(Request $request, int $id): array
    {
        $evidence =
            DB::table('finding_evidence as e')
                ->join('findings as f', 'f.id', '=', 'e.finding_id')
                ->where('f.user_id', $request->user()->id)
                ->where('e.id', $id)
                ->first(['e.*']) ?? abort(404);

        return $this->getSource($evidence);
    }

    /** The document with the place of the quote, or the database record. */
    private function getSource(object $source): array
    {
        if ($source->record_table !== null) {
            abort_unless(in_array($source->record_table, AgentViews::getNames(), true), 404);

            return [
                'record' => [
                    'table' => $source->record_table,
                    'id' => $source->record_id,
                    'values' =>
                        DB::connection('agent')
                            ->table($source->record_table)
                            ->where('id', $source->record_id)
                            ->first() ?? abort(404, 'This record no longer exists.'),
                ],
            ];
        }
        $id =
            DB::table('docs.documents')
                ->where('path', $source->document_path)
                ->where('status', DocumentStatus::Ready)
                ->value('id') ?? abort(404, 'This document no longer exists.');

        return $this->getDocument($id) + ['highlight' => $this->locate($id, $source->chunk_id, $source->quote)];
    }

    private function getDocument(int $id): array
    {
        $document =
            DB::table('docs.documents as d')
                ->leftJoin('company.suppliers as s', 's.id', '=', 'd.supplier_id')
                ->where('d.id', $id)
                ->where('d.status', DocumentStatus::Ready)
                ->first([
                    'd.id',
                    'd.path',
                    'd.type',
                    'd.format',
                    'd.title',
                    'd.doc_number',
                    'd.doc_date',
                    'd.valid_from',
                    'd.valid_to',
                    'd.version',
                    'd.is_draft',
                    'd.languages',
                    'd.ocr_confidence',
                    's.name as supplier',
                ]) ?? abort(404);
        $pages = DB::table('docs.pages')
            ->where('document_id', $id)
            ->orderBy('number')
            ->get(['number', 'text', 'width', 'height']);

        return [
            'document' => $document,
            'pages' => $pages->all(),
            'text_for_ai' => TextForAi::find($pages->implode('text', "\n")),
        ];
    }

    /** @return array{page: int, start: int, length: int, rectangles: list<array>}|null */
    private function locate(int $document, ?int $chunk, ?string $quote): ?array
    {
        // The passage is tried first, because the same words can stand in several places.
        $row = $chunk
            ? DB::table('docs.chunks')
                ->where('id', $chunk)
                ->where('document_id', $document)
                ->first(['page', 'text', 'start_char'])
            : null;
        if ($row && ($found = Highlight::find($row->text, (string) $quote))) {
            return $this->getPlace($document, $row->page, $row->start_char + $found[0], $found[1]);
        }
        foreach (
            DB::table('docs.pages')
                ->where('document_id', $document)
                ->orderBy('number')
                ->get(['number', 'text']) as $page
        ) {
            if ($found = Highlight::find($page->text, (string) $quote)) {
                return $this->getPlace($document, $page->number, ...$found);
            }
        }

        return null;
    }

    private function getPlace(int $document, int $page, int $start, int $length): array
    {
        $words =
            json_decode(
                DB::table('docs.pages')->where('document_id', $document)->where('number', $page)->value('words') ??
                    '[]',
                true,
            ) ?:
            [];

        return [
            'page' => $page,
            'start' => $start,
            'length' => $length,
            'rectangles' => Highlight::getRectangles($words, $start, $length),
        ];
    }
}
