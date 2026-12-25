<?php

declare(strict_types=1);

namespace App\Enums;

/** Progress of an Excel file with findings. */
enum ExportStatus: string
{
    use HasValues;

    case Waiting = 'waiting';
    case Ready = 'ready';
    case Failed = 'failed';
}
