<?php

namespace Tests\Feature;

use App\Models\Family;
use App\Models\Person;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicFamilyTest extends TestCase
{
    use RefreshDatabase;

    public function test_families_are_private_by_default_and_public_endpoints_return_404(): void
    {
        $owner = User::factory()->super()->create();
        $family = Family::factory()->create(['owner_id' => $owner->id]);

        $this->assertFalse($family->fresh()->is_public);
        $this->getJson('/api/v1/public/families')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson("/api/v1/public/families/{$family->id}")->assertNotFound();
        $this->getJson("/api/v1/public/families/{$family->id}/tree")->assertNotFound();
    }

    public function test_only_owning_super_admin_can_publish_a_family(): void
    {
        $owner = User::factory()->super()->create();
        $family = Family::factory()->create(['owner_id' => $owner->id]);
        $editor = User::factory()->assignedTo($family)->create();
        $reader = User::factory()->reader()->assignedTo($family)->create();
        $otherSuper = User::factory()->super()->create();

        foreach ([$editor, $reader, $otherSuper] as $user) {
            $this->authenticate($user);
            $this->putJson("/api/v1/families/{$family->id}", ['is_public' => true])->assertForbidden();
        }

        $this->authenticate($owner);
        $this->putJson("/api/v1/families/{$family->id}", ['is_public' => true])
            ->assertOk()
            ->assertJsonPath('data.is_public', true);
        $this->assertTrue($family->fresh()->is_public);

        $this->putJson("/api/v1/families/{$family->id}", ['is_public' => false])
            ->assertOk()
            ->assertJsonPath('data.is_public', false);
    }

    public function test_published_family_tree_is_readable_without_authentication(): void
    {
        $owner = User::factory()->super()->create();
        $family = Family::factory()->create(['owner_id' => $owner->id, 'is_public' => true]);
        $root = Person::factory()->create(['family_id' => $family->id]);
        $child = Person::factory()->childOf($root)->create();

        $this->getJson('/api/v1/public/families')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.is_public', true);
        $this->getJson("/api/v1/public/families/{$family->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $family->id);
        $this->getJson("/api/v1/public/families/{$family->id}/tree")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $root->id)
            ->assertJsonPath('data.0.children.0.id', $child->id);
    }
}
