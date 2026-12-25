<?php

namespace App\Enums;

/** Subject of a finding. The AI model chooses one of these. */
enum FindingType: string
{
    use HasValues;

    case Cash = 'cash';
    case Price = 'price';
    case Duplicate = 'duplicate';
    case Delivery = 'delivery';
    case Invoice = 'invoice';
    case Property = 'property';
    case Wages = 'wages';
    case Labour = 'labour';
    case Other = 'other';
}
