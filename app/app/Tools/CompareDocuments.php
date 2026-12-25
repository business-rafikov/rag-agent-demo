<?php

declare(strict_types=1);

namespace App\Tools;

use App\Ai\ToolError;
use App\Ai\ToolResult;
use App\Enums\DocumentStatus;
use App\Enums\DocumentType;
use App\Enums\PassageKind;
use App\Enums\StepKind;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Compares values that were read during import. The differences are calculated here, when asked; none are stored. */
class CompareDocuments extends BaseTool
{
    protected function kind(): StepKind
    {
        return StepKind::CompareDocuments;
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'invoice_number' => $schema->string()->description('Number of one invoice, as written on it'),
            'document_ids' => $schema
                ->array()
                ->items($schema->integer())
                ->description('Instead of the number: up to 6 documents, with IDs from search_documents'),
        ];
    }

    protected function rules(): array
    {
        return [
            'invoice_number' => 'required_without:document_ids|string|max:60',
            'document_ids' =>
                'required_without:invoice_number|array|min:1|max:' . config('demo.tools.compare_documents'),
            'document_ids.*' => 'integer|min:1',
        ];
    }

    protected function run(array $input): ToolResult
    {
        $ids = $input['document_ids'] ?? [];
        if (isset($input['invoice_number'])) {
            $ids = [
                ...$ids,
                ...DB::table('docs.documents')
                    ->whereIn('type', DocumentType::invoices())
                    ->where('doc_number', $input['invoice_number'])
                    ->limit(3)
                    ->pluck('id')
                    ->all(),
            ];
        }
        $given = $this->documents($ids);
        if ($given->isEmpty()) {
            throw new ToolError(
                'No such document. Call search_documents with the number or the subject first, then use the document_id from its result.',
            );
        }
        $invoices = $given->filter(fn($d) => DocumentType::from($d->type)->isInvoice());
        $used = $given;
        $data = [];
        if ($invoices->count() === 1) {
            [$data, $related] = $this->invoice($invoices->first(), $given);
            $used = $given->merge($related)->unique('id');
        }
        $data['documents'] = $used->map(fn($d) => $this->describe($d))->values()->all();

        return new ToolResult(
            $data,
            'Compared ' .
                $used->count() .
                ' documents' .
                (isset($data['differences']) ? ', ' . count($data['differences']) . ' differences' : ''),
            $used->pluck('id')->all(),
            'documents',
        );
    }

    /** @return array{array<string, mixed>, Collection} */
    private function invoice(object $invoice, Collection $given): array
    {
        $differences = [];
        $order = $invoice->order_number
            ? DB::table('company.orders')->where('order_number', $invoice->order_number)->first()
            : null;
        $orderLines = $order ? DB::table('company.order_lines')->where('order_id', $order->id)->get() : collect();
        $order && ($this->run->tables['orders'] = $this->run->tables['order_lines'] = true);
        // The price valid when the goods were ordered counts; without an order, the date of the invoice.
        $date = $order->order_date ?? $invoice->doc_date;
        $suppliers = $this->sameSuppliers($invoice->supplier_id);

        $notes =
            $invoice->order_number || $invoice->delivery_note_number
                ? $this->documents(
                    DB::table('docs.documents as d')
                        ->join('docs.doc_totals as t', 't.document_id', '=', 'd.id')
                        ->where('d.type', DocumentType::DeliveryNote)
                        ->where(
                            fn($q) => $q
                                ->where('t.order_number', $invoice->order_number ?? '-')
                                ->orWhere('d.doc_number', $invoice->delivery_note_number ?? '-'),
                        )
                        ->pluck('d.id')
                        ->all(),
                )
                : collect();
        if ($invoice->delivery_note_number && !$notes->contains('doc_number', $invoice->delivery_note_number)) {
            $differences[] = "Delivery note {$invoice->delivery_note_number}, named on the invoice, is not among the documents.";
        }
        $sources = $this->documents(
            DB::table('docs.documents')
                ->whereIn('type', DocumentType::priceSources())
                ->whereIn('supplier_id', $suppliers)
                ->where('status', DocumentStatus::Ready)
                ->pluck('id')
                ->all(),
        );

        $rounding = config('demo.tools.rounding');
        $products = [];
        foreach ($invoice->lines as $line) {
            $row = [
                'description' => $line->description,
                'invoiced_quantity' => $line->quantity,
                'invoiced_price' => $line->unit_price,
            ];
            if ($line->uncertain) {
                $row['uncertain'] = 'Read from a scan with doubt';
            }
            $same = fn($other) => $line->product_id !== null && $other->product_id === $line->product_id;
            if ($ordered = $orderLines->first($same)) {
                $row['ordered_quantity'] = (float) $ordered->quantity;
                $row['ordered_price'] = (float) $ordered->unit_price;
            }
            $delivered = $notes->flatMap(fn($n) => $n->lines)->filter($same);
            if ($delivered->isNotEmpty()) {
                $row['delivered_quantity'] = $delivered->sum('quantity');
                if ($line->quantity !== null && $line->quantity > $row['delivered_quantity'] + $rounding['quantity']) {
                    $differences[] = "{$line->description}: invoiced quantity {$line->quantity}, delivered according to the delivery notes {$row['delivered_quantity']}.";
                }
            }
            $row['agreed_prices'] = $sources
                ->flatMap(
                    fn($s) => $s->lines->filter($same)->map(
                        fn($l) => [
                            'price' => $l->unit_price,
                            'document_id' => $s->id,
                            'file' => $s->path,
                            'valid_from' => $s->valid_from,
                            'valid_to' => $s->valid_to,
                            'valid' => ($valid = !$s->is_draft && $this->validOn($s, $date)),
                            'status' => $s->is_draft
                                ? 'draft, not valid'
                                : ($valid
                                    ? "valid on $date"
                                    : "not valid on $date"),
                        ],
                    ),
                )
                ->sortByDesc('valid_from')
                ->values()
                ->all();
            // The latest valid source counts, so an amendment replaces the first contract.
            $valid = array_values(array_filter($row['agreed_prices'], fn($p) => $p['valid']));
            if ($valid && $line->unit_price !== null) {
                $difference = round($line->unit_price - $valid[0]['price'], 4);
                if ($difference > $rounding['price']) {
                    $differences[] =
                        "{$line->description}: invoiced price {$line->unit_price}, agreed price {$valid[0]['price']} ({$valid[0]['file']}). Difference per unit $difference, on the whole invoiced quantity " .
                        sprintf('%.2f', $difference * (float) $line->quantity) .
                        ' before VAT.';
                }
            } elseif (!$valid) {
                $row['note'] = 'No agreed price was found for this product and date.';
            }
            $products[] = $row;
        }

        $sum = round($invoice->lines->sum('amount'), 2);
        if ($invoice->subtotal !== null && !$invoice->uncertain && abs($sum - $invoice->subtotal) > $rounding['sum']) {
            $differences[] = "The lines add up to $sum, the invoice states a subtotal of {$invoice->subtotal}.";
        }
        if (
            $invoice->total !== null
            && $invoice->subtotal !== null
            && !$invoice->uncertain
            && abs($invoice->subtotal + $invoice->vat - $invoice->total) > $rounding['sum']
        ) {
            $differences[] =
                'Subtotal and VAT add up to ' .
                round($invoice->subtotal + $invoice->vat, 2) .
                ", the invoice states a total of {$invoice->total}.";
        }

        $others = $this->documents(
            DB::table('docs.documents as d')
                ->join('docs.doc_totals as t', 't.document_id', '=', 'd.id')
                ->whereIn('d.type', DocumentType::invoices())
                ->where('d.id', '<>', $invoice->id)
                ->whereIn('d.supplier_id', $suppliers)
                ->where(
                    fn($q) => $q->where('t.delivery_note_number', $invoice->delivery_note_number ?? '-')->orWhere(
                        fn($w) => $w
                            ->where('t.total', $invoice->total ?? -1)
                            ->where('t.service_from', $invoice->service_from)
                            ->whereNotNull('t.service_from'),
                    ),
                )
                ->pluck('d.id')
                ->all(),
        );
        foreach ($others as $other) {
            $differences[] = "Invoice {$other->doc_number} ({$other->path}) names the same delivery or period; its total is {$other->total}, this one's {$invoice->total}.";
        }
        $record = DB::table('company.invoices')
            ->where('invoice_number', $invoice->doc_number)
            ->whereIn('supplier_id', $suppliers)
            ->first();
        if ($record) {
            $this->run->tables['invoices'] = $this->run->tables['payments'] = true;
            if (
                $invoice->total !== null
                && !$invoice->uncertain
                && abs($record->total - $invoice->total) > $rounding['total']
            ) {
                $differences[] = "The document states a total of {$invoice->total}, the record in the table invoices {$record->total}.";
            }
        } else {
            $differences[] = 'No record of this invoice was found in the table invoices.';
        }
        $payments = $record
            ? DB::table('company.payments')
                ->where('invoice_id', $record->id)
                ->get(['id', 'reference', 'payment_date', 'method', 'amount'])
            : collect();

        $relevant = collect($products)->flatMap(fn($p) => array_column($p['agreed_prices'], 'document_id'))->unique();

        return [
            [
                'invoice' => $invoice->doc_number,
                'date_for_prices' => $date,
                'order' => $order
                    ? ['id' => $order->id, 'order_number' => $order->order_number, 'order_date' => $order->order_date]
                    : null,
                'products' => $products,
                'invoice_record_id' => $record?->id,
                'payments' => $payments->all(),
                'differences' => $differences,
                'explanation' =>
                    'Differences were calculated from the values read during import. A difference is not yet a violation. For citations, use the passages below.',
            ],
            $notes->merge($others)->merge($sources->whereIn('id', $relevant)),
        ];
    }

    private function validOn(object $document, ?string $date): bool
    {
        return $date !== null
            && ($document->valid_from === null || $document->valid_from <= $date)
            && ($document->valid_to === null || $document->valid_to >= $date);
    }

    /** One company can have two records with the same tax number. */
    private function sameSuppliers(?int $id): array
    {
        $tax = DB::table('company.suppliers')->where('id', $id)->value('tax_number');

        return $tax ? DB::table('company.suppliers')->where('tax_number', $tax)->pluck('id')->all() : [$id];
    }

    /** @param list<int> $ids */
    private function documents(array $ids): Collection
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
        $number = fn($v) => $v === null ? null : (float) $v;
        foreach ($documents as $document) {
            foreach (['subtotal', 'vat', 'total'] as $field) {
                $document->$field = $number($document->$field);
            }
            $document->lines = DB::table('docs.doc_lines')
                ->where('document_id', $document->id)
                ->orderBy('position')
                ->get()
                ->map(function ($line) use ($number) {
                    foreach (['quantity', 'quantity_ordered', 'unit_price', 'amount'] as $field) {
                        $line->$field = $number($line->$field);
                    }

                    return $line;
                });
        }

        return $documents;
    }

    private function describe(object $document): array
    {
        // Passages with the compared values, so that they can be cited.
        $passages = DB::table('docs.chunks')
            ->where('document_id', $document->id)
            ->orderBy('position')
            ->limit(config('demo.tools.compare_look'))
            ->get(['id as passage_id', 'kind', 'text'])
            ->filter(
                fn($c) => $document->type !== DocumentType::Contract->value
                    || $c->kind === PassageKind::Table->value
                    || str_contains($c->text, config('company.currency')),
            )
            ->take(config('demo.tools.compare_show'));
        foreach ($passages as $passage) {
            $this->run->passages[$passage->passage_id] = true;
        }

        return [
            'document_id' => $document->id,
            'file' => $document->path,
            'type' => $document->type,
            'number' => $document->doc_number,
            'date' => $document->doc_date,
            'lines' => $document->lines
                ->map(
                    fn($l) => array_filter(
                        [
                            'description' => $l->description,
                            'quantity_ordered' => $l->quantity_ordered,
                            'quantity' => $l->quantity,
                            'unit_price' => $l->unit_price,
                            'amount' => $l->amount,
                        ],
                        fn($v) => $v !== null,
                    ),
                )
                ->all(),
            'passages' => $passages
                ->map(
                    fn($p) => [
                        'passage_id' => $p->passage_id,
                        'text' => mb_substr($p->text, 0, config('demo.tools.compare_chars')),
                    ],
                )
                ->values()
                ->all(),
        ];
    }
}
