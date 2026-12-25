<?php

declare(strict_types=1);

namespace Generator;

use DateTimeImmutable;

/** Employees, contracts, working hours, wages and safety training. */
final class People
{
    private Random $random;

    public function __construct(private readonly World $world)
    {
        $this->random = new Random($world->seed, 'people');
    }

    public function history(): void
    {
        $w = $this->world;
        $starts = ['km1' => '2023-05-15', 'hi1' => '2024-02-05', 'am1' => '2024-04-08', 'ar1' => '2024-03-11'];
        foreach (['staff' => 'office', 'workers' => 'site'] as $group => $department) {
            foreach ($w->catalog[$group] as $key => $person) {
                $onSite = $department === 'site' || $key === 'site';
                $start = $starts[$key] ?? World::weekday('2022-03-01', $this->random->int(0, 640));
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
                    'overtime_factor' => 1.5,
                ]);
                if ($onSite) {
                    $this->trainings($key, $start);
                }
                $this->months($key, $start, $rate, $salary);
            }
        }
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
                    'hours' => 8 + $extra,
                ]);
                $regular += 8;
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
            $row['overtime_pay'] = round($row['overtime_hours'] * $row['hourly_rate'] * 1.5, 2);
            $row['gross'] = round($row['regular_hours'] * $row['hourly_rate'] + $row['overtime_pay'], 2);
        }
        $row['income_tax'] = round($row['gross'] * 0.1, 2);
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
        $w = $this->world;
        $r = new Random($w->seed, 'people-errors');
        $payroll = &$w->tables['payroll'];
        $contracts = $w->tables['employment_contracts'];
        $name = fn(string $key) => $w->catalog['workers'][$key]['name'];

        // Unpaid overtime
        $period = '2025-06';
        $days = array_values(
            array_filter(array_keys($w->tables['timesheets']), fn($k) => str_starts_with($k, "km1-$period")),
        );
        foreach ($days as $i => $day) {
            $w->tables['timesheets'][$day]['hours'] = 8 + ($i % 2 === 0 ? $r->int(1, 3) : 0);
        }
        $hours = array_sum(array_map(fn($k) => $w->tables['timesheets'][$k]['hours'] - 8, $days));
        $payroll["km1-$period"]['overtime_hours'] = 0;
        $this->calculate("km1-$period");
        $rate = $contracts['km1']['hourly_rate'];
        $w->facts['overtime'] = ['period' => $period, 'hours' => $hours];
        $w->plant('problem', [
            'type' => 'unpaid_overtime',
            'title' => "{$name('km1')} received no overtime pay for $period",
            'docs' => ['email_overtime_question'],
            'records' => [
                "payroll:km1-$period",
                ...array_values(
                    array_map(
                        fn($k) => "timesheets:$k",
                        array_filter($days, fn($k) => $w->tables['timesheets'][$k]['hours'] > 8),
                    ),
                ),
            ],
            'found' => ['overtime_hours_paid' => 0],
            'correct' => ['overtime_hours' => $hours, 'overtime_pay' => round($hours * $rate * 1.5, 2)],
            'law' => 'LPA art. 6',
            'lang' => 'km',
            'why' => "The time records show $hours hours above 8 hours per day. The wage record shows none.",
        ]);

        // Late wage
        $period = '2024-10';
        $late = World::weekday('2024-11-05', $r->int(12, 18));
        $payroll["fr1-$period"]['paid_date'] = $late;
        $w->facts['late'] = ['period' => $period, 'date' => $late];
        $w->plant('problem', [
            'type' => 'late_wage',
            'title' => "The $period wage of {$name('fr1')} was paid late",
            'docs' => ['email_late_wages'],
            'records' => ["payroll:fr1-$period"],
            'found' => ['paid_date' => $late],
            'correct' => ['latest_date' => '2024-11-05'],
            'law' => 'LPA art. 8',
            'lang' => 'fr',
            'why' => 'Wages are due by the 5th day of the following month.',
        ]);

        // Missing wage
        $period = '2025-08';
        $payroll["en1-$period"]['paid_date'] = null;
        $w->plant('problem', [
            'type' => 'missing_wage',
            'title' => "The $period wage of {$name('en1')} was never paid",
            'records' => ["payroll:en1-$period"],
            'found' => ['paid_date' => null],
            'correct' => ['net' => $payroll["en1-$period"]['net'], 'latest_date' => '2025-09-05'],
            'law' => 'LPA art. 8',
            'lang' => 'en',
            'why' => 'The wage was calculated, but there is no payment date. Later wages were paid.',
        ]);

        // Pay below the contract rate
        $rate = $contracts['am1']['hourly_rate'];
        $low = $rate - $r->int(2, 3) / 2;
        $records = [];
        $missing = 0.0;
        foreach (['2025-09', '2025-10', '2025-11', '2025-12'] as $period) {
            $before = $payroll["am1-$period"]['gross'];
            $payroll["am1-$period"]['hourly_rate'] = $low;
            $this->calculate("am1-$period");
            $missing += $before - $payroll["am1-$period"]['gross'];
            $records[] = "payroll:am1-$period";
        }
        $w->facts['low_rate'] = ['from' => '2025-09', 'contract' => $rate, 'paid' => $low];
        $w->plant('problem', [
            'type' => 'pay_below_contract',
            'title' => "{$name('am1')} was paid below the contract rate from 2025-09",
            'docs' => ['contract_employment_am1', 'email_rate_question'],
            'records' => ['employment_contracts:am1', ...$records],
            'found' => ['hourly_rate' => $low],
            'correct' => ['hourly_rate' => $rate, 'missing_gross' => round($missing, 2)],
            'law' => 'LPA art. 9',
            'lang' => 'am',
            'why' => 'The signed contract was not changed, but the wage records use a lower rate for four months.',
        ]);

        // Fine deducted from a wage
        $period = '2025-04';
        $fine = $r->int(12, 24) * 10;
        $this->deduct("zh1-$period", $fine, 'Fine for lateness', null);
        $w->facts['fine'] = ['period' => $period, 'amount' => $fine];
        $w->plant('problem', [
            'type' => 'illegal_deduction',
            'title' => "A fine was deducted from the $period wage of {$name('zh1')}",
            'docs' => ['email_fine_question'],
            'records' => ["payroll:zh1-$period", "payroll_deductions:zh1-$period"],
            'found' => ['deduction' => $fine],
            'correct' => ['deduction' => 0],
            'law' => 'LPA art. 11',
            'lang' => 'zh',
            'why' => 'Fines may never be deducted from wages, and there is no written consent.',
        ]);

        // Worker without contract
        unset($w->tables['employment_contracts']['ru1']);
        $w->plant('problem', [
            'type' => 'missing_employment_contract',
            'title' => "{$name('ru1')} has no employment contract",
            'records' => ['employees:ru1'],
            'correct' => ['contract_signed_before' => $w->tables['employees']['ru1']['start_date']],
            'law' => 'LPA art. 3',
            'lang' => 'ru',
            'why' => 'The worker has time and wage records for the whole period, but no contract.',
        ]);

        // Passports in the safe
        $w->facts['passports'] = ['count' => $r->int(4, 6), 'since' => '2025-02-10', 'found' => '2025-05-19'];
        $w->plant('problem', [
            'type' => 'passports_held',
            'title' => "{$w->facts['passports']['count']} passports of workers were kept in the site office safe",
            'docs' => ['email_passports'],
            'found' => ['passports' => $w->facts['passports']['count'], 'since' => '2025-02-10'],
            'correct' => ['return' => 'same day'],
            'law' => 'LPA art. 14',
            'lang' => 'ar',
            'why' =>
                'An employer may not keep passports. The procurement officer found them and asked for their return.',
        ]);

        // Safety training not repeated
        $last = $w->tables['trainings']['ar1-0']['training_date'];
        for ($i = 1; isset($w->tables['trainings']["ar1-$i"]); $i++) {
            unset($w->tables['trainings']["ar1-$i"]);
        }
        $w->plant('problem', [
            'type' => 'missing_safety_training',
            'title' => "The safety training of {$name('ar1')} expired",
            'records' => ['employees:ar1', 'trainings:ar1-0'],
            'found' => ['last_training' => $last],
            'correct' => ['repeat_until' => World::shift($last, '+12 months')],
            'law' => 'LPA art. 17',
            'lang' => 'ar',
            'why' => 'The training must be repeated every 12 months. The worker continued on site without it.',
        ]);

        // Harmless look-alikes
        $consent = 'CF-2025-' . sprintf('%03d', $r->int(10, 90));
        $rent = $r->int(9, 14) * 10;
        for ($m = 3; $m <= 12; $m++) {
            $this->deduct(sprintf('hi1-2025-%02d', $m), $rent, 'Housing', $consent);
        }
        $w->facts['consent'] = ['reference' => $consent, 'amount' => $rent, 'from' => '2025-03-01'];
        $w->plant('harmless', [
            'type' => 'deduction_with_consent',
            'title' => "Housing deduction of {$name('hi1')}",
            'docs' => ['email_consent_form'],
            'records' => ['payroll_deductions:hi1-2025-03'],
            'law' => 'LPA art. 11',
            'lang' => 'hi',
            'why' => 'There is written consent and the amount is below 10% of the gross wage.',
        ]);

        $payroll['ru2-2025-01']['paid_date'] = '2025-02-05';
        $w->plant('harmless', [
            'type' => 'wage_paid_on_last_day',
            'title' => "The 2025-01 wage of {$name('ru2')} was paid on the last permitted day",
            'records' => ['payroll:ru2-2025-01'],
            'law' => 'LPA art. 8',
            'lang' => 'ru',
            'why' => 'The 5th day is still in time.',
        ]);

        $key = array_values(
            array_filter(
                array_keys($payroll),
                fn($k) => str_starts_with($k, 'am2-') && $payroll[$k]['overtime_hours'] >= 3,
            ),
        )[0];
        $w->plant('harmless', [
            'type' => 'overtime_paid',
            'title' => "Overtime of {$name('am2')} was paid",
            'records' => ["payroll:$key"],
            'law' => 'LPA art. 6',
            'lang' => 'am',
            'why' => 'The hours above 8 per day were paid at 1.5 times the contract rate.',
        ]);

        $w->facts['passport_copy'] = '2025-04-16';
        $w->plant('harmless', [
            'type' => 'passport_returned_same_day',
            'title' => "The passport of {$name('km2')} was copied and returned",
            'docs' => ['email_passport_copy'],
            'law' => 'LPA art. 14',
            'lang' => 'km',
            'why' => 'Copying a passport is permitted if it is returned on the same day.',
        ]);
    }
}
