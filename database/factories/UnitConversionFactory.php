<?php

namespace Database\Factories;

use App\Models\Unit;
use App\Models\UnitConversion;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UnitConversion>
 */
class UnitConversionFactory extends Factory
{
    protected $model = UnitConversion::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'ingredient_id' => null,
            'from_unit_id' => Unit::factory(['dimension' => 'MASS']),
            'to_unit_id' => Unit::factory(['dimension' => 'MASS']),
            'factor' => fake()->randomFloat(4, 0.001, 1000),
            'source_note' => fake()->sentence(),
            'verified_by' => User::factory(),
            'verified_at' => now(),
            'active' => true,
        ];
    }
}
