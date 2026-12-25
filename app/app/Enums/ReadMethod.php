<?php

declare(strict_types=1);

namespace App\Enums;

/** How a value was read from a document. */
enum ReadMethod: string
{
    use HasValues;

    case Code = 'code';
    /** Text recognition of a scan; the value can be wrong. */
    case Ocr = 'ocr';
}
