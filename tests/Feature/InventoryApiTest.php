<?php

namespace Tests\Feature;

use App\Models\Ingredient;
use App\Models\Role;
use App\Models\Unit;
use App\Models\UnitConversion;
use App\Models\User;
use App\RoleCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventoryApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_inventory_role_can_record_receipt_and_increases_physical_quantity(): void
    {
        $inventoryUser = $this->userWithRole(RoleCode::Inventory);
        $kg = Unit::factory()->create(['code' => 'KG', 'dimension' => 'MASS']);
        $karung = Unit::factory()->create(['code' => 'KARUNG', 'dimension' => 'MASS']);

        UnitConversion::factory()->create([
            'ingredient_id' => null,
            'from_unit_id' => $karung->id,
            'to_unit_id' => $kg->id,
            'factor' => 25.0, // 1 karung = 25 kg
            'active' => true,
        ]);

        $beras = Ingredient::factory()->create([
            'name' => 'Beras Ramos',
            'base_unit_id' => $kg->id,
            'physical_quantity' => 10.0,
        ]);

        $response = $this->actingAs($inventoryUser)->postJson('/api/v1/inventory/receipts', [
            'ingredient_id' => $beras->id,
            'source_quantity' => 2, // 2 karung = 50 kg
            'source_unit_id' => $karung->id,
            'reference_number' => 'PO-9912',
            'reason' => 'Pengadaan mingguan',
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('data.movement_type', 'RECEIPT')
            ->assertJsonPath('data.direction', 'IN')
            ->assertJsonPath('data.source_quantity', 2)
            ->assertJsonPath('data.quantity', 50);

        $beras->refresh();
        $this->assertEquals(60.0, (float) $beras->physical_quantity); // 10 + 50 = 60 kg

        $this->assertDatabaseHas('stock_movements', [
            'ingredient_id' => $beras->id,
            'movement_type' => 'RECEIPT',
            'quantity' => 50.0,
        ]);
    }

    public function test_recording_waste_decreases_physical_quantity_and_rejects_exceeding_stock(): void
    {
        $inventoryUser = $this->userWithRole(RoleCode::Inventory);
        $kg = Unit::factory()->create(['code' => 'KG', 'dimension' => 'MASS']);

        $tomat = Ingredient::factory()->create([
            'name' => 'Tomat',
            'base_unit_id' => $kg->id,
            'physical_quantity' => 5.0,
            'allocated_quantity' => 2.0, // available = 3.0 kg
        ]);

        // Attempt to waste 4 kg (available is only 3 kg) -> must fail with 422
        $this->actingAs($inventoryUser)->postJson('/api/v1/inventory/waste', [
            'ingredient_id' => $tomat->id,
            'source_quantity' => 4.0,
            'source_unit_id' => $kg->id,
            'reason' => 'Tomat busuk',
        ])->assertUnprocessable();

        // Valid waste of 1 kg -> succeeds
        $this->actingAs($inventoryUser)->postJson('/api/v1/inventory/waste', [
            'ingredient_id' => $tomat->id,
            'source_quantity' => 1.0,
            'source_unit_id' => $kg->id,
            'reason' => 'Tomat busuk saat sortir',
        ])->assertCreated()
            ->assertJsonPath('data.movement_type', 'WASTE')
            ->assertJsonPath('data.direction', 'OUT')
            ->assertJsonPath('data.quantity', 1);

        $tomat->refresh();
        $this->assertEquals(4.0, (float) $tomat->physical_quantity);
    }

    public function test_only_owner_can_record_stock_adjustment_and_it_creates_audit_log_per_br_17(): void
    {
        $owner = $this->userWithRole(RoleCode::OwnerAdmin);
        $clerk = $this->userWithRole(RoleCode::OrderClerk);
        $kg = Unit::factory()->create(['code' => 'KG', 'dimension' => 'MASS']);

        $gula = Ingredient::factory()->create([
            'name' => 'Gula Pasir',
            'base_unit_id' => $kg->id,
            'physical_quantity' => 10.0,
            'allocated_quantity' => 0.0,
        ]);

        // OrderClerk should be forbidden
        $this->actingAs($clerk)->postJson('/api/v1/inventory/adjustments', [
            'ingredient_id' => $gula->id,
            'direction' => 'OUT',
            'source_quantity' => 2.0,
            'source_unit_id' => $kg->id,
            'reason' => 'Hasil stock opname',
        ])->assertForbidden();

        // Owner succeeds
        $response = $this->actingAs($owner)->postJson('/api/v1/inventory/adjustments', [
            'ingredient_id' => $gula->id,
            'direction' => 'OUT',
            'source_quantity' => 2.0,
            'source_unit_id' => $kg->id,
            'reason' => 'Koreksi selisih timbangan akhir bulan',
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('data.movement_type', 'ADJUSTMENT')
            ->assertJsonPath('data.direction', 'OUT')
            ->assertJsonPath('data.quantity', 2);

        $gula->refresh();
        $this->assertEquals(8.0, (float) $gula->physical_quantity);

        // Check AuditLog was recorded
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'STOCK_ADJUSTMENT',
            'entity_type' => 'ingredients',
            'entity_id' => $gula->id,
            'actor_id' => $owner->id,
        ]);
    }

    public function test_inventory_balances_and_movements_endpoints(): void
    {
        $kitchen = $this->userWithRole(RoleCode::Kitchen);
        $kg = Unit::factory()->create();
        Ingredient::factory()->create(['base_unit_id' => $kg->id, 'physical_quantity' => 15]);

        $this->actingAs($kitchen)
            ->getJson('/api/v1/inventory/balances')
            ->assertOk()
            ->assertJsonStructure(['data', 'links', 'meta']);

        $this->actingAs($kitchen)
            ->getJson('/api/v1/inventory/movements')
            ->assertOk()
            ->assertJsonStructure(['data', 'links', 'meta']);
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
