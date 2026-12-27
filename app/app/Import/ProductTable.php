<?php

declare(strict_types=1);

namespace App\Import;

use App\Enums\DocumentType;
use App\Enums\FormLabel;
use App\Enums\ProductTableColumn;
use App\Enums\ReadMethod;
use App\Support\Text;

/** Reads the table of products in one document by comparing the position of each cell with the column headings. */
final class ProductTable
{
    /** @var list<array<string, mixed>> */
    private array $lines = [];

    /** @var list<array{ProductTableColumn, float, float}>|null name, left and right edge */
    private ?array $columns = null;

    /** @var list<array{float, string}> rows without numbers: height on the page and text */
    private array $texts = [];

    public function __construct(private Labels $labels, private DocumentType $type, private bool $isScan) {}

    /** @return list<array<string, mixed>> */
    public function read(Content $content): array
    {
        foreach ($content->pages as $n => $page) {
            $this->readPage($page['rows'], $n + 1);
        }

        return array_map($this->finish(...), $this->lines);
    }

    private function readPage(array $rows, int $page): void
    {
        $this->columns = null;
        $this->texts = [];
        $first = count($this->lines);
        foreach ($rows as $row) {
            if (!$this->readRow($row, $page)) {
                break;
            }
        }
        foreach ($this->texts as [$middle, $text]) {
            $this->addText($first, $middle, $text);
        }
    }

    /** @return bool false if the table has ended */
    private function readRow(array $row, int $page): bool
    {
        if ($columns = $this->findHeadings($row)) {
            $this->columns = $columns;
            $this->texts = [];

            return true;
        }
        if (!$this->columns) {
            $this->type === DocumentType::Contract && $this->readPriceWithoutTable($row, $page);

            return true;
        }
        // The totals below the table end it.
        if (count($row) >= 2 && $this->labels->findLabel($row[0]['text'], $this->isScan, FormLabel::getTotals())) {
            return false;
        }
        $values = $this->getValues($row);
        $middle = ($row[0]['top'] + $row[0]['bottom']) / 2;
        $numbers = [];
        foreach (ProductTableColumn::getNumbers() as $column) {
            $numbers[$column->value] = Text::parseNumber($values[$column->value] ?? null);
        }
        $numbers = array_filter($numbers, fn($v) => $v !== null);
        if (!$numbers) {
            return $this->readRowWithoutNumbers($row, $values, $middle);
        }
        if (isset($values['description']) || count($numbers) >= 2) {
            $this->lines[] = $this->createProduct($values, $numbers, $page) + ['middle' => $middle];
        }

        return true;
    }

    /** Some contracts list "product | price / unit" without column headings. */
    private function readPriceWithoutTable(array $row, int $page): void
    {
        if (count($row) !== 2 || !preg_match(config('forms.price_per_unit'), $row[1]['text'], $m)) {
            return;
        }
        $price = Text::parseNumber($m[1]);
        if ($price !== null) {
            $values = ['description' => $row[0]['text'], 'unit' => trim($m[2])];
            $this->lines[] = $this->createProduct($values, ['price' => $price], $page) + ['middle' => $row[0]['top']];
        }
    }

    /** @return bool false if the table has ended */
    private function readRowWithoutNumbers(array $row, array $values, float $middle): bool
    {
        if (count($row) === 1 && isset($values['description'])) {
            $this->texts[] = [$middle, $values['description']];

            return true;
        }

        return count($row) <= 2 || $this->isScan;
    }

    /** @return list<array{ProductTableColumn, float, float}>|null the columns if this row contains headings */
    private function findHeadings(array $row): ?array
    {
        $found = array_merge(...array_map($this->findHeadingsIn(...), $row));
        $names = array_unique(array_map(fn($f) => $f[0]->value, $found));
        $hasPrices = !array_diff([ProductTableColumn::Price->value, ProductTableColumn::Description->value], $names);

        return count($names) >= config($hasPrices ? 'reading.headings.with_price' : 'reading.headings.any') ? $found : null;
    }

    /** @return list<array{ProductTableColumn, float, float}> */
    private function findHeadingsIn(array $cell): array
    {
        if ($name = $this->labels->findColumn($cell['text'], $this->isScan)) {
            return [[$name, $cell['left'], $cell['right']]];
        }
        // Two narrow headings can be read as one cell in a scan.
        $words = $this->isScan ? explode(' ', $cell['text']) : [];
        if (count($words) !== 2) {
            return [];
        }
        $found = [];
        $half = ($cell['right'] - $cell['left']) / 2;
        foreach ($words as $i => $word) {
            $name = $this->labels->findColumn($word, true);
            $name && ($found[] = [$name, $cell['left'] + $i * $half, $cell['left'] + ($i + 1) * $half]);
        }

        return $found;
    }

    /** @return array<string, string> column => text */
    private function getValues(array $row): array
    {
        $values = [];
        foreach ($row as $cell) {
            $column = $this->getColumn($cell);
            $between = $column === ProductTableColumn::Description ? ' / ' : ' ';
            $values[$column->value] = isset($values[$column->value])
                ? $values[$column->value] . $between . $cell['text']
                : $cell['text'];
        }

        return $values;
    }

    private function getColumn(array $cell): ProductTableColumn
    {
        $best = [INF, ProductTableColumn::Description];
        foreach ($this->columns as [$name, $left, $right]) {
            // Numbers are aligned to one edge of their heading, so the smallest distance of an edge decides.
            $overlap = min($cell['right'], $right) - max($cell['left'], $left);
            $distance = $overlap > 0 ? -$overlap : min(abs($cell['left'] - $left), abs($cell['right'] - $right));
            if ($distance < $best[0]) {
                $best = [$distance, $name];
            }
        }

        return $best[1];
    }

    private function createProduct(array $values, array $numbers, int $page): array
    {
        return [
            'page' => $page,
            'position' => count($this->lines) + 1,
            'description' => $values['description'] ?? '',
            'unit' => isset($values['unit']) ? mb_substr($values['unit'], 0, config('storage.lengths.unit')) : null,
            'quantity_ordered' => $numbers['ordered'] ?? null,
            'quantity' => $numbers[$this->type === DocumentType::DeliveryNote ? 'delivered' : 'quantity'] ?? null,
            'unit_price' => $numbers['price'] ?? null,
            'amount' => $numbers['amount'] ?? null,
            'method' => $this->isScan ? ReadMethod::Ocr : ReadMethod::Code,
            'is_uncertain' => 0,
        ];
    }

    /** A description can take several lines; its other parts belong to the nearest row with numbers on the same page. */
    private function addText(int $first, float $middle, string $text): void
    {
        $distances = array_map(
            fn($line) => abs($line['middle'] - $middle),
            array_slice($this->lines, $first, preserve_keys: true),
        );
        if (!$distances || min($distances) >= config('reading.line_distance')) {
            return;
        }
        $line = &$this->lines[array_search(min($distances), $distances, true)];
        $parts = $middle < $line['middle'] ? [$text, $line['description']] : [$line['description'], $text];
        $line['description'] = implode(' / ', array_filter($parts));
    }

    private function finish(array $line): array
    {
        unset($line['middle']);
        $line['description'] = mb_substr($line['description'], 0, config('storage.lengths.description'));
        $line['is_uncertain'] = (int) ($line['is_uncertain'] || $line['description'] === '');

        return $line;
    }
}
