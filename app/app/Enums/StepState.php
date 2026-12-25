<?php

declare(strict_types=1);

namespace App\Enums;

/** Progress of a step, as shown while the agent works. */
enum StepState: string
{
    use HasValues;

    case Running = 'running';
    case Done = 'done';
    case Error = 'error';
}
