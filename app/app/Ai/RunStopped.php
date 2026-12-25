<?php

declare(strict_types=1);

namespace App\Ai;

use App\Enums\AnswerStatus;
use RuntimeException;

/** Ends a run for a known reason. The message is shown to the user. */
class RunStopped extends RuntimeException
{
    public function __construct(public readonly AnswerStatus $status, string $message)
    {
        parent::__construct($message);
    }
}
