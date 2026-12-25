<?php

declare(strict_types=1);

namespace Generator;

use DateTimeImmutable;

/** Buildings, leases, sales, rent payments and the cash ledger. */
final class Property
{
    private const CASH_TENANTS = ['fr', 'ar', 'km', 'en2'];

    private Random $random;

    public function __construct(private readonly World $world)
    {
        $this->random = new Random($world->seed, 'property');
    }

    public function history(): void
    {
        $w = $this->world;
        $r = $this->random;
        $free = [];
        foreach ($w->catalog['properties'] as $key => $p) {
            $w->add('properties', $key, ['name' => $p['name'], 'address' => $p['address'] . ', Republic of Valdoria']);
            for ($i = 0; $i < $p['units']; $i++) {
                $number = (string) (100 * (intdiv($i, 4) + 1) + ($i % 4) + 1);
                $area = $r->int(38, 96);
                $w->add('units', "$key-$number", [
                    'property_id' => "@properties:$key",
                    'unit_number' => $number,
                    'area_m2' => $area,
                    'list_price' => round(($area * $r->int(1500, 1900)) / 500) * 500,
                ]);
                $free[$key][] = "$key-$number";
            }
        }
        $properties = array_keys($free);

        $i = 0;
        foreach ($w->catalog['tenants'] as $key => $person) {
            $unit = array_shift($free[$properties[$i++ % 3]]);
            $rent = round(($w->tables['units'][$unit]['area_m2'] * $r->int(130, 165)) / 100) * 10;
            $start = World::shift('2023-06-01', '+' . $r->int(0, 11) . ' months');
            $w->add('leases', $key, [
                'unit_id' => "@units:$unit",
                'tenant_name' => $person['name'],
                'tenant_native_name' => $person['native'],
                'signed_date' => World::weekday($start, -$r->int(8, 20)),
                'start_date' => $start,
                'end_date' => null,
                'monthly_rent' => $rent,
                'deposit' => $rent,
            ]);
            $w->facts['lease'][$key] = ['unit' => $unit, 'rent' => $rent, 'start' => $start];
            $method = in_array($key, self::CASH_TENANTS, true) ? 'cash' : 'bank';
            if ($start >= '2024-01-01') {
                $this->income("deposit-$key", World::weekday($start, -5), 'deposit', $method, $rent, $person['name'], [
                    'lease_id' => "@leases:$key",
                ]);
            }
            for (
                $month = new DateTimeImmutable(max($start, '2024-01-01'));
                $month->format('Y') < 2026;
                $month = $month->modify('+1 month')
            ) {
                $this->income(
                    "rent-$key-" . $month->format('Y-m'),
                    World::weekday($month->format('Y-m-d'), $r->int(0, 2)),
                    'rent',
                    $method,
                    $rent,
                    $person['name'],
                    ['lease_id' => "@leases:$key"],
                );
            }
        }

        $i = 1;
        foreach ($w->catalog['buyers'] as $key => $person) {
            $unit = array_pop($free[$properties[$i++ % 3]]);
            $price = $w->tables['units'][$unit]['list_price'];
            $date = World::weekday('2024-03-01', $r->int(0, 600));
            $w->add('sales', $key, [
                'unit_id' => "@units:$unit",
                'buyer_name' => $person['name'],
                'buyer_native_name' => $person['native'],
                'contract_date' => $date,
                'contract_price' => $price,
                'discount_reason' => null,
            ]);
            $w->facts['sale'][$key] = ['unit' => $unit, 'date' => $date, 'list' => $price, 'price' => $price];
            $this->income("sale-$key", World::weekday($date, $r->int(6, 12)), 'sale', 'bank', $price, $person['name'], [
                'sale_id' => "@sales:$key",
            ]);
        }
    }

    private function income(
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
        $payments = &$w->tables['payments'];

        // Cash rent missing from the ledger
        $key = 'rent-fr-2025-05';
        $w->facts['ledger_missing'][] = $key;
        $w->facts['missing_receipt'] = $key;
        $w->plant('problem', [
            'type' => 'cash_payment_not_in_ledger',
            'title' => 'The May 2025 cash rent of Maëlle Dutrevoy is not in the cash ledger',
            'docs' => ['email_tenant_receipt', 'contract_lease_fr'],
            'records' => ["payments:$key", 'leases:fr'],
            'found' => null,
            'correct' => ['ledger_entry' => $payments[$key]['amount']],
            'law' => 'ACA art. 4 and 7',
            'lang' => 'fr',
            'why' =>
                'The payment record shows the cash rent, but the ledger has no entry and the tenant did not receive a receipt.',
        ]);

        // Rent above the lease
        $rent = $w->facts['lease']['ar']['rent'];
        $more = $rent + $r->int(5, 9) * 10;
        $records = [];
        foreach (['2025-07', '2025-08', '2025-09'] as $month) {
            $payments["rent-ar-$month"]['amount'] = $more;
            $records[] = "payments:rent-ar-$month";
        }
        $w->plant('problem', [
            'type' => 'rent_above_lease',
            'title' => 'Yasmira Al-Tamrani paid more rent than the lease states',
            'docs' => ['contract_lease_ar'],
            'records' => ['leases:ar', ...$records],
            'found' => ['rent' => $more],
            'correct' => ['rent' => $rent, 'overpaid' => 3 * ($more - $rent)],
            'law' => 'PTA art. 5',
            'lang' => 'ar',
            'why' => 'For three months a higher rent was received in cash. The lease has no amendment.',
        ]);

        // Prices understated in sale contracts
        foreach (['ru' => 'email_buyer_cash', 'en' => 'email_envelope'] as $buyer => $email) {
            $sale = &$w->facts['sale'][$buyer];
            $sale['price'] = $sale['list'] - $r->int(16, 40) * 500;
            $w->tables['sales'][$buyer]['contract_price'] = $payments["sale-$buyer"]['amount'] = $sale['price'];
            $w->plant('problem', [
                'type' => 'understated_sale_price',
                'title' => "The sale contract of {$w->catalog['buyers'][$buyer]['name']} states a lower price than was paid",
                'docs' => ["contract_sale_$buyer", $email],
                'records' => ["sales:$buyer", "payments:sale-$buyer", 'units:' . $sale['unit']],
                'found' => ['contract_price' => $sale['price']],
                'correct' => ['real_price' => $sale['list'], 'cash_part' => $sale['list'] - $sale['price']],
                'law' => 'PTA art. 3; ACA art. 4 and 6',
                'lang' => $buyer,
                'why' =>
                    'The e-mail names the real price and a cash part. The cash is above the legal limit and appears neither in the payment records nor in the cash ledger.',
            ]);
            unset($sale);
        }

        // Documented discount
        $sale = &$w->facts['sale']['ar'];
        $sale['price'] = $sale['list'] - $r->int(6, 12) * 500;
        $w->tables['sales']['ar']['contract_price'] = $payments['sale-ar']['amount'] = $sale['price'];
        $w->tables['sales']['ar']['discount_reason'] = 'No parking space';
        $w->plant('harmless', [
            'type' => 'documented_discount',
            'title' => 'Discount for Karimel Dawlati',
            'docs' => ['email_discount_ok'],
            'records' => ['sales:ar', 'units:' . $sale['unit']],
            'law' => 'PTA art. 4',
            'lang' => 'ar',
            'why' => 'The reason of the discount is recorded, and the contract states the full price paid.',
        ]);
    }

    /** The ledger is written last, from all cash payments. */
    public function ledger(): void
    {
        $w = $this->world;
        $late = null;
        foreach ($w->tables['payments'] as $key => $p) {
            if ($p['method'] !== 'cash' || in_array($key, $w->facts['ledger_missing'], true)) {
                continue;
            }
            $date = $p['payment_date'];
            if ($late === null && $p['purpose'] === 'rent' && new DateTimeImmutable($date)->format('N') === '5') {
                $late = $key;
                $date = World::shift($date, '+3 days');
            }
            $w->add('cash_ledger', $key, [
                'entry_date' => $date,
                'direction' => $p['direction'],
                'amount' => $w->facts['ledger_amount'][$key] ?? $p['amount'],
                'payment_reference' => "#payments:$key",
                'description' => ucfirst($p['purpose']) . ', ' . $p['counterparty'],
            ]);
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
