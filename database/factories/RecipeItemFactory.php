<?php

namespace Database\Factories;

use App\Models\Ingredient;
use App\Models\RecipeItem;
use App\Models\RecipeVersion;
use App\Models\Unit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RecipeItem>
 */
class RecipeItemFactory extends Factory
{
    protected $model = RecipeItem::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'recipe_version_id' => RecipeVersion::factory(),
            'ingredient_id' => Ingredient::factory(),
            'quantity' => fake()->randomFloat(3, 0.05, 2.0),
            'unit_id' => Unit::factory(['dimension' => 'MASS']),
        ];
    }
}
