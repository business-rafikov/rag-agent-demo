<?php

declare(strict_types=1);

namespace App\Search;

use App\Enums\DocumentStatus;
use App\Enums\DocumentType;
use App\Languages\Language;
use Illuminate\Database\Query\Builder;

/** Restricts a search to certain documents. Values are checked here, whether they come from a user or from the AI model. */
final class Filters
{
    /** @param list<string> $types */
    private function __construct(
        public readonly array $types = [],
        public readonly ?string $from = null,
        public readonly ?string $to = null,
        public readonly ?string $language = null,
        public readonly ?int $supplier = null,
        public readonly ?int $property = null,
        public readonly ?int $employee = null,
    ) {}

    public static function make(array $values): self
    {
        $date = fn($v) => is_string($v)
        && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $v, $m)
        && checkdate((int) $m[2], (int) $m[3], (int) $m[1])
            ? $v
            : null;
        $id = fn($v) => is_numeric($v) && $v > 0 ? (int) $v : null;

        return new self(
            array_values(
                array_filter(array_keys(DocumentType::getChoices()), fn($type) => in_array($type, (array) ($values['types'] ?? []), true)),
            ),
            $date($values['date_from'] ?? null),
            $date($values['date_to'] ?? null),
            Language::exists($values['language'] ?? null) ? $values['language'] : null,
            $id($values['supplier_id'] ?? null),
            $id($values['property_id'] ?? null),
            $id($values['employee_id'] ?? null),
        );
    }

    /** Both sets of filters apply: the user's choice cannot be widened by the model. */
    public function combine(self $other): self
    {
        $both = array_values(array_intersect($this->types, $other->types));

        return new self(
            $both ?: ($this->types ?: $other->types),
            max($this->from, $other->from),
            $this->to && $other->to ? min($this->to, $other->to) : $this->to ?? $other->to,
            $this->language ?? $other->language,
            $this->supplier ?? $other->supplier,
            $this->property ?? $other->property,
            $this->employee ?? $other->employee,
        );
    }

    /** @param string $d alias of docs.documents */
    public function apply(Builder $query, string $d = 'd'): Builder
    {
        return $query
            ->where("$d.status", DocumentStatus::Ready)
            ->when($this->types, fn($q) => $q->whereIn("$d.type", $this->types))
            // Contracts, rules and price lists count if they were valid in the period.
            ->when(
                $this->from,
                fn($q) => $q->where(
                    fn($w) => $w
                        ->where("$d.doc_date", '>=', $this->from)
                        ->orWhere(
                            fn($v) => $v
                                ->whereNotNull("$d.valid_from")
                                ->where(
                                    fn($e) => $e->whereNull("$d.valid_to")->orWhere("$d.valid_to", '>=', $this->from),
                                ),
                        ),
                ),
            )
            ->when(
                $this->to,
                fn($q) => $q->where(
                    fn($w) => $w->where("$d.doc_date", '<=', $this->to)->orWhere("$d.valid_from", '<=', $this->to),
                ),
            )
            // Raw SQL: the column holds a set of languages, and Laravel has no method for sets.
            ->when($this->language, fn($q) => $q->whereRaw("FIND_IN_SET(?, $d.languages)", [$this->language]))
            ->when($this->supplier, fn($q) => $q->where("$d.supplier_id", $this->supplier))
            ->when($this->property, fn($q) => $q->where("$d.property_id", $this->property))
            ->when($this->employee, fn($q) => $q->where("$d.employee_id", $this->employee));
    }

    public function isEmpty(): bool
    {
        return array_filter(get_object_vars($this), fn($value) => $value !== null && $value !== []) === [];
    }
}
