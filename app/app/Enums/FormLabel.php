<?php

declare(strict_types=1);

namespace App\Enums;

/** Labelled values on a business form. Their words in all languages: "forms" in config/languages.php. */
enum FormLabel: string
{
    use HasValues;

    case Number = 'number';
    case Date = 'date';
    case Due = 'due';
    case Supplier = 'supplier';
    case Customer = 'customer';
    case Tax = 'tax';
    case Order = 'order';
    case Note = 'note';
    case Period = 'period';
    case Subtotal = 'subtotal';
    case Vat = 'vat';
    case Total = 'total';
    case ValidFrom = 'valid_from';

    /** @return list<self> */
    public static function getTotals(): array
    {
        return [self::Subtotal, self::Vat, self::Total];
    }

    public function isParty(): bool
    {
        return $this === self::Supplier || $this === self::Customer;
    }
}
