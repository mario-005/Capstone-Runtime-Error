<?php

namespace Database\Factories;

use App\Models\Ingredient;
use App\Models\Unit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Ingredient>
 */
class IngredientFactory extends Factory
{
    protected $model = Ingredient::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => strtoupper(fake()->unique()->lexify('ING-???')),
            'name' => fake()->unique()->words(2, true),
            'base_unit_id' => Unit::factory(),
            'purchase_unit_id' => null,
            'purchase_pack_quantity' => null,
            'physical_quantity' => 0,
            'allocated_quantity' => 0,
            'active' => true,
        ];
    }
}
