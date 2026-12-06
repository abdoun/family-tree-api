<?php

namespace Database\Seeders;

use App\Models\Family;
use App\Models\Person;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $super = User::factory()->super()->create([
            'name' => 'Super Admin',
            'email' => 'super@example.com',
        ]);

        $family = Family::factory()->create([
            'name' => 'Doe Family',
            'description' => 'Example family owned by the super admin.',
            'owner_id' => $super->id,
        ]);

        User::factory()->assignedTo($family)->create([
            'name' => 'Family Admin',
            'email' => 'admin@example.com',
        ]);

        $root = Person::factory()->create([
            'family_id' => $family->id,
            'name' => 'John Doe',
            'gender' => 'm',
            'born_date' => '1950-01-01',
            'created_by' => $super->id,
        ]);

        Person::factory()->count(2)->childOf($root)->create([
            'created_by' => $super->id,
        ]);

        // A second admin and family to demonstrate strict access isolation.
        $otherSuper = User::factory()->super()->create([
            'name' => 'Other Super Admin',
            'email' => 'other@example.com',
        ]);

        Family::factory()->create([
            'name' => 'Smith Family',
            'owner_id' => $otherSuper->id,
        ]);
    }
}
