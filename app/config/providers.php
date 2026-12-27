<?php

declare(strict_types=1);

/**
 * AI systems that can be chosen with AI_PROVIDER in .env. To add one, add an entry here: claude/main/ai.md.
 *
 * driver          connection in the library laravel/ai
 * url             address if AI_BASE_URL is empty
 * requires        settings without which no call is made: key, base_url, model
 * is_free         no cost; prices and budgets are not used
 * is_always_paid  a price of 0 is then a mistake, and no call is made
 * is_local        runs on the own computer, so nothing is sent to others
 * is_simulated    fixed rules answer, no AI system is called
 * can_forbid_tools  the system accepts "do not use a tool"; otherwise the last step is sent without tools
 * options         extra values for each request, in the words of this system
 */
return [
    'anthropic' => [
        'driver' => 'anthropic',
        'url' => 'https://api.anthropic.com/v1',
        'requires' => ['key', 'model'],
        'is_free' => false,
        'is_always_paid' => true,
        'is_local' => false,
        'is_simulated' => false,
        'can_forbid_tools' => true,
        'options' => [],
    ],

    'openai-compatible' => [
        'driver' => 'openai-compatible',
        'url' => null,
        'requires' => ['base_url', 'model'],
        'is_free' => false,
        'is_always_paid' => false,
        'is_local' => false,
        'is_simulated' => false,
        'can_forbid_tools' => true,
        'options' => [],
    ],

    'ollama' => [
        'driver' => 'ollama',
        'url' => env('MODELS_URL'),
        'requires' => ['model'],
        'is_free' => true,
        'is_always_paid' => false,
        'is_local' => true,
        'is_simulated' => false,
        'can_forbid_tools' => false,
        // num_ctx: text that the model can read at once, in tokens. Without it Ollama cuts long conversations without a message.
        'options' => ['think' => false, 'num_ctx' => (int) env('AI_CONTEXT_TOKENS', 24576)],
    ],

    'simulated' => [
        'driver' => 'ollama',
        'url' => null,
        'requires' => [],
        'is_free' => true,
        'is_always_paid' => false,
        'is_local' => false,
        'is_simulated' => true,
        'can_forbid_tools' => true,
        'options' => [],
    ],
];
