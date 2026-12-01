<?php

namespace Database\Factories;

use App\Models\Bill;
use App\Models\BillPayment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BillPayment>
 */
class BillPaymentFactory extends Factory
{
    protected $model = BillPayment::class;

    public function definition(): array
    {
        return [
            'bill_id' => Bill::factory(),
            'amount' => fake()->randomFloat(2, 10000, 2000000),
            'paid_at' => now(),
            'paid_by' => User::factory(),
            'notes' => fake()->optional()->sentence(),
        ];
    }
}
