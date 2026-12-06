<?php

namespace Database\Factories;

use App\Models\Family;
use App\Models\Person;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Person>
 */
class PersonFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'family_id' => Family::factory(),
            'parent_id' => null,
            'name' => fake()->name(),
            'gender' => fake()->randomElement(['m', 'f']),
            'status' => true,
            'born_date' => fake()->date(),
            'died_date' => null,
            'spouse_name' => null,
            'notes' => fake()->optional()->sentence(),
            'created_by' => null,
        ];
    }

    public function childOf(Person $parent): static
    {
        return $this->state(fn (array $attributes) => [
            'family_id' => $parent->family_id,
            'parent_id' => $parent->id,
        ]);
    }
}
