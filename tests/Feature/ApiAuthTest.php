<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_returns_token_for_valid_credentials(): void
    {
        $user = User::factory()->create([
            'role' => 'operator',
            'password' => 'secret-pass',
            'is_active' => true,
        ]);

        $response = $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'secret-pass',
        ]);

        $response->assertOk()
            ->assertJsonStructure(['token', 'token_type', 'user' => ['id', 'name', 'email', 'role']])
            ->assertJsonPath('user.role', 'operator');

        $this->assertNotEmpty($response->json('token'));
    }

    public function test_login_rejects_invalid_password(): void
    {
        $user = User::factory()->create(['password' => 'secret-pass']);

        $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ])->assertStatus(422)
            ->assertJsonValidationErrors('email');
    }

    public function test_login_rejects_deactivated_account(): void
    {
        $user = User::factory()->create(['password' => 'secret-pass', 'is_active' => false]);

        $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'secret-pass',
        ])->assertStatus(422);
    }

    public function test_protected_endpoint_requires_authentication(): void
    {
        $this->getJson('/api/shipments')->assertStatus(401);
        $this->getJson('/api/dashboard')->assertStatus(401);
    }

    public function test_register_always_creates_customer_role(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'New Customer',
            'email' => 'new.customer@example.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'admin',
        ]);

        $response->assertStatus(201)->assertJsonPath('user.role', 'customer');
        $this->assertDatabaseHas('users', ['email' => 'new.customer@example.test', 'role' => 'customer']);
    }

    public function test_logout_revokes_current_token(): void
    {
        $user = User::factory()->create(['password' => 'secret-pass']);
        $token = $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'secret-pass',
        ])->json('token');

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/logout')
            ->assertOk();

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }
}
