<?php

declare(strict_types=1);

namespace App\Enums;

/** One step of the agent: a call of the AI model or of a tool. The values of the tools are their names for the model. */
enum StepKind: string
{
    use HasValues;

    case Model = 'model';
    case SearchDocuments = 'search_documents';
    case GetDocument = 'get_document';
    case QueryDatabase = 'query_database';
    case CompareDocuments = 'compare_documents';
    case Calculate = 'calculate';
    case SaveFinding = 'save_finding';

    public function getLabel(): string
    {
        return match ($this) {
            self::Model => 'AI call',
            self::SearchDocuments => 'Searched documents',
            self::GetDocument => 'Opened a document',
            self::QueryDatabase => 'Asked the database',
            self::CompareDocuments => 'Compared documents',
            self::Calculate => 'Calculated',
            self::SaveFinding => 'Proposed a finding',
        };
    }

    /** True for tools that read documents or records. Only after one of them "not found" can be true. */
    public function readsSources(): bool
    {
        return !in_array($this, [self::Model, self::Calculate, self::SaveFinding], true);
    }

    /** True for tools that give the text of documents to the AI model. */
    public function readsDocuments(): bool
    {
        return in_array($this, [self::SearchDocuments, self::GetDocument, self::CompareDocuments], true);
    }
}
