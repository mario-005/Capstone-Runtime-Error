<?php

namespace Database\Factories;

use App\Models\IdempotencyKey;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<IdempotencyKey>
 */
class IdempotencyKeyFactory extends Factory
{
    protected $model = IdempotencyKey::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'scope' => 'orders.usage',
            'request_key' => (string) Str::uuid(),
            'fingerprint' => hash('sha256', Str::random(10)),
            'status' => 'COMPLETED',
            'response_code' => 201,
            'response_json' => ['status' => 'ok'],
            'created_at' => now(),
            'expires_at' => now()->addHours(24),
        ];
    }
}
