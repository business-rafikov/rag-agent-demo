<?php

/**
 * Settings of the demo. Meaning and defaults: claude/main/ai.md and claude/main/security.md.
 * Other settings: providers.php, agent.php, languages.php, documents.php, forms.php, company.php.
 */
return [
    'ai' => [
        'provider' => env('AI_PROVIDER', 'anthropic'),
        'model' => env('AI_MODEL', 'claude-opus-5-6'),
        'key' => env('AI_API_KEY'),
        'base_url' => env('AI_BASE_URL'),
        'enabled' => env('AI_ENABLED', true),
        'timeout' => env('AI_TIMEOUT_SECONDS', 180),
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
        'findings_per_question' => 5,
    ],

    'embeddings' => [
        'url' => env('MODELS_URL'),
        'model' => env('EMBEDDING_MODEL', 'bge-m3'),
        'dimensions' => 1024,
        'table' => 'docs.embeddings_bge_m3',
        'path' => env('EMBEDDINGS_PATH', base_path('../embeddings')),
        'part_bytes' => 40 * 1024 * 1024,
    ],

    'search' => [
        // Best passages taken from each index before the lists are merged
        'candidates' => 30,
        // Reduces the advantage of the first places when lists are merged; 60 is the usual value.
        'rank_constant' => 60,
        // Meaning counts twice as much as one keyword list, because it works across languages. Codes such as "PO-2024-4667" count most.
        'weights' => ['meaning' => 2.0, 'codes' => 3.0, 'words' => 1.0],
        // Drafts and documents not valid on the date in question move down by this factor.
        'doubtful' => 0.6,
        'results' => 8,
    ],

    'import' => [
        'dataset' => env('DATASET_PATH', base_path('../dataset')),
        'parallel' => (int) env('IMPORT_PARALLEL', 3),
        'pdfium' => env('PDFIUM_LIBRARY', '/usr/local/lib/libpdfium.so'),
        'max_file_bytes' => 50 * 1024 * 1024,
        'max_pages' => 200,
        'seconds_per_file' => 300,
        'ocr_dpi' => 200,
        // Length of a passage in characters
        'passage' => ['max' => 1600, 'min' => 60],
        // Similarity from 0 to 1 from which two spellings count as the same
        'similarity' => ['label' => 0.93, 'label_in_scan' => 0.72, 'supplier' => 0.82, 'product' => 0.8],
        // Increase after a change in how files are read; all documents are then imported again.
        'version' => 2,
    ],

    // Everything that exists only in this installation, in the order in which it can be restored. The rest is rebuilt from the repository.
    'backup_tables' => ['users', 'conversations', 'messages', 'citations', 'agent_runs', 'agent_steps', 'budget_periods', 'budget_reservations', 'usage_counters', 'findings', 'finding_evidence'],

    'state' => env('STATE_PATH', storage_path('app')),
];
