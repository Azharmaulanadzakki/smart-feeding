<?php

namespace App\Enums;

enum GraphNodeType: string
{
    case Farm = 'farm';
    case Area = 'area';
    case Pond = 'pond';
    case Warehouse = 'warehouse';

    public function label(): string
    {
        return match ($this) {
            self::Farm => 'Peternakan',
            self::Area => 'Area',
            self::Pond => 'Kolam',
            self::Warehouse => 'Gudang Pakan',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Farm => 'info',
            self::Area => 'neutral',
            self::Pond => 'success',
            self::Warehouse => 'warning',
        };
    }
}
