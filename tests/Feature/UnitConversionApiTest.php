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

class UnitConversionApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_inventory_and_owner_can_create_and_update_unit_conversion(): void
    {
        $inventoryUser = $this->userWithRole(RoleCode::Inventory);
        $kg = Unit::factory()->create(['code' => 'KG', 'dimension' => 'MASS']);
        $gram = Unit::factory()->create(['code' => 'GR', 'dimension' => 'MASS']);

        $response = $this->actingAs($inventoryUser)->postJson('/api/v1/unit-conversions', [
            'from_unit_id' => $kg->id,
            'to_unit_id' => $gram->id,
            'factor' => 1000.0,
            'source_note' => 'Standar metrik massa 1 kg = 1000 g',
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('data.from_unit_id', $kg->id)
            ->assertJsonPath('data.to_unit_id', $gram->id)
            ->assertJsonPath('data.factor', 1000)
            ->assertJsonPath('data.verified_by', $inventoryUser->id);

        $conversionId = $response->json('data.id');

        $this->actingAs($inventoryUser)->patchJson("/api/v1/unit-conversions/{$conversionId}", [
            'factor' => 1000.0,
            'active' => false,
        ])->assertOk()->assertJsonPath('data.active', false);
    }

    public function test_cross_dimension_conversion_requires_ingredient_per_br_07(): void
    {
        $owner = $this->userWithRole(RoleCode::OwnerAdmin);
        $butir = Unit::factory()->create(['code' => 'BTR', 'dimension' => 'COUNT']);
        $gram = Unit::factory()->create(['code' => 'GR', 'dimension' => 'MASS']);

        // Without ingredient_id => should fail with 422
        $this->actingAs($owner)->postJson('/api/v1/unit-conversions', [
            'from_unit_id' => $butir->id,
            'to_unit_id' => $gram->id,
            'factor' => 60.0,
            'source_note' => 'Rata-rata 1 butir telur = 60 gram',
        ])->assertUnprocessable()->assertJsonValidationErrors('ingredient_id');

        // With ingredient_id => should succeed
        $telur = Ingredient::factory()->create(['name' => 'Telur Ayam']);
        $this->actingAs($owner)->postJson('/api/v1/unit-conversions', [
            'ingredient_id' => $telur->id,
            'from_unit_id' => $butir->id,
            'to_unit_id' => $gram->id,
            'factor' => 60.0,
            'source_note' => 'Penimbangan sampel telur ayam 1 butir = 60 gram',
        ])->assertCreated()->assertJsonPath('data.ingredient_id', $telur->id);
    }

    public function test_order_clerk_cannot_create_or_update_conversion(): void
    {
        $clerk = $this->userWithRole(RoleCode::OrderClerk);
        $conversion = UnitConversion::factory()->create();

        $this->actingAs($clerk)->getJson('/api/v1/unit-conversions')->assertOk();

        $this->actingAs($clerk)->patchJson("/api/v1/unit-conversions/{$conversion->id}", [
            'factor' => 500,
        ])->assertForbidden();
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
