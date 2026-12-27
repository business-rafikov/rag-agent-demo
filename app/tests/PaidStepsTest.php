<?php

declare(strict_types=1);

namespace Tests;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\TestWith;

/** The default paid model with the default limits. The number of tokens follows from the size of each request. */
class PaidStepsTest extends TestCase
{
    /** @var list<bool> for each call of the agent, whether it could use tools */
    private array $couldUseTools = [];

    /** The model searches as long as it may, then answers. */
    private function fakeProvider(int $bytesPerToken): void
    {
        config(['connector.provider' => 'anthropic', 'connector.key' => 'test-key', 'connector.model' => 'test-model']);
        $known = 0;
        Http::fake(function ($request) use (&$known, $bytesPerToken) {
            $hasTools = !empty($request['tools']);
            $canUseTools = $hasTools && ($request['tool_choice']['type'] ?? '') !== 'none';
            $hasTools && ($this->couldUseTools[] = $canUseTools);
            $tokens = intdiv(strlen(json_encode($request->data(), JSON_UNESCAPED_UNICODE)), $bytesPerToken);
            $cached = $hasTools ? $known : 0;
            $hasTools && ($known = $tokens);
            $call = count($this->couldUseTools);

            return Http::response([
                'id' => "msg_$call",
                'type' => 'message',
                'role' => 'assistant',
                'model' => 'test-model',
                'content' => [
                    $canUseTools
                        ? [
                            'type' => 'tool_use',
                            'id' => "call_$call",
                            'name' => 'query_database',
                            // As much text as a tool can return
                            'input' => ['sql' => "SELECT *, $call AS number FROM timesheets"],
                        ]
                        : ['type' => 'text', 'text' => $hasTools ? 'Nothing found <not_found/>' : 'business'],
                ],
                'stop_reason' => $canUseTools ? 'tool_use' : 'end_turn',
                'usage' => [
                    'input_tokens' => 0,
                    'output_tokens' => 600,
                    'cache_read_input_tokens' => $cached,
                    'cache_creation_input_tokens' => $tokens - $cached,
                ],
            ]);
        });
    }

    #[TestWith([2])]
    #[TestWith([4])]
    public function test_the_agent_can_search_several_times_and_has_money_for_its_answer(int $bytesPerToken): void
    {
        $this->fakeProvider($bytesPerToken);
        $message = $this->ask($this->createUser(), 'What does sand cost?')['done'][0]['message'];
        $this->assertSame('not_found', $message['status']);
        $this->assertLessThanOrEqual((float) config('limits.cost_per_question'), $message['cost']);
        // Only the last call is without tools.
        $this->assertFalse(array_pop($this->couldUseTools));
        $this->assertNotContains(false, $this->couldUseTools);
        $this->assertGreaterThanOrEqual(2, count($this->couldUseTools));
    }

    public function test_the_last_answer_is_shortened_if_the_money_is_not_enough_for_a_long_one(): void
    {
        $this->fakeProvider(3);
        config(['agent.is_business_only' => false, 'limits.cost_per_question' => 0.2]);
        $message = $this->ask($this->createUser(), 'What does sand cost?')['done'][0]['message'];
        $this->assertSame([false], $this->couldUseTools);
        $this->assertLessThanOrEqual(0.2, (float) DB::table('budget_reservations')->orderByDesc('id')->value('amount'));
        Http::assertSent(fn($request) => $request['max_tokens'] >= 1500 && $request['max_tokens'] < 8000);
        $this->assertLessThanOrEqual(0.2, $message['cost']);
    }
}
