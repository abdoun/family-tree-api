<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_creates_an_unassigned_basic_admin_and_returns_201(): void
    {
        $payload = [
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ];

        $response = $this->postJson('/api/v1/register', $payload);

        $response->assertCreated()
            ->assertJsonPath('data.role', 'basic')
            ->assertJsonPath('data.family_id', null);

        $this->assertDatabaseHas('users', ['email' => 'jane@example.com', 'role' => 'basic']);
        $this->assertSame([], User::where('email', 'jane@example.com')->firstOrFail()->allowedFamilyIds());
    }

    public function test_login_returns_a_jwt_for_an_active_admin(): void
    {
        $user = User::factory()->create(['email' => 'active@example.com']);

        $response = $this->postJson('/api/v1/login', [
            'email' => 'active@example.com',
            'password' => 'password',
        ]);

        $response->assertOk()
            ->assertJsonPath('token_type', 'Bearer')
            ->assertJsonPath('user.id', $user->id)
            ->assertJsonStructure(['token', 'expires_in']);

        $this->assertCount(3, explode('.', $response->json('token')));
    }

    public function test_login_returns_422_for_invalid_credentials(): void
    {
        User::factory()->create(['email' => 'valid@example.com']);

        $this->postJson('/api/v1/login', [
            'email' => 'valid@example.com',
            'password' => 'wrong-password',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('email')
            ->assertJsonPath('errors.email.0', 'The provided credentials are incorrect.');
    }

    public function test_login_returns_422_for_an_inactive_admin(): void
    {
        User::factory()->inactive()->create(['email' => 'inactive@example.com']);

        $this->postJson('/api/v1/login', [
            'email' => 'inactive@example.com',
            'password' => 'password',
        ])->assertUnprocessable()
            ->assertJsonPath('errors.email.0', 'The provided credentials are incorrect.');
    }

    public function test_logout_returns_200_for_a_stateless_token(): void
    {
        $user = User::factory()->create();
        $this->authenticate($user);

        $this->postJson('/api/v1/logout')->assertOk()
            ->assertJsonPath('message', 'Logged out successfully.');
    }

    public function test_me_returns_the_authenticated_admin(): void
    {
        $user = User::factory()->create();
        $this->authenticate($user);

        $this->getJson('/api/v1/me')
            ->assertOk()
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.email', $user->email);
    }

    public function test_cors_returns_the_allowed_origin_header_for_a_configured_origin(): void
    {
        config(['cors.allowed_origins' => ['https://app.example.com']]);

        $this->withHeaders([
            'Origin' => 'https://app.example.com',
            'Accept' => 'application/json',
        ])->getJson('/api/v1/me')
            ->assertUnauthorized()
            ->assertHeader('Access-Control-Allow-Origin', 'https://app.example.com');
    }

    public function test_protected_endpoints_return_401_without_a_token(): void
    {
        $this->getJson('/api/v1/me')->assertUnauthorized();
    }
}
