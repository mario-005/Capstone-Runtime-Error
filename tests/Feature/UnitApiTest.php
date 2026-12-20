<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\Unit;
use App\Models\User;
use App\RoleCode;
use Database\Seeders\UnitSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UnitApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_standard_units_can_be_seeded_repeatedly_without_overwriting_existing_units(): void
    {
        $existing = Unit::factory()->create(['code' => 'kg', 'name' => 'Kilogram Lama', 'dimension' => 'MASS', 'decimal_places' => 2]);

        $this->seed(UnitSeeder::class);
        $this->seed(UnitSeeder::class);

        $this->assertDatabaseCount('units', 5);
        $this->assertSame('Kilogram Lama', $existing->fresh()->name);
        $this->assertSame(2, $existing->fresh()->decimal_places);
        foreach (['GR', 'L', 'ML', 'BKS'] as $code) {
            $this->assertDatabaseHas('units', ['code' => $code, 'active' => true]);
        }
    }

    public function test_owner_can_create_update_and_deactivate_unit(): void
    {
        $owner = $this->userWithRole(RoleCode::OwnerAdmin);

        $createResponse = $this->actingAs($owner)->postJson('/api/v1/units', [
            'code' => ' kg ',
            'name' => 'Kilogram',
            'dimension' => 'mass',
            'decimal_places' => 3,
        ]);

        $createResponse
            ->assertCreated()
            ->assertJsonPath('data.code', 'KG')
            ->assertJsonPath('data.name', 'Kilogram')
            ->assertJsonPath('data.dimension', 'MASS')
            ->assertJsonPath('data.decimal_places', 3)
            ->assertJsonPath('data.active', true);

        $unitId = $createResponse->json('data.id');

        $this->actingAs($owner)->patchJson("/api/v1/units/{$unitId}", [
            'name' => 'Kilo Gram',
            'active' => false,
        ])->assertOk()
            ->assertJsonPath('data.name', 'Kilo Gram')
            ->assertJsonPath('data.active', false);

        $this->assertDatabaseHas('units', [
            'id' => $unitId,
            'code' => 'KG',
            'active' => false,
        ]);
    }

    public function test_operational_role_can_read_but_cannot_mutate_unit(): void
    {
        $clerk = $this->userWithRole(RoleCode::OrderClerk);
        $unit = Unit::factory()->create(['name' => 'Gram', 'code' => 'GR']);

        $this->actingAs($clerk)
            ->getJson('/api/v1/units')
            ->assertOk()
            ->assertJsonPath('data.0.id', $unit->id);

        $this->actingAs($clerk)->postJson('/api/v1/units', [
            'code' => 'LTR',
            'name' => 'Liter',
            'dimension' => 'VOLUME',
        ])->assertForbidden();

        $this->assertDatabaseMissing('units', ['code' => 'LTR']);
    }

    public function test_unit_list_supports_search_dimension_active_and_pagination(): void
    {
        $kitchen = $this->userWithRole(RoleCode::Kitchen);
        Unit::factory()->create(['code' => 'KG', 'name' => 'Kilogram', 'dimension' => 'MASS', 'active' => true]);
        Unit::factory()->create(['code' => 'GR', 'name' => 'Gram', 'dimension' => 'MASS', 'active' => false]);
        Unit::factory()->create(['code' => 'L', 'name' => 'Liter', 'dimension' => 'VOLUME', 'active' => true]);

        $this->actingAs($kitchen)
            ->getJson('/api/v1/units?q=gram&dimension=MASS&active=1')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.code', 'KG');
    }

    public function test_unit_creation_requires_valid_dimension(): void
    {
        $owner = $this->userWithRole(RoleCode::OwnerAdmin);

        $this->actingAs($owner)->postJson('/api/v1/units', [
            'code' => 'INV',
            'name' => 'Invalid Dimension Unit',
            'dimension' => 'UNKNOWN_DIMENSION',
        ])->assertUnprocessable()->assertJsonValidationErrors('dimension');
    }

    public function test_duplicate_unit_shows_readable_validation_messages(): void
    {
        $owner = $this->userWithRole(RoleCode::OwnerAdmin);
        Unit::factory()->create(['code' => 'KG', 'name' => 'Kilogram', 'dimension' => 'MASS']);

        $this->actingAs($owner)->postJson('/api/v1/units', [
            'code' => 'kg',
            'name' => 'Kilogram',
            'dimension' => 'MASS',
        ])->assertUnprocessable()
            ->assertJsonPath('errors.code.0', 'Kode satuan sudah tersedia. Pilih satuan tersebut pada form Tambah Bahan Baku.')
            ->assertJsonPath('errors.name.0', 'Nama satuan sudah tersedia. Tidak perlu menambahkannya lagi.');

        $this->assertDatabaseCount('units', 1);
    }

    public function test_unit_codes_reject_more_than_three_letters_or_three_digits(): void
    {
        $owner = $this->userWithRole(RoleCode::OwnerAdmin);

        foreach (['ABCD1', 'ABC1234'] as $code) {
            $this->actingAs($owner)->postJson('/api/v1/units', [
                'code' => $code,
                'name' => 'Satuan Baru',
                'dimension' => 'COUNT',
            ])->assertUnprocessable()->assertJsonValidationErrors('code');
        }

        $this->assertDatabaseCount('units', 0);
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
