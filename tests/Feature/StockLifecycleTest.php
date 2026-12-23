<?php

namespace Tests\Feature;

use App\Models\Ingredient;
use App\Models\Menu;
use App\Models\Order;
use App\Models\RecipeItem;
use App\Models\RecipeVersion;
use App\Models\Role;
use App\Models\Unit;
use App\Models\User;
use App\RoleCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class StockLifecycleTest extends TestCase
{
    use RefreshDatabase;

    private User $clerk;

    private User $kitchen;

    private Unit $butir;

    private Ingredient $telur;

    private Menu $menu;

    protected function setUp(): void
    {
        parent::setUp();

        $this->clerk = $this->userWithRole(RoleCode::OrderClerk);
        $this->kitchen = $this->userWithRole(RoleCode::Kitchen);

        $this->butir = Unit::factory()->create(['code' => 'BTR', 'dimension' => 'COUNT', 'decimal_places' => 0]);
        $portion = Unit::factory()->create(['code' => 'PRS', 'dimension' => 'COUNT']);

        $this->telur = Ingredient::factory()->create([
            'name' => 'Telur',
            'base_unit_id' => $this->butir->id,
            'physical_quantity' => 10,
            'allocated_quantity' => 0,
        ]);

        $this->menu = Menu::factory()->create(['name' => 'Telur Dadar']);
        $recipe = RecipeVersion::factory()->create([
            'menu_id' => $this->menu->id,
            'recipe_type' => 'PER_PORTION',
            'yield_quantity' => 1,
            'yield_unit_id' => $portion->id,
            'active' => true,
        ]);

        RecipeItem::factory()->create([
            'recipe_version_id' => $recipe->id,
            'ingredient_id' => $this->telur->id,
            'quantity' => 1,
            'unit_id' => $this->butir->id,
        ]);
    }

    public function test_allocation_keeps_physical_stock_and_usage_deducts_six_eggs_exactly_once(): void
    {
        $orderId = $this->createDraft(6);

        $this->confirm($orderId, 0)->assertOk();
        $this->assertStock(physical: 10, allocated: 6, available: 4);

        $this->startProduction($orderId, 1)->assertOk();
        $this->recordUsage($orderId, 2, 6, 'USAGE-TELUR-1')->assertCreated();
        $this->assertStock(physical: 4, allocated: 0, available: 4);

        $this->recordUsage($orderId, 2, 6, 'USAGE-TELUR-1')->assertCreated();
        $this->assertStock(physical: 4, allocated: 0, available: 4);

        $this->assertDatabaseCount('stock_movements', 1);
        $this->assertDatabaseCount('material_usages', 1);
        $this->assertDatabaseHas('stock_movements', [
            'ingredient_id' => $this->telur->id,
            'movement_type' => 'USAGE',
            'direction' => 'OUT',
            'quantity' => 6,
        ]);
        $this->assertDatabaseHas('material_allocations', [
            'order_id' => $orderId,
            'allocated_quantity' => 6,
            'consumed_quantity' => 6,
        ]);
    }

    public function test_usage_without_idempotency_key_is_rejected_and_keeps_stock(): void
    {
        $orderId = $this->createDraft(6);
        $this->confirm($orderId, 0)->assertOk();
        $this->startProduction($orderId, 1)->assertOk();

        $this->recordUsage($orderId, 2, 6, ' ')->assertBadRequest();

        $this->assertStock(physical: 10, allocated: 6, available: 4);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_reusing_idempotency_key_with_different_quantity_is_rejected(): void
    {
        $orderId = $this->createDraft(6);
        $this->confirm($orderId, 0)->assertOk();
        $this->startProduction($orderId, 1)->assertOk();
        $this->recordUsage($orderId, 2, 3, 'USAGE-TELUR-SAMA')->assertCreated();

        $this->recordUsage($orderId, 2, 2, 'USAGE-TELUR-SAMA')->assertConflict();

        $this->assertStock(physical: 7, allocated: 3, available: 4);
        $this->assertDatabaseCount('stock_movements', 1);
    }

    public function test_order_detail_shows_recorded_usage_and_ingredient_unit(): void
    {
        $orderId = $this->createDraft(6);
        $this->confirm($orderId, 0)->assertOk();
        $this->startProduction($orderId, 1)->assertOk();
        $this->recordUsage($orderId, 2, 4, 'USAGE-TELUR-DETAIL')->assertCreated();

        $this->actingAs($this->kitchen)->getJson("/api/v1/orders/{$orderId}")
            ->assertOk()
            ->assertJsonPath('data.production.usages.0.ingredient_id', $this->telur->id)
            ->assertJsonPath('data.production.usages.0.quantity', 4)
            ->assertJsonPath('data.allocations.0.ingredient.base_unit.code', 'BTR');
    }

    public function test_cancel_before_production_releases_allocation(): void
    {
        $orderId = $this->createDraft(6);
        $this->confirm($orderId, 0)->assertOk();

        $this->cancel($orderId, 1)->assertOk();

        $this->assertStock(physical: 10, allocated: 0, available: 10);
        $this->assertDatabaseHas('material_allocations', [
            'order_id' => $orderId,
            'released_quantity' => 6,
            'status' => 'RELEASED',
        ]);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_cancel_after_usage_keeps_actual_usage_and_releases_the_rest(): void
    {
        $orderId = $this->createDraft(6);
        $this->confirm($orderId, 0)->assertOk();
        $this->startProduction($orderId, 1)->assertOk();
        $this->recordUsage($orderId, 2, 4, 'USAGE-TELUR-PARTIAL')->assertCreated();

        $this->cancel($orderId, 2)->assertOk();

        $this->assertStock(physical: 6, allocated: 0, available: 6);
        $this->assertDatabaseHas('material_allocations', [
            'order_id' => $orderId,
            'consumed_quantity' => 4,
            'released_quantity' => 2,
            'status' => 'RELEASED',
        ]);
        $this->assertDatabaseCount('stock_movements', 1);
        $this->assertDatabaseHas('stock_movements', ['direction' => 'OUT', 'quantity' => 4]);
    }

    public function test_second_order_needing_six_of_ten_eggs_cannot_be_confirmed(): void
    {
        $firstOrderId = $this->createDraft(6);
        $secondOrderId = $this->createDraft(6);

        $this->confirm($firstOrderId, 0)->assertOk();
        $this->confirm($secondOrderId, 0)->assertUnprocessable();

        $this->assertStock(physical: 10, allocated: 6, available: 4);
        $this->assertSame('DRAFT', Order::query()->findOrFail($secondOrderId)->order_status);
        $this->assertDatabaseMissing('material_allocations', ['order_id' => $secondOrderId]);
    }

    public function test_pressing_confirm_twice_allocates_only_once(): void
    {
        $orderId = $this->createDraft(6);

        $this->confirm($orderId, 0)->assertOk();
        $this->confirm($orderId, 0)->assertConflict();

        $this->assertStock(physical: 10, allocated: 6, available: 4);
        $this->assertDatabaseCount('material_allocations', 1);
    }

    public function test_usage_cannot_take_eggs_reserved_by_another_order(): void
    {
        $firstOrderId = $this->createDraft(6);
        $secondOrderId = $this->createDraft(4);
        $this->confirm($firstOrderId, 0)->assertOk();
        $this->confirm($secondOrderId, 0)->assertOk();
        $this->startProduction($firstOrderId, 1)->assertOk();

        $this->recordUsage($firstOrderId, 2, 7, 'USAGE-TELUR-OVER')->assertUnprocessable();

        $this->assertStock(physical: 10, allocated: 10, available: 0);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_leftover_allocation_is_released_when_order_is_ready(): void
    {
        $orderId = $this->createDraft(6);
        $this->confirm($orderId, 0)->assertOk();
        $this->startProduction($orderId, 1)->assertOk();
        $this->recordUsage($orderId, 2, 5, 'USAGE-TELUR-HEMAT')->assertCreated();

        $itemId = Order::query()->findOrFail($orderId)->items()->value('id');
        $this->actingAs($this->kitchen)->postJson("/api/v1/orders/{$orderId}/production/fulfillments", [
            'lock_version' => 2,
            'order_item_id' => $itemId,
            'quantity' => 6,
        ])->assertCreated();
        $this->actingAs($this->kitchen)->postJson("/api/v1/orders/{$orderId}/production/ready", [
            'lock_version' => 2,
        ])->assertOk();

        $this->assertStock(physical: 5, allocated: 0, available: 5);
        $this->assertDatabaseHas('material_allocations', [
            'order_id' => $orderId,
            'consumed_quantity' => 5,
            'released_quantity' => 1,
            'status' => 'CLOSED',
        ]);
    }

    private function createDraft(int $portions): string
    {
        return $this->actingAs($this->clerk)->postJson('/api/v1/orders', [
            'order_type' => 'DIRECT',
            'customer_name' => 'Meja 1',
            'target_at' => now()->addMinutes(30)->toISOString(),
            'items' => [['menu_id' => $this->menu->id, 'quantity' => $portions]],
        ])->assertCreated()->json('data.id');
    }

    private function confirm(string $orderId, int $lockVersion): TestResponse
    {
        return $this->actingAs($this->clerk)->postJson("/api/v1/orders/{$orderId}/confirm", [
            'lock_version' => $lockVersion,
            'allow_shortage' => false,
        ]);
    }

    private function cancel(string $orderId, int $lockVersion): TestResponse
    {
        return $this->actingAs($this->clerk)->postJson("/api/v1/orders/{$orderId}/cancel", [
            'lock_version' => $lockVersion,
            'reason' => 'Pelanggan batal',
        ]);
    }

    private function startProduction(string $orderId, int $lockVersion): TestResponse
    {
        return $this->actingAs($this->kitchen)->postJson("/api/v1/orders/{$orderId}/production/start", [
            'lock_version' => $lockVersion,
        ]);
    }

    private function recordUsage(string $orderId, int $lockVersion, int $eggs, string $idempotencyKey): TestResponse
    {
        return $this->actingAs($this->kitchen)
            ->withHeader('Idempotency-Key', $idempotencyKey)
            ->postJson("/api/v1/orders/{$orderId}/production/usage", [
                'lock_version' => $lockVersion,
                'ingredient_id' => $this->telur->id,
                'source_quantity' => $eggs,
                'source_unit_id' => $this->butir->id,
            ]);
    }

    private function assertStock(float $physical, float $allocated, float $available): void
    {
        $this->telur->refresh();

        $this->assertEquals($physical, (float) $this->telur->physical_quantity, 'Stok fisik');
        $this->assertEquals($allocated, (float) $this->telur->allocated_quantity, 'Stok teralokasi');
        $this->assertEquals($available, (float) $this->telur->available_quantity, 'Stok tersedia');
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
