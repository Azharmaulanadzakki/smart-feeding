<?php

namespace App\Enums;

enum PondStatus: string
{
    case Active = 'active';
    case Inactive = 'inactive';
    case Maintenance = 'maintenance';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Aktif',
            self::Inactive => 'Nonaktif',
            self::Maintenance => 'Perawatan',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Active => 'success',
            self::Inactive => 'neutral',
            self::Maintenance => 'warning',
        };
    }

    public function isOperational(): bool
    {
        return $this === self::Active;
    }
}
