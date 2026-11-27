<?php

namespace App\Services\Feeding;

/**
 * Hasil eksekusi perintah pada sebuah perangkat.
 */
final readonly class DeviceDispatchResult
{
    public function __construct(
        public bool $successful,
        public string $message,
        public bool $simulated = true,
        public int $latencyMs = 0,
    ) {}

    public static function success(string $message, bool $simulated = true, int $latencyMs = 0): self
    {
        return new self(true, $message, $simulated, $latencyMs);
    }

    public static function failure(string $message, bool $simulated = true): self
    {
        return new self(false, $message, $simulated);
    }
}
