<?php

namespace Database\Factories;

use App\Models\Expense;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Expense>
 */
class ExpenseFactory extends Factory
{
    protected $model = Expense::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'expense_date' => now(config('app.business_timezone'))->toDateString(),
            'category' => 'INGREDIENT',
            'amount' => 75000,
            'description' => fake()->sentence(3),
            'recorded_by' => User::factory(),
            'request_key' => fake()->uuid(),
            'lock_version' => 0,
        ];
    }
}
