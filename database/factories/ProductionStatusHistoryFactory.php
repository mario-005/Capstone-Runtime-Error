<?php

namespace Database\Factories;

use App\Models\Production;
use App\Models\ProductionStatusHistory;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductionStatusHistory>
 */
class ProductionStatusHistoryFactory extends Factory
{
    protected $model = ProductionStatusHistory::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'production_id' => Production::factory(),
            'from_status' => 'NOT_STARTED',
            'to_status' => 'IN_PROGRESS',
            'changed_by' => User::factory(),
            'changed_at' => now(),
            'reason' => 'Mulai pengerjaan dapur',
        ];
    }
}
