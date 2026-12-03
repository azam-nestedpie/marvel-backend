<?php

namespace App\Enums;

enum ProjectRequestStatus: string
{
    case New = 'new';
    case Reviewing = 'reviewing';
    case Quoted = 'quoted';
    case Accepted = 'accepted';
    case InProgress = 'in_progress';
    case Completed = 'completed';
    case Declined = 'declined';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::InProgress => 'In Progress',
            default => ucfirst($this->value),
        };
    }

    public function isOpen(): bool
    {
        return ! in_array($this, [self::Completed, self::Declined, self::Closed], true);
    }
}
