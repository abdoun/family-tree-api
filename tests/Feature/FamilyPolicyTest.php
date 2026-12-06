<?php

namespace Tests\Feature;

use App\Models\Family;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class FamilyPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_owning_super_admin_can_manage_the_family_and_others_cannot(): void
    {
        $owner = User::factory()->super()->create();
        $family = Family::factory()->create(['owner_id' => $owner->id]);
        $otherSuper = User::factory()->super()->create();

        $this->assertTrue(Gate::forUser($owner)->allows('view', $family));
        $this->assertTrue(Gate::forUser($owner)->allows('update', $family));
        $this->assertTrue(Gate::forUser($owner)->allows('delete', $family));
        $this->assertTrue(Gate::forUser($owner)->allows('create', Family::class));

        $this->assertFalse(Gate::forUser($otherSuper)->allows('view', $family));
        $this->assertFalse(Gate::forUser($otherSuper)->allows('update', $family));
        $this->assertFalse(Gate::forUser($otherSuper)->allows('delete', $family));
    }

    public function test_basic_admin_can_view_the_assigned_family_but_not_manage_it(): void
    {
        $super = User::factory()->super()->create();
        $family = Family::factory()->create(['owner_id' => $super->id]);
        $basic = User::factory()->assignedTo($family)->create();

        $this->assertTrue(Gate::forUser($basic)->allows('view', $family));
        $this->assertFalse(Gate::forUser($basic)->allows('create', Family::class));
        $this->assertFalse(Gate::forUser($basic)->allows('update', $family));
        $this->assertFalse(Gate::forUser($basic)->allows('delete', $family));
    }

    public function test_unassigned_basic_admin_cannot_view_any_family(): void
    {
        $super = User::factory()->super()->create();
        $family = Family::factory()->create(['owner_id' => $super->id]);
        $unassigned = User::factory()->create();

        $this->assertFalse(Gate::forUser($unassigned)->allows('view', $family));
    }
}
