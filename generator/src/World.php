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

    /** @var array<string, int> number of rows by table that already have their final place */
    private array $fixed = [];

    public function __construct(public readonly int $seed, public private(set) array $catalog) {}

    /** Adds companies, people, buildings and product names. Existing entries keep their values. */
    public function extend(array $catalog): void
    {
        $this->catalog = array_replace_recursive($this->catalog, $catalog);
    }

    /** Sorts the new rows. Rows that were sorted before stay in front, so they keep their IDs. */
    public function sort(array $orderBy): void
    {
        foreach ($this->tables as $table => &$rows) {
            $first = array_slice($rows, 0, $this->fixed[$table] ?? 0, true);
            $new = array_diff_key($rows, $first);
            if (isset($orderBy[$table])) {
                $column = $orderBy[$table];
                uasort($new, fn($a, $b) => $a[$column] <=> $b[$column]);
            }
            $rows = $first + $new;
            $this->fixed[$table] = count($rows);
        }
    }

    /** A path that no other document has: "a/b.pdf", then "a/b_2.pdf". */
    public function getPath(string $name, string $extension): string
    {
        $taken = array_column($this->docs, 'path', 'path');
        for ($path = "$name.$extension", $n = 2; isset($taken[$path]); $n++) {
            $path = "{$name}_$n.$extension";
        }

        return $path;
    }

    public function add(string $table, string $key, array $row): void
    {
        if (isset($this->tables[$table][$key])) {
            throw new RuntimeException("Row $table:$key exists already");
        }
        $this->tables[$table][$key] = $row;
    }

    public function addDocument(string $name, array $doc): void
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
        $this->sort($orderBy);
        $ids = [];
        foreach ($this->tables as $table => &$rows) {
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
    public static function getWeekday(string $date, int $plusDays = 0): string
    {
        $d = new DateTimeImmutable($date)->modify(sprintf('%+d days', $plusDays));
        while ((int) $d->format('N') > 5) {
            $d = $d->modify('+1 day');
        }

        return $d->format('Y-m-d');
    }

    public static function shiftDate(string $date, string $change): string
    {
        return new DateTimeImmutable($date)->modify($change)->format('Y-m-d');
    }
}
