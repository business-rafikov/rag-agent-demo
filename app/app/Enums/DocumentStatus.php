<?php

namespace App\Enums;

/** Result of reading a file. */
enum DocumentStatus: string
{
    use HasValues;

    case Ready = 'ready';
    case Failed = 'failed';
}
