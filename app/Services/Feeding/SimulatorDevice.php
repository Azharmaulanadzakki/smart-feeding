<?php

namespace App\Services\Feeding;

use App\Contracts\FeedingDeviceInterface;
use App\Models\Device;
use App\Models\FeedCommand;

/**
 * Simulator perangkat pemberi pakan.
 *
 * Tidak pernah mengklaim bahwa pakan fisik benar-benar keluar dari mesin:
 * seluruh hasil ditandai sebagai simulasi dan dicatat sebagai simulasi.
 */
class SimulatorDevice implements FeedingDeviceInterface
{
    public function __construct(private readonly Device $device) {}

    public function identifier(): string
    {
        return $this->device->device_code;
    }

    public function dispatch(FeedCommand $command): DeviceDispatchResult
    {
        $this->device->forceFill(['last_seen_at' => now()])->save();

        if (! $this->device->status->canReceiveCommand()) {
            return DeviceDispatchResult::failure(
                "Perangkat {$this->device->device_code} sedang dalam perawatan dan menolak perintah."
            );
        }

        if (random_int(1, 10000) <= (int) round(config('feeding.simulator.failure_rate') * 10000)) {
            return DeviceDispatchResult::failure(
                'Simulasi gagal: motor dispenser tidak merespons dalam batas waktu.'
            );
        }

        return DeviceDispatchResult::success(
            sprintf(
                'Simulasi berhasil: %s gram pakan diproses oleh %s (tanpa perangkat fisik).',
                number_format((float) $command->amount_grams, 2, ',', '.'),
                $this->device->device_code
            ),
            simulated: true,
            latencyMs: (int) config('feeding.simulator.latency_ms'),
        );
    }
}
