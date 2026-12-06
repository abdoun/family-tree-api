<?php

namespace Database\Factories;

use App\Models\Family;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'password' => static::$password ??= Hash::make('password'),
            'role' => 'editor',
            'family_id' => null,
            'is_active' => true,
        ];
    }

    public function super(): static
    {
        return $this->state(fn (array $attributes) => ['role' => 'super']);
    }

    public function reader(): static
    {
        return $this->state(fn (array $attributes) => ['role' => 'reader']);
    }

    public function assignedTo(Family|int $family): static
    {
        return $this->state(fn (array $attributes) => [
            'family_id' => $family instanceof Family ? $family->id : $family,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => ['is_active' => false]);
    }
}
