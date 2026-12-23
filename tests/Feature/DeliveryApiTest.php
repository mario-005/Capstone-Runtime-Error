<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderDelivery;
use App\Models\Role;
use App\Models\User;
use App\RoleCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeliveryApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_order_moves_from_ready_to_in_transit_to_received_with_times_recorded(): void
    {
        $courier = $this->userWithRole(RoleCode::Delivery);
        $order = $this->readyOrderWithDelivery();

        $this->actingAs($courier)->getJson('/api/v1/deliveries')
            ->assertOk()
            ->assertJsonPath('data.0.id', $order->id)
            ->assertJsonPath('data.0.delivery.address', 'Jl. Sukabirus No. 10')
            ->assertJsonPath('data.0.delivery.recipient_contact', '081234567890');

        $this->actingAs($courier)
            ->postJson("/api/v1/orders/{$order->id}/delivery/start", ['lock_version' => 0])
            ->assertOk()
            ->assertJsonPath('data.order_status', 'READY')
            ->assertJsonPath('data.delivery.delivery_status', 'IN_TRANSIT')
            ->assertJsonPath('data.delivery.courier_name', $courier->name);

        $this->actingAs($courier)
            ->postJson("/api/v1/orders/{$order->id}/delivery/complete", ['lock_version' => 1])
            ->assertOk()
            ->assertJsonPath('data.order_status', 'HANDED_OVER')
            ->assertJsonPath('data.payment_status', 'UNPAID')
            ->assertJsonPath('data.delivery.delivery_status', 'DELIVERED');

        $order->refresh();
        $this->assertNotNull($order->handed_over_at);
        $this->assertNotNull($order->delivery->dispatched_at);
        $this->assertNotNull($order->delivery->delivered_at);

        $this->actingAs($courier)->getJson('/api/v1/deliveries')->assertJsonCount(0, 'data');
        $this->actingAs($courier)->getJson('/api/v1/deliveries?status=DELIVERED')->assertJsonCount(1, 'data');
    }

    public function test_delivery_steps_cannot_be_skipped_or_repeated(): void
    {
        $owner = $this->userWithRole(RoleCode::OwnerAdmin);
        $order = $this->readyOrderWithDelivery();

        $this->actingAs($owner)
            ->postJson("/api/v1/orders/{$order->id}/delivery/complete", ['lock_version' => 0])
            ->assertConflict();
        $this->actingAs($owner)
            ->postJson("/api/v1/orders/{$order->id}/hand-over", ['lock_version' => 0])
            ->assertConflict();

        $this->actingAs($owner)
            ->postJson("/api/v1/orders/{$order->id}/delivery/start", ['lock_version' => 0])
            ->assertOk();
        $this->actingAs($owner)
            ->postJson("/api/v1/orders/{$order->id}/delivery/start", ['lock_version' => 1])
            ->assertConflict();
    }

    public function test_order_that_is_not_ready_cannot_be_dispatched(): void
    {
        $order = $this->readyOrderWithDelivery(['order_status' => 'IN_PREPARATION']);

        $this->actingAs($this->userWithRole(RoleCode::Delivery))
            ->postJson("/api/v1/orders/{$order->id}/delivery/start", ['lock_version' => 0])
            ->assertConflict();
    }

    public function test_only_the_responsible_courier_or_owner_can_complete_the_delivery(): void
    {
        $order = $this->readyOrderWithDelivery();

        $this->actingAs($this->userWithRole(RoleCode::Kitchen))
            ->postJson("/api/v1/orders/{$order->id}/delivery/start", ['lock_version' => 0])
            ->assertForbidden();

        $this->actingAs($this->userWithRole(RoleCode::Delivery))
            ->postJson("/api/v1/orders/{$order->id}/delivery/start", ['lock_version' => 0])
            ->assertOk();

        $this->actingAs($this->userWithRole(RoleCode::Delivery))
            ->postJson("/api/v1/orders/{$order->id}/delivery/complete", ['lock_version' => 1])
            ->assertForbidden();
        $this->assertSame('IN_TRANSIT', $order->delivery()->first()->delivery_status);

        $this->actingAs($this->userWithRole(RoleCode::OwnerAdmin))
            ->postJson("/api/v1/orders/{$order->id}/delivery/complete", ['lock_version' => 1])
            ->assertOk();
    }

    public function test_clerk_can_add_and_change_the_address_until_the_courier_leaves(): void
    {
        $clerk = $this->userWithRole(RoleCode::OrderClerk);
        $order = Order::factory()->create(['order_status' => 'READY']);
        $url = "/api/v1/orders/{$order->id}/delivery";

        $this->actingAs($clerk)
            ->putJson($url, ['lock_version' => 0, 'address' => 'Kos Putri 1', 'recipient_contact' => '0811'])
            ->assertOk();
        $this->actingAs($clerk)
            ->putJson($url, ['lock_version' => 1, 'address' => 'Kos Putri 2', 'recipient_contact' => '0811'])
            ->assertOk()
            ->assertJsonPath('data.delivery.address', 'Kos Putri 2');
        $this->assertSame(1, OrderDelivery::query()->count());

        $order->delivery()->update(['delivery_status' => 'IN_TRANSIT']);

        $this->actingAs($clerk)
            ->putJson($url, ['lock_version' => 2, 'address' => 'Kos Putri 3', 'recipient_contact' => '0811'])
            ->assertConflict();
        $this->actingAs($clerk)
            ->putJson($url, ['lock_version' => 2, 'address' => '', 'recipient_contact' => ''])
            ->assertUnprocessable();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function readyOrderWithDelivery(array $attributes = []): Order
    {
        $order = Order::factory()->create(['order_status' => 'READY', ...$attributes]);
        OrderDelivery::factory()->create([
            'order_id' => $order->id,
            'address' => 'Jl. Sukabirus No. 10',
            'recipient_contact' => '081234567890',
        ]);

        return $order;
    }

    private function userWithRole(RoleCode $roleCode): User
    {
        $user = User::factory()->create();
        $role = Role::query()->firstOrCreate(['code' => $roleCode], ['name' => $roleCode->value]);
        $user->roles()->attach($role);

        return $user;
    }
}
