<?php

declare(strict_types=1);

namespace App\Ai;

use App\Enums\QuestionScope;
use App\Languages\Language;
use Illuminate\Support\Facades\File;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\HasMiddleware;
use Laravel\Ai\Contracts\HasProviderOptions;
use Laravel\Ai\Enums\Lab;
use Laravel\Ai\Messages\UserMessage;
use Laravel\Ai\Promptable;

/**
 * Decides before the agent starts whether a question concerns the company. This call has no tools and sees no documents.
 * It goes through the same budget and limits as every other call.
 */
final class ScopeCheck implements Agent, HasMiddleware, HasProviderOptions
{
    use Promptable;

    public function __construct(private Run $run, private StepGuard $guard, private Connector $connector) {}

    /** @param  list<object>  $history  earlier messages, because "And in 2025?" means nothing alone */
    public function decide(array $history): QuestionScope
    {
        $earlier = array_filter($history, fn($message) => $message instanceof UserMessage);
        $reply = $this->prompt(
            json_encode(
                [
                    'earlier_questions' => array_values(array_map(fn($message) => $message->content, $earlier)),
                    'question' => $this->run->question,
                ],
                JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE,
            ),
            provider: $this->connector->register(),
            model: $this->connector->getModel(),
        )->text;

        // Any other reply blocks the question.
        return str_contains($reply, QuestionScope::Business->value)
            && !str_contains($reply, QuestionScope::Unrelated->value)
            ? QuestionScope::Business
            : QuestionScope::Unrelated;
    }

    public static function getRules(): string
    {
        return strtr(File::get(resource_path('prompts/scope.md')), [
            '{company}' => config('company.name'),
            '{languages}' => Language::getList(),
        ]);
    }

    public function instructions(): string
    {
        return self::getRules();
    }

    public function middleware(): array
    {
        return [$this->guard];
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
