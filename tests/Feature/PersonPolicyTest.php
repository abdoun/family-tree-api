<?php

namespace Tests\Feature;

use App\Models\Family;
use App\Models\Person;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class PersonPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_admins_can_manage_persons_only_in_their_allowed_family(): void
    {
        $super = User::factory()->super()->create();
        $family = Family::factory()->create(['owner_id' => $super->id]);
        $basic = User::factory()->assignedTo($family)->create();
        $otherFamily = Family::factory()->create(['owner_id' => User::factory()->super()->create()->id]);
        $person = Person::factory()->create(['family_id' => $family->id]);
        $otherPerson = Person::factory()->create(['family_id' => $otherFamily->id]);

        foreach ([$super, $basic] as $admin) {
            $this->assertTrue(Gate::forUser($admin)->allows('view', $person));
            $this->assertTrue(Gate::forUser($admin)->allows('create', [Person::class, $family]));
            $this->assertTrue(Gate::forUser($admin)->allows('update', $person));
            $this->assertTrue(Gate::forUser($admin)->allows('delete', $person));

            $this->assertFalse(Gate::forUser($admin)->allows('view', $otherPerson));
            $this->assertFalse(Gate::forUser($admin)->allows('create', [Person::class, $otherFamily]));
            $this->assertFalse(Gate::forUser($admin)->allows('update', $otherPerson));
            $this->assertFalse(Gate::forUser($admin)->allows('delete', $otherPerson));
        }
    }

    public function test_unassigned_basic_admin_cannot_view_any_person(): void
    {
        $super = User::factory()->super()->create();
        $family = Family::factory()->create(['owner_id' => $super->id]);
        $person = Person::factory()->create(['family_id' => $family->id]);
        $unassigned = User::factory()->create();

        $this->assertFalse(Gate::forUser($unassigned)->allows('view', $person));
        $this->assertFalse(Gate::forUser($unassigned)->allows('create', [Person::class, $family]));
    }
}
