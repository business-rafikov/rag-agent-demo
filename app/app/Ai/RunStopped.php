<?php

namespace App\Ai;

use RuntimeException;

/** Ends a run for a known reason. The message is shown to the user. */
class RunStopped extends RuntimeException
{
    /** @param string $status off, budget, limit, failed or incomplete */
    public function __construct(public readonly string $status, string $message)
    {
        parent::__construct($message);
    }
}
