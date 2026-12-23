<?php

namespace Tests\Feature;

use App\Models\Ingredient;
use App\Models\Menu;
use App\Models\RecipeItem;
use App\Models\RecipeVersion;
use App\Models\Role;
use App\Models\Unit;
use App\Models\UnitConversion;
use App\Models\User;
use App\RoleCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_clerk_can_create_draft_order_and_requirements_are_calculated(): void
    {
        $clerk = $this->userWithRole(RoleCode::OrderClerk);

        $portion = Unit::factory()->create(['code' => 'PORSI', 'dimension' => 'COUNT']);
        $kg = Unit::factory()->create(['code' => 'KG', 'dimension' => 'MASS', 'decimal_places' => 3]);
        $gram = Unit::factory()->create(['code' => 'GR', 'dimension' => 'MASS', 'decimal_places' => 1]);

        UnitConversion::factory()->create([
            'ingredient_id' => null,
            'from_unit_id' => $kg->id,
            'to_unit_id' => $gram->id,
            'factor' => 1000,
            'active' => true,
        ]);

        $ayam = Ingredient::factory()->create([
            'name' => 'Daging Ayam',
            'base_unit_id' => $kg->id,
            'physical_quantity' => 10.0, // 10 kg
            'allocated_quantity' => 0.0,
        ]);

        $menu = Menu::factory()->create(['name' => 'Ayam Geprek']);
        $recipe = RecipeVersion::factory()->create([
            'menu_id' => $menu->id,
            'version_no' => 1,
            'recipe_type' => 'PER_PORTION',
            'yield_quantity' => 1,
            'yield_unit_id' => $portion->id,
            'active' => true,
        ]);

        RecipeItem::factory()->create([
            'recipe_version_id' => $recipe->id,
            'ingredient_id' => $ayam->id,
            'quantity' => 250, // 250 grams per portion
            'unit_id' => $gram->id,
        ]);

        // Create draft order for 4 portions (4 * 250g = 1000g = 1 kg)
        $response = $this->actingAs($clerk)->postJson('/api/v1/orders', [
            'order_type' => 'DIRECT',
            'customer_name' => 'Budi Santoso',
            'target_at' => now()->addMinutes(20)->toISOString(),
            'notes' => 'Sambal dipisah',
            'items' => [
                [
                    'menu_id' => $menu->id,
                    'quantity' => 4,
                    'unit_price' => 25000,
                ],
            ],
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('data.order_status', 'DRAFT')
            ->assertJsonPath('data.customer_name', 'Budi Santoso')
            ->assertJsonPath('data.items.0.quantity', 4)
            ->assertJsonPath('data.items.0.requirements.0.ingredient_id', $ayam->id)
            ->assertJsonPath('data.items.0.requirements.0.rounded_quantity', 1); // 1.000 kg

        $orderId = $response->json('data.id');

        $this->assertDatabaseHas('orders', [
            'id' => $orderId,
            'order_status' => 'DRAFT',
            'created_by' => $clerk->id,
        ]);
        $this->assertDatabaseHas('order_requirements', [
            'ingredient_id' => $ayam->id,
            'rounded_quantity' => 1.0,
        ]);
    }

    public function test_order_uses_menu_price_and_keeps_it_after_price_changes(): void
    {
        $clerk = $this->userWithRole(RoleCode::OrderClerk);
        $menu = Menu::factory()->create(['price' => 28000]);
        RecipeVersion::factory()->create(['menu_id' => $menu->id, 'active' => true]);
        $payload = fn (array $item): array => [
            'order_type' => 'DIRECT',
            'target_at' => now()->addMinutes(20)->toISOString(),
            'items' => [['menu_id' => $menu->id, 'quantity' => 2, ...$item]],
        ];

        $orderId = $this->actingAs($clerk)->postJson('/api/v1/orders', $payload([]))
            ->assertCreated()
            ->assertJsonPath('data.items.0.unit_price', 28000)
            ->json('data.id');

        $this->actingAs($clerk)->postJson('/api/v1/orders', $payload(['unit_price' => 1000]))
            ->assertUnprocessable()->assertJsonValidationErrors('items.0.unit_price');

        $menu->update(['price' => 30000]);
        $this->assertDatabaseHas('order_items', ['order_id' => $orderId, 'unit_price' => 28000]);

        $menu->update(['price' => null]);
        $this->actingAs($clerk)->postJson('/api/v1/orders', $payload([]))
            ->assertUnprocessable()->assertJsonValidationErrors('items.0.menu_id');

        $this->assertDatabaseCount('orders', 1);
    }

    public function test_confirm_order_reserves_allocation_and_updates_ingredient_allocated_quantity(): void
    {
        $clerk = $this->userWithRole(RoleCode::OrderClerk);

        $portion = Unit::factory()->create(['code' => 'PORSI', 'dimension' => 'COUNT']);
        $kg = Unit::factory()->create(['code' => 'KG', 'dimension' => 'MASS', 'decimal_places' => 3]);

        $beras = Ingredient::factory()->create([
            'name' => 'Beras Pandan',
            'base_unit_id' => $kg->id,
            'physical_quantity' => 20.0,
            'allocated_quantity' => 5.0, // available = 15.0 kg
        ]);

        $menu = Menu::factory()->create(['name' => 'Nasi Putih']);
        $recipe = RecipeVersion::factory()->create([
            'menu_id' => $menu->id,
            'recipe_type' => 'PER_PORTION',
            'yield_quantity' => 1,
            'yield_unit_id' => $portion->id,
            'active' => true,
        ]);

        RecipeItem::factory()->create([
            'recipe_version_id' => $recipe->id,
            'ingredient_id' => $beras->id,
            'quantity' => 0.2, // 0.2 kg per portion
            'unit_id' => $kg->id,
        ]);

        // Create draft order for 10 portions => 2 kg needed
        $draft = $this->actingAs($clerk)->postJson('/api/v1/orders', [
            'order_type' => 'DIRECT',
            'target_at' => now()->addMinutes(15)->toISOString(),
            'items' => [['menu_id' => $menu->id, 'quantity' => 10]],
        ]);
        $orderId = $draft->json('data.id');

        // Confirm the order
        $confirmResponse = $this->actingAs($clerk)->postJson("/api/v1/orders/{$orderId}/confirm", [
            'lock_version' => 0,
        ]);

        $confirmResponse
            ->assertOk()
            ->assertJsonPath('data.order_status', 'CONFIRMED')
            ->assertJsonPath('data.lock_version', 1)
            ->assertJsonPath('data.allocations.0.allocated_quantity', 2)
            ->assertJsonPath('data.allocations.0.status', 'ACTIVE');

        // Check ingredient allocated quantity increased from 5 to 7 kg
        $beras->refresh();
        $this->assertEquals(7.0, (float) $beras->allocated_quantity);
        $this->assertEquals(13.0, (float) $beras->available_quantity);
        $this->assertEquals(20.0, (float) $beras->physical_quantity); // physical quantity remains unchanged
    }

    public function test_confirm_order_fails_without_allow_shortage_when_stock_is_insufficient(): void
    {
        $clerk = $this->userWithRole(RoleCode::OrderClerk);
        $portion = Unit::factory()->create();
        $kg = Unit::factory()->create();

        $daging = Ingredient::factory()->create([
            'name' => 'Daging Sapi',
            'base_unit_id' => $kg->id,
            'physical_quantity' => 7.0,
            'allocated_quantity' => 2.0, // available 5.0 kg when the draft is created
        ]);

        $menu = Menu::factory()->create();
        $recipe = RecipeVersion::factory()->create([
            'menu_id' => $menu->id,
            'yield_unit_id' => $portion->id,
            'active' => true,
        ]);

        RecipeItem::factory()->create([
            'recipe_version_id' => $recipe->id,
            'ingredient_id' => $daging->id,
            'quantity' => 1.0,
            'unit_id' => $kg->id,
        ]);

        // Needs 5 kg, but only 1 kg available
        $draft = $this->actingAs($clerk)->postJson('/api/v1/orders', [
            'order_type' => 'CATERING',
            'target_at' => now()->addDays(2)->toISOString(),
            'items' => [['menu_id' => $menu->id, 'quantity' => 5]],
        ]);
        $orderId = $draft->json('data.id');

        // Stock drops after the draft was created: only 1 kg remains available
        $daging->forceFill(['physical_quantity' => 3.0])->save();

        // Confirming with allow_shortage = false must fail with 422
        $this->actingAs($clerk)->postJson("/api/v1/orders/{$orderId}/confirm", [
            'lock_version' => 0,
            'allow_shortage' => false,
        ])->assertUnprocessable();

        // Confirming with allow_shortage = true should allocate 1 kg and record 4 kg shortage (BR-16)
        $this->actingAs($clerk)->postJson("/api/v1/orders/{$orderId}/confirm", [
            'lock_version' => 0,
            'allow_shortage' => true,
        ])->assertOk()
            ->assertJsonPath('data.order_status', 'CONFIRMED')
            ->assertJsonPath('data.allocations.0.allocated_quantity', 1);

        $daging->refresh();
        $this->assertEquals(3.0, (float) $daging->allocated_quantity);
        $this->assertEquals(0.0, (float) $daging->available_quantity);
    }

    public function test_create_order_fails_when_ingredient_stock_is_insufficient(): void
    {
        $clerk = $this->userWithRole(RoleCode::OrderClerk);
        $portion = Unit::factory()->create();
        $kg = Unit::factory()->create();

        $daging = Ingredient::factory()->create([
            'name' => 'Daging Sapi',
            'base_unit_id' => $kg->id,
            'physical_quantity' => 3.0,
            'allocated_quantity' => 2.0,
        ]);

        $menu = Menu::factory()->create();
        $recipe = RecipeVersion::factory()->create([
            'menu_id' => $menu->id,
            'yield_unit_id' => $portion->id,
            'active' => true,
        ]);

        RecipeItem::factory()->create([
            'recipe_version_id' => $recipe->id,
            'ingredient_id' => $daging->id,
            'quantity' => 1.0,
            'unit_id' => $kg->id,
        ]);

        $this->actingAs($clerk)->postJson('/api/v1/orders', [
            'order_type' => 'DIRECT',
            'customer_name' => 'Meja 3',
            'target_at' => now()->addMinutes(20)->toISOString(),
            'items' => [['menu_id' => $menu->id, 'quantity' => 2]],
        ])->assertUnprocessable()
            ->assertJsonFragment(['message' => "Pesanan tidak dapat dibuat karena stok bahan baku tidak mencukupi: 'Daging Sapi' (tersedia: 1 {$kg->code}, dibutuhkan: 2 {$kg->code})."]);

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_requirements', 0);
    }

    public function test_canceling_order_releases_reserved_allocation(): void
    {
        $clerk = $this->userWithRole(RoleCode::OrderClerk);
        $portion = Unit::factory()->create();
        $kg = Unit::factory()->create();

        $telur = Ingredient::factory()->create([
            'name' => 'Telur',
            'base_unit_id' => $kg->id,
            'physical_quantity' => 10.0,
            'allocated_quantity' => 0.0,
        ]);

        $menu = Menu::factory()->create();
        $recipe = RecipeVersion::factory()->create([
            'menu_id' => $menu->id,
            'yield_unit_id' => $portion->id,
            'active' => true,
        ]);

        RecipeItem::factory()->create([
            'recipe_version_id' => $recipe->id,
            'ingredient_id' => $telur->id,
            'quantity' => 1.0,
            'unit_id' => $kg->id,
        ]);

        // Create and confirm order for 3 kg
        $draft = $this->actingAs($clerk)->postJson('/api/v1/orders', [
            'order_type' => 'DIRECT',
            'target_at' => now()->addMinutes(30)->toISOString(),
            'items' => [['menu_id' => $menu->id, 'quantity' => 3]],
        ]);
        $orderId = $draft->json('data.id');

        $this->actingAs($clerk)->postJson("/api/v1/orders/{$orderId}/confirm", ['lock_version' => 0])->assertOk();

        $telur->refresh();
        $this->assertEquals(3.0, (float) $telur->allocated_quantity);

        // Cancel the order
        $cancelResponse = $this->actingAs($clerk)->postJson("/api/v1/orders/{$orderId}/cancel", [
            'lock_version' => 1,
            'reason' => 'Pelanggan membatalkan pesanan',
        ]);

        $cancelResponse
            ->assertOk()
            ->assertJsonPath('data.order_status', 'CANCELLED')
            ->assertJsonPath('data.allocations.0.status', 'RELEASED')
            ->assertJsonPath('data.allocations.0.released_quantity', 3);

        $telur->refresh();
        $this->assertEquals(0.0, (float) $telur->allocated_quantity);
        $this->assertEquals(10.0, (float) $telur->available_quantity);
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
