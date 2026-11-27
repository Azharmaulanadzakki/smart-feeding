<?php

namespace Database\Factories;

use App\Enums\DeviceStatus;
use App\Models\Device;
use App\Models\Pond;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Device>
 */
class DeviceFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'pond_id' => Pond::factory(),
            'technician_id' => null,
            'device_code' => 'ESP32-'.Str::upper(Str::random(6)),
            'name' => 'Feeder '.fake()->unique()->bothify('##'),
            'model' => 'ESP32-Sim',
            'firmware_version' => '1.0.'.fake()->numberBetween(0, 9),
            'status' => DeviceStatus::Online,
            'is_simulation' => true,
            'last_seen_at' => now()->subMinutes(fake()->numberBetween(1, 90)),
        ];
    }

    public function offline(): static
    {
        return $this->state(fn () => [
            'status' => DeviceStatus::Offline,
            'last_seen_at' => now()->subHours(fake()->numberBetween(2, 48)),
        ]);
    }

    public function maintenance(): static
    {
        return $this->state(fn () => ['status' => DeviceStatus::Maintenance]);
    }
}
