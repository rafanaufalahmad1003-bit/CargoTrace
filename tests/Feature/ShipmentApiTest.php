<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Lane;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ShipmentApiTest extends TestCase
{
    use RefreshDatabase;

    private function staff(string $role = 'operator'): User
    {
        return User::factory()->create(['role' => $role, 'is_active' => true]);
    }

    private function payload(User $customer, array $overrides = []): array
    {
        return array_merge([
            'customer_id' => $customer->id,
            'carrier_id' => Carrier::factory()->create()->id,
            'lane_id' => Lane::factory()->create()->id,
            'origin_location_id' => Location::factory()->create()->id,
            'destination_location_id' => Location::factory()->create()->id,
            'cargo_type' => 'Electronics',
            'weight_kg' => 450.5,
            'volume_m3' => 12.25,
            'expected_departure' => now()->addDay()->toDateTimeString(),
            'expected_arrival' => now()->addDays(10)->toDateTimeString(),
        ], $overrides);
    }

    public function test_customer_only_sees_own_shipments(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $other = User::factory()->create(['role' => 'customer']);

        Shipment::factory()->count(2)->forCustomer($customer)->create();
        Shipment::factory()->forCustomer($other)->create();

        Sanctum::actingAs($customer);
        $response = $this->getJson('/api/shipments');

        $response->assertOk()->assertJsonPath('meta.total', 2);
    }

    public function test_customer_cannot_view_another_customers_shipment(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $shipment = Shipment::factory()->forCustomer(User::factory()->create(['role' => 'customer']))->create();

        Sanctum::actingAs($customer);
        $this->getJson('/api/shipments/' . $shipment->id)->assertStatus(403);
    }

    public function test_customer_cannot_create_shipments(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        Sanctum::actingAs($customer);

        $this->postJson('/api/shipments', $this->payload($customer))->assertStatus(403);
    }

    public function test_operator_creates_shipment_with_generated_number(): void
    {
        $operator = $this->staff();
        $customer = User::factory()->create(['role' => 'customer']);
        Sanctum::actingAs($operator);

        $response = $this->postJson('/api/shipments', $this->payload($customer, [
            'items' => [
                ['description' => 'Laptop batch', 'quantity' => 40],
            ],
        ]));

        $response->assertStatus(201)
            ->assertJsonPath('data.status', 'CREATED')
            ->assertJsonPath('data.customer.id', $customer->id);

        $this->assertMatchesRegularExpression('/^CT-\d{2}\d{5}$/', $response->json('data.shipment_number'));
        $this->assertDatabaseCount('tracking_events', 1);
        $this->assertDatabaseHas('shipment_items', ['description' => 'Laptop batch', 'quantity' => 40]);
    }

    public function test_store_validation_returns_structured_422(): void
    {
        $operator = $this->staff();
        Sanctum::actingAs($operator);

        $response = $this->postJson('/api/shipments', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['customer_id', 'carrier_id', 'cargo_type', 'expected_arrival']);
    }

    public function test_status_advance_follows_lifecycle_and_rejects_invalid_transition(): void
    {
        $operator = $this->staff();
        $shipment = Shipment::factory()->create(['current_status' => 'CREATED']);
        Sanctum::actingAs($operator);

        $this->postJson('/api/shipments/' . $shipment->id . '/status', ['status' => 'BOOKED'])
            ->assertOk()
            ->assertJsonPath('data.status', 'BOOKED');

        $this->postJson('/api/shipments/' . $shipment->id . '/status', ['status' => 'DELIVERED'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('status');

        $this->assertDatabaseHas('shipments', ['id' => $shipment->id, 'current_status' => 'BOOKED']);
    }

    public function test_tracking_event_cannot_be_dated_in_the_future(): void
    {
        $operator = $this->staff();
        $shipment = Shipment::factory()->create(['current_status' => 'PICKED_UP']);
        Sanctum::actingAs($operator);

        $this->postJson('/api/shipments/' . $shipment->id . '/tracking', [
            'event_type' => 'CHECKPOINT',
            'occurred_at' => now()->addDay()->toDateTimeString(),
            'description' => 'Scheduled checkpoint',
        ])->assertStatus(422)->assertJsonValidationErrors('occurred_at');

        $this->postJson('/api/shipments/' . $shipment->id . '/tracking', [
            'event_type' => 'CHECKPOINT',
            'description' => 'Arrived at transshipment hub',
        ])->assertStatus(201);
    }

    public function test_exception_lifecycle_from_open_to_resolved(): void
    {
        $operator = $this->staff();
        $shipment = Shipment::factory()->create(['current_status' => 'IN_TRANSIT']);
        Sanctum::actingAs($operator);

        $created = $this->postJson('/api/shipments/' . $shipment->id . '/exceptions', [
            'type' => 'CUSTOMS_HOLD',
            'severity' => 'HIGH',
            'description' => 'Customs requires an additional invoice copy.',
        ])->assertStatus(201)->assertJsonPath('data.status', 'OPEN');

        $id = $created->json('data.id');

        $this->patchJson('/api/exceptions/' . $id, [
            'status' => 'RESOLVED',
            'resolution_notes' => 'Invoice re-uploaded; customs released the consignment.',
        ])->assertOk()->assertJsonPath('data.status', 'RESOLVED');

        $this->assertDatabaseHas('shipment_exceptions', ['id' => $id, 'status' => 'RESOLVED']);
    }

    public function test_customer_cannot_resolve_exceptions(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $shipment = Shipment::factory()->forCustomer($customer)->create(['current_status' => 'IN_TRANSIT']);
        $exception = $shipment->exceptions()->create([
            'type' => 'WEATHER_DELAY',
            'severity' => 'MEDIUM',
            'status' => 'OPEN',
            'detected_at' => now(),
            'description' => 'Typhoon advisory on the route.',
        ]);

        Sanctum::actingAs($customer);
        $this->patchJson('/api/exceptions/' . $exception->id, [
            'status' => 'RESOLVED',
            'resolution_notes' => 'Attempting self-resolution.',
        ])->assertStatus(403);
    }

    public function test_operator_cannot_change_lane_thresholds(): void
    {
        $lane = Lane::factory()->create(['delay_threshold_hours' => 12]);
        Sanctum::actingAs($this->staff());

        $this->putJson('/api/lanes/' . $lane->id, ['delay_threshold_hours' => 24])->assertStatus(403);
    }

    public function test_admin_can_change_lane_threshold(): void
    {
        $lane = Lane::factory()->create(['delay_threshold_hours' => 12]);
        Sanctum::actingAs($this->staff('admin'));

        $this->putJson('/api/lanes/' . $lane->id, [
            'delay_threshold_hours' => 24,
            'kpi' => 'on_time_rate',
            'focus_exception' => 'CUSTOMS_HOLD',
        ])->assertOk();

        $this->assertDatabaseHas('lanes', ['id' => $lane->id, 'delay_threshold_hours' => 24]);
    }
}
