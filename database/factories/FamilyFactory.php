<?php

namespace Database\Factories;

use App\Models\Family;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Family>
 */
class FamilyFactory extends Factory
{
    protected $model = Family::class;

    public function definition(): array
    {
        return [
            'name' => fake()->words(2, true),
            'description' => fake()->optional()->sentence(),
            'finance_visibility' => 'admin_only',
            'created_by' => User::factory(),
        ];
    }

    public function allMembersCanViewFinance(): static
    {
        return $this->state(fn (array $attributes) => [
            'finance_visibility' => 'all_members',
        ]);
    }
}
