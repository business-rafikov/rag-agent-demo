<?php

declare(strict_types=1);

return [
    'default' => env('QUEUE_CONNECTION', 'database'),
    'connections' => [
        'sync' => ['driver' => 'sync'],
        'database' => [
            'driver' => 'database',
            'connection' => null,
            'table' => 'jobs',
            'queue' => 'default',
            'retry_after' => 600,
            'after_commit' => true,
        ],
    ],
    // A failed export is marked in the table "exports".
    'failed' => ['driver' => 'null'],
];
