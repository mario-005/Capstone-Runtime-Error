<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\OrderDelivery;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrderDelivery>
 */
class OrderDeliveryFactory extends Factory
{
    protected $model = OrderDelivery::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'address' => fake()->address(),
            'recipient_contact' => fake()->numerify('08##########'),
            'delivery_status' => 'PENDING',
        ];
    }
}
