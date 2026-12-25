<?php

namespace App\Import;

use App\Enums\DocumentType;
use App\Enums\FormLabel;
use App\Enums\PartyRole;
use App\Enums\ReadMethod;
use App\Enums\TableColumn;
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
        $this->forms = config('forms');
        foreach (['labels', 'columns'] as $group) {
            foreach ($this->forms[$group] as $name => $words) {
                $this->{$group}[$name] = array_map($this->key(...), $words);
            }
        }
    }

    /** @return array{document: array, parties: list<array>, lines: list<array>, totals: ?array} */
    public function read(Content $content, DocumentType $type, string $path): array
    {
        $text = $content->text();
        $scan = $content->ocrConfidence !== null;
        $method = $scan ? ReadMethod::Ocr : ReadMethod::Code;
        $form = $type->isForm();
        $values = $type === DocumentType::ElectronicInvoice ? $this->electronic($content->fields) : ($form ? $this->form($content, $scan) : []);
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
            foreach ([PartyRole::Supplier, PartyRole::Customer] as $role) {
                if (! empty($values[$role->value])) {
                    $parties[] = ['page' => 1, 'role' => $role, 'name' => mb_substr($values[$role->value], 0, 200), 'tax_number' => $values[$role->value.'_tax'] ?? null, 'method' => $method, 'uncertain' => (int) $scan];
                }
            }
            $document['supplier_id'] = $this->catalog->supplier($values['supplier'] ?? null, $values['supplier_tax'] ?? null) ?? $this->catalog->supplierIn($text);
            $lines = $type === DocumentType::ElectronicInvoice ? $values['lines'] : $this->table($content, $type, $scan);
            $totals = array_intersect_key($values, array_flip([...array_column(FormLabel::totals(), 'value'), 'service_from', 'service_to'])) + [
                'page' => $values['totals_page'] ?? 1, 'order_number' => $values['order'] ?? null, 'delivery_note_number' => $values['note'] ?? null, 'method' => $method, 'uncertain' => (int) ($values['uncertain'] ?? false),
            ];
            if ($scan) {
                $this->checkArithmetic($lines, $totals, $content->ocrConfidence, $type);
            }
        } elseif ($type === DocumentType::Email) {
            $document['doc_date'] = $content->fields['date'] ?? null;
            $document['supplier_id'] = $this->catalog->supplierIn($text);
            // The signature and greeting name office staff, so only the text between them counts.
            $document['employee_id'] = $this->catalog->employeeIn($text);
            foreach ([PartyRole::From, PartyRole::To] as $role) {
                if (! empty($content->fields[$role->value])) {
                    $parties[] = ['page' => 1, 'role' => $role, 'name' => $content->fields[$role->value], 'tax_number' => null, 'method' => ReadMethod::Code, 'uncertain' => 0];
                }
            }
        } else {
            $document = array_merge($document, $this->validity($text, $type));
            $document['supplier_id'] = $type->agreesPrices() ? $this->catalog->supplierIn($text) : null;
            if ($type === DocumentType::Contract) {
                $document['employee_id'] = $document['supplier_id'] ? null : $this->contractEmployee($text);
                $document['is_draft'] = (int) (preg_match($this->forms['draft'], $firstLine) || preg_match('/draft/i', basename($path)));
                if (preg_match('/\b[A-Z]{1,3}-\d{4}-\d{2,4}\b/', $text, $m)) {
                    $document['doc_number'] = $m[0];
                }
            }
            $lines = $type->agreesPrices() ? $this->table($content, $type, $scan) : [];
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
        foreach (array_column(FormLabel::totals(), 'value') as $name) {
            $values[$name] = Text::number($fields[$name] ?? null);
        }
        $values['lines'] = [];
        foreach ($fields['lines'] as $i => $line) {
            $values['lines'][] = [
                'page' => 1, 'position' => $i + 1, 'description' => mb_substr($line['description'] ?? '', 0, 300), 'unit' => $line['unit'] ?? null, 'quantity_ordered' => null,
                'quantity' => Text::number($line['quantity'] ?? null), 'unit_price' => Text::number($line['unit_price'] ?? null), 'amount' => Text::number($line['amount'] ?? null), 'method' => ReadMethod::Code, 'uncertain' => 0,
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
                        if ($name?->isParty()) {
                            $next = $party = $name->value;
                        }

                        continue;
                    }
                    $name = $this->label($m[1], $scan);
                    if ($name === null) {
                        continue;
                    }
                    if ($name->isParty()) {
                        $values[$name->value] ??= $m[2];
                        $party = $name->value;
                    } elseif ($name === FormLabel::Tax) {
                        if ($party && preg_match('/[A-Z]{3}-?\d{3,5}-?[A-Z]{3}/', $m[2], $tax)) {
                            $values[$party.'_tax'] ??= $tax[0];
                        }
                    } elseif ($name === FormLabel::Date || $name === FormLabel::Due) {
                        $dates = $this->plausible(Text::dates($m[2]));
                        $dates && $values[$name->value] ??= end($dates);
                    } elseif ($name === FormLabel::Period) {
                        $dates = $this->plausible(Text::dates($m[2]));
                        if (count($dates) >= 2) {
                            $values['service_from'] ??= $dates[0];
                            $values['service_to'] ??= end($dates);
                        }
                    } elseif ($name === FormLabel::Order || $name === FormLabel::Note) {
                        // Characters such as the prefix "PO" can be misread in a scan, the digits are more reliable.
                        if (preg_match('/([\p{L}\d]{1,3})\s?[-–—]\s?(\d{4})\s?[-–—]\s?(\d{3,5})/u', Text::asciiDigits($m[2]), $id)) {
                            $prefix = config('company.number_prefixes')[$name->value];
                            $values['uncertain'] = ($values['uncertain'] ?? false) || $id[1] !== $prefix;
                            $values[$name->value] ??= "$prefix-$id[2]-$id[3]";
                        }
                    } elseif ($name === FormLabel::Number) {
                        $values['number'] ??= preg_replace('/\s+/', '', explode(' | ', $m[2])[0]);
                    }
                }
                if (count($cells) >= 2) {
                    $name = $this->label($cells[count($cells) - 2], $scan, FormLabel::totals()) ?? $this->label($cells[0], $scan, FormLabel::totals());
                    $number = Text::number(end($cells));
                    if ($name && $number !== null && ! isset($values[$name->value])) {
                        $values[$name->value] = $number;
                        $values['totals_page'] = $n + 1;
                    }
                }
            }
        }

        return $values;
    }

    /** @param list<FormLabel>|null $only */
    private function label(string $text, bool $scan, ?array $only = null): ?FormLabel
    {
        $words = $only ? array_intersect_key($this->labels, array_flip(array_column($only, 'value'))) : $this->labels;

        return FormLabel::tryFrom((string) $this->meaning($text, $scan, $words));
    }

    private function heading(string $text, bool $scan): ?TableColumn
    {
        return TableColumn::tryFrom((string) $this->meaning($text, $scan, $this->columns));
    }

    /**
     * The name of the group with the most similar word, or null. Labels in two languages look like "វិក្កយបត្រ / Invoice".
     *
     * @param  array<string, list<string>>  $groups
     */
    private function meaning(string $text, bool $scan, array $groups): ?string
    {
        $best = [config($scan ? 'reading.similarity.label_in_scan' : 'reading.similarity.label'), null];
        $parts = [$text, ...preg_split('#\s*/\s*#u', $text)];
        if ($scan) {
            // The dash between two languages is often lost in a scan, so both scripts are also tried alone.
            $parts[] = preg_replace('/(?!\p{Latin})[\p{L}\p{M}]+/u', ' ', $text);
            $parts[] = preg_replace('/\p{Latin}+/u', ' ', $text);
        }
        $compareFrom = config('reading.label.compare_from');
        foreach ($parts as $part) {
            $key = $this->key($part);
            if ($key === '' || mb_strlen($key) > config('reading.label.max')) {
                continue;
            }
            foreach ($groups as $name => $words) {
                foreach ($words as $word) {
                    $score = $key === $word ? 1.0 : (mb_strlen($word) >= $compareFrom ? Text::similarity($key, $word) : 0.0);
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
        return Text::key(str_replace(['№', 'N°', 'N º', 'No.', '('.config('company.currency').')', '%'], ['numero', 'numero', 'numero', 'numero', '', ''], $text));
    }

    /**
     * Reads the table of products by comparing the position of each cell with the column headings.
     *
     * @return list<array<string, mixed>>
     */
    private function table(Content $content, DocumentType $type, bool $scan): array
    {
        $lines = [];
        foreach ($content->pages as $n => $page) {
            $columns = null;
            $texts = [];
            $first = count($lines);
            foreach ($page['rows'] as $row) {
                $found = [];
                foreach ($row as $cell) {
                    $name = $this->heading($cell['text'], $scan);
                    if ($name) {
                        $found[] = [$name, $cell['left'], $cell['right']];

                        continue;
                    }
                    // Two narrow headings can be read as one cell in a scan.
                    $words = $scan ? explode(' ', $cell['text']) : [];
                    foreach (count($words) === 2 ? $words : [] as $i => $word) {
                        $name = $this->heading($word, true);
                        $half = ($cell['right'] - $cell['left']) / 2;
                        $name && $found[] = [$name, $cell['left'] + $i * $half, $cell['left'] + ($i + 1) * $half];
                    }
                }
                $names = array_map(fn ($f) => $f[0]->value, $found);
                if (count(array_unique($names)) >= 3 || (count(array_unique($names)) >= 2 && ! array_diff([TableColumn::Price->value, TableColumn::Description->value], $names))) {
                    $columns = $found;
                    $texts = [];

                    continue;
                }
                if (! $columns) {
                    continue;
                }
                // The totals below the table end it.
                if (count($row) >= 2 && $this->label($row[0]['text'], $scan, FormLabel::totals())) {
                    break;
                }
                $line = [];
                foreach ($row as $cell) {
                    $name = $this->column($cell, $columns);
                    $line[$name->value] = isset($line[$name->value]) ? ($name === TableColumn::Description ? $line[$name->value].' / '.$cell['text'] : $line[$name->value].' '.$cell['text']) : $cell['text'];
                }
                $middle = ($row[0]['top'] + $row[0]['bottom']) / 2;
                $numbers = [];
                foreach (TableColumn::numbers() as $column) {
                    $numbers[$column->value] = Text::number($line[$column->value] ?? null);
                }
                $numbers = array_filter($numbers, fn ($v) => $v !== null);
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
                $delivered = $type === DocumentType::DeliveryNote ? ($numbers['delivered'] ?? null) : ($numbers['quantity'] ?? null);
                $lines[] = [
                    'page' => $n + 1, 'position' => count($lines) + 1, 'description' => $line['description'] ?? '', 'unit' => isset($line['unit']) ? mb_substr($line['unit'], 0, 40) : null,
                    'quantity_ordered' => $numbers['ordered'] ?? null, 'quantity' => $delivered, 'unit_price' => $numbers['price'] ?? null, 'amount' => $numbers['amount'] ?? null,
                    'method' => $scan ? ReadMethod::Ocr : ReadMethod::Code, 'uncertain' => 0, 'middle' => $middle,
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
                if ($nearest !== null && abs($lines[$nearest]['middle'] - $middle) < config('reading.line_distance')) {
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

    private function column(array $cell, array $columns): TableColumn
    {
        $best = [INF, TableColumn::Description];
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
    private function checkArithmetic(array &$lines, array &$totals, float $confidence, DocumentType $type): void
    {
        $rounding = config('reading.rounding');
        $sum = 0.0;
        foreach ($lines as &$line) {
            $fits = $type === DocumentType::DeliveryNote
                ? $line['quantity'] !== null && $confidence >= config('reading.certain_from')
                : isset($line['quantity'], $line['unit_price'], $line['amount']) && abs($line['quantity'] * $line['unit_price'] - $line['amount']) < $rounding;
            $line['uncertain'] = (int) (! $fits || $line['uncertain']);
            $sum += $line['amount'] ?? 0;
        }
        unset($line);
        if ($type !== DocumentType::DeliveryNote) {
            $fits = isset($totals['subtotal'], $totals['vat'], $totals['total']) && abs($totals['subtotal'] - $sum) < $rounding && abs($totals['subtotal'] + $totals['vat'] - $totals['total']) < $rounding;
            $totals['uncertain'] = (int) ($totals['uncertain'] || ! $fits);
        }
    }

    /** Validity period, version and date of contracts, price lists, rules and laws. */
    private function validity(string $text, DocumentType $type): array
    {
        $result = ['valid_from' => null, 'valid_to' => null, 'version' => null, 'doc_date' => null];
        // Sentences and lines about the period of validity
        $parts = preg_split('/\n|(?<=[.。។።])\s+(?=\D)/u', $text);
        foreach ($parts as $part) {
            $dates = Text::dates($part);
            $labelled = $type === DocumentType::PriceList && $this->label(trim(explode('|', $part)[0], " :\t"), false, [FormLabel::ValidFrom]);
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
        $result['doc_date'] = $type === DocumentType::Contract && $dates ? end($dates) : $result['valid_from'];
        if ($type === DocumentType::Contract && in_array($result['doc_date'], [$result['valid_from'], $result['valid_to']], true)) {
            $result['doc_date'] = null;
        }

        return $result;
    }

    /** The employee in an employment contract. The representative of the company signs too, so the beginning counts. */
    private function contractEmployee(string $text): ?int
    {
        return $this->catalog->employeeIn(mb_substr($text, 0, config('reading.contract_beginning')));
    }

    /** Leaves out dates of other calendars that were misread as the common one. */
    private function plausible(array $dates): array
    {
        return array_values(array_filter($dates, fn ($d) => $d >= config('company.earliest_date') && $d <= config('company.latest_date')));
    }
}
