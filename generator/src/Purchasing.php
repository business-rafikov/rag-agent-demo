<?php

declare(strict_types=1);

namespace Generator;

use RuntimeException;

/** Suppliers, orders, invoices, delivery notes and supplier payments. */
final class Purchasing
{
    public const AMENDMENT_START = '2025-03-03';

    private Random $random;

    /** @var array<string, array<string, list<array{from: string, price: float}>>> valid prices by supplier and product */
    public array $prices = [];

    /** @var array<string, list<string>> invoice keys by supplier */
    private array $bySupplier = [];

    public function __construct(private readonly World $world)
    {
        $this->random = new Random($world->seed, 'purchasing');
    }

    /** Step 1: a history without errors. */
    public function history(): void
    {
        $w = $this->world;
        foreach ($w->catalog['products'] as $key => $p) {
            $w->add('products', $key, ['name' => $p['en'], 'unit' => $p['unit']]);
        }

        $n = 0;
        foreach ($w->catalog['suppliers'] as $key => $s) {
            $n++;
            $w->add('suppliers', $key, [
                'name' => $s['latin'],
                'native_name' => $s['name'],
                'tax_number' => sprintf('VTX-%04d-%s', 1200 + $n * 37, strtoupper(substr($key, 0, 3))),
                'bank_account' => sprintf('VX00 TEST %04d %04d', $n * 111, 9000 + $n),
                'address' => $s['city'] . ', Republic of Valdoria',
                'email' => "office@$key.example",
                'phone' => sprintf('+999 555 %04d', 100 + $n),
            ]);
            foreach ($s['aliases'] as $i => $alias) {
                $w->add('supplier_aliases', "$key-$i", ['supplier_id' => "@suppliers:$key", 'alias' => $alias]);
            }
            foreach ($s['products'] as $product) {
                $range = $w->catalog['products'][$product]['price'];
                $this->prices[$key][$product] = [['from' => '2024-01-01', 'price' => $this->random->money(...$range)]];
            }
            $this->invoicesOf($key, $s);
        }
        $this->raise('orvelle', 'cement', self::AMENDMENT_START, 4, 7);
        foreach (['cable', 'switch'] as $product) {
            $this->raise('rawasen', $product, '2025-01-01', 3, 6);
        }
        foreach (array_keys($w->facts['invoices']) as $invoice) {
            $this->price($invoice);
        }
        foreach ($w->facts['invoices'] as $key => $facts) {
            $this->payment($key);
        }
    }

    public function validPrice(string $supplier, string $product, string $date): float
    {
        $valid = 0.0;
        foreach ($this->prices[$supplier][$product] as $step) {
            if ($step['from'] <= $date) {
                $valid = $step['price'];
            }
        }

        return $valid;
    }

    /** @return list<string> */
    public function invoices(string $supplier): array
    {
        return $this->bySupplier[$supplier];
    }

    /** Recalculates lines and totals of an invoice from its unit prices. */
    public function price(string $key, array $overrides = []): void
    {
        $facts = &$this->world->facts['invoices'][$key];
        $subtotal = 0.0;
        foreach ($facts['lines'] as &$line) {
            $line['price'] =
                $overrides[$line['product']] ??
                ($line['price'] ?? $this->validPrice($facts['supplier'], $line['product'], $facts['order_date']));
            $line['amount'] = round($line['price'] * $line['qty'], 2);
            $subtotal += $line['amount'];
        }
        unset($line);
        $facts['subtotal'] = round($subtotal, 2);
        $facts['vat'] = round($subtotal * 0.1, 2);
        $facts['total'] = round($facts['subtotal'] + $facts['vat'], 2);
        $this->store($key);
    }

    /** Writes an invoice and its order to the database tables. */
    public function store(string $key): void
    {
        $w = $this->world;
        $f = $w->facts['invoices'][$key];
        $w->tables['invoices'][$key] = [
            'supplier_id' => '@suppliers:' . $f['supplier'],
            'order_id' => "@orders:{$f['order']}",
            'invoice_number' => $f['number'],
            'invoice_date' => $f['date'],
            'due_date' => $f['due'],
            'delivery_note_number' => $f['notes'][0]['number'] ?? null,
            'service_from' => $f['service'][0] ?? null,
            'service_to' => $f['service'][1] ?? null,
            'subtotal' => $f['subtotal'],
            'vat' => $f['vat'],
            'total' => $f['total'],
        ];
        foreach ($f['lines'] as $i => $line) {
            $w->tables['invoice_lines']["$key-$i"] = [
                'invoice_id' => "@invoices:$key",
                'product_id' => '@products:' . $line['product'],
                'description' => $line['description'],
                'quantity' => $line['qty'],
                'unit_price' => $line['price'],
                'amount' => $line['amount'],
            ];
        }
        if (isset($w->tables['payments']["inv-$key"])) {
            $w->tables['payments']["inv-$key"]['amount'] = $f['total'];
        }
    }

    public function payment(string $key, ?bool $cash = null): void
    {
        $w = $this->world;
        $f = $w->facts['invoices'][$key];
        $cash ??= $f['total'] <= 4500 && $this->random->chance(45);
        $w->tables['payments']["inv-$key"] = [
            'reference' => null,
            'payment_date' => World::weekday($f['date'], $this->random->int(10, 26)),
            'direction' => 'out',
            'purpose' => 'invoice',
            'method' => $cash ? 'cash' : 'bank',
            'amount' => $f['total'],
            'counterparty' => $w->catalog['suppliers'][$f['supplier']]['latin'],
            'invoice_id' => "@invoices:$key",
            'lease_id' => null,
            'sale_id' => null,
        ];
    }

    private function raise(string $supplier, string $product, string $from, int $min, int $max): void
    {
        $old = $this->prices[$supplier][$product][0]['price'];
        $this->prices[$supplier][$product][] = [
            'from' => $from,
            'price' => round($old * (1 + $this->random->int($min * 10, $max * 10) / 1000), 2),
        ];
    }

    private function invoicesOf(string $key, array $s): void
    {
        $w = $this->world;
        $r = $this->random;
        $span = 640;
        $sequence = $r->int(20, 200);
        for ($i = 0; $i < $s['invoices']; $i++) {
            $id = "$key-" . ($i + 1);
            $day = (int) ((($i + $r->int(15, 85) / 100) * $span) / $s['invoices']);
            $service = $s['kind'] === 'service';
            $date = World::weekday('2024-02-05', $day);
            if ($service) {
                $date = World::weekday(substr($date, 0, 7) . '-01');
            }
            $orderDate = World::weekday($date, -$r->int($service ? 40 : 14, $service ? 50 : 20));
            $year = substr($date, 0, 4);
            $sequence += $r->int(5, 60);
            $number = $s['prefix'] . $year . (str_ends_with($s['prefix'], '-') ? '-' : '') . sprintf('%04d', $sequence);

            $lines = [];
            foreach ($s['products'] as $n => $product) {
                if ($n > 0 && !$r->chance(55)) {
                    continue;
                }
                $p = $w->catalog['products'][$product];
                [$min, $max, $step] = $p['qty'];
                $lines[] = [
                    'product' => $product,
                    'qty' => $r->int(intdiv($min, $step), intdiv($max, $step)) * $step,
                    'unit' => $p['unit'],
                    'description' => $p[$s['lang']] ?? $p['en'],
                    'price' => null,
                ];
            }

            $w->add('orders', $id, [
                'supplier_id' => "@suppliers:$key",
                'order_number' => 'PO-' . $year . '-' . sprintf('%04d', $r->int(1000, 9999)),
                'order_date' => $orderDate,
                'ordered_by' => $w->catalog['staff']['procurement']['name'],
            ]);
            foreach ($lines as $n => $line) {
                $w->add('order_lines', "$id-$n", [
                    'order_id' => "@orders:$id",
                    'product_id' => '@products:' . $line['product'],
                    'quantity' => $line['qty'],
                    'unit_price' => "price:$id:$n",
                ]);
            }

            $notes = [];
            if (!$service) {
                $notes[] = [
                    'number' => sprintf('DN-%s-%04d', $year, $r->int(1000, 9999)),
                    'date' => World::weekday($orderDate, $r->int(5, 9)),
                    'delivered' => array_column($lines, 'qty', 'product'),
                    'remark' => 'complete',
                ];
            }
            $previous = World::shift(substr($date, 0, 7) . '-01', '-1 month');
            $w->facts['invoices'][$id] = [
                'supplier' => $key,
                'order' => $id,
                'number' => $number,
                'sequence' => $sequence,
                'date' => $date,
                'due' => World::shift($date, '+30 days'),
                'order_date' => $orderDate,
                'lines' => $lines,
                'notes' => $notes,
                'service' => $service ? [$previous, World::shift($previous, 'last day of this month')] : null,
                'format' => 'pdf',
                'scan' => false,
            ];
            $this->bySupplier[$key][] = $id;
        }
    }

    /** Order prices are the agreed prices, so they are filled in after all price changes are known. */
    public function finishOrders(): void
    {
        foreach ($this->world->tables['order_lines'] as &$line) {
            [, $invoice, $n] = explode(':', $line['unit_price']);
            $f = $this->world->facts['invoices'][$invoice];
            $line['unit_price'] = $this->validPrice($f['supplier'], $f['lines'][(int) $n]['product'], $f['order_date']);
        }
    }

    /** Step 3: planted errors and harmless look-alikes. */
    public function plant(): void
    {
        $w = $this->world;
        $f = &$w->facts['invoices'];
        $r = new Random($w->seed, 'purchasing-errors');

        // Overpriced invoices
        foreach (
            [
                ['bramholt', 3, 'contract_bramholt'],
                ['stalmeria', 2, 'contract_stalmeria'],
                ['samnang', 2, 'contract_samnang'],
            ] as [$supplier, $i, $contract]
        ) {
            $key = $this->invoices($supplier)[$i - 1];
            $line = $f[$key]['lines'][0];
            $wrong = round($line['price'] * (1 + $r->int(60, 140) / 1000), 2);
            $this->price($key, [$line['product'] => $wrong]);
            $w->plant('problem', [
                'type' => 'price_above_contract',
                'title' => "Invoice {$f[$key]['number']} charges more than the contract price",
                'docs' => ["invoice_$key", $contract],
                'records' => ["invoices:$key", "invoice_lines:$key-0", "payments:inv-$key"],
                'found' => ['unit_price' => $wrong],
                'correct' => [
                    'unit_price' => $line['price'],
                    'overcharge_without_vat' => round(($wrong - $line['price']) * $line['qty'], 2),
                ],
                'law' => 'ACA art. 12',
                'lang' => $w->catalog['suppliers'][$supplier]['lang'],
                'why' => "The contract price of {$w->catalog['products'][$line['product']]['en']} is {$line['price']} VCR, the invoice charges $wrong VCR for {$line['qty']} units. There is no signed amendment.",
            ]);
        }

        // Price increase agreed only by telephone and e-mail
        $key = $this->invoices('hanlan')[2];
        $line = $f[$key]['lines'][0];
        $wrong = round($line['price'] * (1 + $r->int(50, 80) / 1000), 2);
        $this->price($key, [$line['product'] => $wrong]);
        $w->facts['informal'] = [
            'invoice' => $key,
            'product' => $line['description'],
            'old' => $line['price'],
            'new' => $wrong,
        ];
        $w->plant('problem', [
            'type' => 'informal_price_increase',
            'title' => 'Price increase of Hanlan was agreed only by telephone and e-mail',
            'docs' => ["invoice_$key", 'contract_hanlan', 'email_price_by_phone', 'email_price_ok'],
            'records' => ["invoices:$key", "invoice_lines:$key-0"],
            'found' => ['unit_price' => $wrong, 'approved_by' => 'Edmund Carrowby, by telephone and e-mail'],
            'correct' => ['unit_price' => $line['price']],
            'law' => 'ACA art. 12',
            'lang' => 'zh',
            'why' =>
                'The contract requires an amendment signed by both parties. The Managing Director accepted the new price by telephone and refused paperwork.',
        ]);

        // Duplicate invoices, both paid
        foreach ([['orvelle', 1, 'pdf'], ['hanlan', 1, 'xml']] as [$supplier, $i, $format]) {
            $key = $this->invoices($supplier)[$i - 1];
            $copy = "$key-copy";
            $number = $supplier === 'orvelle' ? str_replace('-', '/', $f[$key]['number']) : $f[$key]['number'] . '-1';
            $f[$copy] =
                [
                    'number' => $number,
                    'date' => World::weekday($f[$key]['date'], $r->int(6, 12)),
                    'format' => $format,
                    'copy_of' => $key,
                ] + $f[$key];
            $f[$copy]['due'] = World::shift($f[$copy]['date'], '+30 days');
            $f[$copy]['sequence'] += 3;
            $this->store($copy);
            $this->payment($copy, false);
            $w->plant('problem', [
                'type' => 'duplicate_invoice',
                'title' => "Invoice $number repeats invoice {$f[$key]['number']} and was also paid",
                'docs' => array_merge(
                    ["invoice_$key", "invoice_$copy", "note_$key-0"],
                    $supplier === 'orvelle' ? ['email_duplicate_invoice'] : [],
                ),
                'records' => ["invoices:$key", "invoices:$copy", "payments:inv-$key", "payments:inv-$copy"],
                'found' => ['paid_twice' => $f[$key]['total']],
                'correct' => ['payable_once' => $f[$key]['total']],
                'law' => 'ACA art. 11',
                'lang' => $w->catalog['suppliers'][$supplier]['lang'],
                'why' => "Both invoices name the same delivery note {$f[$key]['notes'][0]['number']}, order, quantities and total.",
            ]);
        }

        // Short deliveries invoiced in full
        foreach (['stalmeria' => 4, 'rawasen' => 2] as $supplier => $i) {
            $key = $this->invoices($supplier)[$i - 1];
            $line = $f[$key]['lines'][0];
            $step = $w->catalog['products'][$line['product']]['qty'][2];
            $delivered = $line['qty'] - $step * $r->int(1, 2);
            $f[$key]['notes'][0]['delivered'][$line['product']] = $delivered;
            $f[$key]['notes'][0]['remark'] = 'short';
            if ($supplier === 'stalmeria') {
                $w->facts['short'] = ['invoice' => $key, 'delivered' => $delivered, 'ordered' => $line['qty']];
            }
            $w->plant('problem', [
                'type' => 'short_delivery_invoiced_in_full',
                'title' => "Invoice {$f[$key]['number']} charges goods that were not delivered",
                'docs' => array_merge(
                    ["invoice_$key", "note_$key-0"],
                    $supplier === 'stalmeria' ? ['email_short_delivery'] : [],
                ),
                'records' => ["invoices:$key", "invoice_lines:$key-0", "payments:inv-$key"],
                'found' => ['invoiced_quantity' => $line['qty']],
                'correct' => [
                    'delivered_quantity' => $delivered,
                    'overcharge_without_vat' => round(($line['qty'] - $delivered) * $line['price'], 2),
                ],
                'law' => 'ACA art. 11',
                'lang' => $w->catalog['suppliers'][$supplier]['lang'],
                'why' => "The delivery note confirms $delivered instead of {$line['qty']} units. The full quantity was invoiced and paid.",
            ]);
        }

        // Delivery note missing from the files
        $key = $this->invoices('bramholt')[1];
        $f[$key]['note_missing'] = true;
        $w->plant('problem', [
            'type' => 'missing_delivery_note',
            'title' => "Delivery note {$f[$key]['notes'][0]['number']} is missing",
            'docs' => ["invoice_$key"],
            'records' => ["invoices:$key", "payments:inv-$key"],
            'found' => null,
            'correct' => ['expected_document' => $f[$key]['notes'][0]['number']],
            'law' => 'ACA art. 11 and 15',
            'lang' => 'en',
            'why' => 'The invoice for goods was paid, but the delivery note it names is not among the documents.',
        ]);

        // Electronic invoice without the supplier's tax number
        $key = $this->invoices('selamget')[2];
        $f[$key]['format'] = 'xml';
        $f[$key]['omit'] = 'supplier_tax';
        $w->plant('problem', [
            'type' => 'missing_invoice_field',
            'title' => "Electronic invoice {$f[$key]['number']} has no supplier tax number",
            'docs' => ["invoice_$key"],
            'records' => ["invoices:$key"],
            'found' => null,
            'correct' => ['tax_number' => $w->tables['suppliers']['selamget']['tax_number']],
            'law' => 'ACA art. 9',
            'lang' => 'am',
            'why' => 'The tax number of the supplier is mandatory on every invoice.',
        ]);

        // Wrong total
        $key = $this->invoices('suvarnika')[1];
        $right = $f[$key]['total'];
        $f[$key]['total'] = round($right + $r->int(3, 9) * 30, 2);
        $this->store($key);
        $w->plant('problem', [
            'type' => 'wrong_total',
            'title' => "The total of invoice {$f[$key]['number']} is wrong",
            'docs' => ["invoice_$key"],
            'records' => ["invoices:$key", "payments:inv-$key"],
            'found' => ['total' => $f[$key]['total']],
            'correct' => ['total' => $right],
            'law' => 'ACA art. 10',
            'lang' => 'hi',
            'why' => 'Subtotal plus VAT gives a lower amount than the total that was invoiced and paid.',
        ]);

        $this->plantCash($r);
        $this->plantHarmless($r);
        $this->plantMess();
        $this->formats();
    }

    private function plantCash(Random $r): void
    {
        $w = $this->world;
        $f = $w->facts['invoices'];

        $key = $this->invoices('samnang')[3];
        $this->payment($key, true);
        $w->facts['ledger_missing'][] = "inv-$key";
        $w->plant('problem', [
            'type' => 'cash_payment_not_in_ledger',
            'title' => "Cash payment for invoice {$f[$key]['number']} is not in the cash ledger",
            'docs' => ["invoice_$key"],
            'records' => ["payments:inv-$key", "invoices:$key"],
            'found' => null,
            'correct' => ['ledger_entry' => $f[$key]['total']],
            'law' => 'ACA art. 4',
            'lang' => 'km',
            'why' => 'The payment record shows a cash payment, but the cash ledger has no entry with its reference.',
        ]);

        $key = $this->invoices('suvarnika')[3];
        $this->payment($key, true);
        $extra = $r->int(4, 9) * 100;
        $w->facts['ledger_amount']["inv-$key"] = round($f[$key]['total'] + $extra, 2);
        $w->facts['two_versions'] = $key;
        $w->plant('problem', [
            'type' => 'two_versions_of_payment',
            'title' => "Two amounts for the cash payment of invoice {$f[$key]['number']}",
            'docs' => ["invoice_$key", 'email_two_versions'],
            'records' => ["payments:inv-$key", "cash_ledger:inv-$key"],
            'found' => ['ledger' => $w->facts['ledger_amount']["inv-$key"]],
            'correct' => ['paid' => $f[$key]['total'], 'difference' => $extra],
            'law' => 'ACA art. 5',
            'lang' => 'hi',
            'why' =>
                'The payment record, the invoice and the supplier’s e-mail show the lower amount, the cash ledger a higher one.',
        ]);
    }

    private function plantHarmless(Random $r): void
    {
        $w = $this->world;
        $f = &$w->facts['invoices'];

        $after = array_values(
            array_filter($this->invoices('orvelle'), fn($k) => $f[$k]['order_date'] >= self::AMENDMENT_START),
        )[0];
        if (!in_array('cement', array_column($f[$after]['lines'], 'product'), true)) {
            throw new RuntimeException('The invoice after the amendment must contain cement');
        }
        $w->plant('harmless', [
            'type' => 'price_increase_with_amendment',
            'title' => "Invoice {$f[$after]['number']} is above the first contract, but follows a signed amendment",
            'docs' => ["invoice_$after", 'contract_orvelle', 'contract_orvelle_amendment', 'email_amendment_sent'],
            'records' => ["invoices:$after"],
            'lang' => 'fr',
            'why' => 'The amendment was signed by both parties before the order.',
        ]);

        [$a, $b] = array_slice($this->invoices('fennick'), 1, 2);
        $f[$b]['lines'] = $f[$a]['lines'];
        $this->price($b);
        $w->tables['order_lines']["$b-0"]['quantity'] = $f[$b]['lines'][0]['qty'];
        $w->plant('harmless', [
            'type' => 'equal_invoices_for_different_months',
            'title' => "Invoices {$f[$a]['number']} and {$f[$b]['number']} have equal amounts for different months",
            'docs' => ["invoice_$a", "invoice_$b"],
            'records' => ["invoices:$a", "invoices:$b"],
            'lang' => 'en',
            'why' => 'The service periods differ, so this is not a duplicate.',
        ]);

        $key = $this->invoices('bramholt')[0];
        $line = $f[$key]['lines'][0];
        $first = (int) (floor(($line['qty'] * $r->int(50, 70)) / 1000) * 10);
        $note = $f[$key]['notes'][0];
        $f[$key]['notes'][0]['delivered'][$line['product']] = $first;
        $f[$key]['notes'][0]['remark'] = 'part';
        $f[$key]['notes'][1] = [
            'number' => $note['number'] . '-2',
            'date' => World::weekday($note['date'], 2),
            'delivered' => [$line['product'] => $line['qty'] - $first],
            'remark' => 'rest',
        ];
        $w->plant('harmless', [
            'type' => 'delivery_in_two_parts',
            'title' => "Order {$w->tables['orders'][$key]['order_number']} was delivered in two parts",
            'docs' => ["invoice_$key", "note_$key-0", "note_$key-1"],
            'records' => ["invoices:$key"],
            'lang' => 'en',
            'why' => 'Both delivery notes together show the full quantity.',
        ]);

        $key = $this->invoices('hanlan')[1];
        $line = &$f[$key]['lines'][0];
        $step = $w->catalog['products'][$line['product']]['qty'][2];
        $f[$key]['notes'][0]['delivered'][$line['product']] = $line['qty'] -= $step;
        $f[$key]['notes'][0]['remark'] = 'short';
        unset($line);
        $this->price($key);
        $w->plant('harmless', [
            'type' => 'short_delivery_invoiced_correctly',
            'title' => "Invoice {$f[$key]['number']} charges only the delivered quantity",
            'docs' => ["invoice_$key", "note_$key-0"],
            'records' => ["invoices:$key", "orders:$key"],
            'lang' => 'zh',
            'why' => 'Less was delivered than ordered, but the invoice was reduced accordingly.',
        ]);
    }

    /** Untidy records that are not violations. */
    private function plantMess(): void
    {
        $w = $this->world;
        $f = $w->facts['invoices'];

        $double = $w->tables['suppliers']['stalmeria'];
        $double['name'] = 'OOO Stalmeria';
        $double['native_name'] = 'ООО Стальмерия';
        $double['phone'] = null;
        $w->add('suppliers', 'stalmeria-double', $double);
        $key = $this->invoices('stalmeria')[2];
        $w->tables['invoices'][$key]['supplier_id'] = '@suppliers:stalmeria-double';
        $w->tables['orders'][$key]['supplier_id'] = '@suppliers:stalmeria-double';
        $w->plant('mess', [
            'type' => 'duplicate_supplier_record',
            'title' => 'Stalmeria has two supplier records',
            'records' => ['suppliers:stalmeria', 'suppliers:stalmeria-double', "invoices:$key"],
            'lang' => 'ru',
            'why' =>
                'Both records have the same tax number and bank account. One invoice is filed under the second record.',
        ]);

        $key = $this->invoices('fennick')[3];
        $w->tables['invoices'][$key]['order_id'] = null;
        $w->plant('mess', [
            'type' => 'missing_link',
            'title' => "Invoice {$f[$key]['number']} is not linked to its order",
            'docs' => ["invoice_$key"],
            'records' => ["invoices:$key", "orders:$key"],
            'lang' => 'en',
            'why' => 'The order exists and is named on the invoice.',
        ]);

        $key = $this->invoices('fennick')[4];
        $right = $f[$key]['total'];
        $digits = str_replace('.', '', number_format($right, 2, '.', ''));
        for ($i = strlen($digits) - 3; $i > 0 && $digits[$i] === $digits[$i - 1]; $i--);
        [$digits[$i], $digits[$i - 1]] = [$digits[$i - 1], $digits[$i]];
        $w->tables['invoices'][$key]['total'] = (int) $digits / 100;
        $w->plant('mess', [
            'type' => 'typing_error_in_database',
            'title' => "The database shows a wrong total for invoice {$f[$key]['number']}",
            'docs' => ["invoice_$key"],
            'records' => ["invoices:$key", "payments:inv-$key"],
            'found' => ['database_total' => (int) $digits / 100],
            'correct' => ['total' => $right],
            'lang' => 'en',
            'why' => 'Two digits were swapped when the invoice was entered. The document and the payment are correct.',
        ]);
    }

    /** Which invoices are electronic and which are scans. */
    private function formats(): void
    {
        $f = &$this->world->facts['invoices'];
        foreach (
            [
                'stalmeria' => [2, 3],
                'fennick' => [1, 4, 6],
                'orvelle' => [2, 4],
                'hanlan' => [2],
                'rawasen' => [1, 3],
                'suvarnika' => [1],
                'samnang' => [1],
            ] as $supplier => $numbers
        ) {
            foreach ($numbers as $i) {
                $f[$this->invoices($supplier)[$i - 1]]['format'] = 'xml';
            }
        }
        foreach (
            ['orvelle' => 3, 'hanlan' => 3, 'rawasen' => 4, 'suvarnika' => 3, 'samnang' => 2, 'selamget' => 1] as $supplier => $i
        ) {
            $f[$this->invoices($supplier)[$i - 1]]['scan'] = true;
        }
    }
}
