<?php

namespace Database\Factories;

use App\Enums\FeedingStatus;
use App\Enums\FeedSource;
use App\Models\FeedingLog;
use App\Models\Pond;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FeedingLog>
 */
class FeedingLogFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'pond_id' => Pond::factory(),
            'device_id' => null,
            'feeding_schedule_id' => null,
            'feed_command_id' => null,
            'recorded_by' => null,
            'source' => FeedSource::Schedule,
            'amount_grams' => fake()->randomElement([250, 400, 500, 750, 1000]),
            'status' => FeedingStatus::Success,
            'fed_at' => now()->subHours(fake()->numberBetween(1, 240)),
            'notes' => 'Simulasi berhasil: pakan diproses oleh perangkat simulasi.',
        ];
    }

    public function failed(): static
    {
        return $this->state(fn () => [
            'status' => FeedingStatus::Failed,
            'notes' => 'Simulasi gagal: motor dispenser tidak merespons dalam batas waktu.',
        ]);
    }
}
