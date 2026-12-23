<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Role;
use App\Models\User;
use App\RoleCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class PaymentApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_partial_payment_leaves_the_right_balance_and_keeps_the_order_status(): void
    {
        $clerk = $this->userWithRole(RoleCode::OrderClerk);
        $order = $this->orderWorth150000();

        $this->pay($clerk, $order, 50000, 'CASH', 'bayar-1')->assertCreated();

        $this->actingAs($clerk)->getJson("/api/v1/orders/{$order->id}")
            ->assertOk()
            ->assertJsonPath('data.order_status', 'IN_PREPARATION')
            ->assertJsonPath('data.lock_version', 0)
            ->assertJsonPath('data.payment_status', 'PARTIAL')
            ->assertJsonPath('data.billing', ['total_amount' => 150000, 'paid_amount' => 50000, 'remaining_amount' => 100000]);

        $this->pay($clerk, $order, 100000, 'QRIS', 'bayar-2')->assertCreated();

        $this->assertSame('PAID', $order->refresh()->payment_status);
        $this->assertSame(0.0, $order->remainingAmount());
        $this->pay($clerk, $order, 1, 'CASH', 'bayar-3')->assertConflict();
    }

    public function test_payment_above_the_balance_is_rejected(): void
    {
        $clerk = $this->userWithRole(RoleCode::OrderClerk);
        $order = $this->orderWorth150000();

        $this->pay($clerk, $order, 150001, 'CASH', 'lebih')
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Nominal melebihi sisa tagihan Rp150.000.');
        $this->pay($clerk, $order, 0, 'CASH', 'nol')->assertUnprocessable();
        $this->pay($clerk, $order, 1000, 'KARTU', 'metode')->assertUnprocessable();

        $this->assertSame(0, Payment::query()->count());
        $this->assertSame('UNPAID', $order->refresh()->payment_status);
    }

    public function test_pressing_save_twice_records_one_payment(): void
    {
        $clerk = $this->userWithRole(RoleCode::OrderClerk);
        $order = $this->orderWorth150000();

        $first = $this->pay($clerk, $order, 50000, 'CASH', 'sama')->assertCreated()->json('data.id');
        $second = $this->pay($clerk, $order, 50000, 'CASH', 'sama')->assertCreated()->json('data.id');

        $this->assertSame($first, $second);
        $this->assertSame(1, Payment::query()->count());
        $this->pay($clerk, $order, 60000, 'CASH', 'sama')->assertConflict();
        $this->actingAs($clerk)
            ->postJson("/api/v1/orders/{$order->id}/payments", ['amount' => 1000, 'payment_method' => 'CASH'])
            ->assertBadRequest();
    }

    public function test_cancelled_unpriced_and_already_paid_orders_cannot_be_paid(): void
    {
        $clerk = $this->userWithRole(RoleCode::OrderClerk);

        $this->pay($clerk, $this->orderWorth150000(['order_status' => 'CANCELLED']), 1000, 'CASH', 'a')->assertConflict();
        $this->pay($clerk, $this->orderWorth150000(['payment_status' => 'PAID']), 1000, 'CASH', 'b')->assertConflict();

        $unpriced = Order::factory()->create();
        OrderItem::factory()->create(['order_id' => $unpriced->id, 'unit_price' => null]);
        $this->pay($clerk, $unpriced, 1000, 'CASH', 'c')->assertUnprocessable();
    }

    public function test_kitchen_and_courier_cannot_record_payments(): void
    {
        $order = $this->orderWorth150000();

        $this->pay($this->userWithRole(RoleCode::Kitchen), $order, 1000, 'CASH', 'a')->assertForbidden();
        $this->pay($this->userWithRole(RoleCode::Delivery), $order, 1000, 'CASH', 'b')->assertForbidden();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function orderWorth150000(array $attributes = []): Order
    {
        $order = Order::factory()->create(['order_status' => 'IN_PREPARATION', ...$attributes]);
        OrderItem::factory()->create(['order_id' => $order->id, 'quantity' => 6, 'unit_price' => 25000]);

        return $order;
    }

    private function pay(User $user, Order $order, int $amount, string $method, string $key): TestResponse
    {
        return $this->actingAs($user)->postJson(
            "/api/v1/orders/{$order->id}/payments",
            ['amount' => $amount, 'payment_method' => $method],
            ['Idempotency-Key' => $key],
        );
    }

    private function userWithRole(RoleCode $roleCode): User
    {
        $user = User::factory()->create();
        $role = Role::query()->firstOrCreate(['code' => $roleCode], ['name' => $roleCode->value]);
        $user->roles()->attach($role);

        return $user;
    }
}
