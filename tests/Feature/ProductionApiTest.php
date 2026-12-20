<?php

namespace Tests\Feature;

use App\Models\Ingredient;
use App\Models\MaterialAllocation;
use App\Models\Menu;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Production;
use App\Models\Role;
use App\Models\Unit;
use App\Models\User;
use App\RoleCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductionApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_kitchen_queue_lists_orders_in_preparation(): void
    {
        $kitchen = $this->userWithRole(RoleCode::Kitchen);
        Order::factory()->create(['order_status' => 'CONFIRMED', 'target_at' => now()->addMinutes(10)]);
        Order::factory()->create(['order_status' => 'IN_PREPARATION', 'target_at' => now()->addMinutes(5)]);
        Order::factory()->create(['order_status' => 'READY', 'target_at' => now()->subMinutes(5)]); // Not in queue

        $response = $this->actingAs($kitchen)->getJson('/api/v1/kitchen/queue');

        $response
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_kitchen_can_start_production_record_usage_fulfill_ready_and_handover(): void
    {
        $kitchen = $this->userWithRole(RoleCode::Kitchen);
        $clerk = $this->userWithRole(RoleCode::OrderClerk);

        $kg = Unit::factory()->create(['code' => 'KG', 'dimension' => 'MASS']);
        $ayam = Ingredient::factory()->create([
            'name' => 'Daging Ayam',
            'base_unit_id' => $kg->id,
            'physical_quantity' => 10.0,
            'allocated_quantity' => 2.0,
        ]);

        $menu = Menu::factory()->create(['name' => 'Ayam Penyet']);

        $order = Order::factory()->create([
            'order_status' => 'CONFIRMED',
            'confirmed_at' => now(),
            'lock_version' => 1,
        ]);

        $item = OrderItem::factory()->create([
            'order_id' => $order->id,
            'menu_id' => $menu->id,
            'quantity' => 2,
            'fulfilled_quantity' => 0,
        ]);

        MaterialAllocation::factory()->create([
            'order_id' => $order->id,
            'ingredient_id' => $ayam->id,
            'allocated_quantity' => 2.0,
            'consumed_quantity' => 0.0,
            'released_quantity' => 0.0,
            'status' => 'ACTIVE',
        ]);

        // 1. Kitchen starts production
        $startResponse = $this->actingAs($kitchen)
            ->postJson("/api/v1/orders/{$order->id}/production/start", [
                'lock_version' => 1,
            ]);

        $startResponse
            ->assertOk()
            ->assertJsonPath('data.production_status', 'IN_PROGRESS');

        $order->refresh();
        $this->assertEquals('IN_PREPARATION', $order->order_status);
        $this->assertEquals(2, $order->lock_version);

        // 2. Kitchen records material usage (actual consumption 2 kg)
        $usageResponse = $this->actingAs($kitchen)
            ->withHeader('Idempotency-Key', 'USAGE-ORDER-001')
            ->postJson("/api/v1/orders/{$order->id}/production/usage", [
                'lock_version' => 2,
                'ingredient_id' => $ayam->id,
                'source_quantity' => 2.0,
                'source_unit_id' => $kg->id,
                'reason' => 'Pemakaian paha ayam untuk ayam penyet',
            ]);

        $usageResponse
            ->assertCreated()
            ->assertJsonPath('data.quantity', 2);

        $ayam->refresh();
        $this->assertEquals(8.0, (float) $ayam->physical_quantity); // 10 - 2 = 8 kg
        $this->assertEquals(0.0, (float) $ayam->allocated_quantity); // 2 - 2 = 0 kg

        // Check stock movement OUT was logged
        $this->assertDatabaseHas('stock_movements', [
            'ingredient_id' => $ayam->id,
            'movement_type' => 'USAGE',
            'direction' => 'OUT',
            'quantity' => 2.0,
        ]);

        // 3. Fulfill 1 item (partial fulfillment)
        $fulfillResponse = $this->actingAs($kitchen)
            ->postJson("/api/v1/orders/{$order->id}/production/fulfillments", [
                'lock_version' => 2,
                'order_item_id' => $item->id,
                'quantity' => 1,
            ]);

        $fulfillResponse
            ->assertCreated()
            ->assertJsonPath('data.quantity', 1);

        $order->refresh();
        $this->assertEquals('PARTIALLY_FULFILLED', $order->order_status);

        // 4. Marking ready should fail because 1 portion is still unfulfilled
        $this->actingAs($kitchen)
            ->postJson("/api/v1/orders/{$order->id}/production/ready", [
                'lock_version' => 2,
            ])->assertUnprocessable();

        // 5. Fulfill remaining 1 portion
        $this->actingAs($kitchen)
            ->postJson("/api/v1/orders/{$order->id}/production/fulfillments", [
                'lock_version' => 2,
                'order_item_id' => $item->id,
                'quantity' => 1,
            ])->assertCreated();

        // 6. Now mark ready succeeds
        $readyResponse = $this->actingAs($kitchen)
            ->postJson("/api/v1/orders/{$order->id}/production/ready", [
                'lock_version' => 2,
            ]);

        $readyResponse
            ->assertOk()
            ->assertJsonPath('data.order_status', 'READY')
            ->assertJsonPath('data.lock_version', 3);

        $order->refresh();
        $this->assertNotNull($order->ready_at);

        // 7. Clerk marks handed over
        $handOverResponse = $this->actingAs($clerk)
            ->postJson("/api/v1/orders/{$order->id}/hand-over", [
                'lock_version' => 3,
            ]);

        $handOverResponse
            ->assertOk()
            ->assertJsonPath('data.order_status', 'HANDED_OVER')
            ->assertJsonPath('data.lock_version', 4);

        $order->refresh();
        $this->assertNotNull($order->handed_over_at);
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
