<?php

namespace App\Services\Feeding;

use App\Contracts\FeedingDeviceInterface;
use App\Models\Device;
use RuntimeException;

/**
 * Memilih implementasi perangkat berdasarkan konfigurasi.
 *
 * Menambah driver baru (mis. MQTT) cukup menambahkan cabang pada match(),
 * tanpa menyentuh FeedingService maupun komponen Livewire.
 */
class FeedingDeviceManager
{
    public function for(Device $device): FeedingDeviceInterface
    {
        return match (config('feeding.driver')) {
            'simulator' => new SimulatorDevice($device),
            default => throw new RuntimeException('Driver perangkat pemberi pakan tidak dikenali.'),
        };
    }
}
