<?php

namespace Database\Factories;

use App\Models\FeedingSchedule;
use App\Models\Pond;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FeedingSchedule>
 */
class FeedingScheduleFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'pond_id' => Pond::factory(),
            'created_by' => null,
            'label' => fake()->randomElement(['Pakan pagi', 'Pakan siang', 'Pakan sore', null]),
            'feed_time' => fake()->randomElement(['06:30:00', '07:00:00', '12:00:00', '16:00:00', '17:30:00']),
            'amount_grams' => fake()->randomElement([250, 400, 500, 600, 750, 1000]),
            'days' => [1, 2, 3, 4, 5, 6, 7],
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }

    public function weekdays(): static
    {
        return $this->state(fn () => ['days' => [1, 2, 3, 4, 5]]);
    }
}
