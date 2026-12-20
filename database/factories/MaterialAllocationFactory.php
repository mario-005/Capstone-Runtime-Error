<?php

namespace Database\Factories;

use App\Models\Ingredient;
use App\Models\MaterialAllocation;
use App\Models\Order;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MaterialAllocation>
 */
class MaterialAllocationFactory extends Factory
{
    protected $model = MaterialAllocation::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'ingredient_id' => Ingredient::factory(),
            'allocated_quantity' => 10,
            'consumed_quantity' => 0,
            'released_quantity' => 0,
            'status' => 'ACTIVE',
        ];
    }
}
