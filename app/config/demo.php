<?php

/** Settings of the demo. Meaning and defaults: claude/main/ai.md and claude/main/security.md. */
return [
    'ai' => [
        'provider' => env('AI_PROVIDER', 'anthropic'),
        'model' => env('AI_MODEL', 'claude-opus-5-6'),
        'key' => env('AI_API_KEY'),
        'base_url' => env('AI_BASE_URL'),
        'enabled' => env('AI_ENABLED', true),
        'timeout' => env('AI_TIMEOUT_SECONDS', 180),
        // Only for Ollama: size of the conversation that the model can read at once, in tokens.
        'context_tokens' => (int) env('AI_CONTEXT_TOKENS', 24576),
        'prices' => [
            'input' => env('AI_PRICE_INPUT', 4.00),
            'output' => env('AI_PRICE_OUTPUT', 20.00),
            'cache_read' => env('AI_PRICE_CACHE_READ', 0.20),
            'cache_write' => env('AI_PRICE_CACHE_WRITE', 5.00),
        ],
    ],

    'limits' => [
        'cost_per_question' => env('AI_MAX_COST_PER_QUESTION_USD', 0.50),
        'daily_budget' => env('AI_DAILY_BUDGET_USD', 2),
        'monthly_budget' => env('AI_MONTHLY_BUDGET_USD', 30),
        'question_chars' => (int) env('AI_MAX_QUESTION_CHARS', 1000),
        'output_tokens' => (int) env('AI_MAX_OUTPUT_TOKENS', 8000),
        'steps' => (int) env('AI_MAX_STEPS', 8),
        'tool_result_chars' => (int) env('AI_MAX_TOOL_RESULT_CHARS', 12000),
        'conversation_questions' => (int) env('AI_MAX_CONVERSATION_QUESTIONS', 10),
        'user_minute' => (int) env('AI_MAX_REQUESTS_PER_USER_MINUTE', 3),
        'ip_minute' => (int) env('AI_MAX_REQUESTS_PER_IP_MINUTE', 6),
        'user_day' => (int) env('AI_MAX_REQUESTS_PER_USER_DAY', 10),
        'ip_day' => (int) env('AI_MAX_REQUESTS_PER_IP_DAY', 20),
        'retries' => (int) env('AI_MAX_RETRIES', 1),
        'sql_rows' => 100,
        'sql_seconds' => 5,
    ],

    'embeddings' => [
        'url' => env('MODELS_URL', 'http://127.0.0.1:11434'),
        'model' => env('EMBEDDING_MODEL', 'bge-m3'),
        'dimensions' => 1024,
        'path' => env('EMBEDDINGS_PATH', base_path('../embeddings')),
    ],

    'import' => [
        'dataset' => env('DATASET_PATH', base_path('../dataset')),
        'parallel' => (int) env('IMPORT_PARALLEL', 3),
        'pdfium' => env('PDFIUM_LIBRARY', '/usr/local/lib/libpdfium.so'),
        'max_file_bytes' => 50 * 1024 * 1024,
        'max_pages' => 200,
        'seconds_per_file' => 300,
        // Increase after a change in how files are read; all documents are then imported again.
        'version' => 2,
    ],

    'state' => env('STATE_PATH', storage_path('app')),
];
