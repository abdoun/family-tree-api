<?php

namespace Tests\Feature;

use App\Models\Family;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_creates_a_basic_admin_in_an_owned_family(): void
    {
        [$super, $family] = $this->createAdminSetup();
        $this->authenticate($super);

        $response = $this->postJson('/api/v1/users', [
            'name' => 'New Admin',
            'email' => 'new-admin@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'family_id' => $family->id,
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.role', 'basic')
            ->assertJsonPath('data.family_id', $family->id);

        $this->assertDatabaseHas('users', [
            'email' => 'new-admin@example.com',
            'role' => 'basic',
            'family_id' => $family->id,
        ]);
    }

    public function test_super_admin_cannot_assign_an_admin_to_another_family_returns_422(): void
    {
        [$super, , , $otherFamily] = $this->createAdminSetup();
        $this->authenticate($super);

        $this->postJson('/api/v1/users', [
            'name' => 'Intruder Admin',
            'email' => 'intruder-admin@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'family_id' => $otherFamily->id,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('family_id');

        $this->assertDatabaseMissing('users', ['email' => 'intruder-admin@example.com']);
    }

    public function test_basic_admin_cannot_list_admins_returns_403(): void
    {
        [, , $basic] = $this->createAdminSetup();
        $this->authenticate($basic);

        $this->getJson('/api/v1/users')->assertForbidden();
    }

    public function test_super_admin_lists_only_admins_in_owned_families(): void
    {
        [$super, , $basic, , $otherBasic] = $this->createAdminSetup();
        $this->authenticate($super);

        $this->getJson('/api/v1/users')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $basic->id)
            ->assertJsonMissing(['id' => $otherBasic->id]);
    }

    public function test_super_admin_cannot_delete_their_own_account_returns_403(): void
    {
        [$super] = $this->createAdminSetup();
        $this->authenticate($super);

        $this->deleteJson("/api/v1/users/{$super->id}")->assertForbidden();

        $this->assertModelExists($super);
    }

    public function test_super_admin_cannot_delete_an_admin_from_another_family_returns_404(): void
    {
        [$super, , , , $otherBasic] = $this->createAdminSetup();
        $this->authenticate($super);

        $this->deleteJson("/api/v1/users/{$otherBasic->id}")->assertNotFound();

        $this->assertModelExists($otherBasic);
    }

    /**
     * @return array{User, Family, User, Family, User}
     */
    private function createAdminSetup(): array
    {
        $super = User::factory()->super()->create();
        $family = Family::factory()->create(['owner_id' => $super->id]);
        $basic = User::factory()->assignedTo($family)->create();

        $otherFamily = Family::factory()->create(['owner_id' => User::factory()->super()->create()->id]);
        $otherBasic = User::factory()->assignedTo($otherFamily)->create();

        return [$super, $family, $basic, $otherFamily, $otherBasic];
    }
}
