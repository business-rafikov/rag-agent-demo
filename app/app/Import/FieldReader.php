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
        $text = $content->getText();
        $firstLine = trim(explode("\n", $text)[0]);
        $found = match (true) {
            $type->isForm() => $this->readForm($content, $type),
            $type === DocumentType::Email => $this->readEmail($content),
            default => $this->readAgreement($content, $type, $firstLine, $path),
        };
        $document = $found['document'] + [
            'title' => mb_substr($content->title ?? $firstLine, 0, config('storage.lengths.title')),
            'doc_number' => null,
            'doc_date' => null,
            'valid_from' => null,
            'valid_to' => null,
            'version' => null,
            'is_draft' => 0,
            'supplier_id' => null,
            'property_id' => $this->catalog->findPropertyIn($text),
            'employee_id' => null,
        ];
        foreach (['doc_number' => 'number', 'version' => 'version'] as $field => $length) {
            $document[$field] = $this->cut($document[$field], $length);
        }

        return ['document' => $document] + $found + ['parties' => [], 'lines' => [], 'totals' => null];
    }

    /** Invoices and delivery notes. */
    private function readForm(Content $content, DocumentType $type): array
    {
        $isScan = $content->ocrConfidence !== null;
        $isElectronic = $type === DocumentType::ElectronicInvoice;
        $values = $isElectronic
            ? $this->readElectronic($content->fields)
            : new FormValues($this->labels, $isScan)->read($content);
        $lines = $isElectronic
            ? $values['lines']
            : new ProductTable($this->labels, $type, $isScan)->read($content);
        $names = [...array_column(FormLabel::getTotals(), 'value'), 'service_from', 'service_to'];
        $totals = array_intersect_key($values, array_flip($names)) + [
            'page' => $values['totals_page'] ?? 1,
            'order_number' => $this->cut($values['order'] ?? null, 'number'),
            'delivery_note_number' => $this->cut($values['note'] ?? null, 'number'),
            'method' => $isScan ? ReadMethod::Ocr : ReadMethod::Code,
            'is_uncertain' => (int) ($values['is_uncertain'] ?? false),
        ];
        if ($isScan) {
            $this->checkArithmetic($lines, $totals, $content->ocrConfidence, $type);
        }
        $parties = array_map(
            fn(PartyRole $role) => $this->createParty(
                $role,
                $values[$role->value] ?? null,
                $values[$role->value . '_tax'] ?? null,
                $isScan,
            ),
            [PartyRole::Supplier, PartyRole::Customer],
        );

        return [
            'document' => [
                'doc_number' => $values['number'] ?? null,
                'doc_date' => $values['date'] ?? null,
                'supplier_id' =>
                    $this->catalog->findSupplier($values['supplier'] ?? null, $values['supplier_tax'] ?? null) ??
                    $this->catalog->findSupplierIn($content->getText()),
            ],
            'parties' => array_values(array_filter($parties)),
            'lines' => $lines,
            'totals' => $totals,
        ];
    }

    private function readEmail(Content $content): array
    {
        $parties = array_map(
            fn(PartyRole $role) => $this->createParty($role, $content->fields[$role->value] ?? null),
            [PartyRole::From, PartyRole::To],
        );

        return [
            'document' => [
                'doc_date' => $content->fields['date'] ?? null,
                'supplier_id' => $this->catalog->findSupplierIn($content->getText()),
                'employee_id' => $this->catalog->findEmployeeIn($content->getText()),
            ],
            'parties' => array_values(array_filter($parties)),
        ];
    }

    /** Contracts, price lists, company rules and laws. */
    private function readAgreement(Content $content, DocumentType $type, string $firstLine, string $path): array
    {
        $text = $content->getText();
        $document = $this->findValidity($text, $type);
        $document['supplier_id'] = $type->agreesPrices() ? $this->catalog->findSupplierIn($text) : null;
        if ($type === DocumentType::Contract) {
            $document['employee_id'] = $document['supplier_id'] ? null : $this->findContractEmployee($text);
            $document['is_draft'] = (int) (preg_match(Language::getFormPattern('draft'), $firstLine)
                || preg_match(config('forms.draft_file'), basename($path)));
            $document['doc_number'] = preg_match(config('company.contract_number'), $text, $m) ? $m[0] : null;
        }
        $isScan = $content->ocrConfidence !== null;

        return [
            'document' => $document,
            'lines' => $type->agreesPrices() ? new ProductTable($this->labels, $type, $isScan)->read($content) : [],
        ];
    }

    /** @return array<string, mixed>|null a row for docs.doc_parties */
    private function createParty(PartyRole $role, ?string $name, ?string $tax = null, bool $isScan = false): ?array
    {
        return $name
            ? [
                'page' => 1,
                'role' => $role,
                'name' => $this->cut($name, 'party'),
                'tax_number' => $this->cut($tax, 'tax_number'),
                'method' => $isScan ? ReadMethod::Ocr : ReadMethod::Code,
                'is_uncertain' => (int) $isScan,
            ]
            : null;
    }

    /** Files can contain texts that are longer than their column in the database. */
    private function cut(?string $value, string $length): ?string
    {
        return $value === null ? null : mb_substr($value, 0, config("storage.lengths.$length"));
    }

    /** @param array<string, mixed> $fields */
    private function readElectronic(array $fields): array
    {
        $values = $fields;
        foreach (['date', 'due', 'service_from', 'service_to'] as $name) {
            $value = $fields[$name] ?? '';
            $values[$name] = preg_match('/^\d{8}$/', $value)
                ? substr($value, 0, 4) . '-' . substr($value, 4, 2) . '-' . substr($value, 6)
                : Text::findDates($value)[0] ?? null;
        }
        foreach (array_column(FormLabel::getTotals(), 'value') as $name) {
            $values[$name] = Text::parseNumber($fields[$name] ?? null);
        }
        $values['lines'] = [];
        foreach ($fields['lines'] as $i => $line) {
            $values['lines'][] = [
                'page' => 1,
                'position' => $i + 1,
                'description' => $this->cut($line['description'] ?? '', 'description'),
                'unit' => $this->cut($line['unit'] ?? null, 'unit'),
                'quantity_ordered' => null,
                'quantity' => Text::parseNumber($line['quantity'] ?? null),
                'unit_price' => Text::parseNumber($line['unit_price'] ?? null),
                'amount' => Text::parseNumber($line['amount'] ?? null),
                'method' => ReadMethod::Code,
                'is_uncertain' => 0,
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
            $isCorrect =
                $type === DocumentType::DeliveryNote
                    ? $line['quantity'] !== null && $confidence >= config('reading.certain_from')
                    : isset($line['quantity'], $line['unit_price'], $line['amount'])
                        && abs($line['quantity'] * $line['unit_price'] - $line['amount']) < $rounding;
            $line['is_uncertain'] = (int) (!$isCorrect || $line['is_uncertain']);
            $sum += $line['amount'] ?? 0;
        }
        unset($line);
        if ($type !== DocumentType::DeliveryNote) {
            $isCorrect =
                isset($totals['subtotal'], $totals['vat'], $totals['total'])
                && abs($totals['subtotal'] - $sum) < $rounding
                && abs($totals['subtotal'] + $totals['vat'] - $totals['total']) < $rounding;
            $totals['is_uncertain'] = (int) ($totals['is_uncertain'] || !$isCorrect);
        }
    }

    /** Validity period, version and date of contracts, price lists, rules and laws. */
    private function findValidity(string $text, DocumentType $type): array
    {
        $result = ['valid_from' => null, 'valid_to' => null, 'version' => null, 'doc_date' => null];
        // Sentences and lines about the period of validity
        $parts = preg_split('/\n|(?<=[' . Language::getSentenceEnds() . '])\s+(?=[^\d(])/u', $text);
        foreach ($parts as $part) {
            $dates = Text::findDates($part);
            $isLabelled =
                $type === DocumentType::PriceList
                && $this->labels->findLabel(trim(explode('|', $part)[0], " :\t"), false, [FormLabel::ValidFrom]);
            if ($dates && ($isLabelled || preg_match(Language::getFormPattern('validity'), $part))) {
                $result['valid_from'] = $dates[0];
                $result['valid_to'] = isset($dates[1]) && $dates[1] > $dates[0] ? $dates[1] : null;
                break;
            }
        }
        if (preg_match(Language::getFormPattern('version'), Text::convertDigits($text), $m)) {
            $result['version'] = rtrim($m[1], '.');
        }
        // The date of signature stands at the end.
        $dates = Text::findDates($text);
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
    private function findContractEmployee(string $text): ?int
    {
        return $this->catalog->findEmployeeIn(mb_substr($text, 0, config('reading.contract_beginning')));
    }
}
