<?php

declare(strict_types=1);

namespace Generator;

use DateTimeImmutable;

/** Buildings, leases, sales, rent payments and the cash ledger. */
class Property
{
    private Random $random;

    /**
     * @param  array<string, array<string, array<string, mixed>>>  $catalog  properties, tenants and buyers that this object creates records for
     * @param  list<string>  $cashTenants  tenants who pay in cash
     */
    public function __construct(
        protected readonly World $world,
        private readonly array $catalog,
        private readonly array $cashTenants = ['fr', 'ar', 'km', 'en2'],
        string $stream = 'property',
    ) {
        $this->random = new Random($world->seed, $stream);
    }

    public function createHistory(): void
    {
        $w = $this->world;
        $r = $this->random;
        $free = [];
        foreach ($this->catalog['properties'] as $key => $p) {
            $w->add('properties', $key, ['name' => $p['name'], 'address' => $p['address'] . ', Republic of Valdoria']);
            for ($i = 0; $i < $p['units']; $i++) {
                $number = (string) (100 * (intdiv($i, 4) + 1) + ($i % 4) + 1);
                $area = $r->getInt(38, 96);
                $w->add('units', "$key-$number", [
                    'property_id' => "@properties:$key",
                    'unit_number' => $number,
                    'area_m2' => $area,
                    'list_price' => round(($area * $r->getInt(1500, 1900)) / 500) * 500,
                ]);
                $free[$key][] = "$key-$number";
            }
        }
        $properties = array_keys($free);

        $i = 0;
        foreach ($this->catalog['tenants'] as $key => $person) {
            $unit = array_shift($free[$properties[$i++ % 3]]);
            $rent = round(($w->tables['units'][$unit]['area_m2'] * $r->getInt(130, 165)) / 100) * 10;
            $start = World::shiftDate('2023-06-01', '+' . $r->getInt(0, 11) . ' months');
            $w->add('leases', $key, [
                'unit_id' => "@units:$unit",
                'tenant_name' => $person['name'],
                'tenant_native_name' => $person['native'],
                'signed_date' => World::getWeekday($start, -$r->getInt(8, 20)),
                'start_date' => $start,
                'end_date' => null,
                'monthly_rent' => $rent,
                'deposit' => $rent,
            ]);
            $w->facts['lease'][$key] = ['unit' => $unit, 'rent' => $rent, 'start' => $start];
            $method = in_array($key, $this->cashTenants, true) ? 'cash' : 'bank';
            if ($start >= '2024-01-01') {
                $this->addIncome("deposit-$key", World::getWeekday($start, -5), 'deposit', $method, $rent, $person['name'], [
                    'lease_id' => "@leases:$key",
                ]);
            }
            for (
                $month = new DateTimeImmutable(max($start, '2024-01-01'));
                $month->format('Y') < 2026;
                $month = $month->modify('+1 month')
            ) {
                $this->addIncome(
                    "rent-$key-" . $month->format('Y-m'),
                    World::getWeekday($month->format('Y-m-d'), $r->getInt(0, 2)),
                    'rent',
                    $method,
                    $rent,
                    $person['name'],
                    ['lease_id' => "@leases:$key"],
                );
            }
        }

        $i = 1;
        foreach ($this->catalog['buyers'] as $key => $person) {
            $unit = array_pop($free[$properties[$i++ % 3]]);
            $price = $w->tables['units'][$unit]['list_price'];
            $date = World::getWeekday('2024-03-01', $r->getInt(0, 600));
            $w->add('sales', $key, [
                'unit_id' => "@units:$unit",
                'buyer_name' => $person['name'],
                'buyer_native_name' => $person['native'],
                'contract_date' => $date,
                'contract_price' => $price,
                'discount_reason' => null,
            ]);
            $w->facts['sale'][$key] = ['unit' => $unit, 'date' => $date, 'list' => $price, 'price' => $price];
            $this->addIncome("sale-$key", World::getWeekday($date, $r->getInt(6, 12)), 'sale', 'bank', $price, $person['name'], [
                'sale_id' => "@sales:$key",
            ]);
        }
    }

    private function addIncome(
        string $key,
        string $date,
        string $purpose,
        string $method,
        float $amount,
        string $from,
        array $link,
    ): void {
        $this->world->add(
            'payments',
            $key,
            array_merge(
                [
                    'reference' => null,
                    'payment_date' => $date,
                    'direction' => 'in',
                    'purpose' => $purpose,
                    'method' => $method,
                    'amount' => $amount,
                    'counterparty' => $from,
                    'invoice_id' => null,
                    'lease_id' => null,
                    'sale_id' => null,
                ],
                $link,
            ),
        );
    }

    public function plant(): void
    {
        $w = $this->world;
        $r = new Random($w->seed, 'property-errors');
        $w->facts['missing_receipt'] = 'rent-fr-2025-05';
        $this->plantRentNotInLedger('fr', '2025-05', 'email_tenant_receipt');
        $this->plantRentAboveLease($r, 'ar', ['2025-07', '2025-08', '2025-09']);
        foreach (['ru' => 'email_buyer_cash', 'en' => 'email_envelope'] as $buyer => $email) {
            $this->plantUnderstatedPrice($r, $buyer, $email);
        }
        $this->plantDiscount($r, 'ar', 'No parking space', 'email_discount_ok');
    }

    /** Cash rent that is missing from the ledger. The tenant complains about the missing receipt. */
    protected function plantRentNotInLedger(string $tenant, string $month, string $email): void
    {
        $w = $this->world;
        $key = "rent-$tenant-$month";
        $w->facts['ledger_missing'][] = $key;
        $person = $w->catalog['tenants'][$tenant];
        $when = new DateTimeImmutable("$month-01")->format('F Y');
        $w->plant('problem', [
            'type' => 'cash_payment_not_in_ledger',
            'title' => "The $when cash rent of {$person['name']} is not in the cash ledger",
            'docs' => [$email, "contract_lease_$tenant"],
            'records' => ["payments:$key", "leases:$tenant"],
            'found' => null,
            'correct' => ['ledger_entry' => $w->tables['payments'][$key]['amount']],
            'law' => 'ACA art. 4 and 7',
            'lang' => $person['lang'],
            'why' =>
                'The payment record shows the cash rent, but the ledger has no entry and the tenant did not receive a receipt.',
        ]);
    }

    /** @param list<string> $months three months */
    protected function plantRentAboveLease(Random $r, string $tenant, array $months): void
    {
        $w = $this->world;
        $rent = $w->facts['lease'][$tenant]['rent'];
        $more = $rent + $r->getInt(5, 9) * 10;
        $records = [];
        foreach ($months as $month) {
            $w->tables['payments']["rent-$tenant-$month"]['amount'] = $more;
            $records[] = "payments:rent-$tenant-$month";
        }
        $w->plant('problem', [
            'type' => 'rent_above_lease',
            'title' => "{$w->catalog['tenants'][$tenant]['name']} paid more rent than the lease states",
            'docs' => ["contract_lease_$tenant"],
            'records' => ["leases:$tenant", ...$records],
            'found' => ['rent' => $more],
            'correct' => ['rent' => $rent, 'overpaid' => count($months) * ($more - $rent)],
            'law' => 'PTA art. 5',
            'lang' => $w->catalog['tenants'][$tenant]['lang'],
            'why' => 'For three months a higher rent was received in cash. The lease has no amendment.',
        ]);
    }

    /** The contract states a lower price; the rest was paid in cash. */
    protected function plantUnderstatedPrice(Random $r, string $buyer, string $email): void
    {
        $w = $this->world;
        $sale = &$w->facts['sale'][$buyer];
        $sale['price'] = $sale['list'] - $r->getInt(16, 40) * 500;
        $w->tables['sales'][$buyer]['contract_price'] = $sale['price'];
        $w->tables['payments']["sale-$buyer"]['amount'] = $sale['price'];
        $w->plant('problem', [
            'type' => 'understated_sale_price',
            'title' => "The sale contract of {$w->catalog['buyers'][$buyer]['name']} states a lower price than was paid",
            'docs' => ["contract_sale_$buyer", $email],
            'records' => ["sales:$buyer", "payments:sale-$buyer", 'units:' . $sale['unit']],
            'found' => ['contract_price' => $sale['price']],
            'correct' => ['real_price' => $sale['list'], 'cash_part' => $sale['list'] - $sale['price']],
            'law' => 'PTA art. 3; ACA art. 4 and 6',
            'lang' => $w->catalog['buyers'][$buyer]['lang'],
            'why' =>
                'The e-mail names the real price and a cash part. The cash is above the legal limit and appears neither in the payment records nor in the cash ledger.',
        ]);
    }

    /** Harmless: a discount with a recorded reason. */
    protected function plantDiscount(Random $r, string $buyer, string $reason, string $document): void
    {
        $w = $this->world;
        $sale = &$w->facts['sale'][$buyer];
        $sale['price'] = $sale['list'] - $r->getInt(6, 12) * 500;
        $w->tables['sales'][$buyer]['contract_price'] = $sale['price'];
        $w->tables['payments']["sale-$buyer"]['amount'] = $sale['price'];
        $w->tables['sales'][$buyer]['discount_reason'] = $reason;
        $w->plant('harmless', [
            'type' => 'documented_discount',
            'title' => "Discount for {$w->catalog['buyers'][$buyer]['name']}",
            'docs' => [$document],
            'records' => ["sales:$buyer", 'units:' . $sale['unit']],
            'law' => 'PTA art. 4',
            'lang' => $w->catalog['buyers'][$buyer]['lang'],
            'why' => 'The reason of the discount is recorded, and the contract states the full price paid.',
        ]);
    }

    /** The ledger is written last, from all cash payments. */
    public function addLedger(): void
    {
        $w = $this->world;
        $late = null;
        $isFirst = !isset($w->tables['cash_ledger']);
        foreach ($w->tables['payments'] as $key => $p) {
            if (
                $p['method'] !== 'cash'
                || in_array($key, $w->facts['ledger_missing'], true)
                || isset($w->tables['cash_ledger'][$key])
            ) {
                continue;
            }
            $date = $p['payment_date'];
            if ($isFirst && $late === null && $p['purpose'] === 'rent' && new DateTimeImmutable($date)->format('N') === '5') {
                $late = $key;
                $date = World::shiftDate($date, '+3 days');
            }
            $w->add('cash_ledger', $key, [
                'entry_date' => $date,
                'direction' => $p['direction'],
                'amount' => $w->facts['ledger_amount'][$key] ?? $p['amount'],
                'payment_reference' => "#payments:$key",
                'description' => ucfirst($p['purpose']) . ', ' . $p['counterparty'],
            ]);
        }
        if (!$isFirst) {
            return;
        }
        $w->plant('harmless', [
            'type' => 'ledger_entry_next_working_day',
            'title' => 'A cash payment on Friday was entered on Monday',
            'records' => ["payments:$late", "cash_ledger:$late"],
            'law' => 'ACA art. 4',
            'lang' => 'en',
            'why' => 'The next working day is still in time.',
        ]);
    }
}
