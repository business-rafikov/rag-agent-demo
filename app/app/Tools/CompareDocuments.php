<?php

declare(strict_types=1);

namespace App\Tools;

use App\Ai\ToolError;
use App\Ai\ToolResult;
use App\Comparison\ComparedDocuments;
use App\Comparison\InvoiceComparison;
use App\Enums\DocumentType;
use App\Enums\PassageKind;
use App\Enums\StepKind;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\DB;

/** Compares values that were read during import. The differences are calculated here, when asked; none are stored. */
class CompareDocuments extends BaseTool
{
    protected function getKind(): StepKind
    {
        return StepKind::CompareDocuments;
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'invoice_number' => $schema->string()->description('Number of one invoice, as written on it'),
            'document_ids' => $schema
                ->array()
                ->items($schema->integer())
                ->description('Instead of the number: up to ' . config('demo.tools.compare_documents') . ' documents, with IDs from search_documents'),
        ];
    }

    protected function getRules(): array
    {
        return [
            'invoice_number' => 'required_without:document_ids|string|max:' . config('demo.lengths.number'),
            'document_ids' =>
                'required_without:invoice_number|array|min:1|max:' . config('demo.tools.compare_documents'),
            'document_ids.*' => 'integer|min:1',
        ];
    }

    protected function run(array $input): ToolResult
    {
        $documents = new ComparedDocuments();
        $given = $documents->load($input['document_ids'] ?? []);
        if (isset($input['invoice_number'])) {
            $given = $given->merge($documents->findInvoicesWithNumber($input['invoice_number']))->unique('id');
        }
        if ($given->isEmpty()) {
            throw new ToolError(
                'No such document. Call search_documents with the number or the subject first, then use the document_id from its result.',
            );
        }
        $invoices = $given->filter(fn($d) => DocumentType::from($d->type)->isInvoice());
        $used = $given;
        $data = [];
        if ($invoices->count() === 1) {
            $comparison = new InvoiceComparison($invoices->first(), $documents)->run();
            $data = $comparison['result'];
            $used = $given->merge($comparison['documents'])->unique('id');
            $this->run->tables += array_fill_keys($comparison['tables'], true);
        }
        $data['documents'] = $used->map(fn($d) => $this->describe($d))->values()->all();

        return new ToolResult(
            $data,
            'Compared ' .
                $used->count() .
                ' documents' .
                (isset($data['differences']) ? ', ' . count($data['differences']) . ' differences' : ''),
            $used->pluck('id')->all(),
            'documents',
        );
    }

    private function describe(object $document): array
    {
        // Passages with the compared values, so that they can be cited.
        $passages = DB::table('docs.chunks')
            ->where('document_id', $document->id)
            ->orderBy('position')
            ->limit(config('demo.tools.compare_look'))
            ->get(['id as passage_id', 'kind', 'text'])
            ->filter(
                fn($c) => $document->type !== DocumentType::Contract->value
                    || $c->kind === PassageKind::Table->value
                    || str_contains($c->text, config('company.currency')),
            )
            ->take(config('demo.tools.compare_show'));
        foreach ($passages as $passage) {
            $this->run->passages[$passage->passage_id] = true;
        }

        return [
            'document_id' => $document->id,
            'file' => $document->path,
            'type' => $document->type,
            'number' => $document->doc_number,
            'date' => $document->doc_date,
            'lines' => $document->lines
                ->map(
                    fn($l) => array_filter(
                        [
                            'description' => $l->description,
                            'quantity_ordered' => $l->quantity_ordered,
                            'quantity' => $l->quantity,
                            'unit_price' => $l->unit_price,
                            'amount' => $l->amount,
                        ],
                        fn($v) => $v !== null,
                    ),
                )
                ->all(),
            'passages' => $passages
                ->map(
                    fn($p) => [
                        'passage_id' => $p->passage_id,
                        'text' => mb_substr($p->text, 0, config('demo.tools.compare_chars')),
                    ],
                )
                ->values()
                ->all(),
        ];
    }
}
