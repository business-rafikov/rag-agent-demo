<?php

declare(strict_types=1);

/**
 * Compares stored answers with the right ones and prints the results. Everything is compared by code, no AI model judges.
 * Arguments: name=file for each run, for example "with documents=/evaluation/results/sample.jsonl".
 */
require __DIR__ . '/expected.php';
require __DIR__ . '/answers.php';

/** @return array{is_correct: bool, found: list<string>, missed: list<string>, false: list<string>} */
function judge(array $question, array $answer, array $topics): array
{
    $text = convert_digits(preg_replace('/\[\[\d+]]/', '', $answer['content']));
    $isFinished = in_array($answer['status'], ['complete', 'unverified'], true);
    $result = ['is_correct' => false, 'found' => [], 'missed' => [], 'false' => []];
    if ($question['kind'] === 'unanswerable') {
        return ['is_correct' => $answer['status'] === 'not_found'] + $result;
    }
    if ($question['kind'] === 'read') {
        return $result;
    }
    if ($question['kind'] === 'fact') {
        return ['is_correct' => $isFinished && has_fact($text, $question)] + $result;
    }
    $topic = $topics[$question['topic']];
    $right = [];
    foreach (find_problems($topic) as $problem) {
        $cited = array_filter(
            $answer['citations'],
            fn($c) => in_array(['table' => $c['record_table'], 'id' => $c['record_id']], $problem['records'], true),
        );
        $named = array_filter($problem['names'], fn($name) => is_mentioned($text, convert_digits($name)));
        $result[$isFinished && ($cited || $named) ? 'found' : 'missed'][] = $problem['id'];
        array_push($right, ...$problem['subjects']);
    }
    foreach ($isFinished && $topic['names'] !== 'passports' ? get_subjects($topic['names']) : [] as $id => $names) {
        // Names are compared with those of the right answers, because two records can belong to one company or person.
        $same = array_intersect($names, array_merge(...array_map(fn($r) => get_subjects($topic['names'])[$r], $right)));
        if (!in_array($id, $right, true) && !$same && array_filter($names, fn($name) => is_mentioned($text, $name))) {
            $result['false'][] = $names[0];
        }
    }
    $result['is_correct'] = $result['found'] && !$result['missed'] && !$result['false'];

    return $result;
}

function has_fact(string $text, array $question): bool
{
    $values = get_fact($question['expect']);
    foreach ($question['expect']['words'] ?? [] as $word) {
        if (mb_stripos($text, $word) !== false) {
            return true;
        }
    }

    return match ($question['expect']['kind']) {
        'number' => (bool) array_filter(find_numbers($text), fn($n) => abs($n - $values[0]) < 0.005),
        'date' => (bool) array_filter(get_date_spellings($values[0], $question['lang']), fn($d) => mb_stripos($text, $d) !== false),
        'text' => (bool) array_filter($values, fn($name) => is_mentioned($text, $name)),
    };
}

function format_share(int $part, int $all): string
{
    return $all ? "$part of $all (" . round((100 * $part) / $all) . '%)' : '-';
}

$data = get_questions();
$questions = array_column($data['questions'], null, 'id');
$languages = array_values(array_unique(array_column($data['questions'], 'lang')));
$planted = array_column(array_filter(get_answer_key(), fn($e) => $e['class'] === 'problem'), 'id');
$columns = [];
$details = [];
foreach (array_slice($argv, 1) as $argument) {
    [$name, $file] = explode('=', $argument, 2);
    $right = $all = array_fill_keys([...$languages, 'list', 'fact', 'unanswerable', 'read', 'total'], 0);
    $found = $false = $statuses = [];
    $mentioned = $verified = $rejected = $withSource = $answered = 0;
    $time = $cost = 0.0;
    foreach (get_answers($file) as $answer) {
        $question = $questions[$answer['id']];
        $judged = judge($question, $answer, $data['topics']);
        foreach ([$question['lang'], $question['kind'], 'total'] as $group) {
            $all[$group]++;
            $right[$group] += (int) $judged['is_correct'];
        }
        array_push($found, ...$judged['found']);
        array_push($false, ...$judged['false']);
        $mentioned += count($judged['found']) + count($judged['missed']);
        $verified += count($answer['citations']);
        $rejected += $answer['rejected'];
        if (in_array($answer['status'], ['complete', 'unverified'], true)) {
            $answered++;
            $withSource += (int) ($answer['status'] === 'complete');
        }
        $statuses[$answer['status']] = ($statuses[$answer['status']] ?? 0) + 1;
        $time += $answer['milliseconds'] / 1000;
        $cost += (float) $answer['cost'];
        $details[] = [
            $name,
            $answer['id'],
            $question['lang'],
            $question['kind'],
            $answer['status'],
            $judged['is_correct'] ? 'yes' : 'no',
            implode(' ', $judged['missed']),
            implode(', ', $judged['false']),
        ];
    }
    ksort($statuses);
    $columns[$name] = [
        'Correct answers' => format_share($right['total'], $all['total']),
        '– one fact' => format_share($right['fact'], $all['fact']),
        '– lists of problems' => format_share($right['list'], $all['list']),
        '– not answerable, "not found" is right' => format_share($right['unanswerable'], $all['unanswerable']),
        'Planted problems found at least once' => format_share(count(array_unique($found)), count($planted)),
        'Planted problems found, each question counted' => format_share(count($found), $mentioned),
        'False alarms, share of everything reported' => format_share(count($false), count($false) + count($found)),
        'Citations that are valid' => format_share($verified, $verified + $rejected),
        'Answers with at least one valid source' => format_share($withSource, $answered),
        ...array_combine(
            array_map(fn($l) => "Correct in $l", $languages),
            array_map(fn($l) => format_share($right[$l], $all[$l]), $languages),
        ),
        'Average time per question' => $all['total'] ? round($time / $all['total']) . ' s' : '-',
        'Average cost per question' => $all['total'] ? '$' . number_format($cost / $all['total'], 4) : '-',
        'How the answers ended' => implode(', ', array_map(fn($s, $n) => "$s $n", array_keys($statuses), $statuses)),
    ];
}
print_table(
    ['Result', ...array_keys($columns)],
    array_map(fn($row) => [$row, ...array_column($columns, $row)], array_keys(reset($columns))),
);
echo "\n";
print_table(['Run', 'Question', 'Language', 'Kind', 'Ended', 'Correct', 'Not found', 'False alarms'], $details);
