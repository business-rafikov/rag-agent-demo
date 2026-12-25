<?php

declare(strict_types=1);

namespace Generator;

use DateTimeImmutable;
use RuntimeException;

/**
 * Everything that is generated: database rows, documents and the answer key.
 * Rows have readable keys. A cell '@table:key' becomes the row's ID, '#table:key' its reference, when finalize() runs.
 */
final class World
{
    /** @var array<string, array<string, array<string, mixed>>> */
    public array $tables = [];

    /** @var array<string, array<string, mixed>> documents by name */
    public array $docs = [];

    /** @var list<array<string, mixed>> */
    public array $key = [];

    /** @var array<string, mixed> facts that only documents need */
    public array $facts = [];

    public function __construct(public readonly int $seed, public readonly array $catalog) {}

    public function add(string $table, string $key, array $row): void
    {
        if (isset($this->tables[$table][$key])) {
            throw new RuntimeException("Row $table:$key exists already");
        }
        $this->tables[$table][$key] = $row;
    }

    public function doc(string $name, array $doc): void
    {
        if (isset($this->docs[$name])) {
            throw new RuntimeException("Document $name exists already");
        }
        $this->docs[$name] = $doc;
    }

    /** @param array{type: string, title: string, docs?: list<string>, records?: list<string>, found?: mixed, correct?: mixed, law?: string, why: string, lang?: string} $entry */
    public function plant(string $class, array $entry): void
    {
        $this->key[] = ['class' => $class] + $entry;
    }

    public function finalize(array $orderBy): void
    {
        $ids = [];
        foreach ($this->tables as $table => &$rows) {
            if (isset($orderBy[$table])) {
                $column = $orderBy[$table];
                uasort($rows, fn($a, $b) => $a[$column] <=> $b[$column]);
            }
            $id = 0;
            foreach ($rows as $key => &$row) {
                $row = ['id' => ++$id] + $row;
                if (array_key_exists('reference', $row) && $row['reference'] === null) {
                    $row['reference'] = sprintf('PAY-%05d', $id);
                }
                $ids["$table:$key"] = $row;
            }
            unset($row);
        }
        unset($rows);

        $resolve = function (mixed $value) use (&$resolve, $ids): mixed {
            if (is_array($value)) {
                return array_map($resolve, $value);
            }
            if (is_string($value) && preg_match('/^([@#])([a-z_]+:.+)$/u', $value, $m)) {
                $row = $ids[$m[2]] ?? throw new RuntimeException("Unknown reference $value");

                return $m[1] === '@' ? $row['id'] : $row['reference'];
            }

            return $value;
        };
        foreach ($this->tables as &$rows) {
            foreach ($rows as &$row) {
                $row = $resolve($row);
            }
            unset($row);
        }
        unset($rows);

        foreach ($this->key as &$entry) {
            $entry['records'] = array_map(function (string $record) use ($ids) {
                [$table] = explode(':', $record, 2);

                return [
                    'table' => $table,
                    'id' => ($ids[$record] ?? throw new RuntimeException("Unknown record $record"))['id'],
                ];
            }, $entry['records'] ?? []);
        }
    }

    /** Next weekday, the date itself included. */
    public static function weekday(string $date, int $plusDays = 0): string
    {
        $d = new DateTimeImmutable($date)->modify(sprintf('%+d days', $plusDays));
        while ((int) $d->format('N') > 5) {
            $d = $d->modify('+1 day');
        }

        return $d->format('Y-m-d');
    }

    public static function shift(string $date, string $change): string
    {
        return new DateTimeImmutable($date)->modify($change)->format('Y-m-d');
    }
}
