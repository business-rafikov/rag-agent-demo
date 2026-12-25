<?php

namespace App\Ai;

use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Ai\Gateway\StepResponse;
use Laravel\Ai\Messages\ToolResultMessage;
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

    public function script(Closure|StepResponse ...$replies): void
    {
        $this->script = $replies;
    }

    public function reply(PendingStep $step, Run $run): StepResponse
    {
        if ($this->script) {
            $reply = array_shift($this->script);

            return $reply instanceof Closure ? $reply($step, $run) : $reply;
        }
        $results = [];
        foreach ($step->messages as $message) {
            foreach ($message instanceof ToolResultMessage ? $message->toolResults : [] as $result) {
                $results[$result->name] = json_decode((string) $result->result, true) ?? [];
            }
        }
        if (! $results) {
            return self::call('search_documents', ['query' => $run->question]);
        }
        $passages = $results['search_documents']['passages'] ?? [];
        if (! isset($results['compare_documents'])) {
            foreach ($passages as $passage) {
                $number = DB::table('docs.documents')->where('id', $passage['document_id'])->value('doc_number');
                if (in_array($passage['type'], ['invoice', 'einvoice'], true) && $number && str_contains($run->question, $number)) {
                    return self::call('compare_documents', ['document_ids' => [$passage['document_id']]]);
                }
            }
        }

        $comparison = $results['compare_documents'] ?? [];
        if (str_contains(mb_strtolower($run->question), 'finding') && ! empty($comparison['differences']) && ! isset($results['save_finding'])) {
            return self::call('save_finding', [
                'title' => "Invoice {$comparison['invoice']} does not match its contract or delivery", 'type' => 'invoice', 'explanation' => implode("\n", $comparison['differences']), 'evidence' => $this->evidence($comparison),
            ]);
        }

        return self::text(isset($results['compare_documents']['products']) ? $this->comparison($results['compare_documents']) : $this->passages($passages));
    }

    public static function text(string $text, int $input = 1000, int $output = 100): StepResponse
    {
        return new StepResponse($text, [], FinishReason::Stop, new TextUsage($input, $output), new Meta('simulated', 'simulated'));
    }

    public static function call(string $tool, array $arguments, int $input = 1000, int $output = 100): StepResponse
    {
        return new StepResponse('', [new ToolCall('call_'.Str::random(12), $tool, $arguments)], FinishReason::ToolCalls, new TextUsage($input, $output), new Meta('simulated', 'simulated'));
    }

    private function passages(array $passages): string
    {
        if (! $passages) {
            return '<not_found/>';
        }
        $text = "These passages fit the question best:\n";
        foreach (array_slice($passages, 0, 3) as $p) {
            $text .= "\n- {$p['file']}: ".$this->cite($p['passage_id'], $this->line($p['text']));
        }

        return $text;
    }

    private function comparison(array $result): string
    {
        $text = "Comparison of invoice **{$result['invoice']}** with its order, delivery notes and contract, prices valid on {$result['date_for_prices']}:\n\n| Product | Invoiced | Agreed |\n|---|---|---|\n";
        foreach ($result['products'] as $p) {
            $text .= "| {$p['description']} | {$p['invoiced_price']} | ".($p['agreed_prices'][0]['price'] ?? 'not found')." |\n";
        }
        $text .= $result['differences'] ? "\nPossible violations or errors:\n" : "\nNo differences were found.\n";
        foreach ($result['differences'] as $difference) {
            $text .= "\n- $difference";
        }
        foreach ($this->evidence($result) as $item) {
            $text .= "\n\n{$item['file']}: ".$this->cite($item['passage_id'], $item['quote']);
        }

        return $text.($result['invoice_record_id'] ? "\n\nRecord of the invoice: <record table=\"invoices\" id=\"{$result['invoice_record_id']}\"/>" : '');
    }

    /** @return list<array{file: string, passage_id: int, quote: string}> the first line about a compared product in each document with prices */
    private function evidence(array $result): array
    {
        $found = [];
        foreach ($result['documents'] as $document) {
            foreach (in_array($document['type'], ['invoice', 'einvoice', 'contract', 'price_list'], true) ? $document['passages'] : [] as $passage) {
                foreach (explode("\n", $passage['text']) as $line) {
                    if (array_filter($result['products'], fn ($p) => str_contains($line, $p['description']))) {
                        $found[] = ['file' => $document['file'], 'passage_id' => $passage['passage_id'], 'quote' => $line];

                        continue 3;
                    }
                }
            }
        }

        return $found;
    }

    private function line(string $text): string
    {
        $lines = array_filter(array_map(trim(...), explode("\n", $text)), fn ($l) => mb_strlen($l) >= 12);

        return mb_substr(array_values($lines)[0] ?? trim($text), 0, 200);
    }

    private function cite(int $id, string $quote): string
    {
        return "<cite id=\"$id\"><q>".htmlspecialchars($quote, ENT_NOQUOTES).'</q></cite>';
    }
}
