<?php

declare(strict_types=1);

namespace App\Enums;

/** Decision of the user about a finding that the agent proposed. */
enum FindingStatus: string
{
    use HasValues;

    case Proposed = 'proposed';
    case Approved = 'approved';
    case Rejected = 'rejected';

    public function getLabel(): string
    {
        return match ($this) {
            self::Proposed => 'Not decided',
            self::Approved => 'Approved',
            self::Rejected => 'Rejected',
        };
    }
}
