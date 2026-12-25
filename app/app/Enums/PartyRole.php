<?php

declare(strict_types=1);

namespace App\Enums;

/** Role of a person or company in a document. */
enum PartyRole: string
{
    use HasValues;

    case Supplier = 'supplier';
    case Customer = 'customer';
    /** Sender and receiver of an e-mail. */
    case From = 'from';
    case To = 'to';
}
