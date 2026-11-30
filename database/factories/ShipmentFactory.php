<?php

namespace Database\Factories;

use App\Models\Carrier;
use App\Models\Lane;
use App\Models\Location;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Shipment>
 */
class ShipmentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'shipment_number' => 'CT-TEST' . fake()->unique()->numerify('#####'),
            'customer_id' => User::factory()->state(['role' => 'customer']),
            'carrier_id' => Carrier::factory(),
            'lane_id' => Lane::factory(),
            'origin_location_id' => Location::factory(),
            'destination_location_id' => Location::factory(),
            'cargo_type' => 'Electronics',
            'weight_kg' => 1200.5,
            'volume_m3' => 18.4,
            'expected_departure' => now()->subDays(5),
            'expected_arrival' => now()->addDays(5),
            'current_status' => 'CREATED',
        ];
    }

    public function forCustomer(User $customer): static
    {
        return $this->state(fn () => ['customer_id' => $customer->id]);
    }

    public function forLane(Lane $lane): static
    {
        return $this->state(fn () => ['lane_id' => $lane->id]);
    }

    public function inTransit(): static
    {
        return $this->state(fn () => [
            'current_status' => 'IN_TRANSIT',
            'actual_departure' => now()->subDays(2),
        ]);
    }
}
