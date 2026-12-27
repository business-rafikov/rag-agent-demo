<?php

declare(strict_types=1);

namespace App\Ai;

use App\Enums\AnswerStatus;
use Illuminate\Support\Facades\DB;

/** Counts questions per user and per IP address, by minute and by day. */
final class RequestLimits
{
    public function count(int $user, string $ip): void
    {
        $minute = now()->format('Y-m-d\TH:i');
        $day = now()->format('Y-m-d');
        $limits = [
            [
                "user:$user:$minute",
                'user_minute',
                now()->addMinutes(2),
                'You have asked too many questions in a short time. Please try again in a minute.',
            ],
            [
                "ip:$ip:$minute",
                'ip_minute',
                now()->addMinutes(2),
                'Too many questions came from your network in a short time. Please try again in a minute.',
            ],
            [
                "user:$user:$day",
                'user_day',
                now()->addDays(2),
                'You have reached the number of questions for today. Please try again tomorrow.',
            ],
            [
                "ip:$ip:$day",
                'ip_day',
                now()->addDays(2),
                'Your network has reached the number of questions for today. Please try again tomorrow.',
            ],
        ];
        // All four counters or none: a rejected question does not count.
        DB::transaction(function () use ($limits): void {
            foreach ($limits as [$counter, $limit, $expires, $message]) {
                DB::table('usage_counters')->insertOrIgnore([
                    'counter' => $counter,
                    'requests' => 0,
                    'expires_at' => $expires,
                ]);
                $changed = DB::table('usage_counters')
                    ->where('counter', $counter)
                    ->where('requests', '<', config("limits.$limit"))
                    ->increment('requests');
                if ($changed === 0) {
                    throw new RunStopped(AnswerStatus::Limit, $message);
                }
            }
        }, attempts: config('storage.database.attempts'));
        if (random_int(1, config('storage.database.cleanup_every')) === 1) {
            DB::table('usage_counters')->where('expires_at', '<', now())->delete();
        }
    }
}
