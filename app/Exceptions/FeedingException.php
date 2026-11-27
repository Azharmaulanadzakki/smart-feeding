<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Exception domain untuk alur pemberian pakan yang dapat ditampilkan
 * langsung sebagai pesan ke pengguna.
 */
class FeedingException extends RuntimeException
{
    public static function pondWithoutDevice(string $pondName): self
    {
        return new self("Kolam \"{$pondName}\" belum memiliki perangkat pemberi pakan.");
    }

    public static function deviceNotReady(string $deviceCode): self
    {
        return new self("Perangkat {$deviceCode} tidak siap menerima perintah.");
    }

    public static function invalidAmount(): self
    {
        return new self('Takaran pakan harus lebih besar dari 0 gram.');
    }
}
