<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Peternak = 'peternak';
    case Teknisi = 'teknisi';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrator',
            self::Peternak => 'Peternak',
            self::Teknisi => 'Teknisi',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Admin => 'info',
            self::Peternak => 'success',
            self::Teknisi => 'warning',
        };
    }

    /**
     * Role yang boleh mengelola data operasional (peternakan, kolam, jadwal).
     *
     * @return array<int, self>
     */
    public static function operational(): array
    {
        return [self::Admin, self::Peternak];
    }
}
