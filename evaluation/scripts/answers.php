<?php

declare(strict_types=1);

/** Questions and topics of the set in QUESTION_SET: "test" (the 100 final questions, default) or "development". */
function get_questions(): array
{
    $set = getenv('QUESTION_SET') === 'development' ? 'development' : 'test';

    return json_decode(file_get_contents(__DIR__ . "/../{$set}_questions.json"), true, flags: JSON_THROW_ON_ERROR);
}

/** @return array<string, array> stored answers by number of the question; the last one counts if a question was repeated */
function get_answers(string $file): array
{
    $answers = [];
    foreach (is_file($file) ? file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) : [] as $line) {
        $answer = json_decode($line, true, flags: JSON_THROW_ON_ERROR);
        $answers[$answer['id']] = $answer;
    }

    return $answers;
}
