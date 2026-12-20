<?php

namespace Tests\Feature;

use App\Models\Ingredient;
use App\Models\Menu;
use App\Models\Role;
use App\Models\Unit;
use App\Models\UnitConversion;
use App\Models\User;
use App\RoleCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RecipeVersionApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_create_and_activate_recipe_version_when_conversions_are_valid(): void
    {
        $owner = $this->userWithRole(RoleCode::OwnerAdmin);
        $menu = Menu::factory()->create(['name' => 'Ayam Goreng Lengkuas']);

        $porsi = Unit::factory()->create(['code' => 'PORSI', 'dimension' => 'COUNT']);
        $kg = Unit::factory()->create(['code' => 'KG', 'dimension' => 'MASS']);
        $gram = Unit::factory()->create(['code' => 'GR', 'dimension' => 'MASS']);

        // General conversion: 1 kg = 1000 gr
        UnitConversion::factory()->create([
            'ingredient_id' => null,
            'from_unit_id' => $kg->id,
            'to_unit_id' => $gram->id,
            'factor' => 1000.0,
            'active' => true,
        ]);

        $ayam = Ingredient::factory()->create([
            'name' => 'Daging Ayam',
            'base_unit_id' => $kg->id, // base unit is KG
        ]);

        // Create recipe version using GRAM (which can convert to KG)
        $createResponse = $this->actingAs($owner)->postJson("/api/v1/menus/{$menu->id}/recipe-versions", [
            'recipe_type' => 'PER_PORTION',
            'yield_quantity' => 1,
            'yield_unit_id' => $porsi->id,
            'items' => [
                [
                    'ingredient_id' => $ayam->id,
                    'quantity' => 200, // 200 grams
                    'unit_id' => $gram->id,
                ],
            ],
        ]);

        $createResponse
            ->assertCreated()
            ->assertJsonPath('data.version_no', 1)
            ->assertJsonPath('data.active', false)
            ->assertJsonPath('data.items.0.quantity', 200);

        $versionId = $createResponse->json('data.id');

        // Activate the recipe version
        $activateResponse = $this->actingAs($owner)
            ->postJson("/api/v1/menus/{$menu->id}/recipe-versions/{$versionId}/activate", [
                'reason' => 'Rilis resep perdana',
            ]);

        $activateResponse
            ->assertOk()
            ->assertJsonPath('data.id', $versionId)
            ->assertJsonPath('data.active', true);

        $this->assertDatabaseHas('recipe_versions', [
            'id' => $versionId,
            'active' => true,
        ]);
    }

    public function test_recipe_activation_fails_if_an_item_lacks_valid_unit_conversion(): void
    {
        $owner = $this->userWithRole(RoleCode::OwnerAdmin);
        $menu = Menu::factory()->create(['name' => 'Kopi Tubruk']);

        $cangkir = Unit::factory()->create(['code' => 'CANGKIR', 'dimension' => 'COUNT']);
        $kg = Unit::factory()->create(['code' => 'KG', 'dimension' => 'MASS']);
        $ml = Unit::factory()->create(['code' => 'ML', 'dimension' => 'VOLUME']);

        $kopi = Ingredient::factory()->create([
            'name' => 'Biji Kopi Bubuk',
            'base_unit_id' => $kg->id, // base unit is KG (MASS)
        ]);

        // Recipe item uses ML (VOLUME) with NO conversion defined to KG
        $createResponse = $this->actingAs($owner)->postJson("/api/v1/menus/{$menu->id}/recipe-versions", [
            'recipe_type' => 'PER_PORTION',
            'yield_quantity' => 1,
            'yield_unit_id' => $cangkir->id,
            'items' => [
                [
                    'ingredient_id' => $kopi->id,
                    'quantity' => 30,
                    'unit_id' => $ml->id, // ML cannot convert to KG without specific conversion
                ],
            ],
        ])->assertCreated();

        $versionId = $createResponse->json('data.id');

        // Attempt activation -> must fail with 422 INVALID_CONVERSION
        $this->actingAs($owner)
            ->postJson("/api/v1/menus/{$menu->id}/recipe-versions/{$versionId}/activate")
            ->assertUnprocessable()
            ->assertJsonPath('error.code', 'INVALID_CONVERSION');

        $this->assertDatabaseHas('recipe_versions', [
            'id' => $versionId,
            'active' => false,
        ]);
    }

    public function test_activating_new_version_deactivates_older_active_version(): void
    {
        $owner = $this->userWithRole(RoleCode::OwnerAdmin);
        $menu = Menu::factory()->create();
        $portion = Unit::factory()->create(['dimension' => 'COUNT']);
        $kg = Unit::factory()->create(['dimension' => 'MASS']);
        $ayam = Ingredient::factory()->create(['base_unit_id' => $kg->id]);

        // Create version 1 and activate
        $v1Response = $this->actingAs($owner)->postJson("/api/v1/menus/{$menu->id}/recipe-versions", [
            'recipe_type' => 'PER_PORTION',
            'yield_quantity' => 1,
            'yield_unit_id' => $portion->id,
            'items' => [['ingredient_id' => $ayam->id, 'quantity' => 0.25, 'unit_id' => $kg->id]],
        ])->assertCreated();
        $v1Id = $v1Response->json('data.id');

        $this->actingAs($owner)->postJson("/api/v1/menus/{$menu->id}/recipe-versions/{$v1Id}/activate")->assertOk();

        // Create version 2 and activate
        $v2Response = $this->actingAs($owner)->postJson("/api/v1/menus/{$menu->id}/recipe-versions", [
            'recipe_type' => 'PER_PORTION',
            'yield_quantity' => 1,
            'yield_unit_id' => $portion->id,
            'items' => [['ingredient_id' => $ayam->id, 'quantity' => 0.20, 'unit_id' => $kg->id]],
        ])->assertCreated();
        $v2Id = $v2Response->json('data.id');

        $this->actingAs($owner)->postJson("/api/v1/menus/{$menu->id}/recipe-versions/{$v2Id}/activate")->assertOk();

        $this->assertDatabaseHas('recipe_versions', ['id' => $v1Id, 'active' => false]);
        $this->assertDatabaseHas('recipe_versions', ['id' => $v2Id, 'active' => true]);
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
