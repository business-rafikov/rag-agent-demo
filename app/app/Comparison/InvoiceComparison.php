<?php

declare(strict_types=1);

namespace App\Comparison;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * Compares one invoice with its order, delivery notes, agreed prices, other invoices and its record.
 * The differences are calculated when asked; none are stored.
 */
final class InvoiceComparison
{
    /** @var list<string> */
    private array $differences = [];

    /** @var array<string, true> tables whose records were used */
    private array $tables = [];

    /** @var array{quantity: float, price: float, sum: float, total: float} differences up to these values are not reported */
    private array $rounding;

    /** @var list<int> */
    private array $suppliers;

    private ?object $order;

    /** @var Collection<int, stdClass> */
    private Collection $orderLines;

    /** @var Collection<int, stdClass> */
    private Collection $notes;

    /** @var Collection<int, stdClass> */
    private Collection $sources;

    /** The price valid when the goods were ordered counts; without an order, the date of the invoice. */
    private ?string $date;

    public function __construct(private readonly object $invoice, private readonly ComparedDocuments $documents)
    {
        $this->rounding = config('tools.rounding');
        $this->suppliers = $this->findSameSuppliers($invoice->supplier_id);
        $this->order = $invoice->order_number
            ? DB::table('company.orders')->where('order_number', $invoice->order_number)->first()
            : null;
        $this->orderLines = $this->order
            ? DB::table('company.order_lines')->where('order_id', $this->order->id)->get()
            : collect();
        $this->date = $this->order->order_date ?? $invoice->doc_date;
        $this->notes = $documents->findDeliveryNotes($invoice);
        $this->sources = $documents->findPriceSources($this->suppliers);
    }

    /** @return array{result: array<string, mixed>, documents: Collection<int, stdClass>, tables: list<string>} */
    public function run(): array
    {
        if ($this->order) {
            $this->tables += ['orders' => true, 'order_lines' => true];
        }
        $this->checkDeliveryNote();
        $products = $this->invoice->lines->map($this->compareProduct(...))->values()->all();
        $this->checkSums();
        $others = $this->documents->findInvoicesForTheSame($this->invoice, $this->suppliers);
        foreach ($others as $other) {
            $this->differences[] = "Invoice {$other->doc_number} ({$other->path}) names the same delivery or period; its total is {$other->total}, this one's {$this->invoice->total}.";
        }
        $record = $this->checkRecord();
        $named = collect($products)->flatMap(fn($product) => array_column($product['agreed_prices'], 'document_id'));

        return [
            'result' => [
                'invoice' => $this->invoice->doc_number,
                'date_for_prices' => $this->date,
                'order' => $this->order
                    ? [
                        'id' => $this->order->id,
                        'order_number' => $this->order->order_number,
                        'order_date' => $this->order->order_date,
                    ]
                    : null,
                'products' => $products,
                'invoice_record_id' => $record?->id,
                'payments' => $record ? $this->getPayments($record->id) : [],
                'differences' => $this->differences,
                'explanation' =>
                    'Differences were calculated from the values read during import. A difference is not yet a violation. For citations, use the passages below.',
            ],
            'documents' => $this->notes->merge($others)->merge($this->sources->whereIn('id', $named->unique())),
            'tables' => array_keys($this->tables),
        ];
    }

    private function checkDeliveryNote(): void
    {
        $number = $this->invoice->delivery_note_number;
        if ($number && !$this->notes->contains('doc_number', $number)) {
            $this->differences[] = "Delivery note $number, named on the invoice, is not among the documents.";
        }
    }

    /** @return array<string, mixed> one line of the invoice with the ordered, delivered and agreed values */
    private function compareProduct(object $line): array
    {
        $row = [
            'description' => $line->description,
            'invoiced_quantity' => $line->quantity,
            'invoiced_price' => $line->unit_price,
        ];
        if ($line->is_uncertain) {
            $row['uncertain'] = 'Read from a scan with doubt';
        }
        $same = fn($other) => $line->product_id !== null && $other->product_id === $line->product_id;
        if ($ordered = $this->orderLines->first($same)) {
            $row['ordered_quantity'] = (float) $ordered->quantity;
            $row['ordered_price'] = (float) $ordered->unit_price;
        }
        $delivered = $this->notes->flatMap(fn($note) => $note->lines)->filter($same);
        if ($delivered->isNotEmpty()) {
            $row['delivered_quantity'] = $delivered->sum('quantity');
            $this->checkQuantity($line, $row['delivered_quantity']);
        }
        $row['agreed_prices'] = $this->getAgreedPrices($same);
        // The latest valid source counts, so an amendment replaces the first contract.
        $agreed = array_find($row['agreed_prices'], fn($price) => $price['is_valid']);
        if (!$agreed) {
            return $row + ['note' => 'No agreed price was found for this product and date.'];
        }
        $this->checkPrice($line, $agreed);

        return $row;
    }

    private function checkQuantity(object $line, float $delivered): void
    {
        if ($line->quantity !== null && $line->quantity > $delivered + $this->rounding['quantity']) {
            $this->differences[] = "{$line->description}: invoiced quantity {$line->quantity}, delivered according to the delivery notes $delivered.";
        }
    }

    private function checkPrice(object $line, array $agreed): void
    {
        $difference = round((float) $line->unit_price - (float) $agreed['price'], 4);
        if ($line->unit_price === null || $agreed['price'] === null || $difference <= $this->rounding['price']) {
            return;
        }
        $whole = sprintf('%.2f', $difference * (float) $line->quantity);
        $this->differences[] = "{$line->description}: invoiced price {$line->unit_price}, agreed price {$agreed['price']} ({$agreed['file']}). Difference per unit $difference, on the whole invoiced quantity $whole before VAT.";
    }

    /** @return list<array<string, mixed>> prices for one product in contracts and price lists, latest first */
    private function getAgreedPrices(callable $same): array
    {
        return $this->sources
            ->flatMap(fn($source) => $source->lines->filter($same)->map(fn($line) => $this->getAgreedPrice($source, $line)))
            ->sortByDesc('valid_from')
            ->values()
            ->all();
    }

    /** @return array<string, mixed> */
    private function getAgreedPrice(object $source, object $line): array
    {
        $isValid = !$source->is_draft && $this->isInForce($source);

        return [
            'price' => $line->unit_price,
            'document_id' => $source->id,
            'file' => $source->path,
            'valid_from' => $source->valid_from,
            'valid_to' => $source->valid_to,
            'is_valid' => $isValid,
            'status' => match (true) {
                (bool) $source->is_draft => 'draft, not valid',
                $isValid => "valid on {$this->date}",
                default => "not valid on {$this->date}",
            },
        ];
    }

    private function isInForce(object $document): bool
    {
        return $this->date !== null
            && ($document->valid_from === null || $document->valid_from <= $this->date)
            && ($document->valid_to === null || $document->valid_to >= $this->date);
    }

    private function checkSums(): void
    {
        $invoice = $this->invoice;
        if ($invoice->is_uncertain || $invoice->subtotal === null) {
            return;
        }
        $sum = round($invoice->lines->sum('amount'), 2);
        if (abs($sum - $invoice->subtotal) > $this->rounding['sum']) {
            $this->differences[] = "The lines add up to $sum, the invoice states a subtotal of {$invoice->subtotal}.";
        }
        $total = round($invoice->subtotal + $invoice->vat, 2);
        if ($invoice->total !== null && abs($total - $invoice->total) > $this->rounding['sum']) {
            $this->differences[] = "Subtotal and VAT add up to $total, the invoice states a total of {$invoice->total}.";
        }
    }

    private function checkRecord(): ?object
    {
        $record = DB::table('company.invoices')
            ->where('invoice_number', $this->invoice->doc_number)
            ->whereIn('supplier_id', $this->suppliers)
            ->first();
        if (!$record) {
            $this->differences[] = 'No record of this invoice was found in the table invoices.';

            return null;
        }
        $this->tables += ['invoices' => true, 'payments' => true];
        $total = $this->invoice->total;
        if (
            $total !== null
            && !$this->invoice->is_uncertain
            && abs($record->total - $total) > $this->rounding['total']
        ) {
            $this->differences[] = "The document states a total of $total, the record in the table invoices {$record->total}.";
        }

        return $record;
    }

    /** @return list<object> */
    private function getPayments(int $invoice): array
    {
        return DB::table('company.payments')
            ->where('invoice_id', $invoice)
            ->get(['id', 'reference', 'payment_date', 'method', 'amount'])
            ->all();
    }

    /**
     * One company can have two records with the same tax number.
     *
     * @return list<int>
     */
    private function findSameSuppliers(?int $id): array
    {
        $tax = DB::table('company.suppliers')->where('id', $id)->value('tax_number');

        return $tax
            ? DB::table('company.suppliers')->where('tax_number', $tax)->pluck('id')->all()
            : array_filter([$id]);
    }
}
