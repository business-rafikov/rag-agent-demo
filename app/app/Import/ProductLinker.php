<?php

declare(strict_types=1);

namespace App\Import;

use App\Support\Text;
use Illuminate\Support\Facades\DB;

/**
 * Connects the products named in documents with the product list of the company, after all files are read.
 * First through the order number written on the document, then through names already connected this way.
 */
final class ProductLinker
{
    public function link(): int
    {
        DB::table('docs.doc_lines')->update(['product_id' => null]);
        $products = DB::table('company.products')->pluck('name', 'id')->all();
        $orders = DB::table('company.order_lines as l')
            ->join('company.orders as o', 'o.id', '=', 'l.order_id')
            ->orderBy('l.id')
            ->get(['o.order_number', 'l.product_id', 'l.quantity', 'l.unit_price'])
            ->groupBy('order_number');
        $lines = DB::table('docs.doc_lines as l')
            ->join('docs.documents as d', 'd.id', '=', 'l.document_id')
            ->leftJoin('docs.doc_totals as t', 't.document_id', '=', 'l.document_id')
            ->orderBy('l.document_id')
            ->orderBy('l.position')
            ->get([
                'l.id',
                'l.document_id',
                'l.description',
                'l.quantity',
                'l.quantity_ordered',
                'l.unit_price',
                'd.supplier_id',
                't.order_number',
            ]);

        /** @var array<int, array<string, array<int, int>>> $names supplier => name => product => how often */
        $names = [];
        $links = [];
        foreach ($lines->groupBy('document_id') as $group) {
            $order = $orders[$group[0]->order_number] ?? collect();
            foreach ($group as $line) {
                $fitting =
                    $order->count() === 1
                        ? $order
                        : $order->filter(
                            fn($o) => ($line->unit_price !== null
                                && abs($o->unit_price - $line->unit_price) < config('demo.tools.rounding.total'))
                                || abs($o->quantity - ($line->quantity_ordered ?? ($line->quantity ?? -1))) <
                                    config('demo.tools.rounding.quantity'),
                        );
                if (
                    $group->count() <= max(1, $order->count())
                    && $fitting->pluck('product_id')->unique()->count() === 1
                ) {
                    $links[$line->id] = $fitting->first()->product_id;
                    $key = Text::key($line->description);
                    $names[$line->supplier_id][$key][$links[$line->id]] =
                        ($names[$line->supplier_id][$key][$links[$line->id]] ?? 0) + 1;
                }
            }
        }
        foreach ($lines as $line) {
            if (isset($links[$line->id]) || $line->description === '') {
                continue;
            }
            $best = [config('reading.similarity.product'), null];
            foreach (explode(' / ', $line->description) as $part) {
                foreach ($products as $id => $name) {
                    $score = Text::similarity($part, $name);
                    $score > $best[0] && ($best = [$score, $id]);
                }
            }
            foreach ($names[$line->supplier_id] ?? [] as $known => $counts) {
                arsort($counts);
                foreach ([$line->description, ...explode(' / ', $line->description)] as $part) {
                    $score = Text::similarity($part, $known);
                    $score > $best[0] && ($best = [$score, array_key_first($counts)]);
                }
            }
            $best[1] && ($links[$line->id] = $best[1]);
        }
        foreach ($links as $id => $product) {
            DB::table('docs.doc_lines')
                ->where('id', $id)
                ->update(['product_id' => $product]);
        }

        return count($links);
    }
}
