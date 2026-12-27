<?php

declare(strict_types=1);

namespace Generator\Full;

use Generator\Property as SampleProperty;
use Generator\Random;
use Generator\World;

/** More buildings, leases and sales, with their own problems. */
final class Property extends SampleProperty
{
    public function __construct(World $world, array $catalog)
    {
        parent::__construct($world, $catalog, ['en4', 'ru3', 'ar3', 'fr4', 'zh3', 'en6'], 'full-property');
    }

    public function plant(): void
    {
        $w = $this->world;
        $r = new Random($w->seed, 'full-property-errors');
        $mails = &$w->facts['mails'];
        foreach (['en4' => '2025-02', 'ru3' => '2025-10'] as $tenant => $month) {
            $this->plantRentNotInLedger($tenant, $month, "email_receipt_$tenant");
            $payment = $w->tables['payments']["rent-$tenant-$month"];
            $mails["receipt_$tenant"] = [
                World::getWeekday($payment['payment_date'], 7),
                [
                    'date_paid' => ['date', $payment['payment_date']],
                    'amount' => $payment['amount'],
                    'unit' => $this->getNumber($w->facts['lease'][$tenant]['unit']),
                ],
            ];
        }
        $this->plantRentAboveLease($r, 'zh3', ['2025-04', '2025-05', '2025-06']);
        $this->plantRentAboveLease($r, 'en6', ['2024-09', '2024-10', '2024-11']);
        foreach (['ru3' => 18, 'en2' => -5, 'fr2' => 12] as $buyer => $days) {
            $this->plantUnderstatedPrice($r, $buyer, "email_cash_$buyer");
            $sale = $w->facts['sale'][$buyer];
            $mails["cash_$buyer"] = [
                World::getWeekday($sale['date'], $days),
                [
                    'unit' => $this->getNumber($sale['unit']),
                    'real' => $sale['list'],
                    'contract' => $sale['price'],
                    'cash' => $sale['list'] - $sale['price'],
                    'date_paid' => ['date', $sale['date']],
                ],
            ];
        }
        $this->plantDiscount($r, 'ru4', 'Ground floor without balcony', 'contract_sale_ru4');
        $this->plantDiscount($r, 'fr3', 'Show apartment, kitchen used', 'contract_sale_fr3');
    }

    private function getNumber(string $unit): string
    {
        return explode('-', $unit)[1];
    }
}
