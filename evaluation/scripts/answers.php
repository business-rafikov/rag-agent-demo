<?php

declare(strict_types=1);

/** @return array<string, array> stored answers by number of the question; the last one counts if a question was repeated */
function answers(string $file): array
{
    $answers = [];
    foreach (is_file($file) ? file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) : [] as $line) {
        $answer = json_decode($line, true, flags: JSON_THROW_ON_ERROR);
        $answers[$answer['id']] = $answer;
    }

    return $answers;
}
