<?php

declare(strict_types=1);

namespace App\Import;

use App\Languages\Language;
use App\Support\Text;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Recognises suppliers, properties and employees of the company in a text, in all spellings that the records know. */
final class Catalog
{
    /** @var array<int, array{names: list<string>, tax: ?string, domain: ?string}> */
    private array $suppliers = [];

    /** @var array<int, list<string>> */
    private array $properties = [];

    /** @var array<int, list<string>> */
    private array $employees = [];

    public function __construct()
    {
        $company = DB::connection('company');
        $aliases = $company->table('supplier_aliases')->get()->groupBy('supplier_id');
        foreach ($company->table('suppliers')->orderBy('id')->get() as $row) {
            $this->suppliers[$row->id] = [
                'names' => array_values(
                    array_unique([$row->name, $row->native_name, ...($aliases[$row->id] ?? collect())->pluck('alias')]),
                ),
                'tax' => $row->tax_number,
                'domain' => Str::contains((string) $row->email, '@') ? Str::afterLast($row->email, '@') : null,
            ];
        }
        foreach ($company->table('properties')->get() as $row) {
            $this->properties[$row->id] = array_filter(
                [$row->name, explode(',', (string) $row->address)[0]],
                fn($n) => mb_strlen($n) >= config('reading.property_letters'),
            );
        }
        foreach ($company->table('employees')->get() as $row) {
            $this->employees[$row->id] = array_values(array_unique(array_filter([$row->name, $row->native_name])));
        }
    }

    /** The supplier with this tax number or name. The same company can be recorded twice; the older record is used. */
    public function findSupplier(?string $name, ?string $tax): ?int
    {
        foreach ($this->suppliers as $id => $supplier) {
            if ($tax && $supplier['tax'] && Text::getKey($tax) === Text::getKey($supplier['tax'])) {
                return $id;
            }
        }
        $best = [config('reading.similarity.supplier'), null];
        foreach ($name ? $this->suppliers : [] as $id => $supplier) {
            foreach ($supplier['names'] as $known) {
                $score = Text::calculateSimilarity($name, $known);
                if ($score > $best[0]) {
                    $best = [$score, $id];
                }
            }
        }

        return $best[1];
    }

    /** The supplier mentioned in a text, if there is exactly one. */
    public function findSupplierIn(string $text): ?int
    {
        $key = Text::getKey($text);
        $found = [];
        foreach ($this->suppliers as $id => $supplier) {
            $isFound =
                ($supplier['tax'] && str_contains($key, Text::getKey($supplier['tax'])))
                || ($supplier['domain'] && str_contains(mb_strtolower($text), '@' . $supplier['domain']))
                || $this->mentions($key, $supplier['names']);
            // Two records with the same tax number are one company.
            $isFound && ($found[$supplier['tax'] ?: "id$id"] ??= $id);
        }

        return count($found) === 1 ? reset($found) : null;
    }

    public function findPropertyIn(string $text): ?int
    {
        $key = Text::getKey($text);
        $found = array_keys(array_filter($this->properties, fn($names) => $this->mentions($key, $names)));

        return count($found) === 1 ? $found[0] : null;
    }

    public function findEmployeeIn(string $text): ?int
    {
        $key = Text::getKey($text);
        $found = array_keys(array_filter($this->employees, fn($names) => $this->mentions($key, $names)));

        return count($found) === 1 ? $found[0] : null;
    }

    /** Length from which a name is long enough to be recognised. In some scripts few letters can be a full name. */
    private static function getShortestLength(string $name): int
    {
        foreach (Language::getAll('name_letters') as $lang => $letters) {
            if (preg_match('/\p{' . Language::getScripts()[$lang] . '}/u', $name)) {
                return $letters;
            }
        }

        return config('reading.name_letters');
    }

    private function mentions(string $key, array $names): bool
    {
        foreach ($names as $name) {
            $name = Text::getKey($name);
            if (mb_strlen($name) >= self::getShortestLength($name) && str_contains($key, $name)) {
                return true;
            }
        }

        return false;
    }
}
