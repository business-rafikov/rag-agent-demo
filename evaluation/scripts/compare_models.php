<?php

declare(strict_types=1);

/**
 * Compares embedding models on the imported passages. Each argument: name in Ollama|text before a question|text before a passage.
 * The models must already be in the container "models".
 */
require __DIR__ . '/common.php';
$embed = function (string $model, array $texts): array {
    $reply = file_get_contents(
        (getenv('MODELS_URL') ?: 'http://models:11434') . '/api/embed',
        false,
        stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => 'Content-Type: application/json',
                'timeout' => 300,
                'content' => json_encode(['model' => $model, 'input' => $texts]),
            ],
        ]),
    );

    return array_map(function ($v) {
        $length = sqrt(array_sum(array_map(fn($x) => $x * $x, $v)));

        return array_map(fn($x) => $x / $length, $v);
    }, json_decode($reply, true)['embeddings']);
};
$product = fn(array $a, array $b): float => array_sum(array_map(fn($x, $y) => $x * $y, $a, $b));
$questions = json_decode(file_get_contents(__DIR__ . '/../search_questions.json'), true)['questions'];
$passages = fetch_rows(
    'SELECT c.text, d.path, d.type, d.title, d.doc_number, d.doc_date FROM chunks c JOIN documents d ON d.id = c.document_id ORDER BY c.id',
);
$languages = array_values(array_unique(array_column($questions, 'lang')));
$out = [];
foreach (array_slice($argv, 1) as $argument) {
    [$model, $before, $beforePassage] = explode('|', $argument) + ['', '', ''];
    $embed($model, ['warm up']);
    $start = microtime(true);
    $vectors = [];
    foreach (array_chunk($passages, 8) as $group) {
        // The same text as in the app: a short description of the document and the passage.
        array_push(
            $vectors,
            ...$embed(
                $model,
                array_map(
                    fn($p) => $beforePassage .
                        implode(
                            ', ',
                            array_filter([
                                str_replace('_', ' ', $p['type']),
                                $p['title'],
                                $p['doc_number'],
                                $p['doc_date'],
                            ]),
                        ) .
                        "\n" .
                        $p['text'],
                    $group,
                ),
            ),
        );
    }
    $perPassage = ((microtime(true) - $start) * 1000) / count($passages);
    $start = microtime(true);
    $queries = array_map(fn($q) => $embed($model, [$before . $q['text']])[0], $questions);
    $perQuestion = ((microtime(true) - $start) * 1000) / count($questions);
    $first = $five = 0;
    $by = array_fill_keys($languages, 0);
    foreach ($questions as $i => $q) {
        $scores = [];
        foreach ($vectors as $n => $vector) {
            $sum = $product($vector, $queries[$i]);
            $scores[$passages[$n]['path']] = max($scores[$passages[$n]['path']] ?? -1, $sum);
        }
        arsort($scores);
        $top = array_slice(array_keys($scores), 0, 5);
        $first += (int) in_array($top[0], $q['files'], true);
        $isFound = (int) (bool) array_intersect($top, $q['files']);
        $five += $isFound;
        $by[$q['lang']] += $isFound;
    }
    $out[] = [
        $model,
        "$first of " . count($questions),
        "$five of " . count($questions),
        ...array_values($by),
        round($perPassage) . ' ms',
        round($perQuestion) . ' ms',
    ];
}
print_table(['Model', 'First', 'Top 5', ...$languages, 'Time per passage', 'Time per question'], $out);
