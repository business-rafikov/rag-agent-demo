<?php

declare(strict_types=1);

namespace App\Import;

use App\Enums\DocumentType;
use App\Enums\FormLabel;
use App\Enums\PartyRole;
use App\Enums\ReadMethod;
use App\Languages\Language;
use App\Support\Text;

/**
 * Finds dates, parties, products, prices and totals. Only code is used, no AI.
 * Values are stored as they are written, even if they look wrong. Doubtful readings are marked as uncertain.
 */
final class FieldReader
{
    private Labels $labels;

    public function __construct(private Catalog $catalog)
    {
        $this->labels = new Labels();
    }

    /** @return array{document: array, parties: list<array>, lines: list<array>, totals: ?array} */
    public function read(Content $content, DocumentType $type, string $path): array
    {
        $text = $content->text();
        $firstLine = trim(explode("\n", $text)[0]);
        $found = match (true) {
            $type->isForm() => $this->form($content, $type),
            $type === DocumentType::Email => $this->email($content),
            default => $this->agreement($content, $type, $firstLine, $path),
        };
        $document = $found['document'] + [
            'title' => mb_substr($content->title ?? $firstLine, 0, config('demo.lengths.title')),
            'doc_number' => null,
            'doc_date' => null,
            'valid_from' => null,
            'valid_to' => null,
            'version' => null,
            'is_draft' => 0,
            'supplier_id' => null,
            'property_id' => $this->catalog->propertyIn($text),
            'employee_id' => null,
        ];
        foreach (['doc_number' => 'number', 'version' => 'version'] as $field => $length) {
            $document[$field] = $this->cut($document[$field], $length);
        }

        return ['document' => $document] + $found + ['parties' => [], 'lines' => [], 'totals' => null];
    }

    /** Invoices and delivery notes. */
    private function form(Content $content, DocumentType $type): array
    {
        $scan = $content->ocrConfidence !== null;
        $isElectronic = $type === DocumentType::ElectronicInvoice;
        $values = $isElectronic
            ? $this->electronic($content->fields)
            : new FormValues($this->labels, $scan)->read($content);
        $lines = $isElectronic
            ? $values['lines']
            : new ProductTable($this->labels, $type, $scan)->read($content);
        $names = [...array_column(FormLabel::totals(), 'value'), 'service_from', 'service_to'];
        $totals = array_intersect_key($values, array_flip($names)) + [
            'page' => $values['totals_page'] ?? 1,
            'order_number' => $this->cut($values['order'] ?? null, 'number'),
            'delivery_note_number' => $this->cut($values['note'] ?? null, 'number'),
            'method' => $scan ? ReadMethod::Ocr : ReadMethod::Code,
            'uncertain' => (int) ($values['uncertain'] ?? false),
        ];
        if ($scan) {
            $this->checkArithmetic($lines, $totals, $content->ocrConfidence, $type);
        }
        $parties = array_map(
            fn(PartyRole $role) => $this->party(
                $role,
                $values[$role->value] ?? null,
                $values[$role->value . '_tax'] ?? null,
                $scan,
            ),
            [PartyRole::Supplier, PartyRole::Customer],
        );

        return [
            'document' => [
                'doc_number' => $values['number'] ?? null,
                'doc_date' => $values['date'] ?? null,
                'supplier_id' =>
                    $this->catalog->supplier($values['supplier'] ?? null, $values['supplier_tax'] ?? null) ??
                    $this->catalog->supplierIn($content->text()),
            ],
            'parties' => array_values(array_filter($parties)),
            'lines' => $lines,
            'totals' => $totals,
        ];
    }

    private function email(Content $content): array
    {
        $parties = array_map(
            fn(PartyRole $role) => $this->party($role, $content->fields[$role->value] ?? null),
            [PartyRole::From, PartyRole::To],
        );

        return [
            'document' => [
                'doc_date' => $content->fields['date'] ?? null,
                'supplier_id' => $this->catalog->supplierIn($content->text()),
                'employee_id' => $this->catalog->employeeIn($content->text()),
            ],
            'parties' => array_values(array_filter($parties)),
        ];
    }

    /** Contracts, price lists, company rules and laws. */
    private function agreement(Content $content, DocumentType $type, string $firstLine, string $path): array
    {
        $text = $content->text();
        $document = $this->validity($text, $type);
        $document['supplier_id'] = $type->agreesPrices() ? $this->catalog->supplierIn($text) : null;
        if ($type === DocumentType::Contract) {
            $document['employee_id'] = $document['supplier_id'] ? null : $this->contractEmployee($text);
            $document['is_draft'] = (int) (preg_match(config('forms.draft'), $firstLine)
                || preg_match(config('forms.draft_file'), basename($path)));
            $document['doc_number'] = preg_match(config('company.contract_number'), $text, $m) ? $m[0] : null;
        }
        $scan = $content->ocrConfidence !== null;

        return [
            'document' => $document,
            'lines' => $type->agreesPrices() ? new ProductTable($this->labels, $type, $scan)->read($content) : [],
        ];
    }

    /** @return array<string, mixed>|null a row for docs.doc_parties */
    private function party(PartyRole $role, ?string $name, ?string $tax = null, bool $scan = false): ?array
    {
        return $name
            ? [
                'page' => 1,
                'role' => $role,
                'name' => $this->cut($name, 'party'),
                'tax_number' => $this->cut($tax, 'tax_number'),
                'method' => $scan ? ReadMethod::Ocr : ReadMethod::Code,
                'uncertain' => (int) $scan,
            ]
            : null;
    }

    /** Files can contain texts that are longer than their column in the database. */
    private function cut(?string $value, string $length): ?string
    {
        return $value === null ? null : mb_substr($value, 0, config("demo.lengths.$length"));
    }

    /** @param array<string, mixed> $fields */
    private function electronic(array $fields): array
    {
        $values = $fields;
        foreach (['date', 'due', 'service_from', 'service_to'] as $name) {
            $value = $fields[$name] ?? '';
            $values[$name] = preg_match('/^\d{8}$/', $value)
                ? substr($value, 0, 4) . '-' . substr($value, 4, 2) . '-' . substr($value, 6)
                : Text::dates($value)[0] ?? null;
        }
        foreach (array_column(FormLabel::totals(), 'value') as $name) {
            $values[$name] = Text::number($fields[$name] ?? null);
        }
        $values['lines'] = [];
        foreach ($fields['lines'] as $i => $line) {
            $values['lines'][] = [
                'page' => 1,
                'position' => $i + 1,
                'description' => $this->cut($line['description'] ?? '', 'description'),
                'unit' => $this->cut($line['unit'] ?? null, 'unit'),
                'quantity_ordered' => null,
                'quantity' => Text::number($line['quantity'] ?? null),
                'unit_price' => Text::number($line['unit_price'] ?? null),
                'amount' => Text::number($line['amount'] ?? null),
                'method' => ReadMethod::Code,
                'uncertain' => 0,
            ];
        }

        return $values;
    }

    /** A misread digit usually breaks the arithmetic. This marks values as uncertain; it never corrects them. */
    private function checkArithmetic(array &$lines, array &$totals, float $confidence, DocumentType $type): void
    {
        $rounding = config('reading.rounding');
        $sum = 0.0;
        foreach ($lines as &$line) {
            $fits =
                $type === DocumentType::DeliveryNote
                    ? $line['quantity'] !== null && $confidence >= config('reading.certain_from')
                    : isset($line['quantity'], $line['unit_price'], $line['amount'])
                        && abs($line['quantity'] * $line['unit_price'] - $line['amount']) < $rounding;
            $line['uncertain'] = (int) (!$fits || $line['uncertain']);
            $sum += $line['amount'] ?? 0;
        }
        unset($line);
        if ($type !== DocumentType::DeliveryNote) {
            $fits =
                isset($totals['subtotal'], $totals['vat'], $totals['total'])
                && abs($totals['subtotal'] - $sum) < $rounding
                && abs($totals['subtotal'] + $totals['vat'] - $totals['total']) < $rounding;
            $totals['uncertain'] = (int) ($totals['uncertain'] || !$fits);
        }
    }

    /** Validity period, version and date of contracts, price lists, rules and laws. */
    private function validity(string $text, DocumentType $type): array
    {
        $result = ['valid_from' => null, 'valid_to' => null, 'version' => null, 'doc_date' => null];
        // Sentences and lines about the period of validity
        $parts = preg_split('/\n|(?<=[' . Language::sentenceEnds() . '])\s+(?=[^\d(])/u', $text);
        foreach ($parts as $part) {
            $dates = Text::dates($part);
            $labelled =
                $type === DocumentType::PriceList
                && $this->labels->label(trim(explode('|', $part)[0], " :\t"), false, [FormLabel::ValidFrom]);
            if ($dates && ($labelled || preg_match(config('forms.validity'), $part))) {
                $result['valid_from'] = $dates[0];
                $result['valid_to'] = isset($dates[1]) && $dates[1] > $dates[0] ? $dates[1] : null;
                break;
            }
        }
        if (preg_match(config('forms.version'), Text::asciiDigits($text), $m)) {
            $result['version'] = rtrim($m[1], '.');
        }
        // The date of signature stands at the end.
        $dates = Text::dates($text);
        $result['doc_date'] = $type === DocumentType::Contract && $dates ? end($dates) : $result['valid_from'];
        if (
            $type === DocumentType::Contract
            && in_array($result['doc_date'], [$result['valid_from'], $result['valid_to']], true)
        ) {
            $result['doc_date'] = null;
        }

        return $result;
    }

    /** The employee in an employment contract. The representative of the company signs too, so the beginning counts. */
    private function contractEmployee(string $text): ?int
    {
        return $this->catalog->employeeIn(mb_substr($text, 0, config('reading.contract_beginning')));
    }
}
