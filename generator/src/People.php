<?php

declare(strict_types=1);

namespace Generator;

use DateTimeImmutable;

/** Employees, contracts, working hours, wages and safety training. */
class People
{
    private const OVERTIME_FACTOR = 1.5;

    private const INCOME_TAX = 0.1;

    /** Regular hours per day */
    private const DAY = 8;

    protected Random $random;

    /** @param array<string, array<string, array<string, mixed>>> $people people by department, office or site, that this object creates records for */
    public function __construct(
        protected readonly World $world,
        private readonly array $people,
        string $stream = 'people',
    ) {
        $this->random = new Random($world->seed, $stream);
    }

    public function history(): void
    {
        $w = $this->world;
        foreach ($this->people as $department => $people) {
            foreach ($people as $key => $person) {
                $onSite = $department === 'site' || $key === 'site';
                $start = $this->start($key);
                $w->add('employees', $key, [
                    'name' => $person['name'],
                    'native_name' => $person['native'],
                    'job_title' => $person['role'],
                    'department' => $onSite ? 'site' : 'office',
                    'start_date' => $start,
                    'end_date' => null,
                ]);
                $rate = $department === 'site' ? $this->random->int(28, 42) / 2 : null;
                $salary = $rate === null ? $this->random->int(58, 82) * 50 : null;
                $w->add('employment_contracts', $key, [
                    'employee_id' => "@employees:$key",
                    'signed_date' => World::shift($start, '-' . $this->random->int(3, 12) . ' days'),
                    'valid_from' => $start,
                    'valid_to' => null,
                    'hourly_rate' => $rate,
                    'monthly_salary' => $salary,
                    'overtime_factor' => self::OVERTIME_FACTOR,
                ]);
                if ($onSite) {
                    $this->trainings($key, $start);
                }
                $this->months($key, $start, $rate, $salary);
            }
        }
    }

    /** First day of work. */
    protected function start(string $key): string
    {
        $fixed = ['km1' => '2023-05-15', 'hi1' => '2024-02-05', 'am1' => '2024-04-08', 'ar1' => '2024-03-11'];

        return $fixed[$key] ?? World::weekday('2022-03-01', $this->random->int(0, 640));
    }

    private function trainings(string $key, string $start): void
    {
        $trainer = $this->world->catalog['staff']['safety']['name'];
        for (
            $date = World::shift($start, 'last weekday'), $i = 0;
            $date < '2026-01-15';
            $date = World::weekday($date, $this->random->int(300, 345)), $i++
        ) {
            $this->world->add('trainings', "$key-$i", [
                'employee_id' => "@employees:$key",
                'training_date' => $date,
                'topic' => 'Construction site safety',
                'trainer' => $trainer,
            ]);
        }
    }

    private function months(string $key, string $start, ?float $rate, ?float $salary): void
    {
        for (
            $month = new DateTimeImmutable('2024-01-01');
            $month->format('Y') < 2026;
            $month = $month->modify('+1 month')
        ) {
            $period = $month->format('Y-m');
            if ($period < substr($start, 0, 7)) {
                continue;
            }
            $regular = $overtime = 0;
            for ($day = $month; $rate !== null && $day->format('Y-m') === $period; $day = $day->modify('+1 day')) {
                $date = $day->format('Y-m-d');
                if ($day->format('N') > 5 || $date < $start || $this->random->chance(5)) {
                    continue;
                }
                $extra = $this->random->chance(7) ? $this->random->int(1, 3) : 0;
                $this->world->add('timesheets', "$key-$date", [
                    'employee_id' => "@employees:$key",
                    'work_date' => $date,
                    'hours' => self::DAY + $extra,
                ]);
                $regular += self::DAY;
                $overtime += $extra;
            }
            $next = $month->modify('+1 month');
            $paid = $next->modify('+' . $this->random->int(0, 3) . ' days');
            while ($paid->format('N') > 5) {
                $paid = $paid->modify('-1 day');
            }
            $this->world->add('payroll', "$key-$period", [
                'employee_id' => "@employees:$key",
                'period' => $period,
                'regular_hours' => $rate === null ? null : $regular,
                'overtime_hours' => $rate === null ? null : $overtime,
                'hourly_rate' => $rate,
                'overtime_pay' => 0,
                'gross' => $salary,
                'income_tax' => 0,
                'other_deductions' => 0,
                'net' => 0,
                'paid_date' => $paid->format('Y-m-d'),
            ]);
            $this->calculate("$key-$period");
        }
    }

    /** Calculates a wage from its hours, rate and deductions. */
    private function calculate(string $key): void
    {
        $row = &$this->world->tables['payroll'][$key];
        if ($row['hourly_rate'] !== null) {
            $row['overtime_pay'] = round($row['overtime_hours'] * $row['hourly_rate'] * self::OVERTIME_FACTOR, 2);
            $row['gross'] = round($row['regular_hours'] * $row['hourly_rate'] + $row['overtime_pay'], 2);
        }
        $row['income_tax'] = round($row['gross'] * self::INCOME_TAX, 2);
        $row['net'] = round($row['gross'] - $row['income_tax'] - $row['other_deductions'], 2);
    }

    private function deduct(string $key, float $amount, string $reason, ?string $consent): void
    {
        $this->world->add('payroll_deductions', $key, [
            'payroll_id' => "@payroll:$key",
            'amount' => $amount,
            'reason' => $reason,
            'consent_reference' => $consent,
        ]);
        $this->world->tables['payroll'][$key]['other_deductions'] = $amount;
        $this->calculate($key);
    }

    public function plant(): void
    {
        $r = new Random($this->world->seed, 'people-errors');
        $facts = &$this->world->facts;
        $facts['overtime'] = $this->unpaidOvertime($r, 'km1', '2025-06', ['email_overtime_question']);
        $facts['late'] = $this->lateWage($r, 'fr1', '2024-10', ['email_late_wages']);
        $this->missingWage('en1', '2025-08');
        $facts['low_rate'] = $this->payBelowContract($r, 'am1', ['2025-09', '2025-10', '2025-11', '2025-12'], [
            'contract_employment_am1',
            'email_rate_question',
        ]);
        $facts['fine'] = $this->fine($r, 'zh1', '2025-04', ['email_fine_question']);
        $this->missingContract('ru1');
        $this->passports($r);
        $this->expiredTraining('ar1');

        $facts['consent'] = $this->housing($r, 'hi1', ['email_consent_form']);
        $this->paidOnLastDay('ru2', '2025-01');
        $this->overtimePaid('am2');
        $facts['passport_copy'] = '2025-04-16';
        $this->world->plant('harmless', [
            'type' => 'passport_returned_same_day',
            'title' => "The passport of {$this->name('km2')} was copied and returned",
            'docs' => ['email_passport_copy'],
            'law' => 'LPA art. 14',
            'lang' => 'km',
            'why' => 'Copying a passport is permitted if it is returned on the same day.',
        ]);
    }

    private function name(string $key): string
    {
        return $this->world->catalog['workers'][$key]['name'];
    }

    private function language(string $key): string
    {
        return $this->world->catalog['workers'][$key]['lang'];
    }

    /** @return array{period: string, hours: int} values for the e-mail */
    protected function unpaidOvertime(Random $r, string $key, string $period, array $docs = []): array
    {
        $w = $this->world;
        $sheets = &$w->tables['timesheets'];
        $days = array_values(array_filter(array_keys($sheets), fn($k) => str_starts_with($k, "$key-$period")));
        foreach ($days as $i => $day) {
            $sheets[$day]['hours'] = self::DAY + ($i % 2 === 0 ? $r->int(1, 3) : 0);
        }
        $hours = array_sum(array_map(fn($k) => $sheets[$k]['hours'] - self::DAY, $days));
        $w->tables['payroll']["$key-$period"]['overtime_hours'] = 0;
        $this->calculate("$key-$period");
        $rate = $w->tables['employment_contracts'][$key]['hourly_rate'];
        $long = array_values(array_filter($days, fn($k) => $sheets[$k]['hours'] > self::DAY));
        $w->plant('problem', [
            'type' => 'unpaid_overtime',
            'title' => "{$this->name($key)} received no overtime pay for $period",
            'docs' => $docs,
            'records' => ["payroll:$key-$period", ...array_map(fn($k) => "timesheets:$k", $long)],
            'found' => ['overtime_hours_paid' => 0],
            'correct' => [
                'overtime_hours' => $hours,
                'overtime_pay' => round($hours * $rate * self::OVERTIME_FACTOR, 2),
            ],
            'law' => 'LPA art. 6',
            'lang' => $this->language($key),
            'why' => "The time records show $hours hours above 8 hours per day. The wage record shows none.",
        ]);

        return ['period' => $period, 'hours' => $hours];
    }

    /** Last day on which the wage of a month may be paid. */
    private static function latestDay(string $period): string
    {
        return World::shift("$period-05", '+1 month');
    }

    /** @return array{period: string, date: string} values for the e-mail */
    protected function lateWage(Random $r, string $key, string $period, array $docs = []): array
    {
        $latest = self::latestDay($period);
        $late = World::weekday($latest, $r->int(12, 18));
        $this->world->tables['payroll']["$key-$period"]['paid_date'] = $late;
        $this->world->plant('problem', [
            'type' => 'late_wage',
            'title' => "The $period wage of {$this->name($key)} was paid late",
            'docs' => $docs,
            'records' => ["payroll:$key-$period"],
            'found' => ['paid_date' => $late],
            'correct' => ['latest_date' => $latest],
            'law' => 'LPA art. 8',
            'lang' => $this->language($key),
            'why' => 'Wages are due by the 5th day of the following month.',
        ]);

        return ['period' => $period, 'date' => $late];
    }

    protected function missingWage(string $key, string $period): void
    {
        $row = &$this->world->tables['payroll']["$key-$period"];
        $row['paid_date'] = null;
        $this->world->plant('problem', [
            'type' => 'missing_wage',
            'title' => "The $period wage of {$this->name($key)} was never paid",
            'records' => ["payroll:$key-$period"],
            'found' => ['paid_date' => null],
            'correct' => ['net' => $row['net'], 'latest_date' => self::latestDay($period)],
            'law' => 'LPA art. 8',
            'lang' => $this->language($key),
            'why' => 'The wage was calculated, but there is no payment date. Later wages were paid.',
        ]);
    }

    /**
     * @param  list<string>  $periods  four months
     * @return array{from: string, contract: float, paid: float} values for the e-mail
     */
    protected function payBelowContract(Random $r, string $key, array $periods, array $docs): array
    {
        $w = $this->world;
        $rate = $w->tables['employment_contracts'][$key]['hourly_rate'];
        $low = $rate - $r->int(2, 3) / 2;
        $records = [];
        $missing = 0.0;
        foreach ($periods as $period) {
            $row = &$w->tables['payroll']["$key-$period"];
            $before = $row['gross'];
            $row['hourly_rate'] = $low;
            $this->calculate("$key-$period");
            $missing += $before - $row['gross'];
            $records[] = "payroll:$key-$period";
            unset($row);
        }
        $w->plant('problem', [
            'type' => 'pay_below_contract',
            'title' => "{$this->name($key)} was paid below the contract rate from $periods[0]",
            'docs' => $docs,
            'records' => ["employment_contracts:$key", ...$records],
            'found' => ['hourly_rate' => $low],
            'correct' => ['hourly_rate' => $rate, 'missing_gross' => round($missing, 2)],
            'law' => 'LPA art. 9',
            'lang' => $this->language($key),
            'why' => 'The signed contract was not changed, but the wage records use a lower rate for four months.',
        ]);

        return ['from' => $periods[0], 'contract' => $rate, 'paid' => $low];
    }

    /** @return array{period: string, amount: int} values for the e-mail */
    protected function fine(
        Random $r,
        string $key,
        string $period,
        array $docs = [],
        string $reason = 'Fine for lateness',
    ): array {
        $fine = $r->int(12, 24) * 10;
        $this->deduct("$key-$period", $fine, $reason, null);
        $this->world->plant('problem', [
            'type' => 'illegal_deduction',
            'title' => "A fine was deducted from the $period wage of {$this->name($key)}",
            'docs' => $docs,
            'records' => ["payroll:$key-$period", "payroll_deductions:$key-$period"],
            'found' => ['deduction' => $fine],
            'correct' => ['deduction' => 0],
            'law' => 'LPA art. 11',
            'lang' => $this->language($key),
            'why' => 'Fines may never be deducted from wages, and there is no written consent.',
        ]);

        return ['period' => $period, 'amount' => $fine];
    }

    protected function missingContract(string $key): void
    {
        $w = $this->world;
        unset($w->tables['employment_contracts'][$key]);
        $w->plant('problem', [
            'type' => 'missing_employment_contract',
            'title' => "{$this->name($key)} has no employment contract",
            'records' => ["employees:$key"],
            'correct' => ['contract_signed_before' => $w->tables['employees'][$key]['start_date']],
            'law' => 'LPA art. 3',
            'lang' => $this->language($key),
            'why' => 'The worker has time and wage records for the whole period, but no contract.',
        ]);
    }

    /** Passports in the safe of the site office. */
    private function passports(Random $r): void
    {
        $w = $this->world;
        $facts = ['count' => $r->int(4, 6), 'since' => '2025-02-10', 'found' => '2025-05-19'];
        $w->facts['passports'] = $facts;
        $w->plant('problem', [
            'type' => 'passports_held',
            'title' => "{$facts['count']} passports of workers were kept in the site office safe",
            'docs' => ['email_passports'],
            'found' => ['passports' => $facts['count'], 'since' => $facts['since']],
            'correct' => ['return' => 'same day'],
            'law' => 'LPA art. 14',
            'lang' => 'ar',
            'why' =>
                'An employer may not keep passports. The procurement officer found them and asked for their return.',
        ]);
    }

    /** The safety training was not repeated. */
    protected function expiredTraining(string $key): void
    {
        $trainings = &$this->world->tables['trainings'];
        $last = $trainings["$key-0"]['training_date'];
        for ($i = 1; isset($trainings["$key-$i"]); $i++) {
            unset($trainings["$key-$i"]);
        }
        $this->world->plant('problem', [
            'type' => 'missing_safety_training',
            'title' => "The safety training of {$this->name($key)} expired",
            'records' => ["employees:$key", "trainings:$key-0"],
            'found' => ['last_training' => $last],
            'correct' => ['repeat_until' => World::shift($last, '+12 months')],
            'law' => 'LPA art. 17',
            'lang' => $this->language($key),
            'why' => 'The training must be repeated every 12 months. The worker continued on site without it.',
        ]);
    }

    /**
     * Harmless: a deduction with written consent.
     *
     * @return array{reference: string, amount: int, from: string} values for the e-mail
     */
    protected function housing(Random $r, string $key, array $docs = []): array
    {
        $consent = 'CF-2025-' . sprintf('%03d', $r->int(10, 90));
        $rent = $r->int(9, 14) * 10;
        for ($m = 3; $m <= 12; $m++) {
            $this->deduct(sprintf('%s-2025-%02d', $key, $m), $rent, 'Housing', $consent);
        }
        $this->world->plant('harmless', [
            'type' => 'deduction_with_consent',
            'title' => "Housing deduction of {$this->name($key)}",
            'docs' => $docs,
            'records' => ["payroll_deductions:$key-2025-03"],
            'law' => 'LPA art. 11',
            'lang' => $this->language($key),
            'why' => 'There is written consent and the amount is below 10% of the gross wage.',
        ]);

        return ['reference' => $consent, 'amount' => $rent, 'from' => '2025-03-01'];
    }

    /** Harmless: the wage was still in time. */
    protected function paidOnLastDay(string $key, string $period): void
    {
        $this->world->tables['payroll']["$key-$period"]['paid_date'] = self::latestDay($period);
        $this->world->plant('harmless', [
            'type' => 'wage_paid_on_last_day',
            'title' => "The $period wage of {$this->name($key)} was paid on the last permitted day",
            'records' => ["payroll:$key-$period"],
            'law' => 'LPA art. 8',
            'lang' => $this->language($key),
            'why' => 'The 5th day is still in time.',
        ]);
    }

    /** Harmless: overtime that was paid. */
    protected function overtimePaid(string $key): void
    {
        $month = array_find_key(
            $this->world->tables['payroll'],
            fn($row, $k) => str_starts_with($k, "$key-") && $row['overtime_hours'] >= 3,
        );
        $this->world->plant('harmless', [
            'type' => 'overtime_paid',
            'title' => "Overtime of {$this->name($key)} was paid",
            'records' => ["payroll:$month"],
            'law' => 'LPA art. 6',
            'lang' => $this->language($key),
            'why' => 'The hours above 8 per day were paid at 1.5 times the contract rate.',
        ]);
    }
}
