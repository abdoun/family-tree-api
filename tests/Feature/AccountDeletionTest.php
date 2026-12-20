<?php

namespace Tests\Feature;

use App\Models\Family;
use App\Models\Person;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountDeletionTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_admin_can_delete_their_own_account_and_created_persons_are_unlinked(): void
    {
        $super = User::factory()->super()->create();
        $family = Family::factory()->create(['owner_id' => $super->id]);
        $user = User::factory()->create(['family_id' => $family->id, 'email' => 'self@example.com']);
        $person = Person::factory()->create([
            'family_id' => $family->id,
            'created_by' => $user->id,
        ]);

        $this->authenticate($user);

        $this->deleteJson('/api/v1/me', ['password' => 'password'])
            ->assertOk()
            ->assertJsonPath('message', 'Account deleted successfully.');

        $this->assertDatabaseMissing('users', ['id' => $user->id]);
        $this->assertDatabaseHas('persons', ['id' => $person->id, 'created_by' => null]);
        $this->assertDatabaseHas('families', ['id' => $family->id]);
    }

    public function test_deletion_requires_the_correct_password(): void
    {
        $user = User::factory()->create();
        $this->authenticate($user);

        $this->deleteJson('/api/v1/me', ['password' => 'wrong-password'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('password');

        $this->assertDatabaseHas('users', ['id' => $user->id]);
    }

    public function test_a_super_admin_owning_families_must_delete_them_first(): void
    {
        $super = User::factory()->super()->create();
        Family::factory()->create(['owner_id' => $super->id]);
        $this->authenticate($super);

        $this->deleteJson('/api/v1/me', ['password' => 'password'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('account');

        $this->assertDatabaseHas('users', ['id' => $super->id]);
    }

    public function test_a_super_admin_without_families_can_delete_their_account(): void
    {
        $super = User::factory()->super()->create();
        $this->authenticate($super);

        $this->deleteJson('/api/v1/me', ['password' => 'password'])->assertOk();

        $this->assertDatabaseMissing('users', ['id' => $super->id]);
    }

    public function test_a_deleted_account_token_can_no_longer_authenticate(): void
    {
        $user = User::factory()->create();
        $token = \Illuminate\Support\Facades\Auth::guard('api')->login($user);

        $this->withToken($token)->deleteJson('/api/v1/me', ['password' => 'password'])->assertOk();

        // Force the guard to resolve the user from the database again.
        \Illuminate\Support\Facades\Auth::forgetGuards();

        $this->withToken($token)->getJson('/api/v1/me')->assertUnauthorized();
    }

    public function test_guests_cannot_delete_an_account(): void
    {
        $this->deleteJson('/api/v1/me', ['password' => 'password'])->assertUnauthorized();
    }
}
