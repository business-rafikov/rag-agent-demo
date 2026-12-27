<?php

declare(strict_types=1);

namespace Generator;

use RuntimeException;

/** Suppliers, orders, invoices, delivery notes and supplier payments. */
class Purchasing
{
    public const AMENDMENT_START = '2025-03-03';

    protected const FIRST_DAY = '2024-02-05';

    /** Days between the first and the last invoice */
    protected const DAYS = 640;

    private const VAT_PERCENT = 10;

    protected Random $random;

    /** @var array<string, array<string, list<array{from: string, price: float}>>> valid prices by supplier and product */
    public array $prices = [];

    /** @var array<string, list<string>> invoice keys by supplier */
    protected array $bySupplier = [];

    /** @param array<string, array<string, mixed>> $suppliers part of the catalogue that this object creates records for */
    public function __construct(
        protected readonly World $world,
        private readonly array $suppliers,
        string $stream = 'purchasing',
    ) {
        $this->random = new Random($world->seed, $stream);
    }

    /** Step 1: a history without errors. */
    public function createHistory(): void
    {
        $w = $this->world;
        foreach (array_diff_key($w->catalog['products'], $w->tables['products'] ?? []) as $key => $p) {
            $w->add('products', $key, ['name' => $p['en'], 'unit' => $p['unit']]);
        }

        foreach ($this->suppliers as $key => $s) {
            $n = count($w->tables['suppliers'] ?? []) + 1;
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
                $this->prices[$key][$product] = [['from' => '2024-01-01', 'price' => $this->random->getMoney(...$range)]];
            }
            $this->addInvoicesOf($key, $s);
        }
        $this->addRaises();
        foreach (array_merge(...array_values($this->bySupplier)) as $invoice) {
            $this->updatePrices($invoice);
        }
        foreach (array_merge(...array_values($this->bySupplier)) as $invoice) {
            $this->addPayment($invoice);
        }
    }

    /** Agreed price increases. */
    protected function addRaises(): void
    {
        $this->addRaise('orvelle', 'cement', self::AMENDMENT_START, 4, 7);
        foreach (['cable', 'switch'] as $product) {
            $this->addRaise('rawasen', $product, '2025-01-01', 3, 6);
        }
    }

    public function getValidPrice(string $supplier, string $product, string $date): float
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
    public function getInvoices(string $supplier): array
    {
        return $this->bySupplier[$supplier];
    }

    /** Recalculates lines and totals of an invoice from its unit prices. */
    public function updatePrices(string $key, array $overrides = []): void
    {
        $facts = &$this->world->facts['invoices'][$key];
        $subtotal = 0.0;
        foreach ($facts['lines'] as &$line) {
            $line['price'] =
                $overrides[$line['product']] ??
                ($line['price'] ?? $this->getValidPrice($facts['supplier'], $line['product'], $facts['order_date']));
            $line['amount'] = round($line['price'] * $line['qty'], 2);
            $subtotal += $line['amount'];
        }
        unset($line);
        $facts['subtotal'] = round($subtotal, 2);
        // In whole cents: 0.1 has no exact binary value, so half cents could be rounded the wrong way
        $facts['vat'] = round(round($subtotal * 100) * self::VAT_PERCENT / 100) / 100;
        $facts['total'] = round($facts['subtotal'] + $facts['vat'], 2);
        $this->saveInvoice($key);
    }

    /** Writes an invoice and its order to the database tables. */
    public function saveInvoice(string $key): void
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

    public function addPayment(string $key, ?bool $isCash = null): void
    {
        $w = $this->world;
        $f = $w->facts['invoices'][$key];
        $isCash ??= $f['total'] <= 4500 && $this->random->isDrawn(45);
        $w->tables['payments']["inv-$key"] = [
            'reference' => null,
            'payment_date' => World::getWeekday($f['date'], $this->random->getInt(10, 26)),
            'direction' => 'out',
            'purpose' => 'invoice',
            'method' => $isCash ? 'cash' : 'bank',
            'amount' => $f['total'],
            'counterparty' => $w->catalog['suppliers'][$f['supplier']]['latin'],
            'invoice_id' => "@invoices:$key",
            'lease_id' => null,
            'sale_id' => null,
        ];
    }

    protected function addRaise(string $supplier, string $product, string $from, int $min, int $max): void
    {
        $old = $this->prices[$supplier][$product][0]['price'];
        $this->prices[$supplier][$product][] = [
            'from' => $from,
            'price' => round($old * (1 + $this->random->getInt($min * 10, $max * 10) / 1000), 2),
        ];
    }

    private function addInvoicesOf(string $key, array $s): void
    {
        $w = $this->world;
        $r = $this->random;
        $sequence = $r->getInt(20, 200);
        for ($i = 0; $i < $s['invoices']; $i++) {
            $id = "$key-" . ($i + 1);
            $isService = $s['kind'] === 'service';
            [$date, $period] = $this->getDates($s, $i);
            $orderDate = World::getWeekday($date, -$r->getInt($isService ? 40 : 14, $isService ? 50 : 20));
            $year = substr($date, 0, 4);
            $sequence += $r->getInt(5, 60);
            $number = $s['prefix'] . $year . (str_ends_with($s['prefix'], '-') ? '-' : '') . sprintf('%04d', $sequence);

            $lines = [];
            foreach ($s['products'] as $n => $product) {
                if ($n > 0 && !$r->isDrawn(55)) {
                    continue;
                }
                $p = $w->catalog['products'][$product];
                [$min, $max, $step] = $p['qty'];
                $lines[] = [
                    'product' => $product,
                    'qty' => $r->getInt(intdiv($min, $step), intdiv($max, $step)) * $step,
                    'unit' => $p['unit'],
                    'description' => $p[$s['lang']] ?? $p['en'],
                    'price' => null,
                ];
            }

            $w->add('orders', $id, [
                'supplier_id' => "@suppliers:$key",
                'order_number' => $this->getUnusedNumber('PO', $year),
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
            if (!$isService) {
                $notes[] = [
                    'number' => $this->getUnusedNumber('DN', $year),
                    'date' => World::getWeekday($orderDate, $r->getInt(5, 9)),
                    'delivered' => array_column($lines, 'qty', 'product'),
                    'remark' => 'complete',
                ];
            }
            $w->facts['invoices'][$id] = [
                'supplier' => $key,
                'order' => $id,
                'number' => $number,
                'sequence' => $sequence,
                'date' => $date,
                'due' => World::shiftDate($date, '+30 days'),
                'order_date' => $orderDate,
                'lines' => $lines,
                'notes' => $notes,
                'service' => $period,
                'format' => 'pdf',
                'is_scan' => false,
            ];
            $this->bySupplier[$key][] = $id;
        }
    }

    /** @return array{string, array{string, string}|null} date of an invoice and the period of a service */
    protected function getDates(array $supplier, int $i): array
    {
        $day = (int) ((($i + $this->random->getInt(15, 85) / 100) * self::DAYS) / $supplier['invoices']);
        $date = World::getWeekday(self::FIRST_DAY, $day);
        if ($supplier['kind'] !== 'service') {
            return [$date, null];
        }
        $date = World::getWeekday(substr($date, 0, 7) . '-01');
        $previous = World::shiftDate(substr($date, 0, 7) . '-01', '-1 month');

        return [$date, [$previous, World::shiftDate($previous, 'last day of this month')]];
    }

    private function getUnusedNumber(string $prefix, string $year): string
    {
        do {
            $number = sprintf('%s-%s-%04d', $prefix, $year, $this->random->getInt(1000, 9999));
        } while (isset($this->world->facts['numbers'][$number]));
        $this->world->facts['numbers'][$number] = true;

        return $number;
    }

    /** Order prices are the agreed prices, so they are filled in after all price changes are known. */
    public function finishOrders(): void
    {
        foreach ($this->world->tables['order_lines'] as &$line) {
            if (!is_string($line['unit_price'])) {
                continue;
            }
            [, $invoice, $n] = explode(':', $line['unit_price']);
            $f = $this->world->facts['invoices'][$invoice];
            $line['unit_price'] = $this->getValidPrice($f['supplier'], $f['lines'][(int) $n]['product'], $f['order_date']);
        }
    }

    /** Step 3: planted errors and harmless look-alikes. */
    public function plant(): void
    {
        $w = $this->world;
        $f = &$w->facts['invoices'];
        $r = new Random($w->seed, 'purchasing-errors');
        foreach (['bramholt' => 3, 'stalmeria' => 2, 'samnang' => 2] as $supplier => $i) {
            $this->plantOverprice($r, $this->getInvoices($supplier)[$i - 1], "contract_$supplier");
        }
        $key = $this->getInvoices('hanlan')[2];
        $w->facts['informal'] = ['invoice' => $key] + $this->plantInformalIncrease($r, $key, ['email_price_by_phone', 'email_price_ok']);
        $this->plantDuplicate($r, $this->getInvoices('orvelle')[0], 'pdf', ['email_duplicate_invoice']);
        $this->plantDuplicate($r, $this->getInvoices('hanlan')[0], 'xml');
        $key = $this->getInvoices('stalmeria')[3];
        $w->facts['short'] = ['invoice' => $key] + $this->plantShortDelivery($r, $key, ['email_short_delivery']);
        $this->plantShortDelivery($r, $this->getInvoices('rawasen')[1]);
        $this->plantMissingNote($this->getInvoices('bramholt')[1]);
        $this->plantMissingTaxNumber($this->getInvoices('selamget')[2]);
        $this->plantWrongTotal($r, $this->getInvoices('suvarnika')[1]);
        $this->plantNotInLedger($this->getInvoices('samnang')[3]);
        $w->facts['two_versions'] = $this->getInvoices('suvarnika')[3];
        $this->plantTwoVersions($r, $w->facts['two_versions'], 'email_two_versions');

        $this->plantAfterAmendment('orvelle', 'cement', self::AMENDMENT_START, ['email_amendment_sent']);
        $this->plantEqualInvoices(...array_slice($this->getInvoices('fennick'), 1, 2));
        $this->plantDeliveryInTwoParts($r, $this->getInvoices('bramholt')[0]);
        $this->plantShortInvoicedCorrectly($this->getInvoices('hanlan')[1]);

        $this->plantDoubleSupplier('stalmeria', 'OOO Stalmeria', 'ООО Стальмерия', [$this->getInvoices('stalmeria')[2]]);
        $this->plantMissingLink($this->getInvoices('fennick')[3]);
        $this->plantTypingError($this->getInvoices('fennick')[4]);
        $this->setFormats();
    }

    private function getLanguage(string $invoice): string
    {
        return $this->world->catalog['suppliers'][$this->world->facts['invoices'][$invoice]['supplier']]['lang'];
    }

    /** @param string $agreed document with the agreed price */
    protected function plantOverprice(Random $r, string $key, string $agreed): void
    {
        $w = $this->world;
        $f = $w->facts['invoices'][$key];
        $line = $f['lines'][0];
        $wrong = round($line['price'] * (1 + $r->getInt(60, 140) / 1000), 2);
        $this->updatePrices($key, [$line['product'] => $wrong]);
        $source = str_starts_with($agreed, 'contract') ? 'contract price' : 'price in the price list';
        $w->plant('problem', [
            'type' => 'price_above_contract',
            'title' => "Invoice {$f['number']} charges more than the $source",
            'docs' => ["invoice_$key", $agreed],
            'records' => ["invoices:$key", "invoice_lines:$key-0", "payments:inv-$key"],
            'found' => ['unit_price' => $wrong],
            'correct' => [
                'unit_price' => $line['price'],
                'overcharge_without_vat' => round(($wrong - $line['price']) * $line['qty'], 2),
            ],
            'law' => 'ACA art. 12',
            'lang' => $this->getLanguage($key),
            'why' => "The $source of {$w->catalog['products'][$line['product']]['en']} is {$line['price']} VCR, the invoice charges $wrong VCR for {$line['qty']} units. There is no signed amendment.",
        ]);
    }

    /**
     * Price increase agreed only by telephone and e-mail.
     *
     * @return array{product: string, old: float, new: float} values for the e-mails
     */
    protected function plantInformalIncrease(Random $r, string $key, array $emails): array
    {
        $w = $this->world;
        $f = $w->facts['invoices'][$key];
        $line = $f['lines'][0];
        $wrong = round($line['price'] * (1 + $r->getInt(50, 80) / 1000), 2);
        $this->updatePrices($key, [$line['product'] => $wrong]);
        $name = strtok($w->catalog['suppliers'][$f['supplier']]['latin'], ' ');
        $w->plant('problem', [
            'type' => 'informal_price_increase',
            'title' => "Price increase of $name was agreed only by telephone and e-mail",
            'docs' => ["invoice_$key", "contract_{$f['supplier']}", ...$emails],
            'records' => ["invoices:$key", "invoice_lines:$key-0"],
            'found' => ['unit_price' => $wrong, 'approved_by' => 'Edmund Carrowby, by telephone and e-mail'],
            'correct' => ['unit_price' => $line['price']],
            'law' => 'ACA art. 12',
            'lang' => $this->getLanguage($key),
            'why' =>
                'The contract requires an amendment signed by both parties. The Managing Director accepted the new price by telephone and refused paperwork.',
        ]);

        return ['product' => $line['description'], 'old' => $line['price'], 'new' => $wrong];
    }

    /** The same delivery is invoiced again under a similar number, and both invoices are paid. */
    protected function plantDuplicate(Random $r, string $key, string $format, array $emails = []): string
    {
        $w = $this->world;
        $f = &$w->facts['invoices'];
        $copy = "$key-copy";
        $first = $f[$key]['number'];
        $number = str_contains($first, '-') ? str_replace('-', '/', $first) : "$first-1";
        $f[$copy] =
            [
                'number' => $number,
                'date' => World::getWeekday($f[$key]['date'], $r->getInt(6, 12)),
                'format' => $format,
                'copy_of' => $key,
            ] + $f[$key];
        $f[$copy]['due'] = World::shiftDate($f[$copy]['date'], '+30 days');
        $f[$copy]['sequence'] += 3;
        $this->saveInvoice($copy);
        $this->addPayment($copy, false);
        $w->plant('problem', [
            'type' => 'duplicate_invoice',
            'title' => "Invoice $number repeats invoice $first and was also paid",
            'docs' => ["invoice_$key", "invoice_$copy", "note_$key-0", ...$emails],
            'records' => ["invoices:$key", "invoices:$copy", "payments:inv-$key", "payments:inv-$copy"],
            'found' => ['paid_twice' => $f[$key]['total']],
            'correct' => ['payable_once' => $f[$key]['total']],
            'law' => 'ACA art. 11',
            'lang' => $this->getLanguage($key),
            'why' => "Both invoices name the same delivery note {$f[$key]['notes'][0]['number']}, order, quantities and total.",
        ]);

        return $copy;
    }

    /**
     * Less was delivered than invoiced.
     *
     * @return array{delivered: float, ordered: float} values for the e-mail
     */
    protected function plantShortDelivery(Random $r, string $key, array $emails = []): array
    {
        $w = $this->world;
        $f = &$w->facts['invoices'][$key];
        $line = $f['lines'][0];
        $step = $w->catalog['products'][$line['product']]['qty'][2];
        $delivered = $line['qty'] - $step * $r->getInt(1, 2);
        $f['notes'][0]['delivered'][$line['product']] = $delivered;
        $f['notes'][0]['remark'] = 'short';
        $w->plant('problem', [
            'type' => 'short_delivery_invoiced_in_full',
            'title' => "Invoice {$f['number']} charges goods that were not delivered",
            'docs' => ["invoice_$key", "note_$key-0", ...$emails],
            'records' => ["invoices:$key", "invoice_lines:$key-0", "payments:inv-$key"],
            'found' => ['invoiced_quantity' => $line['qty']],
            'correct' => [
                'delivered_quantity' => $delivered,
                'overcharge_without_vat' => round(($line['qty'] - $delivered) * $line['price'], 2),
            ],
            'law' => 'ACA art. 11',
            'lang' => $this->getLanguage($key),
            'why' => "The delivery note confirms $delivered instead of {$line['qty']} units. The full quantity was invoiced and paid.",
        ]);

        return ['delivered' => $delivered, 'ordered' => $line['qty']];
    }

    protected function plantMissingNote(string $key): void
    {
        $f = &$this->world->facts['invoices'][$key];
        $f['is_note_missing'] = true;
        $this->world->plant('problem', [
            'type' => 'missing_delivery_note',
            'title' => "Delivery note {$f['notes'][0]['number']} is missing",
            'docs' => ["invoice_$key"],
            'records' => ["invoices:$key", "payments:inv-$key"],
            'found' => null,
            'correct' => ['expected_document' => $f['notes'][0]['number']],
            'law' => 'ACA art. 11 and 15',
            'lang' => $this->getLanguage($key),
            'why' => 'The invoice for goods was paid, but the delivery note it names is not among the documents.',
        ]);
    }

    /** Electronic invoice without the supplier's tax number. */
    protected function plantMissingTaxNumber(string $key): void
    {
        $f = &$this->world->facts['invoices'][$key];
        $f['format'] = 'xml';
        $f['omit'] = 'supplier_tax';
        $this->world->plant('problem', [
            'type' => 'missing_invoice_field',
            'title' => "Electronic invoice {$f['number']} has no supplier tax number",
            'docs' => ["invoice_$key"],
            'records' => ["invoices:$key"],
            'found' => null,
            'correct' => ['tax_number' => $this->world->tables['suppliers'][$f['supplier']]['tax_number']],
            'law' => 'ACA art. 9',
            'lang' => $this->getLanguage($key),
            'why' => 'The tax number of the supplier is mandatory on every invoice.',
        ]);
    }

    protected function plantWrongTotal(Random $r, string $key): void
    {
        $f = &$this->world->facts['invoices'][$key];
        $right = $f['total'];
        $f['total'] = round($right + $r->getInt(3, 9) * 30, 2);
        $this->saveInvoice($key);
        $this->world->plant('problem', [
            'type' => 'wrong_total',
            'title' => "The total of invoice {$f['number']} is wrong",
            'docs' => ["invoice_$key"],
            'records' => ["invoices:$key", "payments:inv-$key"],
            'found' => ['total' => $f['total']],
            'correct' => ['total' => $right],
            'law' => 'ACA art. 10',
            'lang' => $this->getLanguage($key),
            'why' => 'Subtotal plus VAT gives a lower amount than the total that was invoiced and paid.',
        ]);
    }

    protected function plantNotInLedger(string $key): void
    {
        $w = $this->world;
        $f = $w->facts['invoices'][$key];
        $this->addPayment($key, true);
        $w->facts['ledger_missing'][] = "inv-$key";
        $w->plant('problem', [
            'type' => 'cash_payment_not_in_ledger',
            'title' => "Cash payment for invoice {$f['number']} is not in the cash ledger",
            'docs' => ["invoice_$key"],
            'records' => ["payments:inv-$key", "invoices:$key"],
            'found' => null,
            'correct' => ['ledger_entry' => $f['total']],
            'law' => 'ACA art. 4',
            'lang' => $this->getLanguage($key),
            'why' => 'The payment record shows a cash payment, but the cash ledger has no entry with its reference.',
        ]);
    }

    /** The cash ledger shows a higher amount than was paid. */
    protected function plantTwoVersions(Random $r, string $key, string $email): void
    {
        $w = $this->world;
        $f = $w->facts['invoices'][$key];
        $this->addPayment($key, true);
        $extra = $r->getInt(4, 9) * 100;
        $w->facts['ledger_amount']["inv-$key"] = round($f['total'] + $extra, 2);
        $w->plant('problem', [
            'type' => 'two_versions_of_payment',
            'title' => "Two amounts for the cash payment of invoice {$f['number']}",
            'docs' => ["invoice_$key", $email],
            'records' => ["payments:inv-$key", "cash_ledger:inv-$key"],
            'found' => ['ledger' => $w->facts['ledger_amount']["inv-$key"]],
            'correct' => ['paid' => $f['total'], 'difference' => $extra],
            'law' => 'ACA art. 5',
            'lang' => $this->getLanguage($key),
            'why' =>
                'The payment record, the invoice and the supplier’s e-mail show the lower amount, the cash ledger a higher one.',
        ]);
    }

    /** Harmless: the first invoice with this product after a signed amendment. */
    protected function plantAfterAmendment(string $supplier, string $product, string $from, array $emails = []): void
    {
        $f = $this->world->facts['invoices'];
        $key =
            array_find(
                $this->getInvoices($supplier),
                fn($k) => $f[$k]['order_date'] >= $from && in_array($product, array_column($f[$k]['lines'], 'product'), true),
            ) ?? throw new RuntimeException("No invoice of $supplier with $product after the amendment");
        $this->world->plant('harmless', [
            'type' => 'price_increase_with_amendment',
            'title' => "Invoice {$f[$key]['number']} is above the first contract, but follows a signed amendment",
            'docs' => ["invoice_$key", "contract_$supplier", "contract_{$supplier}_amendment", ...$emails],
            'records' => ["invoices:$key"],
            'lang' => $this->getLanguage($key),
            'why' => 'The amendment was signed by both parties before the order.',
        ]);
    }

    /** Harmless: equal amounts for different periods. */
    protected function plantEqualInvoices(string $a, string $b): void
    {
        $w = $this->world;
        $f = &$w->facts['invoices'];
        $f[$b]['lines'] = $f[$a]['lines'];
        $this->updatePrices($b);
        foreach ($f[$b]['lines'] as $n => $line) {
            $w->tables['order_lines']["$b-$n"]['quantity'] = $line['qty'];
        }
        $w->plant('harmless', [
            'type' => 'equal_invoices_for_different_months',
            'title' => "Invoices {$f[$a]['number']} and {$f[$b]['number']} have equal amounts for different months",
            'docs' => ["invoice_$a", "invoice_$b"],
            'records' => ["invoices:$a", "invoices:$b"],
            'lang' => $this->getLanguage($a),
            'why' => 'The service periods differ, so this is not a duplicate.',
        ]);
    }

    /** Harmless: two delivery notes for one order. */
    protected function plantDeliveryInTwoParts(Random $r, string $key): void
    {
        $w = $this->world;
        $f = &$w->facts['invoices'][$key];
        $line = $f['lines'][0];
        $step = $w->catalog['products'][$line['product']]['qty'][2];
        $first = (int) floor(($line['qty'] * $r->getInt(50, 70)) / 100 / $step) * $step;
        $note = $f['notes'][0];
        $f['notes'][0]['delivered'][$line['product']] = $first;
        $f['notes'][0]['remark'] = 'part';
        $f['notes'][1] = [
            'number' => $note['number'] . '-2',
            'date' => World::getWeekday($note['date'], 2),
            'delivered' => [$line['product'] => $line['qty'] - $first],
            'remark' => 'rest',
        ];
        $w->plant('harmless', [
            'type' => 'delivery_in_two_parts',
            'title' => "Order {$w->tables['orders'][$key]['order_number']} was delivered in two parts",
            'docs' => ["invoice_$key", "note_$key-0", "note_$key-1"],
            'records' => ["invoices:$key"],
            'lang' => $this->getLanguage($key),
            'why' => 'Both delivery notes together show the full quantity.',
        ]);
    }

    /** Harmless: less was delivered, and the invoice was reduced. */
    protected function plantShortInvoicedCorrectly(string $key): void
    {
        $w = $this->world;
        $f = &$w->facts['invoices'][$key];
        $line = &$f['lines'][0];
        $step = $w->catalog['products'][$line['product']]['qty'][2];
        $f['notes'][0]['delivered'][$line['product']] = $line['qty'] -= $step;
        $f['notes'][0]['remark'] = 'short';
        unset($line);
        $this->updatePrices($key);
        $w->plant('harmless', [
            'type' => 'short_delivery_invoiced_correctly',
            'title' => "Invoice {$f['number']} charges only the delivered quantity",
            'docs' => ["invoice_$key", "note_$key-0"],
            'records' => ["invoices:$key", "orders:$key"],
            'lang' => $this->getLanguage($key),
            'why' => 'Less was delivered than ordered, but the invoice was reduced accordingly.',
        ]);
    }

    /**
     * Untidy: the same supplier was entered twice.
     *
     * @param  list<string>  $invoices  filed under the second record
     */
    protected function plantDoubleSupplier(string $supplier, string $name, string $nativeName, array $invoices): void
    {
        $w = $this->world;
        $double = ['name' => $name, 'native_name' => $nativeName, 'phone' => null] + $w->tables['suppliers'][$supplier];
        $w->add('suppliers', "$supplier-double", array_replace($w->tables['suppliers'][$supplier], $double));
        foreach ($invoices as $key) {
            $w->tables['invoices'][$key]['supplier_id'] = "@suppliers:$supplier-double";
            $w->tables['orders'][$key]['supplier_id'] = "@suppliers:$supplier-double";
        }
        $latin = explode(' ', $w->catalog['suppliers'][$supplier]['latin'])[0];
        $w->plant('mess', [
            'type' => 'duplicate_supplier_record',
            'title' => "$latin has two supplier records",
            'records' => [
                "suppliers:$supplier",
                "suppliers:$supplier-double",
                ...array_map(fn($key) => "invoices:$key", $invoices),
            ],
            'lang' => $w->catalog['suppliers'][$supplier]['lang'],
            'why' =>
                'Both records have the same tax number and bank account. ' .
                (count($invoices) === 1 ? 'One invoice is' : 'Some invoices are') .
                ' filed under the second record.',
        ]);
    }

    protected function plantMissingLink(string $key): void
    {
        $w = $this->world;
        $w->tables['invoices'][$key]['order_id'] = null;
        $w->plant('mess', [
            'type' => 'missing_link',
            'title' => "Invoice {$w->facts['invoices'][$key]['number']} is not linked to its order",
            'docs' => ["invoice_$key"],
            'records' => ["invoices:$key", "orders:$key"],
            'lang' => $this->getLanguage($key),
            'why' => 'The order exists and is named on the invoice.',
        ]);
    }

    /** Untidy: two digits of the total were swapped in the database. */
    protected function plantTypingError(string $key): void
    {
        $w = $this->world;
        $f = $w->facts['invoices'][$key];
        $right = $f['total'];
        $digits = str_replace('.', '', number_format($right, 2, '.', ''));
        for ($i = strlen($digits) - 3; $i > 0 && $digits[$i] === $digits[$i - 1]; $i--);
        [$digits[$i], $digits[$i - 1]] = [$digits[$i - 1], $digits[$i]];
        $w->tables['invoices'][$key]['total'] = (int) $digits / 100;
        $w->plant('mess', [
            'type' => 'typing_error_in_database',
            'title' => "The database shows a wrong total for invoice {$f['number']}",
            'docs' => ["invoice_$key"],
            'records' => ["invoices:$key", "payments:inv-$key"],
            'found' => ['database_total' => (int) $digits / 100],
            'correct' => ['total' => $right],
            'lang' => $this->getLanguage($key),
            'why' => 'Two digits were swapped when the invoice was entered. The document and the payment are correct.',
        ]);
    }

    /** Which invoices are electronic and which are scans. */
    private function setFormats(): void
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
                $f[$this->getInvoices($supplier)[$i - 1]]['format'] = 'xml';
            }
        }
        foreach (
            ['orvelle' => 3, 'hanlan' => 3, 'rawasen' => 4, 'suvarnika' => 3, 'samnang' => 2, 'selamget' => 1] as $supplier => $i
        ) {
            $f[$this->getInvoices($supplier)[$i - 1]]['is_scan'] = true;
        }
    }
}
