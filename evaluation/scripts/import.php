<?php

declare(strict_types=1);

/** Compares the values read by the import with the values the generator wrote into the documents. */
require __DIR__ . '/common.php';

$score = [];
$errors = [];
$check = function (string $group, string $field, string $path, mixed $want, mixed $got, bool $isMarked = false) use (
    &$score,
    &$errors,
): void {
    $isSame = is_numeric($want) && is_numeric($got) ? abs($want - $got) < 0.005 : (string) $want === (string) $got;
    $score[$group][$field][0] = ($score[$group][$field][0] ?? 0) + (int) $isSame;
    $score[$group][$field][1] = ($score[$group][$field][1] ?? 0) + 1;
    if (!$isSame) {
        $errors[] = sprintf(
            '%s %s: expected %s, read %s%s',
            $path,
            $field,
            json_encode($want, JSON_UNESCAPED_UNICODE),
            json_encode($got, JSON_UNESCAPED_UNICODE),
            $isMarked ? ' (marked as uncertain)' : '',
        );
    }
};

$checkLine = function (string $group, string $path, array $want, array $got) use ($check): void {
    foreach (
        ['qty' => 'quantity', 'ordered' => 'quantity_ordered', 'price' => 'unit_price', 'amount' => 'amount'] as $key => $column
    ) {
        array_key_exists($key, $want)
            && $check($group, $key, $path, $want[$key], $got[$column] ?? null, (bool) ($got['is_uncertain'] ?? false));
    }
};

$suppliers = [];
foreach (fetch_rows('SELECT id, name, native_name, tax_number FROM company.suppliers') as $row) {
    $suppliers[$row['id']] = $row;
}
foreach (get_expected() as $file) {
    $path = $file['path'];
    $document = fetch_rows('SELECT * FROM documents WHERE path = ?', [$path])[0] ?? null;
    $group = $file['type'] . ($file['is_scan'] ? ' (scan)' : '');
    $check($group, 'read', $path, 'ready', $document['status'] ?? null);
    if (!$document) {
        continue;
    }
    $check($group, 'date', $path, $file['date'], $document['doc_date']);
    $languages = array_filter(explode(',', $document['languages']));
    sort($languages);
    $wanted = $file['languages'];
    sort($wanted);
    $check($group, 'languages', $path, implode(',', $wanted), implode(',', $languages));
    $want = $file['expected'] ?? [];
    foreach (['valid_from', 'valid_to'] as $field) {
        isset($want[$field]) && $check($group, $field, $path, $want[$field], $document[$field]);
    }
    if (isset($want['is_signed'])) {
        $check($group, 'draft', $path, $want['is_signed'] ? 0 : 1, $document['is_draft']);
    }
    if (isset($want['supplier'])) {
        $found = $suppliers[$document['supplier_id']] ?? null;
        $check(
            $group,
            'supplier',
            $path,
            $want['supplier'],
            $found && in_array($want['supplier'], $found, true) ? $want['supplier'] : $found['name'] ?? null,
        );
    }
    $totals = fetch_rows('SELECT * FROM doc_totals WHERE document_id = ?', [$document['id']])[0] ?? [];
    $isMarked = (bool) ($totals['is_uncertain'] ?? false);
    array_key_exists('number', $want)
        && $check($group, 'number', $path, $want['number'], $document['doc_number'], $isMarked);
    foreach (
        [
            'order' => 'order_number',
            'delivery_note' => 'delivery_note_number',
            'subtotal' => 'subtotal',
            'vat' => 'vat',
            'total' => 'total',
        ] as $key => $column
    ) {
        array_key_exists($key, $want) && $check($group, $key, $path, $want[$key], $totals[$column] ?? null, $isMarked);
    }
    $lines = fetch_rows('SELECT * FROM doc_lines WHERE document_id = ? ORDER BY position', [$document['id']]);
    if (isset($want['lines'])) {
        $check($group, 'line count', $path, count($want['lines']), count($lines));
        foreach ($want['lines'] as $i => $line) {
            $checkLine($group, $path, $line, $lines[$i] ?? []);
        }
    }
    if (isset($want['prices'])) {
        $prices = array_map(floatval(...), array_column($lines, 'unit_price'));
        foreach ($want['prices'] as $price) {
            $check(
                $group,
                'price',
                $path,
                $price,
                in_array((float) $price, $prices, true) ? $price : json_encode($prices),
            );
        }
    }
}
$out = [];
foreach ($score as $group => $fields) {
    $right = array_sum(array_column($fields, 0));
    $all = array_sum(array_column($fields, 1));
    $out[] = [
        $group,
        "$right of $all",
        round((100 * $right) / $all, 1) . '%',
        implode(', ', array_keys(array_filter($fields, fn($f) => $f[0] < $f[1]))),
    ];
}
print_table(['Documents', 'Values read correctly', '%', 'Fields with errors'], $out);
echo "\n", implode("\n", $errors), "\n";
$linked = fetch_rows('SELECT COUNT(*) n, SUM(product_id IS NOT NULL) p, SUM(is_uncertain) u FROM doc_lines')[0];
echo "\nProduct lines: {$linked['n']}, connected with the product list: {$linked['p']}, uncertain: {$linked['u']}\n";
