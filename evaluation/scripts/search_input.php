<?php

declare(strict_types=1);

/** Prints only the texts of the questions, as input for "artisan demo:search". Argument: questions or keywords. */
echo json_encode(
    array_column(json_decode(file_get_contents(__DIR__ . '/../search_questions.json'), true)[$argv[1]], 'text'),
    JSON_UNESCAPED_UNICODE,
);
