<?php

declare(strict_types=1);

namespace App\Enums;

/** Result of reading a file. */
enum DocumentStatus: string
{
    use HasValues;

    case Ready = 'ready';
    case Failed = 'failed';
}
