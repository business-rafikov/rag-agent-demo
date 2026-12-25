<?php

namespace App\Ai;

/** Settings of the AI system from .env. The rest of the code does not know which provider is used. */
final class Connector
{
    public const PROVIDERS = ['anthropic', 'ollama', 'openai-compatible', 'simulated'];

    /** Why no AI call is possible, or null if everything is set. */
    public function problem(): ?string
    {
        if (! $this->isOn()) {
            return 'The AI system is switched off.';
        }
        $provider = $this->provider();
        if (! in_array($provider, self::PROVIDERS, true)) {
            return 'AI_PROVIDER has an unknown value.';
        }
        if ($provider === 'anthropic' && ! config('demo.ai.key')) {
            return 'No key for the AI system is set.';
        }
        if ($provider === 'openai-compatible' && ! config('demo.ai.base_url')) {
            return 'AI_BASE_URL is not set.';
        }
        if ($provider !== 'simulated' && ! config('demo.ai.model')) {
            return 'AI_MODEL is not set.';
        }
        if ($this->prices() === null) {
            return 'The prices of the AI model are missing or invalid.';
        }
        foreach (['cost_per_question', 'daily_budget', 'monthly_budget'] as $limit) {
            if ($this->amount(config("demo.limits.$limit")) === null) {
                return 'A financial limit is missing or invalid.';
            }
        }
        foreach (['question_chars', 'output_tokens', 'steps', 'tool_result_chars', 'conversation_questions', 'user_minute', 'ip_minute', 'user_day', 'ip_day'] as $limit) {
            if (config("demo.limits.$limit") < 1) {
                return 'A limit for AI calls is missing or invalid.';
            }
        }

        return null;
    }

    /** Only a clear "true" switches the AI system on. */
    public function isOn(): bool
    {
        return filter_var(config('demo.ai.enabled'), FILTER_VALIDATE_BOOL);
    }

    public function provider(): string
    {
        return strtolower(trim((string) config('demo.ai.provider')));
    }

    public function model(): string
    {
        return $this->provider() === 'simulated' ? 'simulated' : (string) config('demo.ai.model');
    }

    /** Programs on the own computer cost nothing; no price can make them stop. */
    public function isFree(): bool
    {
        return in_array($this->provider(), ['ollama', 'simulated'], true);
    }

    /** @return array{input: float, output: float, cache_read: float, cache_write: float}|null $ per million tokens */
    public function prices(): ?array
    {
        $prices = [];
        foreach (['input', 'output', 'cache_read', 'cache_write'] as $kind) {
            $price = $this->isFree() ? 0.0 : $this->amount(config("demo.ai.prices.$kind"));
            // A price of 0 is a mistake for a provider that is always paid.
            if ($price === null || ($price <= 0 && $this->provider() === 'anthropic')) {
                return null;
            }
            $prices[$kind] = $price;
        }

        return $prices;
    }

    public function limit(string $name): float
    {
        return $this->amount(config("demo.limits.$name")) ?? 0.0;
    }

    /** Registers the settings with the AI library and returns the name to use there. */
    public function register(): string
    {
        $provider = $this->provider();
        $url = config('demo.ai.base_url') ?: match ($provider) {
            'anthropic' => 'https://api.anthropic.com/v1', 'ollama' => config('demo.embeddings.url'), default => null
        };
        config(['ai.providers.demo' => ['driver' => $provider === 'simulated' ? 'ollama' : $provider, 'key' => (string) config('demo.ai.key'), 'url' => $url]]);

        return 'demo';
    }

    private function amount(mixed $value): ?float
    {
        return is_numeric($value) && $value >= 0 && $value < 1_000_000 ? (float) $value : null;
    }
}
