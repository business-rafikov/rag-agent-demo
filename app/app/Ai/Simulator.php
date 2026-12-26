<?php

declare(strict_types=1);

namespace App\Ai;

use App\Enums\DocumentType;
use App\Enums\FindingType;
use App\Enums\QuestionScope;
use App\Enums\StepKind;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Ai\Gateway\StepResponse;
use Laravel\Ai\Messages\ToolResultMessage;
use Laravel\Ai\Messages\UserMessage;
use Laravel\Ai\PendingStep;
use Laravel\Ai\Responses\Data\FinishReason;
use Laravel\Ai\Responses\Data\Meta;
use Laravel\Ai\Responses\Data\TextUsage;
use Laravel\Ai\Responses\Data\ToolCall;

/**
 * Fixed rules in place of an AI model (AI_PROVIDER=simulated). Search, tools, limits and the check of citations are real,
 * so the whole app can be tried and tested without cost. It understands one kind of question: an invoice against its contract.
 */
class Simulator
{
    /** @var list<Closure|StepResponse> replies prepared by a test */
    private array $script = [];

    /** The reply to ScopeCheck, which is not part of the script. Fixed rules cannot judge a question. */
    public QuestionScope $scope = QuestionScope::Business;

    public function script(Closure|StepResponse ...$replies): void
    {
        $this->script = $replies;
    }

    public function reply(PendingStep $step, Run $run): StepResponse
    {
        if ($step->instructions === ScopeCheck::rules()) {
            return self::text($this->scope->value);
        }
        if ($this->script) {
            $reply = array_shift($this->script);

            return $reply instanceof Closure ? $reply($step, $run) : $reply;
        }
        $question = $this->question($step, $run);
        $results = [];
        foreach ($step->messages as $message) {
            foreach ($message instanceof ToolResultMessage ? $message->toolResults : [] as $result) {
                $results[$result->name] = json_decode((string) $result->result, true) ?? [];
            }
        }
        if (!$results) {
            return self::call(StepKind::SearchDocuments, ['query' => $question]);
        }
        $passages = $results[StepKind::SearchDocuments->value]['passages'] ?? [];
        if (!isset($results[StepKind::CompareDocuments->value])) {
            foreach ($passages as $passage) {
                $number = DB::table('docs.documents')->where('id', $passage['document_id'])->value('doc_number');
                if (
                    DocumentType::from($passage['type'])->isInvoice()
                    && $number
                    && str_contains($question, $number)
                ) {
                    return self::call(StepKind::CompareDocuments, ['document_ids' => [$passage['document_id']]]);
                }
            }
        }

        $comparison = $results[StepKind::CompareDocuments->value] ?? [];
        if (
            $run->mayRecord
            && !empty($comparison['differences'])
            && !isset($results[StepKind::SaveFinding->value])
        ) {
            return self::call(StepKind::SaveFinding, [
                'title' => "Invoice {$comparison['invoice']} does not match its contract or delivery",
                'type' => FindingType::Invoice->value,
                'explanation' => implode("\n", $comparison['differences']),
                'evidence' => $this->evidence($comparison),
            ]);
        }

        return self::text(
            isset($results[StepKind::CompareDocuments->value]['products'])
                ? $this->comparison($results[StepKind::CompareDocuments->value])
                : $this->passages($passages),
        );
    }

    /** The question of the user, or the one before it if the button "Record as finding" was pressed. */
    private function question(PendingStep $step, Run $run): string
    {
        $questions = array_values(array_filter($step->messages, fn($message) => $message instanceof UserMessage));

        return $run->mayRecord ? (string) ($questions[count($questions) - 2]->content ?? '') : $run->question;
    }

    /** An answer. Like a real model, it ends with a tag: see AnswerCheck. */
    public static function text(string $text, int $input = 1000, int $output = 100): StepResponse
    {
        return new StepResponse(
            str_contains($text, 'not_found') ? $text : "$text\n<answered/>",
            [],
            FinishReason::Stop,
            new TextUsage($input, $output),
            new Meta('simulated', 'simulated'),
        );
    }

    public static function call(StepKind $tool, array $arguments, int $input = 1000, int $output = 100): StepResponse
    {
        return new StepResponse(
            '',
            [new ToolCall('call_' . Str::random(12), $tool->value, $arguments)],
            FinishReason::ToolCalls,
            new TextUsage($input, $output),
            new Meta('simulated', 'simulated'),
        );
    }

    private function passages(array $passages): string
    {
        if (!$passages) {
            return '<not_found/>';
        }
        $text = "These passages fit the question best:\n";
        foreach (array_slice($passages, 0, config('demo.simulator.passages')) as $p) {
            $text .= "\n- {$p['file']}: " . $this->cite($p['passage_id'], $this->line($p['text']));
        }

        return $text;
    }

    private function comparison(array $result): string
    {
        $text = "Comparison of invoice **{$result['invoice']}** with its order, delivery notes and contract, prices valid on {$result['date_for_prices']}:\n\n| Product | Invoiced | Agreed |\n|---|---|---|\n";
        foreach ($result['products'] as $p) {
            $text .=
                "| {$p['description']} | {$p['invoiced_price']} | " .
                ($p['agreed_prices'][0]['price'] ?? 'not found') .
                " |\n";
        }
        $text .= $result['differences'] ? "\nPossible violations or errors:\n" : "\nNo differences were found.\n";
        foreach ($result['differences'] as $difference) {
            $text .= "\n- $difference";
        }
        foreach ($this->evidence($result) as $item) {
            $text .= "\n\n{$item['file']}: " . $this->cite($item['passage_id'], $item['quote']);
        }

        return $text .
            ($result['invoice_record_id']
                ? "\n\nRecord of the invoice: <record table=\"invoices\" id=\"{$result['invoice_record_id']}\"/>"
                : '');
    }

    /** @return list<array{file: string, passage_id: int, quote: string}> the first line about a compared product in each document with prices */
    private function evidence(array $result): array
    {
        $found = [];
        foreach ($result['documents'] as $document) {
            $quote = $this->showsPrices($document['type'])
                ? $this->productLine($document['passages'], array_column($result['products'], 'description'))
                : null;
            $quote && ($found[] = ['file' => $document['file']] + $quote);
        }

        return $found;
    }

    /** @return array{passage_id: int, quote: string}|null the first line that names one of the products */
    private function productLine(array $passages, array $products): ?array
    {
        foreach ($passages as $passage) {
            $line = array_find(
                explode("\n", $passage['text']),
                fn($line) => array_any($products, fn($product) => str_contains($line, $product)),
            );
            if ($line !== null) {
                return ['passage_id' => $passage['passage_id'], 'quote' => $line];
            }
        }

        return null;
    }

    private function showsPrices(string $type): bool
    {
        $type = DocumentType::from($type);

        return $type->isInvoice() || $type->agreesPrices();
    }

    private function line(string $text): string
    {
        $lines = array_filter(array_map(trim(...), explode("\n", $text)), fn($l) => mb_strlen($l) >= config('demo.simulator.quote_min'));

        return mb_substr(array_values($lines)[0] ?? trim($text), 0, config('demo.simulator.quote_max'));
    }

    private function cite(int $id, string $quote): string
    {
        return "<cite id=\"$id\"><q>" . e($quote) . '</q></cite>';
    }
}
