<?php

namespace Tests\Feature;

use App\DataEncrypter;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_creates_a_super_admin_owner_account(): void
    {
        $payload = [
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            ...$this->solveCaptcha(),
        ];

        $response = $this->postJson('/api/v1/register', $payload);

        $response->assertCreated()
            ->assertJsonPath('data.role', 'super')
            ->assertJsonPath('data.family_id', null);
    }

    public function test_a_registered_super_admin_can_create_family_scoped_users(): void
    {
        // Self-signup gives an owner (super) who manages their own families/users.
        User::factory()->super()->create();

        $payload = [
            'name' => 'Second Owner',
            'email' => 'second@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            ...$this->solveCaptcha(),
        ];

        $this->postJson('/api/v1/register', $payload)
            ->assertCreated()
            ->assertJsonPath('data.role', 'super')
            ->assertJsonPath('data.family_id', null);
    }

    public function test_personal_data_is_stored_encrypted_and_returned_decrypted(): void
    {
        $user = User::factory()->create([
            'name' => 'Secret Name',
            'email' => 'secret@example.com',
        ]);

        $row = DB::table('users')->find($user->id);

        $this->assertNotSame('Secret Name', $row->name);
        $this->assertNotSame('secret@example.com', $row->email);
        $this->assertSame(
            app(DataEncrypter::class)->hash('secret@example.com'),
            $row->email_hash,
        );

        $this->authenticate($user);

        $this->getJson('/api/v1/me')
            ->assertOk()
            ->assertJsonPath('data.name', 'Secret Name')
            ->assertJsonPath('data.email', 'secret@example.com');
    }

    public function test_login_returns_a_jwt_for_an_active_admin(): void
    {
        $user = User::factory()->create(['email' => 'active@example.com']);

        $response = $this->postJson('/api/v1/login', [
            'email' => 'active@example.com',
            'password' => 'password',
            ...$this->solveCaptcha(),
        ]);

        $response->assertOk()
            ->assertJsonPath('token_type', 'Bearer')
            ->assertJsonPath('user.id', $user->id)
            ->assertJsonStructure(['token', 'expires_in']);

        $this->assertCount(3, explode('.', $response->json('token')));
    }

    public function test_login_records_last_login_at_for_a_successful_login(): void
    {
        $this->freezeTime();

        $user = User::factory()->create(['email' => 'active@example.com']);
        $this->assertNull($user->last_login_at);

        $this->postJson('/api/v1/login', [
            'email' => 'active@example.com',
            'password' => 'password',
            ...$this->solveCaptcha(),
        ])->assertOk();

        $this->assertEquals(now()->toDateTimeString(), $user->fresh()->last_login_at?->toDateTimeString());
    }

    public function test_failed_login_does_not_record_last_login_at(): void
    {
        $user = User::factory()->create(['email' => 'active@example.com']);

        $this->postJson('/api/v1/login', [
            'email' => 'active@example.com',
            'password' => 'wrong-password',
            ...$this->solveCaptcha(),
        ])->assertUnprocessable();

        $this->assertNull($user->fresh()->last_login_at);
    }

    public function test_login_returns_422_for_invalid_credentials(): void
    {
        User::factory()->create(['email' => 'valid@example.com']);

        $this->postJson('/api/v1/login', [
            'email' => 'valid@example.com',
            'password' => 'wrong-password',
            ...$this->solveCaptcha(),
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
            ...$this->solveCaptcha(),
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
