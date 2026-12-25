<?php

declare(strict_types=1);

namespace App\Enums;

/** Structure from which a passage was made. */
enum PassageKind: string
{
    use HasValues;

    case Clause = 'clause';
    case Table = 'table';
    case Email = 'email';
    case Text = 'text';
}
