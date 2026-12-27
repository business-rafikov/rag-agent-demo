<?php

declare(strict_types=1);

/** Compares search results (standard input: name => output of "artisan demo:search") with the right documents. */
require __DIR__ . '/common.php';
$data = json_decode(file_get_contents(__DIR__ . '/../search_questions.json'), true);
$runs = json_decode(stream_get_contents(STDIN), true);
$languages = array_values(array_unique(array_column($data['questions'], 'lang')));

$out = $missed = [];
foreach ($runs['questions'] as $name => $results) {
    $first = $five = $by = [];
    foreach ($data['questions'] as $i => $q) {
        $documents = array_values(array_unique(array_column($results[$i]['found'], 'path')));
        $ranks = array_filter(array_map(fn($f) => array_search($f, $documents, true), $q['files']), is_int(...));
        $rank = $ranks ? min($ranks) + 1 : null;
        $first[] = $rank === 1;
        $five[] = $isFound = $rank !== null && $rank <= 5;
        $by[$q['lang']][] = $isFound;
        $isFound || ($missed[] = "$name | {$q['lang']} | {$q['text']} | place " . ($rank ?? 'none'));
    }
    $out[] = [
        $name,
        count(array_filter($first)) . ' of ' . count($first),
        count(array_filter($five)) . ' of ' . count($five),
        ...array_map(fn($l) => count(array_filter($by[$l])) . '/' . count($by[$l]), $languages),
        round(array_sum(array_column($results, 'ms')) / count($results)) . ' ms',
    ];
}
print_table(['Method', 'First', 'Top 5', ...$languages, 'Time'], $out);
echo "\nNot in the top 5:\n", implode("\n", $missed), "\n\n";

$out = [];
foreach ($data['keywords'] as $i => $k) {
    $pattern = '/' . ($k['stem'] ?? preg_quote($k['text'], '/')) . '/u';
    $right = array_column(
        array_filter(fetch_rows('SELECT id, text FROM chunks'), fn($c) => preg_match($pattern, $c['text'])),
        'id',
    );
    $found = array_column($runs['keywords'][$i]['found'], 'chunk');
    $limit = min(count($right), 30);
    $hits = count(array_intersect(array_slice($found, 0, count($right)), $right));
    $out[] = [$k['lang'], $k['text'], count($right), count(array_intersect($found, $right)) . ' of ' . $limit, $hits];
}
print_table(['Language', 'Word', 'Passages with the word', 'Found in the top 30', 'Of these, ranked before others'], $out);
