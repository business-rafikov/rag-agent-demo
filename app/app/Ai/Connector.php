<?php

declare(strict_types=1);

namespace App\Ai;

/** Settings of the AI system from .env and config/providers.php. The rest of the code does not know which provider is used. */
final class Connector
{
    /** Why no AI call is possible, or null if everything is set. */
    public function findProblem(): ?string
    {
        if (!$this->isOn()) {
            return 'The AI system is switched off.';
        }
        if (!isset(config('providers')[$this->getProvider()])) {
            return 'AI_PROVIDER has an unknown value.';
        }
        foreach (
            [
                'key' => 'No key for the AI system is set.',
                'base_url' => 'AI_BASE_URL is not set.',
                'model' => 'AI_MODEL is not set.',
            ] as $name => $problem
        ) {
            if (in_array($name, $this->getSetting('requires'), true) && !config("connector.$name")) {
                return $problem;
            }
        }
        if ($this->getPrices() === null) {
            return 'The prices of the AI model are missing or invalid.';
        }
        foreach (['cost_per_question', 'daily_budget', 'monthly_budget'] as $limit) {
            if ($this->parseAmount(config("limits.$limit")) === null) {
                return 'A financial limit is missing or invalid.';
            }
        }
        foreach (
            [
                'question_chars',
                'output_tokens',
                'steps',
                'tool_result_chars',
                'conversation_questions',
                'user_minute',
                'ip_minute',
                'user_day',
                'ip_day',
            ] as $limit
        ) {
            if (config("limits.$limit") < 1) {
                return 'A limit for AI calls is missing or invalid.';
            }
        }

        return null;
    }

    /** Only a clear "true" switches the AI system on. */
    public function isOn(): bool
    {
        return filter_var(config('connector.is_enabled'), FILTER_VALIDATE_BOOL);
    }

    public function getProvider(): string
    {
        return strtolower(trim((string) config('connector.provider')));
    }

    public function getModel(): string
    {
        return $this->isSimulated() ? $this->getProvider() : (string) config('connector.model');
    }

    /** Programs on the own computer cost nothing; no price can make them stop. */
    public function isFree(): bool
    {
        return (bool) $this->getSetting('is_free');
    }

    /** Runs on the own computer, so nothing is sent to others. */
    public function isLocal(): bool
    {
        return (bool) $this->getSetting('is_local');
    }

    /** Fixed rules answer instead of an AI system. */
    public function isSimulated(): bool
    {
        return (bool) $this->getSetting('is_simulated');
    }

    /** Whether a request can say that no tool may be used. */
    public function canForbidTools(): bool
    {
        return (bool) $this->getSetting('can_forbid_tools');
    }

    /** @return array<string, mixed> extra values that this provider needs in every request */
    public function getOptions(): array
    {
        return $this->getSetting('options') ?? [];
    }

    /** @return array{input: float, output: float, cache_read: float, cache_write: float}|null $ per million tokens */
    public function getPrices(): ?array
    {
        $prices = [];
        foreach (['input', 'output', 'cache_read', 'cache_write'] as $kind) {
            $price = $this->isFree() ? 0.0 : $this->parseAmount(config("connector.prices.$kind"));
            if ($price === null || ($price <= 0 && $this->getSetting('is_always_paid'))) {
                return null;
            }
            $prices[$kind] = $price;
        }

        return $prices;
    }

    public function getLimit(string $name): float
    {
        return $this->parseAmount(config("limits.$name")) ?? 0.0;
    }

    /** Registers the settings with the AI library and returns the name to use there. */
    public function register(): string
    {
        config([
            'ai.providers.demo' => [
                'driver' => $this->getSetting('driver'),
                'key' => (string) config('connector.key'),
                'url' => config('connector.base_url') ?: $this->getSetting('url'),
            ],
        ]);

        return 'demo';
    }

    private function getSetting(string $name): mixed
    {
        return config('providers')[$this->getProvider()][$name] ?? null;
    }

    /** Null if the value cannot be a real price or budget. */
    private function parseAmount(mixed $value): ?float
    {
        return is_numeric($value) && $value >= 0 && $value <= (float) config('connector.max_amount')
            ? (float) $value
            : null;
    }
}
