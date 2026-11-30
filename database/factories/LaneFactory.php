<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Lane>
 */
class LaneFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => strtoupper(fake()->unique()->bothify('LANE-###')),
            'name' => 'Southeast Asia to Europe',
            'origin_region' => 'Southeast Asia',
            'destination_region' => 'Europe',
            'delay_threshold_hours' => 12,
            'kpi' => 'on_time_rate',
            'focus_exception' => 'CUSTOMS_HOLD',
            'is_active' => true,
        ];
    }
}
