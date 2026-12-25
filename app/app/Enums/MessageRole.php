<?php

declare(strict_types=1);

namespace App\Enums;

/** Who wrote a message of a conversation. */
enum MessageRole: string
{
    use HasValues;

    case User = 'user';
    case Assistant = 'assistant';
}
