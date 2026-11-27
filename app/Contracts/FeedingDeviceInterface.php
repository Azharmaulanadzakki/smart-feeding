<?php

namespace App\Contracts;

use App\Models\FeedCommand;
use App\Services\Feeding\DeviceDispatchResult;

/**
 * Kontrak tunggal untuk semua jenis perangkat pemberi pakan.
 *
 * Implementasi saat ini: SimulatorDevice.
 * Rencana: MqttDevice (ESP32) memakai kontrak yang sama, sehingga
 * FeedingService tidak perlu diubah ketika perangkat nyata tersedia.
 */
interface FeedingDeviceInterface
{
    public function identifier(): string;

    public function dispatch(FeedCommand $command): DeviceDispatchResult;
}
