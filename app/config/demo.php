<?php

declare(strict_types=1);

/**
 * Settings of the demo. Meaning and defaults: claude/main/ai.md and claude/main/security.md.
 * Other settings: providers.php, agent.php, languages.php, documents.php, forms.php, reading.php, company.php.
 */
return [
    'ai' => [
        'provider' => env('AI_PROVIDER', 'anthropic'),
        'model' => env('AI_MODEL', 'claude-opus-5-6'),
        'key' => env('AI_API_KEY'),
        'base_url' => env('AI_BASE_URL'),
        'enabled' => env('AI_ENABLED', true),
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
    ],

    'limits' => [
        'cost_per_question' => env('AI_MAX_COST_PER_QUESTION_USD', 0.5),
        'daily_budget' => env('AI_DAILY_BUDGET_USD', 2),
        'monthly_budget' => env('AI_MONTHLY_BUDGET_USD', 30),
        'question_chars' => (int) env('AI_MAX_QUESTION_CHARS', 1000),
        'output_tokens' => (int) env('AI_MAX_OUTPUT_TOKENS', 8000),
        'steps' => (int) env('AI_MAX_STEPS', 12),
        'tool_result_chars' => (int) env('AI_MAX_TOOL_RESULT_CHARS', 12000),
        'conversation_questions' => (int) env('AI_MAX_CONVERSATION_QUESTIONS', 10),
        'user_minute' => (int) env('AI_MAX_REQUESTS_PER_USER_MINUTE', 3),
        'ip_minute' => (int) env('AI_MAX_REQUESTS_PER_IP_MINUTE', 6),
        'user_day' => (int) env('AI_MAX_REQUESTS_PER_USER_DAY', 10),
        'ip_day' => (int) env('AI_MAX_REQUESTS_PER_IP_DAY', 20),
        'retries' => (int) env('AI_MAX_RETRIES', 1),
        'findings_per_question' => (int) env('AI_MAX_FINDINGS_PER_QUESTION', 5),
        'sql_rows' => (int) env('SQL_MAX_ROWS', 100),
        'sql_seconds' => (int) env('SQL_MAX_SECONDS', 5),
        // Requests to the web application per minute, also those that cost nothing
        'requests_minute' => (int) env('MAX_REQUESTS_PER_MINUTE', 300),
        'state_minute' => (int) env('MAX_START_REQUESTS_PER_MINUTE', 120),
        'login_minute' => (int) env('MAX_LOGINS_PER_MINUTE', 10),
        'exports_minute' => (int) env('MAX_EXPORTS_PER_MINUTE', 5),
        // A question without an end after this time counts as interrupted, and the money reserved for it as spent.
        'stale_minutes' => (int) env('AI_STALE_MINUTES', 120),
    ],

    'database' => [
        // A transaction is repeated if another one blocks it.
        'attempts' => (int) env('DB_TRANSACTION_ATTEMPTS', 10),
        // Rows read or written together
        'batch' => (int) env('DB_BATCH_ROWS', 200),
        // Old counters are deleted at one of this many requests.
        'cleanup_every' => 50,
        'agent_views_seconds' => 300,
    ],

    // Longer texts are cut before they are stored; the columns of the database have the same or a greater length.
    'lengths' => [
        'conversation_title' => 120,
        'question_start' => 80,
        'error' => 1000,
        'step_summary' => 200,
        'step_input' => 600,
        'title' => 300,
        'description' => 300,
        'party' => 200,
        'unit' => 40,
        'search_name' => 100,
        'number' => 60,
        'tax_number' => 40,
        'version' => 20,
        'user_name' => 60,
    ],

    'password' => ['created' => 16, 'shortest' => 8, 'longest' => 200],

    // Calculator of the agent: nested brackets, and decimals of the result
    'calculator' => ['depth' => 50, 'decimals' => 6],

    // Simulated answers: number of passages, and the shortest and longest quote
    'simulator' => ['passages' => 3, 'quote_min' => 12, 'quote_max' => 200],

    // Lengths in characters and numbers of passages in the results of the agent's tools
    'tools' => [
        'search_chars' => 500,
        'sql_chars' => 4000,
        'sql_value_chars' => 500,
        'sql_error_chars' => 2000,
        'calculation_chars' => 1000,
        'document_passages' => 60,
        // compare_documents: largest number of documents; passages looked through, shown, and their length
        'compare_documents' => 6,
        'compare_same_number' => 3,
        'compare_look' => 40,
        'compare_show' => 4,
        'compare_chars' => 700,
        // save_finding
        'finding' => ['title' => 300, 'explanation' => 3000, 'law' => 200, 'amount' => 100_000_000, 'evidence' => 20, 'quote' => 2000],
        // Shorter quotes stand in many passages, so they count only with the right passage number.
        'quote_chars' => 12,
        // Differences up to these values come from rounding and are not reported.
        'rounding' => ['quantity' => 0.0005, 'price' => 0.0005, 'sum' => 0.015, 'total' => 0.005],
    ],

    // Warning about text for AI systems: largest distance between a name and an order, and characters shown after them
    'text_for_ai' => ['distance' => 200, 'shown' => 120],

    'embeddings' => [
        'url' => env('MODELS_URL'),
        'model' => env('EMBEDDING_MODEL', 'bge-m3'),
        'dimensions' => 1024,
        'table' => 'docs.embeddings_bge_m3',
        'path' => env('EMBEDDINGS_PATH', base_path('../embeddings')),
        'part_bytes' => 40 * 1024 * 1024,
        // Longest wait for the embedding model: for a question, for a group of passages during import, and for its download at the first start
        'search_seconds' => (int) env('EMBEDDING_SEARCH_SECONDS', 20),
        'import_seconds' => (int) env('EMBEDDING_IMPORT_SECONDS', 600),
        'download_minutes' => (int) env('EMBEDDING_DOWNLOAD_MINUTES', 30),
        // Longest wait for a connection, and for the question whether the model is ready; time between two such questions
        'connect_seconds' => 3,
        'ready_seconds' => 3,
        'look_seconds' => 5,
        // Passages sent to the model together
        'group' => 8,
    ],

    'search' => [
        // Best passages taken from each index before the lists are merged
        'candidates' => (int) env('SEARCH_CANDIDATES', 30),
        // Reduces the advantage of the first places when lists are merged. 10 was better than the usual 60 in our test.
        'rank_constant' => 10,
        // Codes such as "PO-2024-4667" count most. Tested values: claude/features/language-search.md
        'weights' => ['meaning' => 1.0, 'codes' => 3.0, 'words' => 1.0],
        // Drafts and documents not valid on the date in question move down by this factor.
        'doubtful' => 0.6,
        'results' => (int) env('SEARCH_RESULTS', 8),
        // Words of a question: shortest and largest number. Words from "cut_from" letters are searched by their first part, so that other endings match.
        'words' => ['min' => 3, 'max' => 40, 'cut_from' => 6, 'cut_to' => 0.75],
        // Largest number of pieces of a question without spaces, and of passages found with them before filters apply
        'pieces' => 60,
        'piece_results' => 200,
        // Passages compared in detail after the lists are merged
        'merged' => 60,
        // Other versions of a contract, rule or price list named next to a passage
        'versions' => 5,
    ],

    'import' => [
        'dataset' => env('DATASET_PATH', base_path('../dataset')),
        'parallel' => (int) env('IMPORT_PARALLEL', 3),
        'pdfium' => env('PDFIUM_LIBRARY', '/usr/local/lib/libpdfium.so'),
        'max_file_bytes' => (int) env('IMPORT_MAX_FILE_MB', 50) * 1024 * 1024,
        // Word and Excel files are compressed; this is their size after unpacking.
        'max_unpacked_bytes' => (int) env('IMPORT_MAX_UNPACKED_MB', 300) * 1024 * 1024,
        'max_table_rows' => (int) env('IMPORT_MAX_TABLE_ROWS', 20000),
        'max_pages' => (int) env('IMPORT_MAX_PAGES', 200),
        'seconds_per_file' => (int) env('IMPORT_MAX_SECONDS_PER_FILE', 300),
        // Milliseconds between two looks at the running processes, and files after which the progress is shown
        'look_milliseconds' => 50,
        'progress_files' => 25,
        // Increase after a change in how files are read; all documents are then imported again.
        'version' => 4,
    ],

    'interface' => [
        // Rows per page of the lists, and conversations in the menu
        'rows' => 50,
        'conversations' => 50,
        // Documents shown under one step of the agent
        'step_documents' => 10,
        // An answer is sent in parts of this length after it was checked.
        'stream_chars' => 60,
        'file_cache_seconds' => 600,
        'comment_chars' => 2000,
        'findings' => 500,
    ],

    // Longest time for a backup or for loading the records of the company
    'dump_seconds' => (int) env('DUMP_MAX_SECONDS', 600),

    // Excel files of the findings are deleted after this time.
    'export_hours' => (int) env('EXPORT_KEEP_HOURS', 24),

    // Everything that exists only in this installation, in the order in which it can be restored. The rest is rebuilt from the repository.
    'backup_tables' => [
        'users',
        'conversations',
        'messages',
        'citations',
        'agent_runs',
        'agent_steps',
        'budget_periods',
        'budget_reservations',
        'usage_counters',
        'findings',
        'finding_evidence',
    ],

    'state' => env('STATE_PATH', storage_path('app')),
];
