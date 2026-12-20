<?php

namespace Tests\Feature;

use App\Models\Ingredient;
use App\Models\RecipeItem;
use App\Models\RecipeVersion;
use App\Models\Role;
use App\Models\Unit;
use App\Models\User;
use App\RoleCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IngredientApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_ingredient_is_available_for_recipes_with_zero_stock(): void
    {
        $owner = $this->userWithRole(RoleCode::OwnerAdmin);
        $unit = Unit::factory()->create();
        $response = $this->actingAs($owner)->postJson('/api/v1/ingredients', [
            'name' => 'Ayam Baru',
            'base_unit_id' => $unit->id,
        ]);

        $response->assertCreated()->assertJsonPath('data.physical_quantity', 0);
        $this->assertMatchesRegularExpression('/^BHN[0-9]{3}$/', $response->json('data.code'));
        $this->actingAs($owner)->getJson('/api/v1/ingredients?active=1')
            ->assertOk()->assertJsonPath('data.0.id', $response->json('data.id'));
    }

    public function test_owner_can_create_update_and_view_ingredient(): void
    {
        $owner = $this->userWithRole(RoleCode::OwnerAdmin);
        $kg = Unit::factory()->create(['code' => 'KG', 'name' => 'Kilogram', 'dimension' => 'MASS']);
        $pack = Unit::factory()->create(['code' => 'KARUNG', 'name' => 'Karung 25kg', 'dimension' => 'COUNT']);

        $createResponse = $this->actingAs($owner)->postJson('/api/v1/ingredients', [
            'code' => ' bhn101 ',
            'name' => ' Beras Pandan Wangi ',
            'base_unit_id' => $kg->id,
            'purchase_unit_id' => $pack->id,
            'purchase_pack_quantity' => 25.0,
        ]);

        $createResponse
            ->assertCreated()
            ->assertJsonPath('data.code', 'BHN101')
            ->assertJsonPath('data.name', 'Beras Pandan Wangi')
            ->assertJsonPath('data.base_unit_id', $kg->id)
            ->assertJsonPath('data.purchase_unit_id', $pack->id)
            ->assertJsonPath('data.purchase_pack_quantity', 25)
            ->assertJsonPath('data.physical_quantity', 0)
            ->assertJsonPath('data.allocated_quantity', 0)
            ->assertJsonPath('data.available_quantity', 0)
            ->assertJsonPath('data.active', true);

        $ingredientId = $createResponse->json('data.id');

        $this->actingAs($owner)->patchJson("/api/v1/ingredients/{$ingredientId}", [
            'name' => 'Beras Pandan Wangi Premium',
            'purchase_pack_quantity' => 50.0,
        ])->assertOk()
            ->assertJsonPath('data.name', 'Beras Pandan Wangi Premium')
            ->assertJsonPath('data.purchase_pack_quantity', 50);

        $this->assertDatabaseHas('ingredients', [
            'id' => $ingredientId,
            'name' => 'Beras Pandan Wangi Premium',
        ]);
    }

    public function test_operational_role_can_read_but_cannot_mutate_ingredient(): void
    {
        $kitchen = $this->userWithRole(RoleCode::Kitchen);
        $ingredient = Ingredient::factory()->create(['name' => 'Ayam Broiler']);

        $this->actingAs($kitchen)
            ->getJson('/api/v1/ingredients')
            ->assertOk()
            ->assertJsonPath('data.0.id', $ingredient->id);

        $this->actingAs($kitchen)->postJson('/api/v1/ingredients', [
            'code' => 'BHN102',
            'name' => 'Bahan Baru',
            'base_unit_id' => Unit::factory()->create()->id,
        ])->assertForbidden();

        $this->assertDatabaseMissing('ingredients', ['code' => 'BHN102']);
    }

    public function test_purchase_pack_quantity_is_required_if_purchase_unit_is_provided(): void
    {
        $owner = $this->userWithRole(RoleCode::OwnerAdmin);
        $kg = Unit::factory()->create();
        $pack = Unit::factory()->create();

        $this->actingAs($owner)->postJson('/api/v1/ingredients', [
            'code' => 'MYK',
            'name' => 'Minyak Goreng',
            'base_unit_id' => $kg->id,
            'purchase_unit_id' => $pack->id,
            // missing purchase_pack_quantity
        ])->assertUnprocessable()->assertJsonValidationErrors('purchase_pack_quantity');
    }

    public function test_owner_can_create_ingredient_with_initial_stock_and_movement(): void
    {
        $owner = $this->userWithRole(RoleCode::OwnerAdmin);
        $unit = Unit::factory()->create(['decimal_places' => 3]);
        $response = $this->actingAs($owner)->postJson('/api/v1/ingredients', [
            'name' => 'Beras Baru',
            'base_unit_id' => $unit->id,
            'initial_quantity' => 12.5,
        ]);

        $response->assertCreated()->assertJsonPath('data.physical_quantity', 12.5)
            ->assertJsonPath('data.available_quantity', 12.5);
        $this->assertDatabaseHas('stock_movements', [
            'ingredient_id' => $response->json('data.id'),
            'movement_type' => 'RECEIPT',
            'quantity' => 12.5,
            'created_by' => $owner->id,
        ]);
    }

    public function test_invalid_initial_stock_does_not_create_partial_ingredient(): void
    {
        $owner = $this->userWithRole(RoleCode::OwnerAdmin);
        $unit = Unit::factory()->create(['decimal_places' => 3]);

        foreach ([-1, 'invalid', 0.0001, '1e309'] as $quantity) {
            $this->actingAs($owner)->postJson('/api/v1/ingredients', [
                'name' => 'Bahan Tidak Valid',
                'base_unit_id' => $unit->id,
                'initial_quantity' => $quantity,
            ])->assertUnprocessable()->assertJsonValidationErrors('initial_quantity');
        }

        $this->assertDatabaseCount('ingredients', 0);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_owner_can_edit_stock_with_adjustment_history(): void
    {
        $owner = $this->userWithRole(RoleCode::OwnerAdmin);
        $ingredient = Ingredient::factory()->create(['physical_quantity' => 0.3, 'allocated_quantity' => 0.2]);

        $this->actingAs($owner)->patchJson("/api/v1/ingredients/{$ingredient->id}", [
            'name' => 'Beras Edit', 'physical_quantity' => 0.2,
        ])->assertOk()->assertJsonPath('data.name', 'Beras Edit')->assertJsonPath('data.physical_quantity', 0.2);
        $this->assertDatabaseHas('stock_movements', ['ingredient_id' => $ingredient->id, 'movement_type' => 'ADJUSTMENT', 'direction' => 'OUT', 'quantity' => 0.1]);
        $this->assertDatabaseHas('audit_logs', ['entity_id' => $ingredient->id, 'action' => 'STOCK_ADJUSTMENT']);

        foreach ([0.1, -1, 0.0001, '1e309'] as $quantity) {
            $this->patchJson("/api/v1/ingredients/{$ingredient->id}", ['name' => 'Invalid', 'physical_quantity' => $quantity])
                ->assertUnprocessable()->assertJsonValidationErrors('physical_quantity');
        }
        $this->assertSame('Beras Edit', $ingredient->fresh()->name);
        $this->assertDatabaseCount('stock_movements', 1);
    }

    public function test_delete_deactivates_ingredient_and_keeps_stock_history(): void
    {
        $owner = $this->userWithRole(RoleCode::OwnerAdmin);
        $response = $this->actingAs($owner)->postJson('/api/v1/ingredients', [
            'name' => 'Bahan Hapus', 'base_unit_id' => Unit::factory()->create()->id, 'initial_quantity' => 2,
        ])->assertCreated();
        $id = $response->json('data.id');

        $this->deleteJson("/api/v1/ingredients/{$id}")->assertNoContent();
        $this->assertDatabaseHas('ingredients', ['id' => $id, 'active' => false, 'physical_quantity' => 2]);
        $this->assertDatabaseHas('stock_movements', ['ingredient_id' => $id, 'movement_type' => 'RECEIPT']);
        $this->getJson('/api/v1/ingredients?active=1')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/v1/inventory/balances')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_delete_rejects_allocated_stock_active_recipes_and_non_owner(): void
    {
        $owner = $this->userWithRole(RoleCode::OwnerAdmin);
        $allocated = Ingredient::factory()->create(['physical_quantity' => 2, 'allocated_quantity' => 1]);
        $recipeIngredient = Ingredient::factory()->create();
        RecipeItem::factory()->create(['ingredient_id' => $recipeIngredient->id, 'recipe_version_id' => RecipeVersion::factory()->create(['active' => true])->id]);

        foreach ([$allocated, $recipeIngredient] as $ingredient) {
            $this->actingAs($owner)->deleteJson("/api/v1/ingredients/{$ingredient->id}")
                ->assertUnprocessable()->assertJsonValidationErrors('ingredient');
            $this->assertTrue($ingredient->fresh()->active);
        }

        $this->actingAs($this->userWithRole(RoleCode::Kitchen))->deleteJson("/api/v1/ingredients/{$allocated->id}")->assertForbidden();
        $this->patchJson("/api/v1/ingredients/{$allocated->id}", ['name' => 'Forbidden'])->assertForbidden();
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
