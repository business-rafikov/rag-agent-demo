<?php

declare(strict_types=1);

namespace App\Tools;

use App\Ai\Citations;
use App\Ai\ToolError;
use App\Ai\ToolResult;
use App\Enums\FindingStatus;
use App\Enums\FindingType;
use App\Enums\StepKind;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\DB;

/** Stores a proposal. Only the user can turn it into a finding, with a button that the model cannot reach. */
class SaveFinding extends BaseTool
{
    protected function getKind(): StepKind
    {
        return StepKind::SaveFinding;
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'title' => $schema->string()->description('What seems to be wrong, in one sentence')->required(),
            'type' => $schema->string()->enum(FindingType::getValues())->required(),
            'explanation' => $schema->string()->required(),
            'law' => $schema->string()->description('Law and article, or company rule'),
            'amount' => $schema->number()->description('Amount in question, in ' . config('company.currency')),
            'evidence' => $schema
                ->array()
                ->items(
                    $schema->object([
                        'passage_id' => $schema->integer(),
                        'quote' => $schema->string()->description('Exact words from the passage'),
                        'table' => $schema->string(),
                        'record_id' => $schema->integer(),
                    ]),
                )
                ->description('Each item is either a passage with a quote, or a table with a record ID')
                ->required(),
        ];
    }

    protected function getRules(): array
    {
        $limits = config('tools.finding');

        return [
            'title' => "required|string|max:{$limits['title']}",
            'type' => 'required|in:' . implode(',', FindingType::getValues()),
            'explanation' => "required|string|max:{$limits['explanation']}",
            'law' => "string|max:{$limits['law']}",
            'amount' => "numeric|between:-{$limits['amount']},{$limits['amount']}",
            'evidence' => "required|array|min:1|max:{$limits['evidence']}",
            'evidence.*.passage_id' => 'nullable|integer',
            'evidence.*.quote' => "nullable|string|max:{$limits['quote']}",
            'evidence.*.table' => 'nullable|string|max:' . config('storage.lengths.record_table'),
            'evidence.*.record_id' => 'nullable|integer',
        ];
    }

    protected function run(array $input): ToolResult
    {
        if (!$this->run->mayRecord) {
            throw new ToolError('Findings can be recorded only after the user presses the button "Record as finding".');
        }
        if (count($this->run->findings) >= config('limits.findings_per_question')) {
            throw new ToolError('No more proposals are possible for this question.');
        }
        $citations = new Citations($this->run);
        $evidence = [];
        foreach ($input['evidence'] as $item) {
            $checked = isset($item['passage_id'], $item['quote'])
                ? $citations->findPassage((int) $item['passage_id'], $item['quote'])
                : (isset($item['table'], $item['record_id'])
                    ? $citations->findRecord($item['table'], (int) $item['record_id'])
                    : null);
            $checked && ($evidence[] = $checked);
        }
        if (!$evidence) {
            throw new ToolError(
                'None of the evidence could be verified. Use passages and records returned by the tools, and copy quotes exactly.',
            );
        }
        $id = DB::transaction(function () use ($input, $evidence) {
            $id = DB::table('findings')->insertGetId([
                'agent_run_id' => $this->run->id,
                'user_id' => $this->run->user,
                'title' => $input['title'],
                'type' => $input['type'],
                'explanation' => $input['explanation'],
                'law' => $input['law'] ?? null,
                'amount' => $input['amount'] ?? null,
                'status' => FindingStatus::Proposed,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            foreach ($evidence as $item) {
                DB::table('finding_evidence')->insert(['finding_id' => $id] + $item);
            }

            return $id;
        });
        $this->run->findings[] = $id;

        return new ToolResult(
            [
                'status' => FindingStatus::Proposed,
                'finding_id' => $id,
                'evidence_verified' => count($evidence),
                'evidence_rejected' => count($input['evidence']) - count($evidence),
            ],
            "Proposed: {$input['title']}",
        );
    }
}
