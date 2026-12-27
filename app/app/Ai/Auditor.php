<?php

declare(strict_types=1);

namespace App\Ai;

use App\Languages\Language;
use App\Tools\SaveFinding;
use Illuminate\Support\Facades\File;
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
    public function __construct(
        private Run $run,
        private array $history,
        private StepGuard $guard,
        private Connector $connector,
    ) {}

    public function instructions(): string
    {
        return strtr(File::get(resource_path('prompts/' . config('agent.prompt') . '.md')), [
            '{company}' => config('company.name'),
            '{language}' => Language::getNames()[$this->run->language],
            '{languages}' => Language::getList(),
            '{steps}' => (string) $this->maxSteps(),
        ]);
    }

    /** The question with a reminder of the rules that models forget most often in long runs. */
    public function getQuestion(): string
    {
        $reminder = strtr(File::get(resource_path('prompts/reminder.md')), [
            '{language}' => Language::getNames()[$this->run->language],
        ]);

        return $this->run->question . "\n\n" . trim($reminder);
    }

    public function messages(): iterable
    {
        return $this->history;
    }

    public function tools(): iterable
    {
        // The tool for findings exists for the model only after the user pressed the button.
        $tools = array_filter(
            config('agent.tools'),
            fn($class) => $class !== SaveFinding::class || $this->run->mayRecord,
        );

        return array_map(fn($class) => new $class($this->run), array_values($tools));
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
        return $this->connector->getOptions();
    }
}
