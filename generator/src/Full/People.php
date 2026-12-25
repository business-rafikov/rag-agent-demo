<?php

declare(strict_types=1);

namespace Generator\Full;

use Generator\People as SamplePeople;
use Generator\Random;
use Generator\World;

/** More workers, with their own problems. */
final class People extends SamplePeople
{
    public function __construct(World $world, array $workers)
    {
        parent::__construct($world, ['site' => $workers], 'full-people');
    }

    protected function start(string $key): string
    {
        return World::weekday('2023-06-01', $this->random->int(0, 420));
    }

    public function plant(): void
    {
        $r = new Random($this->world->seed, 'full-people-errors');
        $mails = &$this->world->facts['mails'];

        $overtime = $this->unpaidOvertime($r, 'ru6', '2025-03', ['email_overtime_ru6']);
        $mails['overtime_ru6'] = [
            '2025-04-08',
            ['month' => ['month', $overtime['period']], 'hours' => $overtime['hours']],
        ];
        $this->unpaidOvertime($r, 'am4', '2025-05');
        $this->unpaidOvertime($r, 'en4', '2024-11');

        $late = $this->lateWage($r, 'hi5', '2025-01', ['email_late_hi5']);
        $mails['late_hi5'] = [
            World::weekday($late['date'], 2),
            ['month' => ['month', $late['period']], 'date_paid' => ['date', $late['date']]],
        ];
        $this->lateWage($r, 'zh4', '2025-07');
        $this->lateWage($r, 'en3', '2024-12');
        $this->missingWage('km7', '2025-06');
        $this->missingWage('ru5', '2025-09');

        $low = $this->payBelowContract($r, 'km5', ['2025-02', '2025-03', '2025-04', '2025-05'], [
            'contract_employment_km5',
            'email_rate_km5',
        ]);
        $mails['rate_km5'] = [
            '2025-03-10',
            ['rate' => $low['contract'], 'paid' => $low['paid'], 'month' => ['month', $low['from']]],
        ];
        $this->payBelowContract($r, 'fr3', ['2025-08', '2025-09', '2025-10', '2025-11'], ['contract_employment_fr3']);

        $fine = $this->fine($r, 'ar5', '2025-06', ['email_fine_ar5'], 'Fine for a broken tool');
        $mails['fine_ar5'] = ['2025-07-08', ['month' => ['month', $fine['period']], 'amount' => $fine['amount']]];
        $this->fine($r, 'hi7', '2024-10');
        $this->missingContract('am7');
        $this->missingContract('zh7');
        foreach (['fr4', 'hi3', 'zh6'] as $key) {
            $this->expiredTraining($key);
        }

        $this->housing($r, 'km4');
        $this->housing($r, 'ar7');
        $this->paidOnLastDay('fr2', '2025-02');
        $this->paidOnLastDay('hi4', '2025-08');
        $this->paidOnLastDay('zh3', '2024-10');
        $this->overtimePaid('ar3');
        $this->overtimePaid('ru4');
    }
}
