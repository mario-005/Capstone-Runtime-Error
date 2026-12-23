<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    protected $model = Order::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_number' => 'ORD-'.fake()->unique()->numerify('#####'),
            'order_type' => 'DIRECT',
            'customer_name' => fake()->name(),
            'target_at' => now()->addMinutes(30),
            'order_status' => 'DRAFT',
            'payment_status' => 'UNPAID',
            'notes' => fake()->sentence(),
            'created_by' => User::factory(),
            'lock_version' => 0,
        ];
    }
}
