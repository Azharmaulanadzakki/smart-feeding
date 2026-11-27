<?php

namespace App\Enums;

enum FeedSource: string
{
    case Manual = 'manual';
    case Schedule = 'schedule';

    public function label(): string
    {
        return match ($this) {
            self::Manual => 'Manual',
            self::Schedule => 'Jadwal',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Manual => 'info',
            self::Schedule => 'neutral',
        };
    }
}
