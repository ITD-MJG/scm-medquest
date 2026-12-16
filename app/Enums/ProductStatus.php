<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum ProductStatus: string implements HasLabel
{
    case QUARANTINE = 'quarantine';
    case RELEASED = 'released';
    case RETURN = 'return';

    public function label(): string
    {
        return match ($this) {
            self::QUARANTINE => 'Quarantine',
            self::RELEASED => 'Released',
            self::RETURN => 'Return',
        };
    }

    public function getLabel(): string
    {
        return $this->label();
    }
}
