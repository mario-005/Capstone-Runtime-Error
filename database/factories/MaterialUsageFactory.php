<?php

namespace Database\Factories;

use App\Models\IdempotencyKey;
use App\Models\Ingredient;
use App\Models\MaterialUsage;
use App\Models\Production;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MaterialUsage>
 */
class MaterialUsageFactory extends Factory
{
    protected $model = MaterialUsage::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'production_id' => Production::factory(),
            'ingredient_id' => Ingredient::factory(),
            'source_quantity' => 1,
            'source_unit_id' => Unit::factory(),
            'conversion_factor' => 1,
            'quantity' => 1,
            'reason' => 'Pemakaian bahan produksi',
            'created_by' => User::factory(),
            'idempotency_key_id' => IdempotencyKey::factory(),
            'created_at' => now(),
        ];
    }
}
