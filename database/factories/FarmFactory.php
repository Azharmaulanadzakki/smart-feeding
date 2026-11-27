<?php

namespace Database\Factories;

use App\Models\Farm;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Farm>
 */
class FarmFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'owner_id' => User::factory(),
            'code' => 'FRM-'.Str::upper(Str::random(6)),
            'name' => 'Peternakan '.fake()->unique()->company(),
            'address' => fake()->streetAddress(),
            'village' => fake()->streetName(),
            'district' => fake()->citySuffix(),
            'city' => fake()->city(),
            'province' => 'Jawa Timur',
            'latitude' => fake()->latitude(-8.5, -7.0),
            'longitude' => fake()->longitude(111.0, 114.0),
            'description' => fake()->sentence(12),
        ];
    }
}
