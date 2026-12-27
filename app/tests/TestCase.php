<?php

declare(strict_types=1);

namespace Tests;

use App\Ai\Simulator;
use App\Models\User;
use App\Search\Embedder;
use Closure;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Illuminate\Testing\TestResponse;
use Laravel\Ai\Gateway\StepResponse;
use RuntimeException;

/** All tests use the imported files of files.txt. Changes are undone after each test. */
abstract class TestCase extends BaseTestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        Sleep::fake();
        // A real request to any provider would make the test fail.
        Http::preventStrayRequests();
        $this->app->instance(
            Embedder::class,
            new class extends Embedder {
                public function embed(array $texts, int $timeout = 120): array
                {
                    throw new RuntimeException('No model in tests');
                }
            },
        );
        config([
            'demo.limits.user_minute' => 100,
            'demo.limits.ip_minute' => 100,
            'demo.limits.user_day' => 100,
            'demo.limits.ip_day' => 100,
        ]);
    }

    protected function createUser(bool $admin = false): User
    {
        $user = new User(['name' => 'test-' . bin2hex(random_bytes(4)), 'password' => 'secret-password']);
        $user->is_admin = $admin;
        $user->save();

        return $user;
    }

    /** Behaves like a paid provider, but every reply comes from the script. */
    protected function setReplies(Closure|StepResponse ...$replies): void
    {
        app(Simulator::class)->setReplies(...$replies);
    }

    /** @return array<string, list<array>> events by name */
    protected function ask(User $user, string $question, array $more = []): array
    {
        return self::getEvents(
            $this->actingAs($user)
                ->postJson('/api/ask', ['question' => $question] + $more)
                ->assertOk(),
        );
    }

    /** Presses the button "Record as finding" for the last answer of a conversation. */
    protected function record(User $user, int $conversation): array
    {
        return self::getEvents(
            $this->actingAs($user)
                ->postJson('/api/ask', ['record' => true, 'conversation_id' => $conversation])
                ->assertOk(),
        );
    }

    protected static function getEvents(TestResponse $response): array
    {
        $events = [];
        foreach (explode("\n\n", trim($response->streamedContent())) as $event) {
            [$name, $data] = explode("\n", $event, 2);
            $events[substr($name, 7)][] = json_decode(substr($data, 6), true);
        }

        return $events;
    }

    protected function findDocument(string $path): int
    {
        return (int) DB::table('docs.documents')->where('path', $path)->value('id');
    }

    /** Number of the passage that contains the text. */
    protected function findPassage(string $path, string $text): int
    {
        return (int) DB::table('docs.chunks')
            ->where('document_id', $this->findDocument($path))
            ->where('text', 'like', "%$text%")
            ->value('id');
    }
}
