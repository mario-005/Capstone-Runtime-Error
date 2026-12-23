<?php

namespace Tests\Feature;

use App\Models\AuditLog;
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

class OrderUpdateApiTest extends TestCase
{
    use RefreshDatabase;

    private User $clerk;

    private Unit $kg;

    private Unit $portion;

    private Ingredient $chicken;

    private Ingredient $beef;

    private Menu $chickenMenu;

    private Menu $beefMenu;

    protected function setUp(): void
    {
        parent::setUp();

        $this->clerk = $this->userWithRole(RoleCode::OrderClerk);
        $this->kg = Unit::factory()->create(['code' => 'KG', 'dimension' => 'MASS', 'decimal_places' => 3]);
        $this->portion = Unit::factory()->create(['code' => 'PRS', 'dimension' => 'COUNT']);

        $this->chicken = $this->ingredient('Ayam');
        $this->beef = $this->ingredient('Sapi');
        $this->chickenMenu = $this->menu('Ayam Bakar', $this->chicken, 20000);
        $this->beefMenu = $this->menu('Soto Sapi', $this->beef, 30000);
    }

    public function test_changing_portions_updates_requirements_and_allocation(): void
    {
        $orderId = $this->confirmedOrder(3);
        $this->assertStock($this->chicken, 0.75);

        $this->update($orderId, 1, [[$this->chickenMenu, 1]])
            ->assertOk()
            ->assertJsonPath('data.order_status', 'CONFIRMED')
            ->assertJsonPath('data.lock_version', 2)
            ->assertJsonPath('data.items.0.quantity', 1)
            ->assertJsonPath('data.items.0.requirements.0.rounded_quantity', 0.25);
        $this->assertStock($this->chicken, 0.25);

        $this->update($orderId, 2, [[$this->chickenMenu, 4]])->assertOk();
        $this->assertStock($this->chicken, 1);

        $log = AuditLog::query()->where('action', 'ORDER_UPDATE')->where('entity_id', $orderId)->oldest('created_at')->firstOrFail();
        $this->assertSame($this->clerk->id, $log->actor_id);
        $this->assertEquals(3, $log->before_json['items'][0]['quantity']);
        $this->assertEquals(1, $log->after_json['items'][0]['quantity']);
    }

    public function test_replacing_a_menu_moves_the_allocation_to_the_new_ingredient(): void
    {
        $orderId = $this->confirmedOrder(3);

        $this->update($orderId, 1, [[$this->beefMenu, 2]])
            ->assertOk()
            ->assertJsonCount(1, 'data.items')
            ->assertJsonPath('data.items.0.menu_name_snapshot', 'Soto Sapi');

        $this->assertStock($this->chicken, 0);
        $this->assertStock($this->beef, 0.5);
    }

    public function test_change_that_exceeds_stock_is_rejected_and_nothing_changes(): void
    {
        $orderId = $this->confirmedOrder(3);

        $this->update($orderId, 1, [[$this->chickenMenu, 5]])
            ->assertUnprocessable()
            ->assertJsonPath('message', "Pesanan tidak dapat diubah karena stok bahan baku tidak mencukupi: 'Ayam' (tersedia: 1 KG, dibutuhkan: 1.25 KG).");

        $this->assertStock($this->chicken, 0.75);
        $this->assertDatabaseHas('order_items', ['order_id' => $orderId, 'quantity' => 3]);
        $this->assertSame(1, Order::query()->findOrFail($orderId)->lock_version);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_changing_only_the_name_keeps_the_items_and_allocation(): void
    {
        $orderId = $this->confirmedOrder(3);
        $itemId = Order::query()->findOrFail($orderId)->items()->value('id');

        $this->update($orderId, 1, [[$this->chickenMenu, 3]], ['customer_name' => 'Meja 9', 'notes' => 'Pedas'])
            ->assertOk()
            ->assertJsonPath('data.customer_name', 'Meja 9')
            ->assertJsonPath('data.notes', 'Pedas')
            ->assertJsonPath('data.items.0.id', $itemId);

        $this->assertDatabaseCount('material_allocations', 1);
        $this->assertStock($this->chicken, 0.75);
    }

    public function test_draft_order_can_change_without_reserving_stock(): void
    {
        $orderId = $this->draftOrder(3);

        $this->update($orderId, 0, [[$this->chickenMenu, 2]])
            ->assertOk()
            ->assertJsonPath('data.order_status', 'DRAFT');

        $this->assertStock($this->chicken, 0);
    }

    public function test_menu_already_ordered_keeps_its_agreed_price(): void
    {
        $orderId = $this->confirmedOrder(1);
        $this->chickenMenu->update(['price' => 25000, 'active' => false]);

        $this->update($orderId, 1, [[$this->chickenMenu, 2], [$this->beefMenu, 1]])->assertOk();

        $this->assertDatabaseHas('order_items', ['menu_id' => $this->chickenMenu->id, 'quantity' => 2, 'unit_price' => 20000]);
        $this->assertDatabaseHas('order_items', ['menu_id' => $this->beefMenu->id, 'quantity' => 1, 'unit_price' => 30000]);
    }

    public function test_payment_status_follows_the_new_total(): void
    {
        $orderId = $this->confirmedOrder(2);
        $this->actingAs($this->clerk)->postJson(
            "/api/v1/orders/{$orderId}/payments",
            ['amount' => 40000, 'payment_method' => 'CASH'],
            ['Idempotency-Key' => 'bayar'],
        )->assertCreated();

        $this->update($orderId, 1, [[$this->chickenMenu, 3]])
            ->assertOk()
            ->assertJsonPath('data.payment_status', 'PARTIAL')
            ->assertJsonPath('data.billing.remaining_amount', 20000);

        $this->update($orderId, 2, [[$this->chickenMenu, 1]])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Total baru lebih kecil dari pembayaran yang sudah diterima (Rp40.000).');
        $this->assertStock($this->chicken, 0.75);

        $this->update($orderId, 2, [[$this->chickenMenu, 2]])
            ->assertOk()
            ->assertJsonPath('data.payment_status', 'PAID');
    }

    public function test_order_cannot_change_once_cooking_started_or_with_an_old_version(): void
    {
        $orderId = $this->confirmedOrder(3);

        $this->update($orderId, 0, [[$this->chickenMenu, 1]])->assertConflict();

        $this->actingAs($this->userWithRole(RoleCode::Kitchen))
            ->postJson("/api/v1/orders/{$orderId}/production/start", ['lock_version' => 1])
            ->assertOk();
        $this->update($orderId, 2, [[$this->chickenMenu, 1]])
            ->assertConflict()
            ->assertJsonPath('message', 'Pesanan hanya dapat diubah sebelum mulai dimasak.');

        $this->assertStock($this->chicken, 0.75);
    }

    public function test_invalid_changes_are_rejected(): void
    {
        $orderId = $this->confirmedOrder(3);

        $this->update($orderId, 1, [])->assertJsonValidationErrors(['items' => 'Pesanan harus berisi minimal satu menu.']);
        $this->update($orderId, 1, [[$this->chickenMenu, 0]])->assertJsonValidationErrors(['items.0.quantity' => 'Jumlah porsi harus lebih dari nol.']);
        $this->update($orderId, 1, [[$this->chickenMenu, 1], [$this->chickenMenu, 1]])->assertJsonValidationErrors('items.0.menu_id');
        $this->update($orderId, 1, [[$this->chickenMenu, 3]], ['target_at' => now()->subHour()->toISOString()])->assertJsonValidationErrors('target_at');

        $this->beefMenu->update(['active' => false]);
        $this->update($orderId, 1, [[$this->beefMenu, 1]])->assertJsonValidationErrors('items.0.menu_id');
    }

    public function test_kitchen_cannot_change_an_order(): void
    {
        $orderId = $this->confirmedOrder(3);

        $this->update($orderId, 1, [[$this->chickenMenu, 1]], actor: $this->userWithRole(RoleCode::Kitchen))->assertForbidden();
        $this->assertStock($this->chicken, 0.75);
    }

    private function draftOrder(int $portions): string
    {
        return $this->actingAs($this->clerk)->postJson('/api/v1/orders', [
            'order_type' => 'DIRECT',
            'customer_name' => 'Meja 1',
            'target_at' => now()->addMinutes(30)->toISOString(),
            'items' => [['menu_id' => $this->chickenMenu->id, 'quantity' => $portions]],
        ])->assertCreated()->json('data.id');
    }

    private function confirmedOrder(int $portions): string
    {
        $orderId = $this->draftOrder($portions);
        $this->actingAs($this->clerk)->postJson("/api/v1/orders/{$orderId}/confirm", ['lock_version' => 0])->assertOk();

        return $orderId;
    }

    /**
     * @param  array<int, array{0: Menu, 1: int}>  $items
     * @param  array<string, mixed>  $overrides
     */
    private function update(string $orderId, int $lockVersion, array $items, array $overrides = [], ?User $actor = null): TestResponse
    {
        return $this->actingAs($actor ?? $this->clerk)->putJson("/api/v1/orders/{$orderId}", [
            'lock_version' => $lockVersion,
            'customer_name' => 'Meja 1',
            'target_at' => now()->addHour()->toISOString(),
            'items' => array_map(fn (array $item): array => ['menu_id' => $item[0]->id, 'quantity' => $item[1]], $items),
            ...$overrides,
        ]);
    }

    private function assertStock(Ingredient $ingredient, float $allocated): void
    {
        $ingredient->refresh();

        $this->assertEquals(1, (float) $ingredient->physical_quantity, 'Stok fisik');
        $this->assertEquals($allocated, (float) $ingredient->allocated_quantity, 'Stok teralokasi');
    }

    private function ingredient(string $name): Ingredient
    {
        return Ingredient::factory()->create([
            'name' => $name,
            'base_unit_id' => $this->kg->id,
            'physical_quantity' => 1,
            'allocated_quantity' => 0,
        ]);
    }

    private function menu(string $name, Ingredient $ingredient, int $price): Menu
    {
        $menu = Menu::factory()->create(['name' => $name, 'price' => $price]);
        $recipe = RecipeVersion::factory()->create([
            'menu_id' => $menu->id,
            'recipe_type' => 'PER_PORTION',
            'yield_quantity' => 1,
            'yield_unit_id' => $this->portion->id,
            'active' => true,
        ]);
        RecipeItem::factory()->create([
            'recipe_version_id' => $recipe->id,
            'ingredient_id' => $ingredient->id,
            'quantity' => 0.25,
            'unit_id' => $this->kg->id,
        ]);

        return $menu;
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
