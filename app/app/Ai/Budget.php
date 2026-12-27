<?php

declare(strict_types=1);

namespace App\Ai;

use App\Enums\AnswerStatus;
use App\Enums\ReservationStatus;
use Illuminate\Support\Facades\DB;
use Laravel\Ai\Responses\Data\TextUsage;

/**
 * Financial limits for the whole system. The highest possible cost is reserved before each AI call,
 * so that questions at the same time cannot exceed a budget together.
 */
final class Budget
{
    /** Prices are per million tokens. This is the unit of the prices, not a setting. */
    private const PRICED_TOKENS = 1_000_000;

    public function __construct(private Connector $connector) {}

    public function calculateCost(TextUsage $usage): float
    {
        $prices = $this->connector->getPrices();

        return (max(0, $usage->uncachedInputTokens()) * $prices['input'] +
            $usage->outputTokens * $prices['output'] +
            ($usage->cacheReadInputTokens ?? 0) * $prices['cache_read'] +
            ($usage->cacheWriteInputTokens ?? 0) * $prices['cache_write']) /
            self::PRICED_TOKENS;
    }

    /** The highest possible price of input: all of it could be written to the cache. */
    public function calculateInputCost(int $tokens): float
    {
        $prices = $this->connector->getPrices();

        return ($tokens * max($prices['input'], $prices['cache_write'])) / self::PRICED_TOKENS;
    }

    public function calculateOutputCost(int $tokens): float
    {
        return ($tokens * $this->connector->getPrices()['output']) / self::PRICED_TOKENS;
    }

    /** Reservations left open by a crash count as spent. */
    public function closeStale(): void
    {
        $limit = now()->subMinutes(config('limits.stale_minutes'));
        foreach (
            DB::table('budget_reservations')
                ->where('status', ReservationStatus::Open)
                ->where('created_at', '<', $limit)
                ->pluck('id') as $id
        ) {
            $this->markUnknown($id);
        }
        DB::table('agent_runs')
            ->where('status', AnswerStatus::Running)
            ->where('created_at', '<', $limit)
            ->update(['status' => AnswerStatus::Failed, 'error' => 'The run was interrupted.']);
    }

    /** @return int number of the reservation */
    public function reserve(int $run, float $amount): int
    {
        [$day, $month] = [now()->format('Y-m-d'), now()->format('Y-m')];
        foreach ([$month, $day] as $period) {
            if (!DB::table('budget_periods')->where('period', $period)->exists()) {
                DB::table('budget_periods')->insertOrIgnore(['period' => $period]);
            }
        }

        return DB::transaction(function () use ($run, $amount, $day, $month) {
            // Locked until the end of the transaction. Always in the same order, so that two requests cannot block each other.
            $rows = DB::table('budget_periods')
                ->whereIn('period', [$day, $month])
                ->orderBy('period')
                ->lockForUpdate()
                ->get()
                ->keyBy('period');
            foreach (
                [[$day, 'daily_budget', 'today'], [$month, 'monthly_budget', 'this month']] as [$period, $limit, $name]
            ) {
                if (
                    $rows[$period]->spent + $rows[$period]->reserved + $amount >
                    $this->connector->getLimit($limit) + 1e-9
                ) {
                    throw new RunStopped(AnswerStatus::Budget, "The budget for AI answers is used up for $name.");
                }
            }
            DB::table('budget_periods')
                ->whereIn('period', [$day, $month])
                ->increment('reserved', round($amount, 6));

            return DB::table('budget_reservations')->insertGetId([
                'agent_run_id' => $run,
                'day' => $day,
                'month' => $month,
                'amount' => sprintf('%.6F', $amount),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }, attempts: config('storage.database.attempts'));
    }

    /** Replaces the reserved amount by the real cost. */
    public function settle(int $reservation, float $actual): void
    {
        $this->close($reservation, ReservationStatus::Settled, $actual);
    }

    /** The provider did not process the call. */
    public function release(int $reservation): void
    {
        $this->close($reservation, ReservationStatus::Settled, 0.0);
    }

    /** It is not known whether the call was charged, so the full amount counts as spent. */
    public function markUnknown(int $reservation): void
    {
        $this->close($reservation, ReservationStatus::Unknown, null);
    }

    private function close(int $id, ReservationStatus $status, ?float $actual): void
    {
        DB::transaction(function () use ($id, $status, $actual): void {
            $row = DB::table('budget_reservations')->where('id', $id)->lockForUpdate()->first();
            if ($row?->status !== ReservationStatus::Open->value) {
                return;
            }
            $spent = round((float) ($actual ?? $row->amount), 6);
            DB::table('budget_periods')
                ->whereIn('period', [$row->day, $row->month])
                ->orderBy('period')
                ->lockForUpdate()
                ->get();
            // Raw SQL: Laravel has no method that stops at zero.
            DB::table('budget_periods')
                ->whereIn('period', [$row->day, $row->month])
                ->increment('spent', $spent, ['reserved' => DB::raw("GREATEST(0, reserved - {$row->amount})")]);
            DB::table('budget_reservations')
                ->where('id', $id)
                ->update(['status' => $status, 'actual' => $spent, 'updated_at' => now()]);
        }, attempts: config('storage.database.attempts'));
    }

    /** @return array{day: array{spent: float, limit: float}, month: array{spent: float, limit: float}} reserved amounts count as spent */
    public function getStatus(): array
    {
        $rows = DB::table('budget_periods')
            ->whereIn('period', [now()->format('Y-m-d'), now()->format('Y-m')])
            ->get()
            ->keyBy('period');
        $spent = fn(string $period) => round(
            (float) ($rows[$period]->spent ?? 0) + (float) ($rows[$period]->reserved ?? 0),
            4,
        );

        return [
            'day' => ['spent' => $spent(now()->format('Y-m-d')), 'limit' => $this->connector->getLimit('daily_budget')],
            'month' => ['spent' => $spent(now()->format('Y-m')), 'limit' => $this->connector->getLimit('monthly_budget')],
        ];
    }

    public function isUsedUp(): bool
    {
        foreach ($this->getStatus() as $period) {
            if (!$this->connector->isFree() && $period['spent'] >= $period['limit']) {
                return true;
            }
        }

        return false;
    }
}
