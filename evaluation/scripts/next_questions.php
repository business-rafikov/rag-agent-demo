<?php

declare(strict_types=1);

/**
 * Prints the test questions that have no answer yet, without the right answers.
 * Arguments: file with the answers so far; highest number of questions, 0 for all. A smaller number is spread over all kinds.
 */
require __DIR__ . '/answers.php';

$questions = json_decode(file_get_contents(__DIR__ . '/../test_questions.json'), true)['questions'];
$highest = (int) ($argv[2] ?? 0) ?: count($questions);
$every = max(1, intdiv(count($questions), $highest));
$chosen = array_filter($questions, fn($i) => $i % $every === 0, ARRAY_FILTER_USE_KEY);
// No answer was given, for example because the AI system could not be reached: ask again.
$done = array_filter(answers($argv[1]), fn($a) => !in_array($a['status'], ['failed', 'budget', 'off'], true));
echo json_encode(
    array_values(
        array_map(
            fn($q) => ['id' => $q['id'], 'text' => $q['text']],
            array_filter(array_slice($chosen, 0, $highest), fn($q) => !isset($done[$q['id']])),
        ),
    ),
    JSON_UNESCAPED_UNICODE,
);
