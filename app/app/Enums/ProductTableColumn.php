<?php

declare(strict_types=1);

namespace App\Enums;

/** Columns of the product table on a form. Their headings in all languages: "forms" in config/languages.php. */
enum ProductTableColumn: string
{
    use HasValues;

    case Description = 'description';
    case Quantity = 'quantity';
    case Unit = 'unit';
    case Price = 'price';
    case Amount = 'amount';
    case Ordered = 'ordered';
    case Delivered = 'delivered';

    /** @return list<self> columns with numbers */
    public static function getNumbers(): array
    {
        return [self::Quantity, self::Price, self::Amount, self::Ordered, self::Delivered];
    }
}
