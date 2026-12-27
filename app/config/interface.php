<?php

declare(strict_types=1);

/** What the user interface shows, exports and passwords. */
return [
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

    // Excel files of the findings are deleted after this time.
    'export_hours' => (int) env('EXPORT_KEEP_HOURS', 24),

    'password' => ['created' => 16, 'shortest' => 8, 'longest' => 200],
];
