<?php

declare(strict_types=1);

namespace App\Tools;

use App\Ai\ToolResult;
use App\Enums\DocumentType;
use App\Enums\StepKind;
use App\Languages\Language;
use App\Search\Filters;
use App\Search\Search;
use Illuminate\Contracts\JsonSchema\JsonSchema;

class SearchDocuments extends BaseTool
{
    protected function getKind(): StepKind
    {
        return StepKind::SearchDocuments;
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'query' => $schema
                ->string()
                ->description('What to look for, in any language: a question, key words or a code')
                ->required(),
            'types' => $schema
                ->array()
                ->items($schema->string()->enum(array_keys(DocumentType::getChoices())))
                ->description('Only these document types'),
            'date_from' => $schema->string()->description('YYYY-MM-DD'),
            'date_to' => $schema->string()->description('YYYY-MM-DD'),
            'valid_on' => $schema
                ->string()
                ->description('YYYY-MM-DD. Contracts, rules and price lists that were valid on this date come first'),
            'language' => $schema->string()->enum(Language::getCodes()),
            'supplier_id' => $schema->integer(),
        ];
    }

    protected function getRules(): array
    {
        return [
            'query' => 'required|string|max:' . config('demo.tools.search_chars'),
            'types' => 'array',
            'types.*' => 'in:' . implode(',', array_keys(DocumentType::getChoices())),
            'date_from' => 'date_format:Y-m-d',
            'date_to' => 'date_format:Y-m-d',
            'valid_on' => 'date_format:Y-m-d',
            'language' => 'in:' . implode(',', Language::getCodes()),
            'supplier_id' => 'integer|min:1',
        ];
    }

    protected function run(array $input): ToolResult
    {
        $search = app(Search::class);
        $rows = $search->find(
            $input['query'],
            $this->run->filters->combine(Filters::make($input)),
            validOn: $input['valid_on'] ?? null,
        );
        $passages = $rows
            ->map(function ($row) {
                $this->run->passages[$row->id] = true;

                return array_filter(
                    [
                        'passage_id' => $row->id,
                        'document_id' => $row->document_id,
                        'file' => $row->path,
                        'type' => $row->type,
                        'page' => $row->page,
                        'date' => $row->doc_date,
                        'valid_from' => $row->valid_from,
                        'valid_to' => $row->valid_to,
                        'version' => $row->version,
                        'supplier' => $row->supplier,
                        'notes' => $row->notes,
                        'text' => $row->text,
                    ],
                    fn($v) => $v !== null && $v !== [],
                );
            })
            ->all();
        $documents = $rows->pluck('document_id')->unique()->values()->all();

        return new ToolResult(
            ['passages' => $passages] +
                ($search->keywordsOnly
                    ? [
                        'warning' =>
                            'Search by meaning is not available at the moment, only keywords were used. Use words that stand in the documents.',
                    ]
                    : []),
            count($passages) .
                ' passages in ' .
                count($documents) .
                ' documents' .
                ($search->keywordsOnly ? ' (keywords only)' : ''),
            $documents,
            'passages',
        );
    }
}
