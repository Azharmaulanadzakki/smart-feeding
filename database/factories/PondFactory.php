<?php

namespace Database\Factories;

use App\Enums\PondStatus;
use App\Models\Farm;
use App\Models\Pond;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Pond>
 */
class PondFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $capacity = fake()->numberBetween(2000, 12000);

        return [
            'farm_id' => Farm::factory(),
            'farm_area_id' => null,
            'code' => 'KLM-'.Str::upper(Str::random(5)),
            'name' => 'Kolam '.fake()->unique()->bothify('?#'),
            'fish_count' => fake()->numberBetween(500, $capacity),
            'capacity' => $capacity,
            'location_note' => fake()->optional()->sentence(4),
            'status' => PondStatus::Active,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['status' => PondStatus::Inactive]);
    }
}
