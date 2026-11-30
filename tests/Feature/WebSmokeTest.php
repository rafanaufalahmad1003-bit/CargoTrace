<?php

namespace Tests\Feature;

use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebSmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_root_redirects_guests_to_login(): void
    {
        $this->get('/')->assertRedirect('/login');
    }

    public function test_login_page_renders(): void
    {
        $this->get('/login')->assertOk()->assertSee('CargoTrace');
    }

    public function test_dashboard_requires_authentication(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_staff_can_open_dashboard_and_shipment_pages(): void
    {
        $operator = User::factory()->create(['role' => 'operator']);
        $shipment = Shipment::factory()->create();

        $this->actingAs($operator)->get('/dashboard')->assertOk();
        $this->actingAs($operator)->get('/shipments')->assertOk();
        $this->actingAs($operator)->get('/shipments/create')->assertOk();
        $this->actingAs($operator)->get('/shipments/' . $shipment->id)
            ->assertOk()
            ->assertSee($shipment->shipment_number);
    }

    public function test_customer_dashboard_and_scoped_shipment_list(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $own = Shipment::factory()->forCustomer($customer)->create();
        $foreign = Shipment::factory()->create();

        $this->actingAs($customer)->get('/dashboard')->assertOk();
        $this->actingAs($customer)->get('/shipments')
            ->assertOk()
            ->assertSee($own->shipment_number)
            ->assertDontSee($foreign->shipment_number);
    }

    public function test_customer_cannot_reach_admin_pages(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($customer)->get('/admin/users')->assertStatus(403);
        $this->actingAs($customer)->get('/admin/audit')->assertStatus(403);
    }

    public function test_operator_cannot_reach_admin_pages(): void
    {
        $operator = User::factory()->create(['role' => 'operator']);

        $this->actingAs($operator)->get('/admin/carriers')->assertStatus(403);
    }

    public function test_admin_pages_render(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        foreach (['/admin/carriers', '/admin/locations', '/admin/lanes', '/admin/users', '/admin/audit'] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
    }

    public function test_api_docs_page_renders_tryout_console(): void
    {
        $operator = User::factory()->create(['role' => 'operator']);

        $this->actingAs($operator)->get('/api-docs')
            ->assertOk()
            ->assertSee('Try it out')
            ->assertSee('/api/login');
    }

    public function test_notifications_page_renders(): void
    {
        $operator = User::factory()->create(['role' => 'operator']);

        $this->actingAs($operator)->get('/notifications')->assertOk();
    }
}
