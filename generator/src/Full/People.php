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

    protected function getStart(string $key): string
    {
        return World::getWeekday('2023-06-01', $this->random->getInt(0, 420));
    }

    public function plant(): void
    {
        $r = new Random($this->world->seed, 'full-people-errors');
        $mails = &$this->world->facts['mails'];

        $overtime = $this->plantUnpaidOvertime($r, 'ru6', '2025-03', ['email_overtime_ru6']);
        $mails['overtime_ru6'] = [
            '2025-04-08',
            ['month' => ['month', $overtime['period']], 'hours' => $overtime['hours']],
        ];
        $this->plantUnpaidOvertime($r, 'am4', '2025-05');
        $this->plantUnpaidOvertime($r, 'en4', '2024-11');

        $late = $this->plantLateWage($r, 'hi5', '2025-01', ['email_late_hi5']);
        $mails['late_hi5'] = [
            World::getWeekday($late['date'], 2),
            ['month' => ['month', $late['period']], 'date_paid' => ['date', $late['date']]],
        ];
        $this->plantLateWage($r, 'zh4', '2025-07');
        $this->plantLateWage($r, 'en3', '2024-12');
        $this->plantMissingWage('km7', '2025-06');
        $this->plantMissingWage('ru5', '2025-09');

        $low = $this->plantPayBelowContract($r, 'km5', ['2025-02', '2025-03', '2025-04', '2025-05'], [
            'contract_employment_km5',
            'email_rate_km5',
        ]);
        $mails['rate_km5'] = [
            '2025-03-10',
            ['rate' => $low['contract'], 'paid' => $low['paid'], 'month' => ['month', $low['from']]],
        ];
        $this->plantPayBelowContract($r, 'fr3', ['2025-08', '2025-09', '2025-10', '2025-11'], ['contract_employment_fr3']);

        $fine = $this->plantFine($r, 'ar5', '2025-06', ['email_fine_ar5'], 'Fine for a broken tool');
        $mails['fine_ar5'] = ['2025-07-08', ['month' => ['month', $fine['period']], 'amount' => $fine['amount']]];
        $this->plantFine($r, 'hi7', '2024-10');
        $this->plantMissingContract('am7');
        $this->plantMissingContract('zh7');
        foreach (['fr4', 'hi3', 'zh6'] as $key) {
            $this->plantExpiredTraining($key);
        }

        $this->plantHousing($r, 'km4');
        $this->plantHousing($r, 'ar7');
        $this->plantPaidOnLastDay('fr2', '2025-02');
        $this->plantPaidOnLastDay('hi4', '2025-08');
        $this->plantPaidOnLastDay('zh3', '2024-10');
        $this->plantOvertimePaid('ar3');
        $this->plantOvertimePaid('ru4');
    }
}
