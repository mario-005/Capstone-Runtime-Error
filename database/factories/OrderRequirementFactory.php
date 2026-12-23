<?php

namespace Database\Factories;

use App\Models\Ingredient;
use App\Models\OrderItem;
use App\Models\OrderRequirement;
use App\Models\RecipeVersion;
use App\Models\Unit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrderRequirement>
 */
class OrderRequirementFactory extends Factory
{
    protected $model = OrderRequirement::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $unit = Unit::factory();

        return [
            'order_item_id' => OrderItem::factory(),
            'ingredient_id' => Ingredient::factory(),
            'recipe_version_id' => RecipeVersion::factory(),
            'source_quantity' => 1,
            'source_unit_id' => $unit,
            'conversion_factor' => 1,
            'required_quantity' => 1,
            'rounding_mode' => 'NONE',
            'rounded_quantity' => 1,
            'base_unit_id' => $unit,
            'shortage_quantity' => 0,
        ];
    }
}
