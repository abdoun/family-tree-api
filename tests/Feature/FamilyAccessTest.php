<?php

namespace Tests\Feature;

use App\Models\Family;
use App\Models\Person;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FamilyAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_lists_only_the_families_they_own(): void
    {
        [$super, $family, , $otherFamily] = $this->createIsolatedFamilies();
        $this->authenticate($super);

        $this->getJson('/api/v1/families')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $family->id)
            ->assertJsonMissing(['id' => $otherFamily->id]);
    }

    public function test_editor_lists_only_the_family_they_belong_to(): void
    {
        [$super, $family] = $this->createIsolatedFamilies();
        $editor = User::factory()->assignedTo($family)->create();
        $this->authenticate($editor);

        $this->getJson('/api/v1/families')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $family->id);
    }

    public function test_reader_can_view_their_family_and_tree_but_not_modify(): void
    {
        [$super, $family] = $this->createIsolatedFamilies();
        $reader = User::factory()->reader()->assignedTo($family)->create();
        $this->authenticate($reader);

        $this->getJson('/api/v1/families')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $family->id);
        $this->getJson("/api/v1/families/{$family->id}")->assertOk();
        $this->getJson("/api/v1/families/{$family->id}/tree")->assertOk();
        $this->putJson("/api/v1/families/{$family->id}", ['name' => 'Nope'])->assertForbidden();
        $this->deleteJson("/api/v1/families/{$family->id}")->assertForbidden();
    }

    public function test_unassigned_editor_sees_no_families(): void
    {
        $this->authenticate(User::factory()->create());

        $this->getJson('/api/v1/families')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_super_admin_cannot_view_another_admins_family_returns_404(): void
    {
        [, , , $otherFamily] = $this->createIsolatedFamilies();
        $this->authenticate(User::factory()->super()->create());

        $this->getJson("/api/v1/families/{$otherFamily->id}")->assertNotFound();
    }

    public function test_editor_cannot_view_another_admins_family_returns_404(): void
    {
        [, $family, , $otherFamily] = $this->createIsolatedFamilies();
        $this->authenticate(User::factory()->assignedTo($family)->create());

        $this->getJson("/api/v1/families/{$otherFamily->id}")->assertNotFound();
    }

    public function test_editor_cannot_create_a_family_returns_403(): void
    {
        [, $family] = $this->createIsolatedFamilies();
        $this->authenticate(User::factory()->assignedTo($family)->create());

        $this->postJson('/api/v1/families', ['name' => 'Unauthorized Family'])
            ->assertForbidden();

        $this->assertFalse(Family::all()->contains(fn (Family $item): bool => $item->name === 'Unauthorized Family'));
    }

    public function test_editor_cannot_update_a_family_returns_403(): void
    {
        [, $family] = $this->createIsolatedFamilies();
        $this->authenticate(User::factory()->assignedTo($family)->create());

        $this->putJson("/api/v1/families/{$family->id}", ['name' => 'Renamed'])
            ->assertForbidden();

        $this->assertSame($family->name, $family->fresh()->name);
    }

    public function test_super_admin_creates_a_family_owned_by_themselves(): void
    {
        [$super] = $this->createIsolatedFamilies();
        $this->authenticate($super);

        $response = $this->postJson('/api/v1/families', [
            'name' => 'New Family',
            'description' => 'Created through the API.',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.name', 'New Family')
            ->assertJsonPath('data.owner_id', $super->id);

        $created = Family::findOrFail($response->json('data.id'));
        $this->assertSame('New Family', $created->name);
        $this->assertSame($super->id, $created->owner_id);
    }

    public function test_tree_contains_only_persons_from_the_requested_allowed_family(): void
    {
        [$super, $family, , $otherFamily] = $this->createIsolatedFamilies();
        $root = Person::factory()->create(['family_id' => $family->id]);
        $child = Person::factory()->childOf($root)->create();
        $outsider = Person::factory()->create(['family_id' => $otherFamily->id]);
        $this->authenticate($super);

        $this->getJson("/api/v1/families/{$family->id}/tree")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $root->id)
            ->assertJsonPath('data.0.children.0.id', $child->id)
            ->assertJsonMissing(['id' => $outsider->id]);

        $this->getJson("/api/v1/families/{$otherFamily->id}/tree")->assertNotFound();
    }

    /**
     * @return array{User, Family, User, Family}
     */
    private function createIsolatedFamilies(): array
    {
        $super = User::factory()->super()->create();
        $family = Family::factory()->create(['owner_id' => $super->id]);

        $otherSuper = User::factory()->super()->create();
        $otherFamily = Family::factory()->create(['owner_id' => $otherSuper->id]);

        return [$super, $family, $otherSuper, $otherFamily];
    }
}
