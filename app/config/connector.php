<?php

declare(strict_types=1);

/** The AI model of the agent: provider, key and prices. Meaning and defaults: claude/main/ai.md. The providers: providers.php. */
return [
    'provider' => env('AI_PROVIDER', 'anthropic'),
    'model' => env('AI_MODEL', 'claude-opus-5-6'),
    'key' => env('AI_API_KEY'),
    'base_url' => env('AI_BASE_URL'),
    'is_enabled' => env('AI_ENABLED', true),
    'timeout' => env('AI_TIMEOUT_SECONDS', 180),
    // Seconds before a failed call is repeated
    'retry_wait' => (int) env('AI_RETRY_WAIT_SECONDS', 2),
    // A higher price or budget counts as a typing mistake, and no paid call is made.
    'max_amount' => env('AI_MAX_AMOUNT_USD', 1000000),
    // Bytes added to the estimated size of a call for what the AI library and the provider add themselves
    'overhead' => ['call' => 1000, 'tool' => 3000, 'message' => 50, 'tool_call' => 100],
    'prices' => [
        'input' => env('AI_PRICE_INPUT', 4.0),
        'output' => env('AI_PRICE_OUTPUT', 20.0),
        'cache_read' => env('AI_PRICE_CACHE_READ', 0.2),
        'cache_write' => env('AI_PRICE_CACHE_WRITE', 5.0),
    ],

    // Simulated answers: number of passages, and the shortest and longest quote
    'simulator' => ['passages' => 3, 'quote_min' => 12, 'quote_max' => 200],
];
