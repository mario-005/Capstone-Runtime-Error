<?php

namespace Database\Factories;

use App\Models\Menu;
use App\Models\RecipeVersion;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RecipeVersion>
 */
class RecipeVersionFactory extends Factory
{
    protected $model = RecipeVersion::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'menu_id' => Menu::factory(),
            'version_no' => 1,
            'recipe_type' => 'PER_PORTION',
            'yield_quantity' => 1,
            'yield_unit_id' => Unit::factory(['dimension' => 'COUNT']),
            'active' => false,
            'created_by' => User::factory(),
            'created_at' => now(),
        ];
    }
}
