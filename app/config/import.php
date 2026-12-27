<?php

declare(strict_types=1);

/** Import of the documents. Thresholds for reading them: reading.php. */
return [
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
    'version' => 5,

    // Warning about text for AI systems: largest distance between a name and an order, and characters shown after them
    'text_for_ai' => ['distance' => 200, 'shown' => 120],
];
