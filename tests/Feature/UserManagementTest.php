<?php

namespace Tests\Feature;

use App\DataEncrypter;
use App\Models\Family;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_creates_a_editor_in_an_owned_family(): void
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
            ->assertJsonPath('data.role', 'editor')
            ->assertJsonPath('data.family_id', $family->id);

        $created = User::findOrFail($response->json('data.id'));
        $this->assertSame('new-admin@example.com', $created->email);
        $this->assertSame('editor', $created->role);
        $this->assertSame($family->id, $created->family_id);
    }

    public function test_super_admin_creates_a_read_only_admin_in_an_owned_family(): void
    {
        [$super, $family] = $this->createAdminSetup();
        $this->authenticate($super);

        $response = $this->postJson('/api/v1/users', [
            'name' => 'Reader Admin',
            'email' => 'reader@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'reader',
            'family_id' => $family->id,
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.role', 'reader')
            ->assertJsonPath('data.family_id', $family->id);

        $created = User::findOrFail($response->json('data.id'));
        $this->assertSame('reader@example.com', $created->email);
        $this->assertSame('reader', $created->role);
        $this->assertSame($family->id, $created->family_id);
    }

    public function test_super_admin_cannot_create_user_with_invalid_role(): void
    {
        [$super, $family] = $this->createAdminSetup();
        $this->authenticate($super);

        $this->postJson('/api/v1/users', [
            'name' => 'Bad Role',
            'email' => 'bad-role@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'super',
            'family_id' => $family->id,
        ])->assertUnprocessable()->assertJsonValidationErrors('role');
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

        $this->assertDatabaseMissing('users', [
            'email_hash' => app(DataEncrypter::class)->hash('intruder-admin@example.com'),
        ]);
    }

    public function test_editor_cannot_list_admins_returns_403(): void
    {
        [, , $editor] = $this->createAdminSetup();
        $this->authenticate($editor);

        $this->getJson('/api/v1/users')->assertForbidden();
    }

    public function test_super_admin_lists_only_admins_in_owned_families(): void
    {
        [$super, , $editor, , $otherEditor] = $this->createAdminSetup();
        $this->authenticate($super);

        $this->getJson('/api/v1/users')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $editor->id)
            ->assertJsonMissing(['id' => $otherEditor->id]);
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
        [$super, , , , $otherEditor] = $this->createAdminSetup();
        $this->authenticate($super);

        $this->deleteJson("/api/v1/users/{$otherEditor->id}")->assertNotFound();

        $this->assertModelExists($otherEditor);
    }

    /**
     * @return array{User, Family, User, Family, User}
     */
    private function createAdminSetup(): array
    {
        $super = User::factory()->super()->create();
        $family = Family::factory()->create(['owner_id' => $super->id]);
        $editor = User::factory()->assignedTo($family)->create();

        $otherFamily = Family::factory()->create(['owner_id' => User::factory()->super()->create()->id]);
        $otherEditor = User::factory()->assignedTo($otherFamily)->create();

        return [$super, $family, $editor, $otherFamily, $otherEditor];
    }
}
