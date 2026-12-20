<?php

namespace Database\Factories;

use App\Models\OrderItem;
use App\Models\Production;
use App\Models\ProductionFulfillment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductionFulfillment>
 */
class ProductionFulfillmentFactory extends Factory
{
    protected $model = ProductionFulfillment::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'production_id' => Production::factory(),
            'order_item_id' => OrderItem::factory(),
            'quantity' => 1,
            'recorded_by' => User::factory(),
            'recorded_at' => now(),
            'reason' => 'Selesai dimasak',
        ];
    }
}
