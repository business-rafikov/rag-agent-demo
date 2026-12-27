<?php

declare(strict_types=1);

/** The embedding model and its saved results. */
return [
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
];
