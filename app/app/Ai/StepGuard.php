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
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/** Runs before and after every AI call: off switch, budget, retries, log. No AI call can go around it. */
final class StepGuard
{
    private const string LAST_STEP = 'This is the last step. Do not call a tool. Answer now with the evidence you have, in the format described.';

    /** @var array{instructions: ?string, tokens: int, bytes: int}|null real size of the last call in tokens, and its size in bytes */
    private ?array $last = null;

    private float $lastCost = 0.0;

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
        // Another agent, such as the check of the topic, has other instructions. Its size says nothing about this call.
        $last = $this->last && $this->last['instructions'] === $step->instructions ? $this->last : null;
        $growth = $last ? max(0, $bytes - $last['bytes']) : 0;
        // A token is at least one byte long, so the number of bytes is never too low.
        $input = $this->budget->calculateInputCost($last ? $last['tokens'] + $growth : $bytes);
        $output = $this->budget->calculateOutputCost((int) config('limits.output_tokens'));
        $isLast = $step->isFinalStep || !$this->hasMoneyForNextStep($input + $output, $growth);
        if ($isLast && $step->tools) {
            $step = $this->announceLastStep($step);
        }
        $highest = $input + $output;
        $left = $this->connector->getLimit('cost_per_question') - $this->run->cost;
        if (!$this->connector->isFree() && $highest > $left) {
            $step = $step->withMaxTokens($this->getAffordableTokens($left - $input));
            $highest = $left;
        }
        $this->run->steps++;

        return $this->call($step, $next, $highest, $bytes);
    }

    /**
     * A forecast: this step costs about as much as the one before, and the next one can cost the most possible.
     *
     * @param  float  $highest  highest possible cost of this step
     * @param  int  $growth  bytes added since the step before; the next step can add as much again
     */
    private function hasMoneyForNextStep(float $highest, int $growth): bool
    {
        $results = $this->budget->calculateInputCost(max((int) config('limits.tool_result_chars'), $growth));

        return $this->connector->isFree()
            || $this->run->cost + $this->lastCost + $highest + $results <= $this->connector->getLimit('cost_per_question');
    }

    /** No tool can be used in the last step. The answer must be given with what was found. */
    private function announceLastStep(PendingStep $step): PendingStep
    {
        $step = $step->withMessages([...$step->messages, new UserMessage(self::LAST_STEP)]);

        // The list of tools is kept where possible, because the model needs it to understand the earlier steps.
        return $this->connector->canForbidTools() ? $step->withToolChoice('none') : $step->withTools([]);
    }

    /** A shorter answer is better than none after the searches were paid for. */
    private function getAffordableTokens(float $money): int
    {
        $tokens = (int) floor($money / $this->budget->calculateOutputCost(1));
        if ($tokens < config('limits.short_output_tokens')) {
            throw new RunStopped(
                AnswerStatus::Incomplete,
                'The cost limit for one question was reached. The answer is incomplete.',
            );
        }

        return $tokens;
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
                $this->handleFailure($e, $reservation, $start, $attempt, $highest);

                continue;
            }
            $this->saveSuccess($response, $reservation, $start);
            if ($response->usage->inputTokens > 0) {
                $this->last = ['instructions' => $step->instructions, 'tokens' => $response->usage->inputTokens, 'bytes' => $bytes];
            }

            return $result;
        }
    }

    private function saveSuccess(StepResponse $response, int $reservation, float $start): void
    {
        $usage = $response->usage;
        $cost = $this->budget->calculateCost($usage);
        $this->budget->settle($reservation, $cost);
        $this->run->cost += $cost;
        $this->lastCost = $cost;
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
    private function handleFailure(Throwable $e, int $reservation, float $start, int $attempt, float $highest): void
    {
        $status = $e instanceof RequestException ? $e->response->status() : null;
        $isRejected =
            $e instanceof RateLimitedException
            || $e instanceof ProviderOverloadedException
            || $e instanceof InvalidApiKeyException
            || $e instanceof InsufficientCreditsException
            || ($status !== null && intdiv($status, 100) === 4);
        $isRejected ? $this->budget->release($reservation) : $this->budget->markUnknown($reservation);
        if (!$isRejected && !$this->connector->isFree()) {
            $this->run->cost += (float) DB::table('budget_reservations')->where('id', $reservation)->value('actual');
        }
        $this->run->saveStep(
            StepKind::Model,
            null,
            null,
            [],
            (microtime(true) - $start) * 1000,
            mb_substr(class_basename($e) . ': ' . $e->getMessage(), 0, config('storage.lengths.error')),
        );
        report($e);

        // A call with an unknown result may have been charged, so there can be too little money for another one.
        $canRepeat =
            ($this->connector->isFree() || $this->run->cost + $highest <= $this->connector->getLimit('cost_per_question') + 1e-9)
            && !($e instanceof InvalidApiKeyException)
            && !($e instanceof InsufficientCreditsException)
            && ($status === null || intdiv($status, 100) === 5 || $status === Response::HTTP_TOO_MANY_REQUESTS);
        if ($canRepeat && $attempt < config('limits.retries')) {
            Sleep::for(config('connector.retry_wait'))->seconds();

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
            'connector.overhead',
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

        // The announcement of the last step can still be added.
        return $forCall + strlen((string) $step->instructions) + $tools + $messages + strlen(self::LAST_STEP);
    }
}
