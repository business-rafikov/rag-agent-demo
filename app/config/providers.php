<?php

declare(strict_types=1);

/**
 * AI systems that can be chosen with AI_PROVIDER in .env. To add one, add an entry here: claude/main/ai.md.
 *
 * driver          connection in the library laravel/ai
 * url             address if AI_BASE_URL is empty
 * requires        settings without which no call is made: key, base_url, model
 * free            no cost; prices and budgets are not used
 * always_paid     a price of 0 is then a mistake, and no call is made
 * local           runs on the own computer, so nothing is sent to others
 * simulated       fixed rules answer, no AI system is called
 * can_forbid_tools  the system accepts "do not use a tool"; otherwise the last step is sent without tools
 * options         extra values for each request, in the words of this system
 */
return [
    'anthropic' => [
        'driver' => 'anthropic',
        'url' => 'https://api.anthropic.com/v1',
        'requires' => ['key', 'model'],
        'free' => false,
        'always_paid' => true,
        'local' => false,
        'simulated' => false,
        'can_forbid_tools' => true,
        'options' => [],
    ],

    'openai-compatible' => [
        'driver' => 'openai-compatible',
        'url' => null,
        'requires' => ['base_url', 'model'],
        'free' => false,
        'always_paid' => false,
        'local' => false,
        'simulated' => false,
        'can_forbid_tools' => true,
        'options' => [],
    ],

    'ollama' => [
        'driver' => 'ollama',
        'url' => env('MODELS_URL'),
        'requires' => ['model'],
        'free' => true,
        'always_paid' => false,
        'local' => true,
        'simulated' => false,
        'can_forbid_tools' => false,
        // num_ctx: text that the model can read at once, in tokens. Without it Ollama cuts long conversations without a message.
        'options' => ['think' => false, 'num_ctx' => (int) env('AI_CONTEXT_TOKENS', 24576)],
    ],

    'simulated' => [
        'driver' => 'ollama',
        'url' => null,
        'requires' => [],
        'free' => true,
        'always_paid' => false,
        'local' => false,
        'simulated' => true,
        'can_forbid_tools' => true,
        'options' => [],
    ],
];
