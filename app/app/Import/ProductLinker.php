<?php

declare(strict_types=1);

namespace App\Import;

use App\Support\Text;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * Connects the products named in documents with the product list of the company, after all files are read.
 * First through the order number written on the document, then through names already connected this way.
 */
final class ProductLinker
{
    /** @var array<int, string> product => name */
    private array $products = [];

    /** @var array<int|string, array<string, array<int, int>>> supplier => name on documents => product => how often */
    private array $names = [];

    /** @var array<string, int|null> results of findBest(), because the same names return on many documents */
    private array $known = [];

    /** @return int number of connected lines */
    public function linkProducts(): int
    {
        $this->names = $this->known = [];
        $this->products = DB::table('company.products')->pluck('name', 'id')->all();
        $lines = $this->getLines();
        $links = $this->findThroughOrders($lines);
        foreach ($lines as $line) {
            $links[$line->id] ??= $line->description === '' ? null : $this->findBest($line->supplier_id, $line->description);
        }
        $this->save($lines, $links);

        return count(array_filter($links));
    }

    /** @return Collection<int, stdClass> */
    private function getLines(): Collection
    {
        return DB::table('docs.doc_lines as l')
            ->join('docs.documents as d', 'd.id', '=', 'l.document_id')
            ->leftJoin('docs.doc_totals as t', 't.document_id', '=', 'l.document_id')
            ->orderBy('l.document_id')
            ->orderBy('l.position')
            ->get([
                'l.id',
                'l.document_id',
                'l.product_id',
                'l.description',
                'l.quantity',
                'l.quantity_ordered',
                'l.unit_price',
                'd.supplier_id',
                't.order_number',
            ]);
    }

    /**
     * @param  Collection<int, stdClass>  $lines
     * @return array<int, int> line => product
     */
    private function findThroughOrders(Collection $lines): array
    {
        $orders = DB::table('company.order_lines as l')
            ->join('company.orders as o', 'o.id', '=', 'l.order_id')
            ->orderBy('l.id')
            ->get(['o.order_number', 'l.product_id', 'l.quantity', 'l.unit_price'])
            ->groupBy('order_number');
        $links = [];
        foreach ($lines->groupBy('document_id') as $group) {
            $order = $orders[$group[0]->order_number] ?? collect();
            if ($group->count() > max(1, $order->count())) {
                continue;
            }
            foreach ($group as $line) {
                $fitting = $order->count() === 1 ? $order : $order->filter(fn($ordered) => $this->fits($line, $ordered));
                if ($fitting->pluck('product_id')->unique()->count() === 1) {
                    $product = $links[$line->id] = $fitting->first()->product_id;
                    $counts = &$this->names[$line->supplier_id][Text::getKey($line->description)];
                    $counts[$product] = ($counts[$product] ?? 0) + 1;
                    unset($counts);
                }
            }
        }

        return $links;
    }

    private function fits(stdClass $line, stdClass $ordered): bool
    {
        $samePrice =
            $line->unit_price !== null
            && abs($ordered->unit_price - $line->unit_price) < config('demo.tools.rounding.total');

        return $samePrice
            || abs($ordered->quantity - ($line->quantity_ordered ?? ($line->quantity ?? -1))) <
                config('demo.tools.rounding.quantity');
    }

    /** The product whose name is most like the name on the document. */
    private function findBest(?int $supplier, string $description): ?int
    {
        $key = "$supplier/$description";
        if (array_key_exists($key, $this->known)) {
            return $this->known[$key];
        }
        $parts = explode(' / ', $description);
        [$highest, $best] = [config('reading.similarity.product'), null];
        foreach ($this->products as $id => $name) {
            $score = $this->calculateScore($parts, $name);
            $score > $highest && ([$highest, $best] = [$score, $id]);
        }
        foreach ($this->names[$supplier] ?? [] as $name => $counts) {
            $score = $this->calculateScore([$description, ...$parts], (string) $name);
            $score > $highest && ([$highest, $best] = [$score, array_search(max($counts), $counts, true)]);
        }

        return $this->known[$key] = $best;
    }

    /** @param non-empty-list<string> $parts */
    private function calculateScore(array $parts, string $name): float
    {
        return max(array_map(fn($part) => Text::calculateSimilarity($part, $name), $parts));
    }

    /**
     * Writes only what changed and all at once, so that questions asked meanwhile never see missing connections.
     *
     * @param  Collection<int, stdClass>  $lines
     * @param  array<int, int|null>  $links
     */
    private function save(Collection $lines, array $links): void
    {
        $changed = $lines->filter(fn($line) => $line->product_id !== $links[$line->id]);
        DB::transaction(function () use ($changed, $links): void {
            foreach ($changed->groupBy(fn($line) => $links[$line->id] ?? 0) as $product => $group) {
                foreach ($group->pluck('id')->chunk(config('demo.database.batch')) as $ids) {
                    DB::table('docs.doc_lines')->whereIn('id', $ids)->update(['product_id' => $product ?: null]);
                }
            }
        });
    }
}
