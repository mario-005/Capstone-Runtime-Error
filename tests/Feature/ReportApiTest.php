<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Role;
use App\Models\User;
use App\RoleCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_access_operations_report(): void
    {
        $owner = $this->userWithRole(RoleCode::OwnerAdmin);

        Order::factory()->create([
            'order_type' => 'DIRECT',
            'order_status' => 'READY',
            'target_at' => now(),
        ]);

        Order::factory()->create([
            'order_type' => 'CATERING',
            'order_status' => 'CONFIRMED',
            'target_at' => now(),
        ]);

        $response = $this->actingAs($owner)->getJson('/api/v1/reports/operations');

        $response
            ->assertOk()
            ->assertJsonStructure([
                'period' => ['from', 'to'],
                'kpi' => ['total_orders', 'completed_orders', 'cancelled_orders', 'in_preparation_orders', 'total_revenue'],
                'distribution' => ['direct_orders', 'catering_orders'],
                'materials' => ['usage', 'waste'],
            ])
            ->assertJsonPath('kpi.total_orders', 2)
            ->assertJsonPath('kpi.completed_orders', 1)
            ->assertJsonPath('distribution.direct_orders', 1)
            ->assertJsonPath('distribution.catering_orders', 1);
    }

    private function userWithRole(RoleCode $roleCode): User
    {
        $user = User::factory()->create();
        $role = Role::factory()->create([
            'code' => $roleCode,
            'name' => $roleCode->value,
        ]);
        $user->roles()->attach($role);

        return $user;
    }
}
