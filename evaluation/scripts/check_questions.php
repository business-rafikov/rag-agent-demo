<?php

declare(strict_types=1);

/** Proves the right answers of the test questions: every query has one result, every value stands in the named document. */
require __DIR__ . '/expected.php';

$data = get_test_questions();
$other = array_column(json_decode(file_get_contents(__DIR__ . '/../search_questions.json'), true)['questions'], 'text');
$mistakes = [];
$covered = [];
$count = [];
foreach ($data['questions'] as $q) {
    $count[$q['kind']] = ($count[$q['kind']] ?? 0) + 1;
    in_array($q['text'], $other, true) && ($mistakes[] = "{$q['id']}: also a development question");
    if ($q['kind'] === 'list') {
        $problems = find_problems($data['topics'][$q['topic']]);
        $problems || ($mistakes[] = "{$q['id']}: no planted problem");
        array_push($covered, ...array_column($problems, 'id'));
        $answer = implode('; ', array_map(fn($p) => "{$p['id']} " . implode(' = ', $p['names']), $problems));
    } elseif ($q['kind'] === 'fact') {
        $values = get_fact($q['expect']);
        $answer = implode(' = ', $values);
        if (isset($q['expect']['file'])) {
            $text = implode(
                "\n",
                array_column(
                    fetch_rows('SELECT c.text FROM docs.chunks c JOIN docs.documents d ON d.id = c.document_id WHERE d.path = ?', [
                        $q['expect']['file'],
                    ]),
                    'text',
                ),
            );
            $isFound = match ($q['expect']['kind']) {
                'number' => isset($q['expect']['written'])
                    ? is_mentioned($text, $q['expect']['written'])
                    : in_array($values[0], find_numbers($text), true),
                'date' => (bool) array_filter(get_date_spellings($values[0], $q['lang']), fn($d) => str_contains(convert_digits($text), $d)),
                'text' => is_mentioned($text, $values[0]),
            };
            $isFound || ($mistakes[] = "{$q['id']}: {$values[0]} is not in {$q['expect']['file']}");
        }
    } else {
        $answer = '(not in the documents)';
    }
    echo "{$q['id']} {$q['lang']} | {$q['text']} | $answer\n";
}
$count === ['list' => 40, 'fact' => 40, 'unanswerable' => 20] || ($mistakes[] = 'Wrong number of questions: ' . json_encode($count));
foreach (get_answer_key() as $entry) {
    if ($entry['class'] === 'problem' && !in_array($entry['id'], $covered, true)) {
        $mistakes[] = "{$entry['id']} is not covered by any question";
    }
}
echo "\n", $mistakes ? implode("\n", $mistakes) : 'All answers are proven, and every planted problem is covered.', "\n";
exit($mistakes ? 1 : 0);
