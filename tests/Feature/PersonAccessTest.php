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

    public function test_editor_lists_only_persons_from_their_own_family(): void
    {
        [, , $editor, , $person] = $this->createIsolatedPersons();
        $this->authenticate($editor);

        $this->getJson('/api/v1/persons')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $person->id);
    }

    public function test_filtering_persons_by_another_family_returns_403(): void
    {
        [, , $editor, $otherFamily] = $this->createIsolatedPersons();
        $this->authenticate($editor);

        $this->getJson("/api/v1/persons?family_id={$otherFamily->id}")->assertForbidden();
    }

    public function test_cannot_view_person_from_another_family_returns_404(): void
    {
        [, , $editor, , , $otherPerson] = $this->createIsolatedPersons();
        $this->authenticate($editor);

        $this->getJson("/api/v1/persons/{$otherPerson->id}")->assertNotFound();
    }

    public function test_editor_creates_a_person_in_their_own_family(): void
    {
        [, $family, $editor] = $this->createIsolatedPersons();
        $this->authenticate($editor);

        $response = $this->postJson('/api/v1/persons', [
            'family_id' => $family->id,
            'name' => 'Baby Doe',
            'gender' => 'f',
            'born_date' => '2000-05-05',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.name', 'Baby Doe')
            ->assertJsonPath('data.family_id', $family->id)
            ->assertJsonPath('data.created_by', $editor->id);

        $created = Person::findOrFail($response->json('data.id'));
        $this->assertSame('Baby Doe', $created->name);
        $this->assertSame($family->id, $created->family_id);
        $this->assertSame($editor->id, $created->created_by);
    }

    public function test_cannot_create_a_person_in_another_family_returns_404(): void
    {
        [, , $editor, $otherFamily] = $this->createIsolatedPersons();
        $this->authenticate($editor);

        $this->postJson('/api/v1/persons', [
            'family_id' => $otherFamily->id,
            'name' => 'Intruder',
            'gender' => 'm',
        ])->assertNotFound();

        $this->assertFalse(Person::all()->contains(fn (Person $item): bool => $item->name === 'Intruder'));
    }

    public function test_rejects_parent_from_another_family_with_422(): void
    {
        [, $family, $editor, , , $otherPerson] = $this->createIsolatedPersons();
        $this->authenticate($editor);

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
        [, , $editor, , , $otherPerson] = $this->createIsolatedPersons();
        $this->authenticate($editor);

        $this->putJson("/api/v1/persons/{$otherPerson->id}", ['name' => 'Hijacked'])
            ->assertNotFound();

        $this->assertSame($otherPerson->name, $otherPerson->fresh()->name);
    }

    public function test_cannot_delete_person_from_another_family_returns_404(): void
    {
        [, , $editor, , , $otherPerson] = $this->createIsolatedPersons();
        $this->authenticate($editor);

        $this->deleteJson("/api/v1/persons/{$otherPerson->id}")->assertNotFound();

        $this->assertModelExists($otherPerson);
    }

    public function test_rejects_self_as_parent_with_422(): void
    {
        [, , $editor, , $person] = $this->createIsolatedPersons();
        $this->authenticate($editor);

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

    public function test_reader_can_view_persons_in_their_family_but_cannot_write(): void
    {
        [$super, $family, , $otherFamily, $person] = $this->createIsolatedPersons();
        $reader = User::factory()->reader()->assignedTo($family)->create();
        $this->authenticate($reader);

        $this->getJson('/api/v1/persons')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $person->id);
        $this->getJson("/api/v1/persons/{$person->id}")->assertOk();

        $this->postJson('/api/v1/persons', [
            'family_id' => $family->id,
            'name' => 'Blocked',
            'gender' => 'm',
        ])->assertForbidden();

        $this->putJson("/api/v1/persons/{$person->id}", ['name' => 'Changed'])->assertForbidden();
        $this->deleteJson("/api/v1/persons/{$person->id}")->assertForbidden();

        $this->assertFalse(Person::all()->contains(fn (Person $item): bool => $item->name === 'Blocked'));
        $this->assertModelExists($person);
        $this->assertSame($person->name, $person->fresh()->name);
    }

    public function test_reader_cannot_access_persons_from_another_family(): void
    {
        [, , , , , $otherPerson] = $this->createIsolatedPersons();
        $family = Family::factory()->create(['owner_id' => User::factory()->super()->create()->id]);
        $reader = User::factory()->reader()->assignedTo($family)->create();
        $this->authenticate($reader);

        $this->getJson("/api/v1/persons/{$otherPerson->id}")->assertNotFound();
    }

    /**
     * @return array{User, Family, User, Family, Person, Person}
     */
    private function createIsolatedPersons(): array
    {
        $super = User::factory()->super()->create();
        $family = Family::factory()->create(['owner_id' => $super->id]);
        $editor = User::factory()->assignedTo($family)->create();

        $otherFamily = Family::factory()->create(['owner_id' => User::factory()->super()->create()->id]);
        $person = Person::factory()->create(['family_id' => $family->id]);
        $otherPerson = Person::factory()->create(['family_id' => $otherFamily->id]);

        return [$super, $family, $editor, $otherFamily, $person, $otherPerson];
    }
}
