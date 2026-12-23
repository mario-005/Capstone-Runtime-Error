<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\Production;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Production>
 */
class ProductionFactory extends Factory
{
    protected $model = Production::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'production_status' => 'NOT_STARTED',
            'started_at' => null,
            'completed_at' => null,
            'notes' => fake()->sentence(),
            'lock_version' => 0,
        ];
    }
}
