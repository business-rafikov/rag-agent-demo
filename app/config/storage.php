<?php

declare(strict_types=1);

/** Transactions, lengths of stored texts, backup and folder of this installation. Connections: database.php. */
return [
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
        'record_table' => 40,
    ],

    // Longest time for a backup or for loading the records of the company
    'dump_seconds' => (int) env('DUMP_MAX_SECONDS', 600),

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
