<?php

namespace Tests\Feature;

use App\Models\Family;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class UserPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_manages_users_in_owned_families_only(): void
    {
        $super = User::factory()->super()->create();
        $family = Family::factory()->create(['owner_id' => $super->id]);
        $editor = User::factory()->assignedTo($family)->create();
        $otherFamily = Family::factory()->create(['owner_id' => User::factory()->super()->create()->id]);
        $otherEditor = User::factory()->assignedTo($otherFamily)->create();

        $this->assertTrue(Gate::forUser($super)->allows('viewAny', User::class));
        $this->assertTrue(Gate::forUser($super)->allows('create', User::class));
        $this->assertTrue(Gate::forUser($super)->allows('view', $editor));
        $this->assertTrue(Gate::forUser($super)->allows('update', $editor));
        $this->assertTrue(Gate::forUser($super)->allows('delete', $editor));

        $this->assertFalse(Gate::forUser($super)->allows('view', $otherEditor));
        $this->assertFalse(Gate::forUser($super)->allows('delete', $otherEditor));
    }

    public function test_editor_cannot_manage_users(): void
    {
        $super = User::factory()->super()->create();
        $family = Family::factory()->create(['owner_id' => $super->id]);
        $editor = User::factory()->assignedTo($family)->create();

        $this->assertFalse(Gate::forUser($editor)->allows('viewAny', User::class));
        $this->assertFalse(Gate::forUser($editor)->allows('create', User::class));
        $this->assertFalse(Gate::forUser($editor)->allows('view', $editor));
    }

    public function test_super_admin_cannot_delete_self_or_another_super_admin(): void
    {
        $super = User::factory()->super()->create();
        $otherSuper = User::factory()->super()->create();

        $this->assertFalse(Gate::forUser($super)->allows('delete', $super));
        $this->assertFalse(Gate::forUser($super)->allows('delete', $otherSuper));
        $this->assertTrue(Gate::forUser($super)->allows('view', $super));
    }
}
