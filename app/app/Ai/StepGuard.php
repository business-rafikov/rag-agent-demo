<?php

declare(strict_types=1);

namespace App\Ai;

use App\Enums\AnswerStatus;
use App\Enums\StepKind;
use Closure;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Sleep;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Exceptions\InsufficientCreditsException;
use Laravel\Ai\Exceptions\InvalidApiKeyException;
use Laravel\Ai\Exceptions\ProviderOverloadedException;
use Laravel\Ai\Exceptions\RateLimitedException;
use Laravel\Ai\Gateway\StepResponse;
use Laravel\Ai\Gateway\StepResult;
use Laravel\Ai\Messages\UserMessage;
use Laravel\Ai\PendingStep;
use Laravel\Ai\Responses\Data\TextUsage;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/** Runs before and after every AI call: off switch, budget, retries, log. No AI call can go around it. */
final class StepGuard
{
    /** Real size of the last call in tokens, and the size in bytes it had. */
    private ?array $last = null;

    public function __construct(
        private Run $run,
        private Connector $connector,
        private Budget $budget,
        private Simulator $simulator,
    ) {}

    public function handle(PendingStep $step, Closure $next): StepResult
    {
        if ($problem = $this->connector->findProblem()) {
            throw new RunStopped(AnswerStatus::Off, $problem);
        }
        if ($this->run->stop) {
            throw $this->run->stop;
        }
        if (connection_aborted()) {
            throw new RunStopped(AnswerStatus::Incomplete, 'The question was cancelled.');
        }
        $bytes = $this->countBytes($step);
        // A token is at least one byte long, so the number of bytes is never too low.
        $tokens = $this->last ? $this->last['tokens'] + max(0, $bytes - $this->last['bytes']) : $bytes;
        $output = $this->budget->calculateCost(new TextUsage(0, (int) config('demo.limits.output_tokens')));
        $highest = $this->budget->calculateInputCost($tokens) + $output;
        $limit = $this->connector->getLimit('cost_per_question');
        if (!$this->connector->isFree() && $this->run->cost + $highest > $limit) {
            throw new RunStopped(
                AnswerStatus::Incomplete,
                'The cost limit for one question was reached. The answer is incomplete.',
            );
        }
        // If the money would not be enough for one more step after this one, the answer must be given now.
        $isLast =
            $step->isFinalStep
            || (!$this->connector->isFree()
                && $this->run->cost +
                    2 * $highest +
                    $this->budget->calculateInputCost((int) config('demo.limits.tool_result_chars')) >
                    $limit);
        if ($isLast && $step->tools) {
            $step = $step->withMessages([
                ...$step->messages,
                new UserMessage(
                    'This is the last step. Do not call a tool. Answer now with the evidence you have, in the format described.',
                ),
            ]);
            // The list of tools is kept where possible, because the model needs it to understand the earlier steps.
            $step = $this->connector->canForbidTools() ? $step->withToolChoice('none') : $step->withTools([]);
        }
        $this->run->steps++;

        return $this->call($step, $next, $highest, $bytes);
    }

    private function call(PendingStep $step, Closure $next, float $highest, int $bytes): StepResult
    {
        for ($attempt = 0; ; $attempt++) {
            $reservation = $this->budget->reserve($this->run->id, $highest);
            $start = microtime(true);
            try {
                $result = $this->connector->isSimulated()
                    ? new StepResult($this->simulator->getReply($step, $this->run))
                    : $next($step);
                $response = $result->response();
                if ($response === null) {
                    throw new RuntimeException('The AI system gave no reply');
                }
            } catch (Throwable $e) {
                $this->handleFailure($e, $reservation, $start, $attempt);

                continue;
            }
            $this->saveSuccess($response, $reservation, $start, $bytes);

            return $result;
        }
    }

    private function saveSuccess(StepResponse $response, int $reservation, float $start, int $bytes): void
    {
        $usage = $response->usage;
        $cost = $this->budget->calculateCost($usage);
        $this->budget->settle($reservation, $cost);
        $this->run->cost += $cost;
        if ($usage->inputTokens > 0) {
            $this->last = ['tokens' => $usage->inputTokens, 'bytes' => $bytes];
        }
        $calls = implode(', ', array_map(fn($c) => $c->name, $response->toolCalls));
        // The unchecked reply is kept for the admin page.
        $this->run->saveStep(
            StepKind::Model,
            $response->text === '' ? null : ['reply' => $response->text, 'finished' => $response->finishReason->value],
            $calls ? "Asked for: $calls" : 'Answer',
            [],
            (microtime(true) - $start) * 1000,
            null,
            [
                'input_tokens' => $usage->inputTokens,
                'output_tokens' => $usage->outputTokens,
                'cost' => sprintf('%.6F', $cost),
            ],
        );
    }

    /** Returns if the call can be repeated, otherwise ends the run. */
    private function handleFailure(Throwable $e, int $reservation, float $start, int $attempt): void
    {
        $status = $e instanceof RequestException ? $e->response->status() : null;
        $notProcessed =
            $e instanceof RateLimitedException
            || $e instanceof ProviderOverloadedException
            || $e instanceof InvalidApiKeyException
            || $e instanceof InsufficientCreditsException
            || ($status !== null && intdiv($status, 100) === 4);
        $notProcessed ? $this->budget->release($reservation) : $this->budget->markUnknown($reservation);
        if (!$notProcessed && !$this->connector->isFree()) {
            $this->run->cost += (float) DB::table('budget_reservations')->where('id', $reservation)->value('actual');
        }
        $this->run->saveStep(
            StepKind::Model,
            null,
            null,
            [],
            (microtime(true) - $start) * 1000,
            mb_substr(class_basename($e) . ': ' . $e->getMessage(), 0, config('demo.lengths.error')),
        );
        report($e);

        $canRepeat =
            !($e instanceof InvalidApiKeyException)
            && !($e instanceof InsufficientCreditsException)
            && ($status === null || intdiv($status, 100) === 5 || $status === Response::HTTP_TOO_MANY_REQUESTS);
        if ($canRepeat && $attempt < config('demo.limits.retries')) {
            Sleep::for(config('demo.ai.retry_wait'))->seconds();

            return;
        }
        throw new RunStopped(
            AnswerStatus::Failed,
            match (true) {
                $e instanceof InvalidApiKeyException => 'The AI system rejected the key.',
                $e instanceof InsufficientCreditsException => 'The account at the AI provider has no credit left.',
                $e instanceof RateLimitedException
                    => 'The AI system is receiving too many requests. Please try again later.',
                default => 'The AI system did not answer. Please try again later.',
            },
        );
    }

    private function countBytes(PendingStep $step): int
    {
        ['call' => $forCall, 'tool' => $forTool, 'message' => $forMessage, 'tool_call' => $forToolCall] = config(
            'demo.ai.overhead',
        );
        $tools = 0;
        foreach ($step->tools as $tool) {
            // Description, plus a generous amount for the names and types of the input values.
            $tools += $tool instanceof Tool ? strlen((string) $tool->description()) + $forTool : 0;
        }
        $messages = 0;
        foreach ($step->messages as $message) {
            $messages += $forMessage + strlen((string) $message->content);
            foreach ($message->toolCalls ?? [] as $call) {
                $messages += $forToolCall + strlen(json_encode($call->arguments));
            }
            foreach ($message->toolResults ?? [] as $result) {
                $messages += $forToolCall + strlen($result->text());
            }
            $messages += strlen((string) json_encode($message->replayBlocks ?? []));
        }

        return $forCall + strlen((string) $step->instructions) + $tools + $messages;
    }
}
