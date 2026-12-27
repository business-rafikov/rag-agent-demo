<?php

declare(strict_types=1);

/** The right answers to the test questions. They come from the records, the documents and the answer key, never from an AI model. */
require_once __DIR__ . '/common.php';

/** How the subjects of the list questions are found: records of a table, and the names by which an answer can mention them. */
const SUBJECTS = [
    'invoice' => [
        'names' => 'SELECT id, invoice_number, NULL FROM company.invoices',
        'from' => ['invoices' => 'id'],
    ],
    'payment' => [
        'names' => 'SELECT p.id, p.reference, i.invoice_number FROM company.payments p LEFT JOIN company.invoices i ON i.id = p.invoice_id',
        'from' => ['payments' => 'id'],
    ],
    'employee' => [
        'names' => 'SELECT id, name, native_name FROM company.employees',
        'from' => ['employees' => 'id', 'payroll' => 'employee_id', 'employment_contracts' => 'employee_id'],
    ],
    'tenant' => [
        'names' => 'SELECT id, tenant_name, tenant_native_name FROM company.leases',
        'from' => ['leases' => 'id'],
    ],
    'buyer' => [
        'names' => 'SELECT id, buyer_name, buyer_native_name FROM company.sales',
        'from' => ['sales' => 'id'],
    ],
    'supplier' => [
        'names' => 'SELECT s.id, s.name, s.native_name FROM company.suppliers s UNION ALL SELECT supplier_id, alias, NULL FROM company.supplier_aliases',
        'from' => ['invoices' => 'supplier_id'],
    ],
];

function get_test_questions(): array
{
    return json_decode(file_get_contents(__DIR__ . '/../test_questions.json'), true);
}

function get_answer_key(): array
{
    static $key = null;

    return $key ??= json_decode(file_get_contents(__DIR__ . '/../answer_key.json'), true)['entries'];
}

/** @return array<int, list<string>> all subjects of a kind: ID => names */
function get_subjects(string $kind): array
{
    static $known = [];
    if (!isset($known[$kind])) {
        $known[$kind] = [];
        foreach (fetch_rows(SUBJECTS[$kind]['names']) as $row) {
            [$id, $first, $second] = array_values($row);
            $known[$kind][$id] = array_values(
                array_unique(array_filter([...$known[$kind][$id] ?? [], $first, $second])),
            );
        }
    }

    return $known[$kind];
}

/**
 * The planted problems that a list question asks for.
 *
 * @return list<array{id: string, subjects: list<int>, names: list<string>, records: list<array{table: string, id: int}>}>
 */
function find_problems(array $topic): array
{
    $kind = $topic['names'];
    $problems = [];
    foreach (get_answer_key() as $entry) {
        if ($entry['class'] !== 'problem' || !in_array($entry['type'], $topic['types'], true)) {
            continue;
        }
        $names = $ids = [];
        if ($kind === 'passports') {
            $names = [(string) $entry['found_value']['passports']];
        }
        foreach ($kind === 'passports' ? [] : $entry['records'] as $record) {
            $column = SUBJECTS[$kind]['from'][$record['table']] ?? null;
            if ($column !== null) {
                $ids[] = (int) fetch_rows("SELECT $column AS id FROM company.{$record['table']} WHERE id = ?", [$record['id']])[0]['id'];
            }
        }
        foreach ($ids as $id) {
            array_push($names, ...get_subjects($kind)[$id]);
        }
        if (!$names) {
            continue; // For example a cash payment without a tenant, if the question is about tenants.
        }
        if ($kind === 'payment') {
            // Rent is recognised by the tenant too.
            foreach ($entry['records'] as $record) {
                $record['table'] === 'leases' && array_push($names, ...get_subjects('tenant')[$record['id']]);
            }
        }
        isset($entry['correct_value']['expected_document']) && ($names[] = $entry['correct_value']['expected_document']);
        $problems[] = [
            'id' => $entry['id'],
            'subjects' => array_values(array_unique($ids)),
            'names' => array_values(array_unique($names)),
            'records' => $entry['records'],
        ];
    }

    return $problems;
}

/** @return list<string|float> the right answer to a question about one fact; several values are spellings of the same one */
function get_fact(array $expect): array
{
    if (isset($expect['sql'])) {
        fetch_rows('USE company');
        $rows = fetch_rows($expect['sql']);
        count($rows) === 1 || throw new RuntimeException("Not exactly one row: {$expect['sql']}");
        $values = array_values(array_unique(array_filter(array_values($rows[0]), fn($v) => $v !== null)));
    } else {
        $values = (array) $expect['value'];
    }

    return $expect['kind'] === 'number' ? array_map(floatval(...), $values) : $values;
}

/** Digits of all scripts become 0-9, so that numbers can be compared. */
function convert_digits(string $text): string
{
    return preg_replace_callback('/\p{Nd}/u', fn($m) => (string) IntlChar::charDigitValue($m[0]), $text);
}

/** @return list<float> every number in a text, in all ways it could be read */
function find_numbers(string $text): array
{
    preg_match_all('/\d(?:[\d.,\'’\x{00a0}\x{202f} ]*\d)?/u', convert_digits($text), $found);
    $numbers = [];
    foreach ($found[0] as $written) {
        // "12 345,60" is one number, "3 4" can be two.
        foreach ([$written, ...preg_split('/ /', $written)] as $part) {
            $part = preg_replace('/[\'’\x{00a0}\x{202f} ]/u', '', $part);
            $numbers[] = (float) str_replace(',', '', $part);
            $numbers[] = (float) str_replace(['.', ','], ['', '.'], $part);
        }
    }

    return $numbers;
}

/** @return list<string> a date as it can be written in this language or in English */
function get_date_spellings(string $date, string $lang): array
{
    $day = new DateTimeImmutable($date);
    $written = array_map($day->format(...), ['Y-m-d', 'd.m.Y', 'd/m/Y', 'd-m-Y', 'j.n.Y', 'j/n/Y', 'Y/m/d', 'Y年n月j日', 'Y年m月d日']);
    foreach (array_unique([$lang, 'en']) as $language) {
        foreach (['d MMMM y', 'd MMM y', 'MMMM d, y', 'MMMM d y', 'd MMMM, y', 'd MMMM ឆ្នាំ y', 'd ខែMMMM ឆ្នាំy'] as $pattern) {
            $written[] = convert_digits(
                new IntlDateFormatter($language, 0, 0, 'UTC', IntlDateFormatter::GREGORIAN, $pattern)->format($day),
            );
        }
    }

    return $written;
}

/** Whether a text contains a name or number that is not part of a longer one. */
function is_mentioned(string $text, string $name): bool
{
    // In scripts without spaces between words, letters before and after a name mean nothing.
    $edge = preg_match('/^[\p{Latin}\p{Cyrillic}\d]/u', $name) ? '[\p{Latin}\p{Cyrillic}\d]' : '(?!)';

    return (bool) preg_match("/(?<!$edge)" . preg_quote($name, '/') . "(?!$edge|[-\/]\d)/iu", $text);
}
