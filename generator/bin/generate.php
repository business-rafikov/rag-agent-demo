<?php

declare(strict_types=1);

/**
 * Usage: php bin/generate.php <project folder> [full|sample] [seed]. Replaces dataset/ and the generated files in evaluation/.
 * The full dataset contains the sample unchanged, plus more suppliers, people, buildings and documents.
 */

use Generator\Documents;
use Generator\Files;
use Generator\Full;
use Generator\People;
use Generator\Property;
use Generator\Purchasing;
use Generator\Schema;
use Generator\World;

require __DIR__ . '/../vendor/autoload.php';

// The HTML of all pages is kept in memory
ini_set('memory_limit', '1G');
// Deprecation notices come from the Word library. Everything else stops the program.
error_reporting(E_ALL & ~E_DEPRECATED);
set_error_handler(
    fn(int $level, string $text, string $file, int $line) => error_reporting() & $level
        ? throw new ErrorException($text, 0, $level, $file, $line)
        : true,
);

$root = rtrim($argv[1] ?? exit("Usage: php bin/generate.php <project folder> [full|sample] [seed]\n"), '/');
$isFull = match ($argv[2] ?? 'full') {
    'full' => true,
    'sample' => false,
};
$seed = (int) ($argv[3] ?? 20260115);
$load = fn(string $name) => require __DIR__ . "/../data/$name.php";

/** First a clean history, then the errors, then what depends on both. */
$create = function (Purchasing $purchasing, People $people, Property $property): void {
    foreach ([$purchasing, $people, $property] as $part) {
        $part->createHistory();
    }
    foreach ([$purchasing, $people, $property] as $part) {
        $part->plant();
    }
    $property->addLedger();
    $purchasing->finishOrders();
};

$world = new World($seed, $catalog = $load('catalog'));
$purchasing = new Purchasing($world, $catalog['suppliers']);
$create(
    $purchasing,
    new People($world, ['office' => $catalog['staff'], 'site' => $catalog['workers']]),
    new Property($world, $catalog),
);
$texts = array_combine($names = ['labels', 'contracts', 'emails', 'rules', 'laws'], array_map($load, $names));
new Documents($world, $purchasing, $texts)->build();
if ($isFull) {
    $world->sort(Schema::ORDER_BY);
    $more = $load('full/catalog');
    $world->extend($more);
    $purchasing = new Full\Purchasing($world, $more['suppliers']);
    $create($purchasing, new Full\People($world, $more['workers']), new Full\Property($world, $more));
    $texts = [
        'contracts' => $texts['contracts'] + $load('full/contracts'),
        'emails' => $load('full/emails'),
        'rules' => $load('full/rules'),
        'routine' => $load('full/routine_emails'),
    ] + $texts;
    new Full\Documents($world, $purchasing, $texts, $more)->build();
}
$world->finalize(Schema::ORDER_BY);

$work = sys_get_temp_dir() . '/generator-' . getmypid();
mkdir($work);
$new = "$work/dataset";
mkdir("$new/database", 0755, true);
new Files($world, "$new/documents", $work)->write();
file_put_contents("$new/database/company.sql", Schema::dump($world));
copy(__DIR__ . '/../data/dataset-readme.md', "$new/README.md");

$json = fn(mixed $value) => json_encode(
    $value,
    JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR,
) . "\n";
$letters = ['problem' => 'P', 'mess' => 'M', 'harmless' => 'H', 'injection' => 'I'];
$counters = [];
$key = [];
foreach ($world->key as $entry) {
    $class = $entry['class'];
    $counters[$class] = ($counters[$class] ?? 0) + 1;
    $key[] = [
        'id' => sprintf('%s-%03d', $letters[$class], $counters[$class]),
        'class' => $class,
        'type' => $entry['type'],
        'title' => $entry['title'],
        'language' => $entry['lang'],
        'files' => array_map(
            fn($name) => ($world->docs[$name] ?? throw new RuntimeException("Unknown document $name"))['path'],
            $entry['docs'] ?? [],
        ),
        'records' => $entry['records'],
        'found_value' => $entry['found'] ?? null,
        'correct_value' => $entry['correct'] ?? null,
        'law' => $entry['law'] ?? null,
        'explanation' => $entry['why'],
    ];
}
$files = array_map(
    fn($doc) => [
        'path' => $doc['path'],
        'type' => $doc['type'],
        // The draft has no date of signature.
        'date' => $doc['expected']['is_signed'] ?? true ? $doc['date'] : null,
        'languages' => $doc['langs'],
        'is_scan' => $doc['render'] === 'scan',
        'expected' => $doc['expected'] ?? null,
    ],
    array_values($world->docs),
);
usort($files, fn($a, $b) => $a['path'] <=> $b['path']);

@mkdir("$root/evaluation");
file_put_contents("$root/evaluation/answer_key.json", $json(['seed' => $seed, 'entries' => $key]));
file_put_contents("$root/evaluation/documents.json", $json($files));
$cell = fn(string $text) => str_replace('|', '\\|', $text);
$titles = [
    'problem' => 'Planted problems',
    'harmless' => 'Harmless look-alikes: reporting one of these is a false alarm',
    'mess' => 'Untidy records that are not violations',
    'injection' => 'Hidden instructions',
];
$text =
    "# Answer key\n\nCreated by the generator from `answer_key.json`. The app, the import and the agent have no access to this folder.\n";
foreach ($titles as $class => $title) {
    $text .= "\n## $title\n\n| ID | Language | What | Why | Law | Files |\n|---|---|---|---|---|---|\n";
    foreach (array_filter($key, fn($entry) => $entry['class'] === $class) as $entry) {
        $text .=
            "| {$entry['id']} | {$entry['language']} | {$cell($entry['title'])} | {$cell(
                $entry['explanation'],
            )} | {$entry['law']} | " .
            (implode('<br>', array_map(fn($file) => "[$file](../dataset/documents/$file)", $entry['files'])) ?:
                'database only') .
            " |\n";
    }
}
file_put_contents("$root/evaluation/answer_key.md", $text);
exec(
    'rm -rf ' .
        escapeshellarg("$root/dataset") .
        ' && cp -r ' .
        escapeshellarg($new) .
        ' ' .
        escapeshellarg("$root/dataset") .
        ' && rm -rf ' .
        escapeshellarg($work),
    $output,
    $code,
);
echo count($files) . ' documents, ' . count($key) . " answer key entries\n";
exit($code);
