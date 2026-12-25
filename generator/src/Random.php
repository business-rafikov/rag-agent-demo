<?php

declare(strict_types=1);

namespace Generator;

use Random\Engine\Xoshiro256StarStar;
use Random\Randomizer;

/** Repeatable random values. Each topic has its own stream, so a change in one topic does not change the others. */
final class Random
{
    private Randomizer $randomizer;

    public function __construct(int $seed, string $stream)
    {
        $this->randomizer = new Randomizer(new Xoshiro256StarStar(hash('sha256', "$seed/$stream", true)));
    }

    public function int(int $min, int $max): int
    {
        return $this->randomizer->getInt($min, $max);
    }

    public function chance(int $percent): bool
    {
        return $this->int(1, 100) <= $percent;
    }

    public function money(float $min, float $max): float
    {
        return $this->int((int) round($min * 100), (int) round($max * 100)) / 100;
    }

    public function pick(array $items): mixed
    {
        $items = array_values($items);

        return $items[$this->int(0, count($items) - 1)];
    }
}
