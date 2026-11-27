<?php

namespace App\Enums;

enum DeviceStatus: string
{
    case Online = 'online';
    case Offline = 'offline';
    case Maintenance = 'maintenance';

    public function label(): string
    {
        return match ($this) {
            self::Online => 'Online',
            self::Offline => 'Offline',
            self::Maintenance => 'Perawatan',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Online => 'success',
            self::Offline => 'neutral',
            self::Maintenance => 'warning',
        };
    }

    /**
     * Perangkat dianggap bisa menerima perintah hanya pada dua status ini.
     */
    public function canReceiveCommand(): bool
    {
        return $this !== self::Maintenance;
    }
}
