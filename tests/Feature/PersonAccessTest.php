<?php

namespace Tests\Feature;

use App\Models\Family;
use App\Models\Person;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PersonAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_lists_only_persons_from_owned_families(): void
    {
        [$super, , , , $person, $otherPerson] = $this->createIsolatedPersons();
        $this->authenticate($super);

        $this->getJson('/api/v1/persons')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $person->id)
            ->assertJsonMissing(['id' => $otherPerson->id]);
    }

    public function test_basic_admin_lists_only_persons_from_their_own_family(): void
    {
        [, , $basic, , $person] = $this->createIsolatedPersons();
        $this->authenticate($basic);

        $this->getJson('/api/v1/persons')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $person->id);
    }

    public function test_filtering_persons_by_another_family_returns_403(): void
    {
        [, , $basic, $otherFamily] = $this->createIsolatedPersons();
        $this->authenticate($basic);

        $this->getJson("/api/v1/persons?family_id={$otherFamily->id}")->assertForbidden();
    }

    public function test_cannot_view_person_from_another_family_returns_404(): void
    {
        [, , $basic, , , $otherPerson] = $this->createIsolatedPersons();
        $this->authenticate($basic);

        $this->getJson("/api/v1/persons/{$otherPerson->id}")->assertNotFound();
    }

    public function test_basic_admin_creates_a_person_in_their_own_family(): void
    {
        [, $family, $basic] = $this->createIsolatedPersons();
        $this->authenticate($basic);

        $response = $this->postJson('/api/v1/persons', [
            'family_id' => $family->id,
            'name' => 'Baby Doe',
            'gender' => 'f',
            'born_date' => '2000-05-05',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.name', 'Baby Doe')
            ->assertJsonPath('data.family_id', $family->id)
            ->assertJsonPath('data.created_by', $basic->id);

        $this->assertDatabaseHas('persons', [
            'name' => 'Baby Doe',
            'family_id' => $family->id,
            'created_by' => $basic->id,
        ]);
    }

    public function test_cannot_create_a_person_in_another_family_returns_404(): void
    {
        [, , $basic, $otherFamily] = $this->createIsolatedPersons();
        $this->authenticate($basic);

        $this->postJson('/api/v1/persons', [
            'family_id' => $otherFamily->id,
            'name' => 'Intruder',
            'gender' => 'm',
        ])->assertNotFound();

        $this->assertDatabaseMissing('persons', ['name' => 'Intruder']);
    }

    public function test_rejects_parent_from_another_family_with_422(): void
    {
        [, $family, $basic, , , $otherPerson] = $this->createIsolatedPersons();
        $this->authenticate($basic);

        $this->postJson('/api/v1/persons', [
            'family_id' => $family->id,
            'parent_id' => $otherPerson->id,
            'name' => 'Wrong Parent',
            'gender' => 'm',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('parent_id');
    }

    public function test_cannot_update_person_from_another_family_returns_404(): void
    {
        [, , $basic, , , $otherPerson] = $this->createIsolatedPersons();
        $this->authenticate($basic);

        $this->putJson("/api/v1/persons/{$otherPerson->id}", ['name' => 'Hijacked'])
            ->assertNotFound();

        $this->assertDatabaseHas('persons', ['id' => $otherPerson->id, 'name' => $otherPerson->name]);
    }

    public function test_cannot_delete_person_from_another_family_returns_404(): void
    {
        [, , $basic, , , $otherPerson] = $this->createIsolatedPersons();
        $this->authenticate($basic);

        $this->deleteJson("/api/v1/persons/{$otherPerson->id}")->assertNotFound();

        $this->assertModelExists($otherPerson);
    }

    public function test_rejects_self_as_parent_with_422(): void
    {
        [, , $basic, , $person] = $this->createIsolatedPersons();
        $this->authenticate($basic);

        $this->putJson("/api/v1/persons/{$person->id}", ['parent_id' => $person->id])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('parent_id');
    }

    public function test_empty_payload_returns_422_for_required_fields(): void
    {
        [$super] = $this->createIsolatedPersons();
        $this->authenticate($super);

        $this->postJson('/api/v1/persons', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['family_id', 'name', 'gender']);
    }

    /**
     * @return array{User, Family, User, Family, Person, Person}
     */
    private function createIsolatedPersons(): array
    {
        $super = User::factory()->super()->create();
        $family = Family::factory()->create(['owner_id' => $super->id]);
        $basic = User::factory()->assignedTo($family)->create();

        $otherFamily = Family::factory()->create(['owner_id' => User::factory()->super()->create()->id]);
        $person = Person::factory()->create(['family_id' => $family->id]);
        $otherPerson = Person::factory()->create(['family_id' => $otherFamily->id]);

        return [$super, $family, $basic, $otherFamily, $person, $otherPerson];
    }
}
