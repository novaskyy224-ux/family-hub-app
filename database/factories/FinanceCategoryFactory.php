<?php

namespace Database\Factories;

use App\Models\Family;
use App\Models\FinanceCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FinanceCategory>
 */
class FinanceCategoryFactory extends Factory
{
    protected $model = FinanceCategory::class;

    public function definition(): array
    {
        return [
            'family_id' => Family::factory(),
            'name' => fake()->randomElement([
                'Makanan',
                'Transportasi',
                'Tagihan',
                'Pendidikan',
                'Kesehatan',
                'Hiburan',
            ]),
            'type' => fake()->randomElement(['income', 'expense']),
        ];
    }

    public function income(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'income',
        ]);
    }

    public function expense(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'expense',
        ]);
    }
}
