<?php

namespace Database\Factories;

use App\Models\Ingredient;
use App\Models\StockMovement;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StockMovement>
 */
class StockMovementFactory extends Factory
{
    protected $model = StockMovement::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'ingredient_id' => Ingredient::factory(),
            'movement_type' => 'RECEIPT',
            'direction' => 'IN',
            'source_quantity' => 10,
            'source_unit_id' => Unit::factory(),
            'conversion_factor' => 1,
            'quantity' => 10,
            'reason' => 'Penerimaan bahan',
            'reference_number' => 'RCV-'.fake()->numerify('#####'),
            'reference_type' => 'PURCHASE',
            'created_by' => User::factory(),
            'created_at' => now(),
        ];
    }
}
