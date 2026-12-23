<?php

namespace Database\Factories;

use App\Models\Menu;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrderItem>
 */
class OrderItemFactory extends Factory
{
    protected $model = OrderItem::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'menu_id' => Menu::factory(),
            'menu_name_snapshot' => fake()->words(2, true),
            'quantity' => 1,
            'fulfilled_quantity' => 0,
            'notes' => null,
            'unit_price' => fake()->randomFloat(2, 10000, 50000),
        ];
    }
}
