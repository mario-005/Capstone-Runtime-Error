<?php

namespace Database\Factories;

use App\Models\Unit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Unit>
 */
class UnitFactory extends Factory
{
    protected $model = Unit::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => strtoupper(fake()->unique()->lexify('UNIT-???')),
            'name' => fake()->unique()->word(),
            'dimension' => fake()->randomElement(['MASS', 'VOLUME', 'COUNT', 'LENGTH', 'OTHER']),
            'decimal_places' => 3,
            'active' => true,
        ];
    }
}
