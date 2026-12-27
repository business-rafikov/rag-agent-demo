<?php

declare(strict_types=1);

namespace App\Ai;

use App\Enums\AnswerStatus;
use App\Enums\StepKind;
use App\Enums\StepState;
use App\Enums\StreamEvent;
use App\Languages\Language;
use App\Search\Filters;
use Closure;
use Illuminate\Support\Facades\DB;
use Throwable;

/** State of one question: what the tools found, what it cost and which steps were taken. */
final class Run
{
    public float $cost = 0.0;

    public int $steps = 0;

    /** @var array<int, true> passages returned by a tool; only these can be cited */
    public array $passages = [];

    /** @var array<string, true> tables read with query_database or compare_documents; only their records can be cited */
    public array $tables = [];

    /** @var array<string, true> tool calls already made */
    private array $calls = [];

    /** @var list<int> */
    public array $findings = [];

    /** Set by a tool to end the run before the next AI call. */
    public ?RunStopped $stop = null;

    /** True after the first tool call that read documents or records without an error. */
    public bool $hasSearched = false;

    private int $stepNumber = 0;

    /**
     * @param Closure(StreamEvent, array): void $emit sends an event to the browser
     * @param bool $mayRecord the user pressed the button "Record as finding". Text can never set this
     */
    public function __construct(
        public readonly int $id,
        public readonly int $user,
        public readonly string $question,
        public readonly string $language,
        public readonly Filters $filters,
        private Closure $emit,
        public readonly bool $mayRecord = false,
    ) {}

    public function emit(StreamEvent $event, array $data): void
    {
        ($this->emit)($event, $data);
    }

    /** Runs a tool, writes the step to the log and returns the result as limited text. */
    public function runTool(StepKind $tool, array $input, Closure $work): string
    {
        $key = $tool->value . json_encode($input);
        if (isset($this->calls[$key])) {
            $this->stop = new RunStopped(
                AnswerStatus::Incomplete,
                'The agent repeated the same step and was stopped. The answer is incomplete.',
            );

            return '{"error": "This call was already made."}';
        }
        $this->calls[$key] = true;
        $this->emit(StreamEvent::Step, [
            'tool' => $tool,
            'state' => StepState::Running,
            'input' => $this->shorten($input),
        ]);
        $start = microtime(true);
        $error = null;
        try {
            $result = $work($input);
        } catch (ToolError $e) {
            // The model can read its mistake and try again.
            $result = new ToolResult(['error' => $e->getMessage()], mb_substr($e->getMessage(), 0, config('storage.lengths.step_summary')));
            $error = $e->getMessage();
        } catch (Throwable $e) {
            report($e);
            $result = new ToolResult(['error' => 'The tool failed.'], 'The tool failed');
            $error = mb_substr(class_basename($e) . ': ' . $e->getMessage(), 0, config('storage.lengths.error'));
        }
        $this->hasSearched = $this->hasSearched || (!$error && $tool->readsSources());
        $this->saveStep(
            $tool,
            $input,
            $result->summary,
            $result->documents,
            round((microtime(true) - $start) * 1000),
            $error,
        );
        $this->emit(StreamEvent::Step, [
            'tool' => $tool,
            'state' => $error ? StepState::Error : StepState::Done,
            'input' => $this->shorten($input),
            'summary' => $result->summary,
            'documents' => $this->getDocuments($result->documents),
        ]);

        return $result->getText(
            (int) config('limits.tool_result_chars'),
            Language::getNames()[$this->language] .
                ', the language of this question: ' .
                mb_substr($this->question, 0, config('storage.lengths.question_start')),
        );
    }

    public function saveStep(
        StepKind $kind,
        ?array $input,
        ?string $summary,
        array $documents,
        float $ms,
        ?string $error = null,
        array $usage = [],
    ): void {
        DB::table('agent_steps')->insert([
            'agent_run_id' => $this->id,
            'number' => ++$this->stepNumber,
            'kind' => $kind,
            'input' =>
                $input === null ? null : json_encode($input, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE),
            'summary' => $summary,
            'documents' => json_encode($documents),
            'milliseconds' => (int) $ms,
            'error' => $error,
            ...$usage,
        ]);
    }

    /** @param list<int> $ids */
    private function getDocuments(array $ids): array
    {
        return DB::table('docs.documents')
            ->whereIn('id', array_slice($ids, 0, config('interface.step_documents')))
            ->get(['id', 'path'])
            ->all();
    }

    private function shorten(array $input): array
    {
        return array_map(fn($v) => is_string($v) ? mb_substr($v, 0, config('storage.lengths.step_input')) : $v, $input);
    }
}
