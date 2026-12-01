<?php

namespace Database\Factories;

use App\Models\Bill;
use App\Models\Family;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Bill>
 */
class BillFactory extends Factory
{
    protected $model = Bill::class;

    public function definition(): array
    {
        return [
            'family_id' => Family::factory(),
            'title' => fake()->randomElement([
                'Tagihan Listrik',
                'Tagihan Air',
                'Internet',
                'Iuran Kebersihan',
                'Biaya Bulanan',
            ]),
            'amount' => fake()->randomFloat(2, 50000, 2000000),
            'due_date' => fake()->dateTimeBetween('now', '+30 days')->format('Y-m-d'),
            'recurrence' => fake()->randomElement([
                'monthly',
                'yearly',
                null,
            ]),
            'status' => 'unpaid',
            'assigned_to' => null,
            'created_by' => User::factory(),
        ];
    }

    public function paid(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'paid',
        ]);
    }

    public function overdue(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'unpaid',
            'due_date' => now()->subDays(5)->toDateString(),
        ]);
    }
}
