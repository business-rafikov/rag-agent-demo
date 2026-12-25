<?php

declare(strict_types=1);

namespace App\Enums;

/** Events sent to the browser while a question is answered. */
enum StreamEvent: string
{
    use HasValues;

    case Start = 'start';
    /** A step of the agent begins or ends. */
    case Step = 'step';
    /** The next part of the checked answer. */
    case Text = 'text';
    case Done = 'done';
}
