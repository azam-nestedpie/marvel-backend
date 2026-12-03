<?php

namespace App\Enums;

enum BatchStatus: string
{
    case Upcoming = 'upcoming';
    case Open = 'open';
    case Full = 'full';
    case Ongoing = 'ongoing';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    public function acceptsRegistrations(): bool
    {
        return in_array($this, [self::Upcoming, self::Open], true);
    }
}
