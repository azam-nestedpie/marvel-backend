<?php

namespace App\Enums;

enum ProductStatus: string
{
    case Concept = 'concept';
    case InDevelopment = 'in_development';
    case Beta = 'beta';
    case Live = 'live';
    case Retired = 'retired';

    public function label(): string
    {
        return match ($this) {
            self::Concept => 'Concept',
            self::InDevelopment => 'In Development',
            self::Beta => 'Beta',
            self::Live => 'Live',
            self::Retired => 'Retired',
        };
    }
}
