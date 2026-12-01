<?php

namespace Database\Factories;

use App\Models\Family;
use App\Models\FinanceCategory;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Transaction>
 */
class TransactionFactory extends Factory
{
    protected $model = Transaction::class;

    public function definition(): array
    {
        return [
            'family_id' => Family::factory(),
            'category_id' => FinanceCategory::factory(),
            'created_by' => User::factory(),
            'type' => 'expense',
            'amount' => fake()->randomFloat(2, 10000, 5000000),
            'description' => fake()->sentence(),
            'transaction_date' => fake()->date(),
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
