<?php

declare(strict_types=1);

namespace App\Ai;

use Illuminate\Support\Facades\File;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\HasMiddleware;
use Laravel\Ai\Contracts\HasProviderOptions;
use Laravel\Ai\Enums\Lab;
use Laravel\Ai\Promptable;
use Throwable;

/**
 * Whether an answer gives what was asked. Models mark their answers with a tag, but sometimes forget it or choose the wrong one.
 * Then one small extra call decides. It goes through the same budget and limits as every other call.
 */
final class AnswerCheck implements Agent, HasMiddleware, HasProviderOptions
{
    use Promptable;

    private const string TAGS = '#<(answered|not_found)\s*/?>#u';

    public function __construct(private Run $run, private StepGuard $guard, private Connector $connector) {}

    /** @param  string  $raw  the answer as the model wrote it */
    public function isNotFound(string $raw, bool $hasSources): bool
    {
        preg_match_all(self::TAGS, $raw, $tags);
        $tag = end($tags[1]);
        $isMarked = $tag === 'not_found';
        if ($tag === 'answered' || ($isMarked && !$hasSources) || !$this->run->hasSearched) {
            return $isMarked;
        }
        $text = self::removeTags($raw);
        try {
            $reply = $this->prompt(
                "<question>\n{$this->run->question}\n</question>\n\n<answer>\n$text\n</answer>",
                provider: $this->connector->register(),
                model: $this->connector->getModel(),
            )->text;
        } catch (Throwable $e) {
            // The answer itself is complete. It must not be lost because of this check.
            report($e);

            return $isMarked;
        }

        return str_contains($reply, 'not_found');
    }

    public static function removeTags(string $text): string
    {
        return trim(preg_replace(self::TAGS, '', $text));
    }

    public function instructions(): string
    {
        return File::get(resource_path('prompts/check.md'));
    }

    public function middleware(): array
    {
        return [$this->guard];
    }

    public function maxTokens(): int
    {
        return (int) config('limits.output_tokens');
    }

    public function timeout(): int
    {
        return (int) config('connector.timeout');
    }

    public function providerOptions(Lab|string $provider): array
    {
        return $this->connector->getOptions();
    }
}
