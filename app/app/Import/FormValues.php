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

    public function __construct(private Labels $labels, private bool $scan)
    {
        $length = config('reading.label.before_colon');
        $this->labelled = "/^(.{1,$length}?)\\s*[" . config('forms.colons') . ']\s*(.+)$/u';
    }

    /** @return array<string, mixed> */
    public function read(Content $content): array
    {
        foreach ($content->pages as $n => $page) {
            foreach (explode("\n", $page['text']) as $line) {
                $this->line($line, $n + 1);
            }
        }

        return $this->values;
    }

    private function line(string $line, int $page): void
    {
        $cells = array_map(trim(...), explode(' | ', $line));
        if ($this->next !== null && !str_contains($line, ':')) {
            $this->partyBelow($cells);
        }
        foreach ([...count($cells) > 1 ? [implode(' ', $cells)] : [], ...$cells] as $cell) {
            $this->cell($cell);
        }
        if (count($cells) >= 2) {
            $this->total($cells, $page);
        }
    }

    /** The name of a party stands below its label. */
    private function partyBelow(array $cells): void
    {
        $this->values[$this->next] ??= $cells[0];
        if (!isset($cells[1]) || !$this->labels->label($cells[0], $this->scan)) {
            $this->party = $this->next;
            $this->next = null;
        }
    }

    private function cell(string $cell): void
    {
        if (preg_match(config('forms.two_directions'), $cell, $m)) {
            $label = $this->labels->label($m[1], $this->scan) ?? $this->labels->label($m[3], $this->scan);
            $label && $this->value($label, $m[2]);

            return;
        }
        if (preg_match($this->labelled, $cell, $m)) {
            $label = $this->labels->label($m[1], $this->scan);
            $label && $this->value($label, $m[2]);

            return;
        }
        $label = $this->labels->label($cell, $this->scan);
        if ($label?->isParty()) {
            $this->next = $this->party = $label->value;
        }
    }

    private function value(FormLabel $label, string $text): void
    {
        match ($label) {
            FormLabel::Supplier, FormLabel::Customer => $this->party($label, $text),
            FormLabel::Tax => $this->tax($text),
            FormLabel::Date, FormLabel::Due => $this->date($label, $text),
            FormLabel::Period => $this->period($text),
            FormLabel::Order, FormLabel::Note => $this->reference($label, $text),
            FormLabel::Number => ($this->values['number'] ??= preg_replace('/\s+/', '', explode(' | ', $text)[0])),
            default => null,
        };
    }

    private function party(FormLabel $label, string $text): void
    {
        $this->values[$label->value] ??= $text;
        $this->party = $label->value;
    }

    private function tax(string $text): void
    {
        if ($this->party && preg_match(config('company.tax_number'), $text, $m)) {
            $this->values[$this->party . '_tax'] ??= $m[0];
        }
    }

    private function date(FormLabel $label, string $text): void
    {
        $dates = $this->dates($text);
        $dates && ($this->values[$label->value] ??= end($dates));
    }

    private function period(string $text): void
    {
        $dates = $this->dates($text);
        if (count($dates) >= 2) {
            $this->values['service_from'] ??= $dates[0];
            $this->values['service_to'] ??= end($dates);
        }
    }

    /** Characters such as the prefix "PO" can be misread in a scan, the digits are more reliable. */
    private function reference(FormLabel $label, string $text): void
    {
        if (preg_match('/([\p{L}\d]{1,3})\s?[-–—]\s?(\d{4})\s?[-–—]\s?(\d{3,5})/u', Text::asciiDigits($text), $m)) {
            $prefix = config('company.number_prefixes')[$label->value];
            $this->values['uncertain'] = ($this->values['uncertain'] ?? false) || $m[1] !== $prefix;
            $this->values[$label->value] ??= "$prefix-$m[2]-$m[3]";
        }
    }

    private function total(array $cells, int $page): void
    {
        $label =
            $this->labels->label($cells[count($cells) - 2], $this->scan, FormLabel::totals()) ??
            $this->labels->label($cells[0], $this->scan, FormLabel::totals());
        $number = Text::number(end($cells));
        if ($label && $number !== null && !isset($this->values[$label->value])) {
            $this->values[$label->value] = $number;
            $this->values['totals_page'] = $page;
        }
    }

    /** Leaves out dates of other calendars that were misread as the common one. */
    private function dates(string $text): array
    {
        return array_values(
            array_filter(
                Text::dates($text),
                fn($d) => $d >= config('company.earliest_date') && $d <= config('company.latest_date'),
            ),
        );
    }
}
