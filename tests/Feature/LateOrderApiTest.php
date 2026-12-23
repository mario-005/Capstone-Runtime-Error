<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Role;
use App\Models\User;
use App\RoleCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class LateOrderApiTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{0: string, 1: string, 2: ?string, 3: bool}>
     */
    public static function orders(): array
    {
        return [
            'diserahkan setelah target' => ['HANDED_OVER', '10:00', '10:01', true],
            'diserahkan tepat pada target' => ['HANDED_OVER', '10:00', '10:00', false],
            'diserahkan sebelum target' => ['HANDED_OVER', '10:00', '09:50', false],
            'masih dimasak dan lewat target' => ['IN_PREPARATION', '11:59', null, true],
            'siap tetapi belum diserahkan' => ['READY', '11:59', null, true],
            'menunggu dan belum lewat target' => ['CONFIRMED', '12:30', null, false],
            'draf tidak dihitung' => ['DRAFT', '10:00', null, false],
            'batal tidak dihitung' => ['CANCELLED', '10:00', null, false],
        ];
    }

    #[DataProvider('orders')]
    public function test_order_is_marked_late_when_hand_over_passes_the_target(string $status, string $target, ?string $handedOver, bool $isLate): void
    {
        $this->travelTo(Carbon::parse('2026-12-24 12:00'));
        $order = Order::factory()->create([
            'order_status' => $status,
            'target_at' => "2026-12-24 {$target}",
            'handed_over_at' => $handedOver ? "2026-12-24 {$handedOver}" : null,
        ]);
        $owner = $this->owner();

        $this->actingAs($owner)->getJson("/api/v1/orders/{$order->id}")->assertOk()->assertJsonPath('data.is_late', $isLate);
        $this->actingAs($owner)->getJson('/api/v1/reports/operations')
            ->assertOk()
            ->assertJsonPath('kpi.late_orders', $isLate ? 1 : 0)
            ->assertJsonPath('kpi.on_time_orders', $status === 'HANDED_OVER' && ! $isLate ? 1 : 0);
    }

    private function owner(): User
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::factory()->create(['code' => RoleCode::OwnerAdmin, 'name' => 'Owner']));

        return $user;
    }
}
