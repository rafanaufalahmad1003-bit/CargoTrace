<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Carrier>
 */
class CarrierFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->company() . ' Shipping',
            'code' => strtoupper(fake()->unique()->bothify('CR??')),
            'mode' => 'OCEAN',
            'contact_email' => fake()->companyEmail(),
            'tracking_url' => null,
            'is_active' => true,
        ];
    }
}
