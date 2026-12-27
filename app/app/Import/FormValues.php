<?php

declare(strict_types=1);

namespace App\Import;

use App\Enums\FormLabel;
use App\Support\Text;

/** Reads "label: value" and "label | value" from one printed form. The first value of each label counts. */
final class FormValues
{
    /** @var array<string, mixed> */
    private array $values = [];

    /** The supplier or customer to whom the next tax number belongs */
    private ?string $party = null;

    /** The party whose name is expected on the next line */
    private ?string $next = null;

    /** Pattern for "label: value" */
    private string $labelled;

    public function __construct(private Labels $labels, private bool $isScan)
    {
        $length = config('reading.label.before_colon');
        $this->labelled = "/^(.{1,$length}?)\\s*[" . config('forms.colons') . ']\s*(.+)$/u';
    }

    /** @return array<string, mixed> */
    public function read(Content $content): array
    {
        foreach ($content->pages as $n => $page) {
            foreach (explode("\n", $page['text']) as $line) {
                $this->readLine($line, $n + 1);
            }
        }

        return $this->values;
    }

    private function readLine(string $line, int $page): void
    {
        $cells = array_map(trim(...), explode(' | ', $line));
        if ($this->next !== null && !str_contains($line, ':')) {
            $this->readPartyBelow($cells);
        }
        foreach ([...count($cells) > 1 ? [implode(' ', $cells)] : [], ...$cells] as $cell) {
            $this->readCell($cell);
        }
        if (count($cells) >= 2) {
            $this->readTotal($cells, $page);
        }
    }

    /** The name of a party stands below its label. */
    private function readPartyBelow(array $cells): void
    {
        $this->values[$this->next] ??= $cells[0];
        if (!isset($cells[1]) || !$this->labels->findLabel($cells[0], $this->isScan)) {
            $this->party = $this->next;
            $this->next = null;
        }
    }

    private function readCell(string $cell): void
    {
        if (preg_match(config('forms.two_directions'), $cell, $m)) {
            $label = $this->labels->findLabel($m[1], $this->isScan) ?? $this->labels->findLabel($m[3], $this->isScan);
            $label && $this->readValue($label, $m[2]);

            return;
        }
        if (preg_match($this->labelled, $cell, $m)) {
            $label = $this->labels->findLabel($m[1], $this->isScan);
            $label && $this->readValue($label, $m[2]);

            return;
        }
        $label = $this->labels->findLabel($cell, $this->isScan);
        if ($label?->isParty()) {
            $this->next = $this->party = $label->value;
        }
    }

    private function readValue(FormLabel $label, string $text): void
    {
        match ($label) {
            FormLabel::Supplier, FormLabel::Customer => $this->setParty($label, $text),
            FormLabel::Tax => $this->setTax($text),
            FormLabel::Date, FormLabel::Due => $this->setDate($label, $text),
            FormLabel::Period => $this->setPeriod($text),
            FormLabel::Order, FormLabel::Note => $this->setReference($label, $text),
            FormLabel::Number => ($this->values['number'] ??= preg_replace('/\s+/', '', explode(' | ', $text)[0])),
            default => null,
        };
    }

    private function setParty(FormLabel $label, string $text): void
    {
        $this->values[$label->value] ??= $text;
        $this->party = $label->value;
    }

    private function setTax(string $text): void
    {
        if ($this->party && preg_match(config('company.tax_number'), $text, $m)) {
            $this->values[$this->party . '_tax'] ??= $m[0];
        }
    }

    private function setDate(FormLabel $label, string $text): void
    {
        $dates = $this->findDates($text);
        $dates && ($this->values[$label->value] ??= end($dates));
    }

    private function setPeriod(string $text): void
    {
        $dates = $this->findDates($text);
        if (count($dates) >= 2) {
            $this->values['service_from'] ??= $dates[0];
            $this->values['service_to'] ??= end($dates);
        }
    }

    /** Characters such as the prefix "PO" can be misread in a scan, the digits are more reliable. */
    private function setReference(FormLabel $label, string $text): void
    {
        if (preg_match('/([\p{L}\d]{1,3})\s?[-–—]\s?(\d{4})\s?[-–—]\s?(\d{3,5})/u', Text::convertDigits($text), $m)) {
            $prefix = config('company.number_prefixes')[$label->value];
            $this->values['is_uncertain'] = ($this->values['is_uncertain'] ?? false) || $m[1] !== $prefix;
            $this->values[$label->value] ??= "$prefix-$m[2]-$m[3]";
        }
    }

    private function readTotal(array $cells, int $page): void
    {
        $label =
            $this->labels->findLabel($cells[count($cells) - 2], $this->isScan, FormLabel::getTotals()) ??
            $this->labels->findLabel($cells[0], $this->isScan, FormLabel::getTotals());
        $number = Text::parseNumber(end($cells));
        if ($label && $number !== null && !isset($this->values[$label->value])) {
            $this->values[$label->value] = $number;
            $this->values['totals_page'] = $page;
        }
    }

    /** Leaves out dates of other calendars that were misread as the common one. */
    private function findDates(string $text): array
    {
        return array_values(
            array_filter(
                Text::findDates($text),
                fn($d) => $d >= config('company.earliest_date') && $d <= config('company.latest_date'),
            ),
        );
    }
}
