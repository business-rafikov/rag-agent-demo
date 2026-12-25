<?php

namespace App\Enums;

/** Money reserved for one AI call. */
enum ReservationStatus: string
{
    use HasValues;

    case Open = 'open';
    /** The real cost is known and recorded. */
    case Settled = 'settled';
    /** It is not known whether the call was charged; the full amount counts as spent. */
    case Unknown = 'unknown';
}
