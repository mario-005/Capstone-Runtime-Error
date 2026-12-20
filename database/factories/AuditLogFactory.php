<?php

namespace Database\Factories;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<AuditLog>
 */
class AuditLogFactory extends Factory
{
    protected $model = AuditLog::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'actor_id' => User::factory(),
            'request_id' => (string) Str::uuid(),
            'action' => 'ADJUSTMENT',
            'entity_type' => 'ingredients',
            'entity_id' => (string) Str::uuid(),
            'before_json' => ['physical_quantity' => 10],
            'after_json' => ['physical_quantity' => 12],
            'created_at' => now(),
        ];
    }
}
