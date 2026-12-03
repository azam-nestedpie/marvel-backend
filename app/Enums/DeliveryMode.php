<?php

namespace App\Enums;

enum DeliveryMode: string
{
    case Online = 'online';
    case Onsite = 'onsite';
    case Hybrid = 'hybrid';

    public function label(): string
    {
        return match ($this) {
            self::Online => 'Online',
            self::Onsite => 'On-site',
            self::Hybrid => 'Hybrid',
        };
    }
}
