<?php

namespace App\Import;

use App\Support\Text;

/**
 * Finds dates, parties, products, prices and totals. Only code is used, no AI.
 * Values are stored as they are written, even if they look wrong. Doubtful readings are marked as uncertain.
 */
final class FieldReader
{
    private array $forms;

    /** @var array<string, list<string>> */
    private array $labels = [];

    /** @var array<string, list<string>> */
    private array $columns = [];

    public function __construct(private Catalog $catalog)
    {
        $this->forms = require resource_path('data/forms.php');
        foreach (['labels', 'columns'] as $group) {
            foreach ($this->forms[$group] as $name => $words) {
                $this->{$group}[$name] = array_map($this->key(...), $words);
            }
        }
    }

    /** @return array{document: array, parties: list<array>, lines: list<array>, totals: ?array} */
    public function read(Content $content, string $type, string $path): array
    {
        $text = $content->text();
        $scan = $content->ocrConfidence !== null;
        $method = $scan ? 'ocr' : 'code';
        $form = in_array($type, ['invoice', 'einvoice', 'delivery_note'], true);
        $values = $type === 'einvoice' ? $this->electronic($content->fields) : ($form ? $this->form($content, $scan) : []);
        $firstLine = trim(explode("\n", $text)[0]);

        $document = [
            'title' => mb_substr($content->title ?? $firstLine, 0, 300),
            'doc_number' => $values['number'] ?? null,
            'doc_date' => $values['date'] ?? null,
            'valid_from' => null, 'valid_to' => null, 'version' => null, 'is_draft' => 0,
            'supplier_id' => null, 'property_id' => $this->catalog->propertyIn($text), 'employee_id' => null,
        ];
        $parties = $lines = [];
        $totals = null;

        if ($form) {
            foreach (['supplier', 'customer'] as $role) {
                if (! empty($values[$role])) {
                    $parties[] = ['page' => 1, 'role' => $role, 'name' => mb_substr($values[$role], 0, 200), 'tax_number' => $values[$role.'_tax'] ?? null, 'method' => $method, 'uncertain' => (int) $scan];
                }
            }
            $document['supplier_id'] = $this->catalog->supplier($values['supplier'] ?? null, $values['supplier_tax'] ?? null) ?? $this->catalog->supplierIn($text);
            $lines = $type === 'einvoice' ? $values['lines'] : $this->table($content, $type, $scan);
            $totals = array_intersect_key($values, array_flip(['subtotal', 'vat', 'total', 'service_from', 'service_to'])) + [
                'page' => $values['totals_page'] ?? 1, 'order_number' => $values['order'] ?? null, 'delivery_note_number' => $values['note'] ?? null, 'method' => $method, 'uncertain' => (int) ($values['uncertain'] ?? false),
            ];
            if ($scan) {
                $this->checkArithmetic($lines, $totals, $content->ocrConfidence, $type);
            }
        } elseif ($type === 'email') {
            $document['doc_date'] = $content->fields['date'] ?? null;
            $document['supplier_id'] = $this->catalog->supplierIn($text);
            // The signature and greeting name office staff, so only the text between them counts.
            $document['employee_id'] = $this->catalog->employeeIn($text);
            foreach (['from', 'to'] as $role) {
                if (! empty($content->fields[$role])) {
                    $parties[] = ['page' => 1, 'role' => $role, 'name' => $content->fields[$role], 'tax_number' => null, 'method' => 'code', 'uncertain' => 0];
                }
            }
        } else {
            $document = array_merge($document, $this->validity($text, $type));
            $document['supplier_id'] = in_array($type, ['contract', 'price_list'], true) ? $this->catalog->supplierIn($text) : null;
            if ($type === 'contract') {
                $document['employee_id'] = $document['supplier_id'] ? null : $this->contractEmployee($text);
                $document['is_draft'] = (int) (preg_match($this->forms['draft'], $firstLine) || preg_match('/draft/i', basename($path)));
                if (preg_match('/\b[A-Z]{1,3}-\d{4}-\d{2,4}\b/', $text, $m)) {
                    $document['doc_number'] = $m[0];
                }
            }
            $lines = in_array($type, ['contract', 'price_list'], true) ? $this->table($content, $type, $scan) : [];
        }

        return compact('document', 'parties', 'lines', 'totals');
    }

    /** @param array<string, mixed> $fields */
    private function electronic(array $fields): array
    {
        $values = $fields;
        foreach (['date', 'due', 'service_from', 'service_to'] as $name) {
            $value = $fields[$name] ?? '';
            $values[$name] = preg_match('/^\d{8}$/', $value) ? substr($value, 0, 4).'-'.substr($value, 4, 2).'-'.substr($value, 6) : (Text::dates($value)[0] ?? null);
        }
        foreach (['subtotal', 'vat', 'total'] as $name) {
            $values[$name] = Text::number($fields[$name] ?? null);
        }
        $values['lines'] = [];
        foreach ($fields['lines'] as $i => $line) {
            $values['lines'][] = [
                'page' => 1, 'position' => $i + 1, 'description' => mb_substr($line['description'] ?? '', 0, 300), 'unit' => $line['unit'] ?? null, 'quantity_ordered' => null,
                'quantity' => Text::number($line['quantity'] ?? null), 'unit_price' => Text::number($line['unit_price'] ?? null), 'amount' => Text::number($line['amount'] ?? null), 'method' => 'code', 'uncertain' => 0,
            ];
        }

        return $values;
    }

    /** Reads "label: value" and "label | value" from a printed form. */
    private function form(Content $content, bool $scan): array
    {
        $values = [];
        $party = null;
        $next = null;
        foreach ($content->pages as $n => $page) {
            foreach (explode("\n", $page['text']) as $line) {
                $cells = array_map(trim(...), explode(' | ', $line));
                // The name of a party stands below its label.
                if ($next !== null && ! str_contains($line, ':')) {
                    $values[$next] ??= $cells[0];
                    if (! isset($cells[1]) || ! $this->label($cells[0], $scan)) {
                        $party = $next;
                        $next = null;
                    }
                }
                $joined = implode(' ', $cells);
                foreach ([...(count($cells) > 1 ? [$joined] : []), ...$cells] as $cell) {
                    // Chinese and Arabic forms can use a wide colon.
                    if (! preg_match('/^(.{1,70}?)\s*[:：]\s*(.+)$/u', $cell, $m)) {
                        $name = $this->label($cell, $scan);
                        if ($name === 'supplier' || $name === 'customer') {
                            $next = $party = $name;
                        }

                        continue;
                    }
                    $name = $this->label($m[1], $scan);
                    if ($name === null) {
                        continue;
                    }
                    if ($name === 'supplier' || $name === 'customer') {
                        $values[$name] ??= $m[2];
                        $party = $name;
                    } elseif ($name === 'tax') {
                        if ($party && preg_match('/[A-Z]{3}-?\d{3,5}-?[A-Z]{3}/', $m[2], $tax)) {
                            $values[$party.'_tax'] ??= $tax[0];
                        }
                    } elseif (in_array($name, ['date', 'due'], true)) {
                        $dates = $this->plausible(Text::dates($m[2]));
                        $dates && $values[$name] ??= end($dates);
                    } elseif ($name === 'period') {
                        $dates = $this->plausible(Text::dates($m[2]));
                        if (count($dates) >= 2) {
                            $values['service_from'] ??= $dates[0];
                            $values['service_to'] ??= end($dates);
                        }
                    } elseif ($name === 'order' || $name === 'note') {
                        // Characters such as the prefix "PO" can be misread in a scan, the digits are more reliable.
                        if (preg_match('/([\p{L}\d]{1,3})\s?[-–—]\s?(\d{4})\s?[-–—]\s?(\d{3,5})/u', Text::asciiDigits($m[2]), $id)) {
                            $prefix = $name === 'order' ? 'PO' : 'DN';
                            $values['uncertain'] = ($values['uncertain'] ?? false) || $id[1] !== $prefix;
                            $values[$name] ??= "$prefix-$id[2]-$id[3]";
                        }
                    } elseif ($name === 'number') {
                        $values['number'] ??= preg_replace('/\s+/', '', explode(' | ', $m[2])[0]);
                    }
                }
                if (count($cells) >= 2) {
                    $name = $this->label($cells[count($cells) - 2], $scan, ['subtotal', 'vat', 'total']) ?? $this->label($cells[0], $scan, ['subtotal', 'vat', 'total']);
                    $number = Text::number(end($cells));
                    if ($name && $number !== null && ! isset($values[$name])) {
                        $values[$name] = $number;
                        $values['totals_page'] = $n + 1;
                    }
                }
            }
        }

        return $values;
    }

    /** The meaning of a label, or null. Labels in two languages look like "វិក្កយបត្រ / Invoice". */
    private function label(string $text, bool $scan, ?array $only = null, string $group = 'labels'): ?string
    {
        $best = [$scan ? 0.72 : 0.93, null];
        $parts = [$text, ...preg_split('#\s*/\s*#u', $text)];
        if ($scan) {
            // The dash between two languages is often lost in a scan, so both scripts are also tried alone.
            $parts[] = preg_replace('/(?!\p{Latin})[\p{L}\p{M}]+/u', ' ', $text);
            $parts[] = preg_replace('/\p{Latin}+/u', ' ', $text);
        }
        foreach ($parts as $part) {
            $key = $this->key($part);
            if ($key === '' || mb_strlen($key) > 45) {
                continue;
            }
            foreach ($this->{$group} as $name => $words) {
                if ($only && ! in_array($name, $only, true)) {
                    continue;
                }
                foreach ($words as $word) {
                    $score = $key === $word ? 1.0 : (mb_strlen($word) >= 4 ? Text::similarity($key, $word) : 0.0);
                    if ($score > $best[0]) {
                        $best = [$score, $name];
                    }
                }
            }
        }

        return $best[1];
    }

    /** Like Text::key, but "№" and "N°" stay different from an empty text. */
    private function key(string $text): string
    {
        return Text::key(str_replace(['№', 'N°', 'N º', 'No.', '(VCR)', '%'], ['numero', 'numero', 'numero', 'numero', '', ''], $text));
    }

    /**
     * Reads the table of products by comparing the position of each cell with the column headings.
     *
     * @return list<array<string, mixed>>
     */
    private function table(Content $content, string $type, bool $scan): array
    {
        $lines = [];
        foreach ($content->pages as $n => $page) {
            $columns = null;
            $texts = [];
            $first = count($lines);
            foreach ($page['rows'] as $row) {
                $found = [];
                foreach ($row as $cell) {
                    $name = $this->label($cell['text'], $scan, null, 'columns');
                    if ($name) {
                        $found[] = [$name, $cell['left'], $cell['right']];

                        continue;
                    }
                    // Two narrow headings can be read as one cell in a scan.
                    $words = $scan ? explode(' ', $cell['text']) : [];
                    foreach (count($words) === 2 ? $words : [] as $i => $word) {
                        $name = $this->label($word, true, null, 'columns');
                        $half = ($cell['right'] - $cell['left']) / 2;
                        $name && $found[] = [$name, $cell['left'] + $i * $half, $cell['left'] + ($i + 1) * $half];
                    }
                }
                $names = array_column($found, 0);
                if (count(array_unique($names)) >= 3 || (count(array_unique($names)) >= 2 && in_array('price', $names, true) && in_array('description', $names, true))) {
                    $columns = $found;
                    $texts = [];

                    continue;
                }
                if (! $columns) {
                    continue;
                }
                // The totals below the table end it.
                if (count($row) >= 2 && $this->label($row[0]['text'], $scan, ['subtotal', 'vat', 'total'])) {
                    break;
                }
                $line = [];
                foreach ($row as $cell) {
                    $name = $this->column($cell, $columns);
                    $line[$name] = isset($line[$name]) ? ($name === 'description' ? $line[$name].' / '.$cell['text'] : $line[$name].' '.$cell['text']) : $cell['text'];
                }
                $middle = ($row[0]['top'] + $row[0]['bottom']) / 2;
                $numbers = array_filter(array_map(fn ($c) => Text::number($line[$c] ?? null), ['quantity' => 'quantity', 'price' => 'price', 'amount' => 'amount', 'ordered' => 'ordered', 'delivered' => 'delivered']), fn ($v) => $v !== null);
                if (! $numbers) {
                    if (count($row) === 1 && isset($line['description'])) {
                        $texts[] = [$middle, $line['description']];
                    } elseif (count($row) > 2 && ! $scan) {
                        break;
                    }

                    continue;
                }
                if (! isset($line['description']) && count($numbers) < 2) {
                    continue;
                }
                $delivered = $type === 'delivery_note' ? ($numbers['delivered'] ?? null) : ($numbers['quantity'] ?? null);
                $lines[] = [
                    'page' => $n + 1, 'position' => count($lines) + 1, 'description' => $line['description'] ?? '', 'unit' => isset($line['unit']) ? mb_substr($line['unit'], 0, 40) : null,
                    'quantity_ordered' => $numbers['ordered'] ?? null, 'quantity' => $delivered, 'unit_price' => $numbers['price'] ?? null, 'amount' => $numbers['amount'] ?? null,
                    'method' => $scan ? 'ocr' : 'code', 'uncertain' => 0, 'middle' => $middle,
                ];
            }
            // A description can take several lines; its other parts belong to the nearest row with numbers.
            foreach ($texts as [$middle, $text]) {
                $nearest = null;
                for ($i = $first; $i < count($lines); $i++) {
                    if ($nearest === null || abs($lines[$i]['middle'] - $middle) < abs($lines[$nearest]['middle'] - $middle)) {
                        $nearest = $i;
                    }
                }
                if ($nearest !== null && abs($lines[$nearest]['middle'] - $middle) < 25) {
                    $before = $middle < $lines[$nearest]['middle'];
                    $parts = array_filter($before ? [$text, $lines[$nearest]['description']] : [$lines[$nearest]['description'], $text]);
                    $lines[$nearest]['description'] = implode(' / ', $parts);
                }
            }
        }

        return array_map(function ($line) {
            unset($line['middle']);
            $line['description'] = mb_substr($line['description'], 0, 300);
            $line['uncertain'] = (int) ($line['uncertain'] || $line['description'] === '');

            return $line;
        }, $lines);
    }

    private function column(array $cell, array $columns): string
    {
        $best = [INF, 'description'];
        foreach ($columns as [$name, $left, $right]) {
            // Numbers are aligned to one edge of their heading, so the smallest distance of an edge decides.
            $overlap = min($cell['right'], $right) - max($cell['left'], $left);
            $distance = $overlap > 0 ? -$overlap : min(abs($cell['left'] - $left), abs($cell['right'] - $right));
            if ($distance < $best[0]) {
                $best = [$distance, $name];
            }
        }

        return $best[1];
    }

    /** A misread digit usually breaks the arithmetic. This marks values as uncertain; it never corrects them. */
    private function checkArithmetic(array &$lines, array &$totals, float $confidence, string $type): void
    {
        $sum = 0.0;
        foreach ($lines as &$line) {
            $fits = $type === 'delivery_note'
                ? $line['quantity'] !== null && $confidence >= 85
                : isset($line['quantity'], $line['unit_price'], $line['amount']) && abs($line['quantity'] * $line['unit_price'] - $line['amount']) < 0.02;
            $line['uncertain'] = (int) (! $fits || $line['uncertain']);
            $sum += $line['amount'] ?? 0;
        }
        unset($line);
        if ($type !== 'delivery_note') {
            $fits = isset($totals['subtotal'], $totals['vat'], $totals['total']) && abs($totals['subtotal'] - $sum) < 0.02 && abs($totals['subtotal'] + $totals['vat'] - $totals['total']) < 0.02;
            $totals['uncertain'] = (int) ($totals['uncertain'] || ! $fits);
        }
    }

    /** Validity period, version and date of contracts, price lists, rules and laws. */
    private function validity(string $text, string $type): array
    {
        $result = ['valid_from' => null, 'valid_to' => null, 'version' => null, 'doc_date' => null];
        // Sentences and lines about the period of validity
        $parts = preg_split('/\n|(?<=[.。។።])\s+(?=\D)/u', $text);
        foreach ($parts as $part) {
            $dates = Text::dates($part);
            $labelled = $type === 'price_list' && $this->label(trim(explode('|', $part)[0], " :\t"), false, ['valid_from']);
            if ($dates && ($labelled || preg_match($this->forms['validity'], $part))) {
                $result['valid_from'] = $dates[0];
                $result['valid_to'] = isset($dates[1]) && $dates[1] > $dates[0] ? $dates[1] : null;
                break;
            }
        }
        if (preg_match($this->forms['version'], Text::asciiDigits($text), $m)) {
            $result['version'] = rtrim($m[1], '.');
        }
        // The date of signature stands at the end.
        $dates = Text::dates($text);
        $result['doc_date'] = $type === 'contract' && $dates ? end($dates) : $result['valid_from'];
        if ($type === 'contract' && in_array($result['doc_date'], [$result['valid_from'], $result['valid_to']], true)) {
            $result['doc_date'] = null;
        }

        return $result;
    }

    /** The employee in an employment contract. The representative of the company signs too, so the beginning counts. */
    private function contractEmployee(string $text): ?int
    {
        return $this->catalog->employeeIn(mb_substr($text, 0, 450));
    }

    /** Leaves out dates of other calendars that were misread as the common one. */
    private function plausible(array $dates): array
    {
        return array_values(array_filter($dates, fn ($d) => $d >= '2019-01-01' && $d < '2100'));
    }
}
