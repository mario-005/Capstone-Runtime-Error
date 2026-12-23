<?php

namespace Tests\Feature;

use App\Models\Ingredient;
use App\Models\MaterialUsage;
use App\Models\Menu;
use App\Models\Order;
use App\Models\Production;
use App\Models\RecipeItem;
use App\Models\RecipeVersion;
use App\Models\Unit;
use App\Models\User;
use App\Models\WhatsAppWebhookEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class WhatsAppWebhookApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $actor = User::factory()->create();
        config(['services.whatsapp.webhook_secret' => 'test-secret', 'services.whatsapp.phone' => '628124885151', 'services.whatsapp.actor_email' => $actor->email]);
    }

    public function test_valid_message_creates_order_and_deducts_ingredients_once_on_retries(): void
    {
        $menu = Menu::factory()->create(['code' => 'AYAM', 'name' => 'Ayam Bakar', 'price' => 28000]);
        $unit = Unit::factory()->create(['dimension' => 'COUNT']);
        $ingredient = Ingredient::factory()->create(['base_unit_id' => $unit->id, 'physical_quantity' => 10, 'allocated_quantity' => 0]);
        $recipe = RecipeVersion::factory()->create(['menu_id' => $menu->id, 'active' => true, 'yield_quantity' => 1, 'yield_unit_id' => $unit->id]);
        RecipeItem::factory()->create(['recipe_version_id' => $recipe->id, 'ingredient_id' => $ingredient->id, 'unit_id' => $unit->id, 'quantity' => 1]);

        $this->sendMessage('Pesan Ayam Bakar 2 porsi; AYAM x1')->assertOk()->assertJsonPath('status', 'PROCESSED');
        $this->sendMessage('Pesan Ayam Bakar 2 porsi; AYAM x1')->assertOk()->assertJsonPath('status', 'PROCESSED');

        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('whatsapp_webhook_events', 1);
        $order = Order::query()->sole();
        $this->assertSame('IN_PREPARATION', $order->order_status);
        $this->assertSame('UNPAID', $order->payment_status);
        $this->assertNotNull($order->confirmed_at);

        $production = Production::query()->where('order_id', $order->id)->sole();
        $this->assertSame('IN_PROGRESS', $production->production_status);

        $this->assertDatabaseHas('order_items', ['order_id' => $order->id, 'menu_id' => $menu->id, 'quantity' => 3, 'unit_price' => 28000]);
        $this->assertDatabaseHas('order_requirements', ['ingredient_id' => $ingredient->id, 'required_quantity' => 3]);
        $this->assertDatabaseHas('ingredients', ['id' => $ingredient->id, 'physical_quantity' => 7, 'allocated_quantity' => 0]);

        $this->assertSame(1, MaterialUsage::query()->where('production_id', $production->id)->count());
        $this->assertDatabaseHas('material_usages', [
            'production_id' => $production->id,
            'ingredient_id' => $ingredient->id,
            'quantity' => 3,
        ]);
        $this->assertDatabaseHas('stock_movements', [
            'ingredient_id' => $ingredient->id,
            'movement_type' => 'USAGE',
            'direction' => 'OUT',
            'quantity' => 3,
            'reference_number' => $order->order_number,
        ]);
    }

    public function test_prefix_quantity_multidevice_sender_and_shared_ingredients_deduct_correctly(): void
    {
        $unit = Unit::factory()->create(['dimension' => 'MASS']);
        $chicken = Ingredient::factory()->create(['base_unit_id' => $unit->id, 'physical_quantity' => 10, 'allocated_quantity' => 0]);
        $oil = Ingredient::factory()->create(['base_unit_id' => $unit->id, 'physical_quantity' => 5, 'allocated_quantity' => 0]);

        $menu1 = Menu::factory()->create(['code' => 'AYM1', 'name' => 'Ayam Bakar']);
        $recipe1 = RecipeVersion::factory()->create(['menu_id' => $menu1->id, 'active' => true, 'yield_quantity' => 1, 'yield_unit_id' => $unit->id]);
        RecipeItem::factory()->create(['recipe_version_id' => $recipe1->id, 'ingredient_id' => $chicken->id, 'unit_id' => $unit->id, 'quantity' => 1]);
        RecipeItem::factory()->create(['recipe_version_id' => $recipe1->id, 'ingredient_id' => $oil->id, 'unit_id' => $unit->id, 'quantity' => 0.5]);

        $menu2 = Menu::factory()->create(['code' => 'AYM2', 'name' => 'Ayam Goreng']);
        $recipe2 = RecipeVersion::factory()->create(['menu_id' => $menu2->id, 'active' => true, 'yield_quantity' => 1, 'yield_unit_id' => $unit->id]);
        RecipeItem::factory()->create(['recipe_version_id' => $recipe2->id, 'ingredient_id' => $chicken->id, 'unit_id' => $unit->id, 'quantity' => 1]);
        RecipeItem::factory()->create(['recipe_version_id' => $recipe2->id, 'ingredient_id' => $oil->id, 'unit_id' => $unit->id, 'quantity' => 0.5]);

        $this->sendMessage("Pesan 2x Ayam Bakar\n1 porsi AYM2", [
            'device_id' => '628124885151:12@s.whatsapp.net',
            'payload' => [
                'from' => '628111111111:2@s.whatsapp.net',
                'chat_id' => '628111111111@s.whatsapp.net',
            ],
        ])->assertOk()->assertJsonPath('status', 'PROCESSED');

        $this->assertDatabaseHas('ingredients', ['id' => $chicken->id, 'physical_quantity' => 7, 'allocated_quantity' => 0]);
        $this->assertDatabaseHas('ingredients', ['id' => $oil->id, 'physical_quantity' => 3.5, 'allocated_quantity' => 0]);
    }

    public function test_insufficient_stock_rejects_order_without_partial_deduction(): void
    {
        $unit = Unit::factory()->create(['dimension' => 'COUNT']);
        $sufficient = Ingredient::factory()->create(['base_unit_id' => $unit->id, 'physical_quantity' => 10, 'allocated_quantity' => 0]);
        $short = Ingredient::factory()->create(['base_unit_id' => $unit->id, 'physical_quantity' => 5, 'allocated_quantity' => 4]);

        $menu = Menu::factory()->create(['code' => 'AYAM', 'name' => 'Ayam Bakar']);
        $recipe = RecipeVersion::factory()->create(['menu_id' => $menu->id, 'active' => true, 'yield_quantity' => 1, 'yield_unit_id' => $unit->id]);
        RecipeItem::factory()->create(['recipe_version_id' => $recipe->id, 'ingredient_id' => $sufficient->id, 'unit_id' => $unit->id, 'quantity' => 1]);
        RecipeItem::factory()->create(['recipe_version_id' => $recipe->id, 'ingredient_id' => $short->id, 'unit_id' => $unit->id, 'quantity' => 1]);

        $this->sendMessage('Pesan Ayam Bakar 2')
            ->assertOk()
            ->assertJsonPath('status', 'REJECTED')
            ->assertJsonPath('error', 'INSUFFICIENT_STOCK');

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('material_allocations', 0);
        $this->assertDatabaseCount('productions', 0);
        $this->assertDatabaseCount('material_usages', 0);
        $this->assertDatabaseCount('stock_movements', 0);
        $this->assertDatabaseHas('ingredients', ['id' => $sufficient->id, 'physical_quantity' => 10, 'allocated_quantity' => 0]);
        $this->assertDatabaseHas('ingredients', ['id' => $short->id, 'physical_quantity' => 5, 'allocated_quantity' => 4]);
    }

    public function test_sends_reply_via_gowa_gateway_when_configured(): void
    {
        config(['services.whatsapp.gateway_url' => 'http://gowa.test']);
        Http::fake([
            'http://gowa.test/send/message' => Http::response(['code' => 'SUCCESS'], 200),
        ]);

        $menu = Menu::factory()->create(['code' => 'AYAM', 'name' => 'Ayam Bakar']);
        $unit = Unit::factory()->create(['dimension' => 'COUNT']);
        $ingredient = Ingredient::factory()->create(['base_unit_id' => $unit->id, 'physical_quantity' => 10, 'allocated_quantity' => 0]);
        $recipe = RecipeVersion::factory()->create(['menu_id' => $menu->id, 'active' => true, 'yield_quantity' => 1, 'yield_unit_id' => $unit->id]);
        RecipeItem::factory()->create(['recipe_version_id' => $recipe->id, 'ingredient_id' => $ingredient->id, 'unit_id' => $unit->id, 'quantity' => 1]);

        $this->sendMessage('Pesan Ayam Bakar 2')
            ->assertOk()
            ->assertJsonPath('status', 'PROCESSED');

        Http::assertSent(function ($request): bool {
            return $request->url() === 'http://gowa.test/send/message'
                && $request->hasHeader('X-Device-Id', '628124885151@s.whatsapp.net')
                && $request['phone'] === '628111111111@s.whatsapp.net'
                && str_contains((string) $request['message'], 'Pesanan diterima!');
        });

        $this->assertNotNull(WhatsAppWebhookEvent::query()->sole()->replied_at);
    }

    public function test_invalid_or_ambiguous_orders_do_not_create_partial_orders(): void
    {
        $menu = Menu::factory()->create(['name' => 'Ayam Bakar', 'code' => 'AYAM']);
        RecipeVersion::factory()->create(['menu_id' => $menu->id, 'active' => true]);
        foreach (['Pesan AYAM 0', 'Pesan AYAM -2', 'Pesan AYAM 1000', 'Pesan AYAM', 'Pesan AYAM 2; Tidak Ada 1', 'Pesan AYAM 900; AYAM 900'] as $index => $body) {
            $this->sendMessage($body, ['payload' => ['id' => 'invalid-'.$index]])->assertOk()->assertJsonPath('status', 'REJECTED');
        }
        Menu::factory()->create(['name' => 'AYAM', 'code' => 'OTHER']);
        $this->sendMessage('Pesan AYAM 2')->assertOk()->assertJsonPath('status', 'REJECTED');
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_missing_recipe_rolls_back_the_entire_order(): void
    {
        $menu = Menu::factory()->create(['code' => 'VALID']);
        RecipeVersion::factory()->create(['menu_id' => $menu->id, 'active' => true]);
        Menu::factory()->create(['code' => 'NO-RECIPE']);
        $this->sendMessage("Pesan VALID 1\nNO-RECIPE 2")->assertOk()->assertJsonPath('status', 'REJECTED');
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
    }

    public function test_unrelated_group_outgoing_and_other_device_events_are_ignored(): void
    {
        foreach ([['event' => 'message.edited'], ['device_id' => '628111@s.whatsapp.net'], ['payload' => ['is_from_me' => true]], ['payload' => ['chat_id' => '123@g.us']], ['payload' => ['chat_id' => 'status@broadcast']]] as $overrides) {
            $this->sendMessage('Pesan Ayam 2', $overrides)->assertOk()->assertJsonPath('status', 'IGNORED');
        }
        $this->sendMessage('Halo, apakah masih buka?')->assertOk()->assertJsonPath('status', 'IGNORED');
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_unsigned_and_tampered_webhooks_are_rejected(): void
    {
        $this->postJson('/api/v1/integrations/whatsapp/webhook', [])->assertUnauthorized();
        $this->withHeader('X-Hub-Signature-256', 'sha256='.hash_hmac('sha256', '{}', 'wrong-secret'))
            ->postJson('/api/v1/integrations/whatsapp/webhook', [])->assertUnauthorized();
        config(['services.whatsapp.webhook_secret' => null]);
        $this->sendMessage('Pesan AYAM 2')->assertStatus(503);
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_missing_sender_flag_and_oversized_body_are_rejected(): void
    {
        $this->sendMessage('Pesan AYAM 2', ['payload' => ['is_from_me' => null]])->assertUnprocessable();
        $this->sendMessage(str_repeat('a', 1001))->assertUnprocessable();
        $this->assertDatabaseCount('orders', 0);
    }

    /** @param array<string, mixed> $overrides */
    private function sendMessage(string $body, array $overrides = []): TestResponse
    {
        $payload = array_replace_recursive([
            'event' => 'message',
            'device_id' => '628124885151@s.whatsapp.net',
            'payload' => ['id' => 'msg-1', 'from' => '628111111111@s.whatsapp.net', 'chat_id' => '628111111111@s.whatsapp.net', 'is_from_me' => false, 'body' => $body],
        ], $overrides);
        $raw = json_encode($payload, JSON_THROW_ON_ERROR);

        return $this->call('POST', '/api/v1/integrations/whatsapp/webhook', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_HUB_SIGNATURE_256' => 'sha256='.hash_hmac('sha256', $raw, 'test-secret'),
        ], $raw);
    }
}
