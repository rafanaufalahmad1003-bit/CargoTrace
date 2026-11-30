<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Location>
 */
class LocationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => strtoupper(fake()->unique()->lexify('???')),
            'name' => fake()->city(),
            'country' => fake()->country(),
            'region' => 'Southeast Asia',
            'type' => 'PORT',
            'latitude' => fake()->latitude(),
            'longitude' => fake()->longitude(),
            'timezone' => 'UTC',
            'is_active' => true,
        ];
    }
}
