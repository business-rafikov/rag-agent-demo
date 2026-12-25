<?php

declare(strict_types=1);

/** Prints the test questions that have no answer yet, without the right answers. Argument: file with the answers so far. */
$file = $argv[1];
$done = [];
foreach (is_file($file) ? file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) : [] as $line) {
    $done[] = json_decode($line, true)['id'] ?? null;
}
$questions = json_decode(file_get_contents(__DIR__ . '/../test_questions.json'), true)['questions'];
echo json_encode(
    array_values(
        array_map(
            fn($q) => ['id' => $q['id'], 'text' => $q['text']],
            array_filter($questions, fn($q) => !in_array($q['id'], $done, true)),
        ),
    ),
    JSON_UNESCAPED_UNICODE,
);
