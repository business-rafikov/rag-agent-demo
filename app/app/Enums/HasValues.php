<?php

declare(strict_types=1);

namespace App\Enums;

/** The values of an enum as plain texts, for columns, validation rules and the AI model. */
trait HasValues
{
    /** @return list<string> */
    public static function getValues(): array
    {
        return array_column(self::cases(), 'value');
    }
}
