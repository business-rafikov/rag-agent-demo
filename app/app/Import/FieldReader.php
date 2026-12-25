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
        $scan = $content->ocrConfidence !== null;
        $method = $scan ? ReadMethod::Ocr : ReadMethod::Code;
        $form = $type->isForm();
        $values =
            $type === DocumentType::ElectronicInvoice
                ? $this->electronic($content->fields)
                : ($form
                    ? new FormValues($this->labels, $scan)->read($content)
                    : []);
        $firstLine = trim(explode("\n", $text)[0]);

        $document = [
            'title' => mb_substr($content->title ?? $firstLine, 0, config('demo.lengths.title')),
            'doc_number' => $values['number'] ?? null,
            'doc_date' => $values['date'] ?? null,
            'valid_from' => null,
            'valid_to' => null,
            'version' => null,
            'is_draft' => 0,
            'supplier_id' => null,
            'property_id' => $this->catalog->propertyIn($text),
            'employee_id' => null,
        ];
        $parties = $lines = [];
        $totals = null;

        if ($form) {
            foreach ([PartyRole::Supplier, PartyRole::Customer] as $role) {
                if (!empty($values[$role->value])) {
                    $parties[] = [
                        'page' => 1,
                        'role' => $role,
                        'name' => mb_substr($values[$role->value], 0, config('demo.lengths.party')),
                        'tax_number' => $values[$role->value . '_tax'] ?? null,
                        'method' => $method,
                        'uncertain' => (int) $scan,
                    ];
                }
            }
            $document['supplier_id'] =
                $this->catalog->supplier($values['supplier'] ?? null, $values['supplier_tax'] ?? null) ??
                $this->catalog->supplierIn($text);
            $lines =
                $type === DocumentType::ElectronicInvoice
                    ? $values['lines']
                    : new ProductTable($this->labels, $type, $scan)->read($content);
            $totals = array_intersect_key(
                $values,
                array_flip([...array_column(FormLabel::totals(), 'value'), 'service_from', 'service_to']),
            ) + [
                'page' => $values['totals_page'] ?? 1,
                'order_number' => $values['order'] ?? null,
                'delivery_note_number' => $values['note'] ?? null,
                'method' => $method,
                'uncertain' => (int) ($values['uncertain'] ?? false),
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
                if (!empty($content->fields[$role->value])) {
                    $parties[] = [
                        'page' => 1,
                        'role' => $role,
                        'name' => $content->fields[$role->value],
                        'tax_number' => null,
                        'method' => ReadMethod::Code,
                        'uncertain' => 0,
                    ];
                }
            }
        } else {
            $document = array_merge($document, $this->validity($text, $type));
            $document['supplier_id'] = $type->agreesPrices() ? $this->catalog->supplierIn($text) : null;
            if ($type === DocumentType::Contract) {
                $document['employee_id'] = $document['supplier_id'] ? null : $this->contractEmployee($text);
                $document['is_draft'] =
                    (int) (preg_match(config('forms.draft'), $firstLine) || preg_match('/draft/i', basename($path)));
                if (preg_match('/\b[A-Z]{1,3}-\d{4}-\d{2,4}\b/', $text, $m)) {
                    $document['doc_number'] = $m[0];
                }
            }
            $lines = $type->agreesPrices() ? new ProductTable($this->labels, $type, $scan)->read($content) : [];
        }

        return compact('document', 'parties', 'lines', 'totals');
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
                'description' => mb_substr($line['description'] ?? '', 0, config('demo.lengths.description')),
                'unit' => $line['unit'] ?? null,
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
        $parts = preg_split('/\n|(?<=[' . Language::sentenceEnds() . '])\s+(?=\D)/u', $text);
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
