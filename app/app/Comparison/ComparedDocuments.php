<?php

declare(strict_types=1);

namespace App\Comparison;

use App\Enums\DocumentStatus;
use App\Enums\DocumentType;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use stdClass;

/** Loads documents with the values that were read from them during import. */
final class ComparedDocuments
{
    /**
     * @param  iterable<int>  $ids
     * @return Collection<int, stdClass> documents with their product lines in "lines", by date
     */
    public function load(iterable $ids): Collection
    {
        $documents = DB::table('docs.documents as d')
            ->leftJoin('docs.doc_totals as t', 't.document_id', '=', 'd.id')
            ->whereIn('d.id', $ids)
            ->where('d.status', DocumentStatus::Ready)
            ->orderBy('d.doc_date')
            ->get([
                'd.id',
                'd.path',
                'd.type',
                'd.title',
                'd.doc_number',
                'd.doc_date',
                'd.valid_from',
                'd.valid_to',
                'd.is_draft',
                'd.supplier_id',
                't.order_number',
                't.delivery_note_number',
                't.service_from',
                't.service_to',
                't.subtotal',
                't.vat',
                't.total',
                't.uncertain',
            ]);
        $lines = DB::table('docs.doc_lines')
            ->whereIn('document_id', $documents->pluck('id'))
            ->orderBy('position')
            ->get()
            ->each(fn($line) => $this->convertNumbers($line, ['quantity', 'quantity_ordered', 'unit_price', 'amount']))
            ->groupBy('document_id');

        return $documents->each(function ($document) use ($lines): void {
            $this->convertNumbers($document, ['subtotal', 'vat', 'total']);
            $document->lines = $lines[$document->id] ?? collect();
        });
    }

    /** @return Collection<int, stdClass> */
    public function findInvoicesWithNumber(string $number): Collection
    {
        return $this->load(
            DB::table('docs.documents')
                ->whereIn('type', DocumentType::getInvoices())
                ->where('doc_number', $number)
                ->limit(config('demo.tools.compare_same_number'))
                ->pluck('id'),
        );
    }

    /** @return Collection<int, stdClass> delivery notes for the order or with the number that the invoice names */
    public function findDeliveryNotes(object $invoice): Collection
    {
        if (!$invoice->order_number && !$invoice->delivery_note_number) {
            return collect();
        }

        return $this->load(
            DB::table('docs.documents as d')
                ->join('docs.doc_totals as t', 't.document_id', '=', 'd.id')
                ->where('d.type', DocumentType::DeliveryNote)
                ->where(
                    fn($q) => $q
                        ->when($invoice->order_number, fn($w, $number) => $w->orWhere('t.order_number', $number))
                        ->when($invoice->delivery_note_number, fn($w, $number) => $w->orWhere('d.doc_number', $number)),
                )
                ->pluck('d.id'),
        );
    }

    /**
     * @param  list<int>  $suppliers
     * @return Collection<int, stdClass> contracts and price lists
     */
    public function findPriceSources(array $suppliers): Collection
    {
        return $this->load(
            DB::table('docs.documents')
                ->whereIn('type', DocumentType::getPriceSources())
                ->whereIn('supplier_id', $suppliers)
                ->pluck('id'),
        );
    }

    /**
     * @param  list<int>  $suppliers
     * @return Collection<int, stdClass> other invoices for the same delivery, or with the same total for the same period
     */
    public function findInvoicesForTheSame(object $invoice, array $suppliers): Collection
    {
        $hasPeriod = $invoice->service_from && $invoice->total !== null;
        if (!$invoice->delivery_note_number && !$hasPeriod) {
            return collect();
        }

        return $this->load(
            DB::table('docs.documents as d')
                ->join('docs.doc_totals as t', 't.document_id', '=', 'd.id')
                ->whereIn('d.type', DocumentType::getInvoices())
                ->where('d.id', '<>', $invoice->id)
                ->whereIn('d.supplier_id', $suppliers)
                ->where(
                    fn($q) => $q
                        ->when(
                            $invoice->delivery_note_number,
                            fn($w, $number) => $w->orWhere('t.delivery_note_number', $number),
                        )
                        ->when(
                            $hasPeriod,
                            fn($w) => $w->orWhere(
                                fn($v) => $v
                                    ->where('t.total', $invoice->total)
                                    ->where('t.service_from', $invoice->service_from),
                            ),
                        ),
                )
                ->pluck('d.id'),
        );
    }

    /** The database returns decimal numbers as text. */
    private function convertNumbers(object $row, array $fields): void
    {
        foreach ($fields as $field) {
            $row->$field = $row->$field === null ? null : (float) $row->$field;
        }
    }
}
