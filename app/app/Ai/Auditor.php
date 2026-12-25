<?php

namespace App\Ai;

use App\Support\Language;
use App\Tools\Calculate;
use App\Tools\CompareDocuments;
use App\Tools\GetDocument;
use App\Tools\QueryDatabase;
use App\Tools\SaveFinding;
use App\Tools\SearchDocuments;
use Laravel\Ai\Attributes\CacheInstructions;
use Laravel\Ai\Attributes\CacheMessages;
use Laravel\Ai\Attributes\CacheToolDefinitions;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\Conversational;
use Laravel\Ai\Contracts\HasMiddleware;
use Laravel\Ai\Contracts\HasProviderOptions;
use Laravel\Ai\Contracts\HasTools;
use Laravel\Ai\Enums\Lab;
use Laravel\Ai\Messages\Message;
use Laravel\Ai\Promptable;

/** The agent as the AI library needs it: instructions, earlier messages, tools and limits. */
#[CacheInstructions, CacheToolDefinitions, CacheMessages]
class Auditor implements Agent, Conversational, HasMiddleware, HasProviderOptions, HasTools
{
    use Promptable;

    /** @param list<Message> $history */
    public function __construct(private Run $run, private array $history, private StepGuard $guard) {}

    public function instructions(): string
    {
        return strtr(file_get_contents(resource_path('prompts/agent.md')), [
            '{company}' => 'Meridian Habitat Group', '{language}' => Language::NAMES[$this->run->language], '{steps}' => (string) $this->maxSteps(),
        ]);
    }

    public function messages(): iterable
    {
        return $this->history;
    }

    public function tools(): iterable
    {
        return array_map(fn ($class) => new $class($this->run), [SearchDocuments::class, GetDocument::class, QueryDatabase::class, CompareDocuments::class, Calculate::class, SaveFinding::class]);
    }

    public function middleware(): array
    {
        return [$this->guard];
    }

    public function maxSteps(): int
    {
        return (int) config('demo.limits.steps');
    }

    public function maxTokens(): int
    {
        return (int) config('demo.limits.output_tokens');
    }

    public function timeout(): int
    {
        return (int) config('demo.ai.timeout');
    }

    public function providerOptions(Lab|string $provider): array
    {
        // Ollama would otherwise cut long conversations without a message.
        return ($provider instanceof Lab ? $provider->value : $provider) === 'ollama' ? ['think' => false, 'num_ctx' => config('demo.ai.context_tokens')] : [];
    }
}
