<?php

declare(strict_types=1);

namespace App\Tools;

use App\Ai\ToolError;
use App\Ai\ToolResult;
use App\Enums\DocumentStatus;
use App\Enums\StepKind;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\DB;

class GetDocument extends BaseTool
{
    protected function getKind(): StepKind
    {
        return StepKind::GetDocument;
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'document_id' => $schema->integer()->required(),
            'page' => $schema->integer()->description('Only this page'),
        ];
    }

    protected function getRules(): array
    {
        return ['document_id' => 'required|integer|min:1', 'page' => 'integer|min:1'];
    }

    protected function run(array $input): ToolResult
    {
        $document = DB::table('docs.documents as d')
            ->leftJoin('company.suppliers as s', 's.id', '=', 'd.supplier_id')
            ->where('d.id', $input['document_id'])
            ->where('d.status', DocumentStatus::Ready)
            ->first([
                'd.id as document_id',
                'd.path as file',
                'd.type',
                'd.title',
                'd.doc_date as date',
                'd.valid_from',
                'd.valid_to',
                'd.version',
                'd.is_draft',
                'd.pages',
                'd.ocr_confidence',
                's.name as supplier',
            ]);
        if (!$document) {
            throw new ToolError(
                'There is no document with this ID. IDs come from search_documents or from the column id of the table documents.',
            );
        }
        $limit = config('demo.tools.document_passages');
        $chunks = DB::table('docs.chunks')
            ->where('document_id', $input['document_id'])
            ->when($input['page'] ?? null, fn($q, $page) => $q->where('page', $page))
            ->orderBy('position')
            ->limit($limit + 1)
            ->get(['id as passage_id', 'page', 'text']);
        $more = $chunks->count() > $limit ? ['more' => 'The document is longer. Open single pages to read the rest.'] : [];
        $chunks = $chunks->take($limit);
        foreach ($chunks as $chunk) {
            $this->run->passages[$chunk->passage_id] = true;
        }

        return new ToolResult(
            array_filter((array) $document, fn($v) => $v !== null) + $more + ['passages' => $chunks->all()],
            "Opened {$document->file}",
            [$document->document_id],
            'passages',
        );
    }
}
