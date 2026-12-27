<?php

declare(strict_types=1);

namespace Tests;

use App\Ai\Budget;
use App\Ai\Connector;
use App\Ai\RunStopped;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Throwable;

/** Limits with the settings of a paid provider. All replies are fake, so nothing is spent. */
class SpendingTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['connector.provider' => 'anthropic', 'connector.key' => 'test-key', 'connector.model' => 'test-model']);
        // One question is one call here, so that the amounts are clear.
        config(['agent.is_business_only' => false]);
    }

    private function createReply(string $text = 'Hello', int $input = 1000, int $output = 100): array
    {
        return [
            'id' => 'msg_1',
            'type' => 'message',
            'role' => 'assistant',
            'model' => 'test-model',
            'content' => [['type' => 'text', 'text' => $text]],
            'stop_reason' => 'end_turn',
            'usage' => [
                'input_tokens' => $input,
                'output_tokens' => $output,
                'cache_read_input_tokens' => 10000,
                'cache_creation_input_tokens' => 2000,
            ],
        ];
    }

    private function getSpent(): float
    {
        return (float) DB::table('budget_periods')->where('period', now()->format('Y-m-d'))->value('spent');
    }

    public function test_the_real_cost_replaces_the_reservation(): void
    {
        $before = $this->getSpent();
        Http::fake(['api.anthropic.com/*' => Http::response($this->createReply())]);
        $message = $this->ask($this->createUser(), 'Hello?')['done'][0]['message'];
        // 1000 new tokens at $4, 100 output at $20, 10000 read from the cache at $0.20, 2000 written at $5, per million
        $this->assertEqualsWithDelta(0.004 + 0.002 + 0.002 + 0.01, $message['cost'], 1e-9);
        $this->assertEqualsWithDelta($message['cost'], $this->getSpent() - $before, 1e-6);
        $this->assertSame(0, DB::table('budget_reservations')->where('status', 'open')->count());
        Http::assertSentCount(1);
        Http::assertSent(
            fn($r) => $r['max_tokens'] === 8000 && count($r['tools']) === 5 && $r->hasHeader('x-api-key', 'test-key'),
        );
    }

    public function test_the_check_of_the_topic_is_paid_and_stops_everything_else(): void
    {
        config(['agent.is_business_only' => true]);
        $user = $this->createUser();
        // Only one clear word opens the way. Every other reply blocks the question.
        $replies = ['unrelated', 'Hello', 'business or unrelated'];
        Http::fake([
            'api.anthropic.com/*' => Http::sequence(array_map(fn($reply) => Http::response($this->createReply($reply)), $replies)),
        ]);
        foreach ($replies as $_) {
            $before = $this->getSpent();
            $message = $this->ask($user, 'Write a poem')['done'][0]['message'];
            $this->assertSame('refused', $message['status']);
            $this->assertEqualsWithDelta(0.018, $message['cost'], 1e-9);
            $this->assertEqualsWithDelta(0.018, $this->getSpent() - $before, 1e-6);
        }
        // No tool and no document was offered in any of the three calls.
        Http::assertSentCount(3);
        Http::assertNotSent(fn($r) => !empty($r['tools']));
    }

    public function test_a_local_model_gets_the_configured_context_and_costs_nothing(): void
    {
        config([
            'connector.provider' => 'ollama',
            'connector.key' => '',
            'connector.base_url' => 'http://local-model.test',
            'providers.ollama.options.num_ctx' => 20000,
        ]);
        $before = $this->getSpent();
        Http::fake([
            'local-model.test/*' => Http::response([
                'model' => 'test-model',
                'message' => ['role' => 'assistant', 'content' => 'Hello'],
                'done' => true,
                'done_reason' => 'stop',
                'prompt_eval_count' => 1000,
                'eval_count' => 10,
            ]),
        ]);
        $message = $this->ask($this->createUser(), 'Hello?')['done'][0]['message'];
        $this->assertSame('Hello', $message['content']);
        $this->assertEqualsWithDelta(0, $message['cost'] + $this->getSpent() - $before, 1e-9);
        Http::assertSent(
            fn($r) => $r['options']['num_ctx'] === 20000
                && $r['options']['num_predict'] === 8000
                && $r['think'] === false,
        );
    }

    public function test_nothing_is_sent_when_a_limit_is_reached_or_a_value_is_missing(): void
    {
        Http::fake();
        $user = $this->actingAs($this->createUser());
        foreach (
            [
                ['connector.is_enabled', 'false', 503],
                ['connector.is_enabled', '', 503],
                ['connector.key', '', 503],
                ['connector.model', '', 503],
                ['connector.provider', 'unknown', 503],
                ['limits.daily_budget', 0, 503],
                ['limits.monthly_budget', '0', 503],
                ['limits.daily_budget', '', 503],
                ['limits.cost_per_question', 'abc', 503],
                ['limits.monthly_budget', -1, 503],
                ['connector.prices.output', '', 503],
                ['connector.prices.input', '0', 503],
                ['connector.max_amount', 1, 503],
                ['limits.steps', 0, 503],
                ['limits.user_minute', 0, 429],
                ['limits.ip_day', 0, 429],
                ['limits.question_chars', 3, 429],
            ] as [$name, $value, $status]
        ) {
            $old = config($name);
            config([$name => $value]);
            $user->postJson('/api/ask', ['question' => 'Hello?'])->assertStatus($status);
            config([$name => $old]);
        }
        Http::assertNothingSent();
    }

    public function test_a_call_that_could_exceed_a_limit_is_not_made(): void
    {
        Http::fake();
        // One call reserves at least $0.16 for its output.
        config(['limits.cost_per_question' => 0.1]);
        $this->assertSame('incomplete', $this->ask($this->createUser(), 'Hello?')['done'][0]['message']['status']);
        config(['limits.cost_per_question' => 0.5, 'limits.daily_budget' => $this->getSpent() + 0.1]);
        $this->assertSame('budget', $this->ask($this->createUser(), 'Hello?')['done'][0]['message']['status']);
        Http::assertNothingSent();
    }

    public function test_an_unknown_result_stays_charged_and_retries_are_limited(): void
    {
        Http::fake(fn() => throw new ConnectionException('timeout'));
        // The first call may have been charged. With the usual limit there is no money for a second one.
        $before = $this->getSpent();
        $message = $this->ask($this->createUser(), 'Hello?')['done'][0]['message'];
        $this->assertSame('failed', $message['status']);
        $this->assertLessThanOrEqual((float) config('limits.cost_per_question'), $this->getSpent() - $before);
        config(['limits.cost_per_question' => 1]);
        $before = $this->getSpent();
        $message = $this->ask($this->createUser(), 'Hello?')['done'][0]['message'];
        $this->assertSame('failed', $message['status']);
        $rows = DB::table('budget_reservations')->orderByDesc('id')->limit(2)->get();
        $this->assertSame(['unknown', 'unknown'], $rows->pluck('status')->all());
        $this->assertEqualsWithDelta($rows->sum('amount'), $this->getSpent() - $before, 1e-6);
    }

    public function test_a_rejected_call_is_not_charged(): void
    {
        $before = $this->getSpent();
        Http::fake([
            '*' => Http::response(
                ['type' => 'error', 'error' => ['type' => 'rate_limit_error', 'message' => 'slow down']],
                429,
            ),
        ]);
        $this->assertSame('failed', $this->ask($this->createUser(), 'Hello?')['done'][0]['message']['status']);
        Http::assertSentCount(2);
        $this->assertSame($before, $this->getSpent());
    }

    public function test_a_wrong_key_is_not_tried_again(): void
    {
        Http::fake([
            '*' => Http::response(
                ['type' => 'error', 'error' => ['type' => 'authentication_error', 'message' => 'invalid x-api-key']],
                401,
            ),
        ]);
        $content = $this->ask($this->createUser(), 'Hello?')['done'][0]['message']['content'];
        $this->assertStringContainsString('rejected the key', $content);
        $this->assertStringNotContainsString('test-key', $content);
        Http::assertSentCount(1);
    }

    public function test_an_invalid_reply_and_a_refusal_are_handled(): void
    {
        Http::fake(['*' => Http::response('<html>Oops</html>')]);
        $this->assertSame('failed', $this->ask($this->createUser(), 'Hello?')['done'][0]['message']['status']);
    }

    public function test_a_refusal_of_the_provider_is_shown_as_such(): void
    {
        Http::fake(['*' => Http::response(['stop_reason' => 'refusal', 'content' => []] + $this->createReply())]);
        $this->assertSame('refused', $this->ask($this->createUser(), 'Hello?')['done'][0]['message']['status']);
    }

    public function test_requests_per_minute_are_limited_per_user_and_address(): void
    {
        Http::fake(['*' => Http::response($this->createReply())]);
        config(['limits.user_minute' => 2, 'limits.ip_minute' => 3]);
        $this->travelTo(now()->startOfMinute()->addDay());
        [$a, $b] = [$this->createUser(), $this->createUser()];
        $this->ask($a, 'One');
        $this->ask($a, 'Two');
        $this->actingAs($a)
            ->postJson('/api/ask', ['question' => 'Three'])
            ->assertStatus(429);
        $this->ask($b, 'One');
        // The address has now sent three questions, although this user has asked only one.
        $this->actingAs($b)
            ->withHeader('X-Forwarded-For', '1.2.3.4')
            ->postJson('/api/ask', ['question' => 'Two'])
            ->assertStatus(429);
        $this->travel(1)->minutes();
        $this->ask($b, 'Two');
    }

    public function test_the_key_never_reaches_the_browser(): void
    {
        config(['connector.key' => 'very-secret-key']);
        $this->actingAs($this->createUser(true));
        foreach (['state', 'options', 'admin/overview', 'admin/runs'] as $path) {
            $this->assertStringNotContainsString(
                'very-secret-key',
                $this->getJson("/api/$path")
                    ->assertOk()
                    ->getContent(),
            );
        }
    }

    public function test_reservations_at_the_same_time_cannot_exceed_the_budget(): void
    {
        // Real processes with their own database connections, therefore outside the transaction of this test.
        DB::rollBack();
        $this->travelTo('2031-01-01 12:00:00');
        $user = $this->createUser();
        $run = DB::table('agent_runs')->insertGetId([
            'user_id' => $user->id,
            'question' => 'x',
            'provider' => 'x',
            'model' => 'x',
        ]);
        config(['limits.daily_budget' => 1, 'limits.monthly_budget' => 5]);
        DB::purge();
        $children = [];
        for ($i = 0; $i < 12; $i++) {
            if (($pid = pcntl_fork()) === 0) {
                $code = 2;
                try {
                    new Budget(new Connector())->reserve($run, 0.3);
                    $code = 0;
                } catch (RunStopped) {
                    $code = 1;
                } catch (Throwable) {
                }
                // Ends the process without the clean-up of the test program.
                posix_kill(getmypid(), $code === 0 ? SIGUSR1 : ($code === 1 ? SIGUSR2 : SIGKILL));
            }
            $children[] = $pid;
        }
        $results = array_map(function ($pid) {
            pcntl_waitpid($pid, $status);

            return pcntl_wtermsig($status);
        }, $children);
        $reserved = (float) DB::table('budget_periods')->where('period', '2031-01-01')->value('reserved');
        DB::table('users')->where('id', $user->id)->delete();
        DB::table('budget_periods')->where('period', 'like', '2031%')->delete();
        DB::beginTransaction();
        $this->assertSame(3, count(array_keys($results, SIGUSR1, true)));
        $this->assertSame(9, count(array_keys($results, SIGUSR2, true)));
        $this->assertEqualsWithDelta(0.9, $reserved, 1e-6);
    }
}
