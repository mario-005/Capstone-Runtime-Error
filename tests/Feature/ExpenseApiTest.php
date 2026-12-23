<?php

namespace Tests\Feature;

use App\Models\Expense;
use App\Models\Payment;
use App\Models\Role;
use App\Models\User;
use App\RoleCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ExpenseApiTest extends TestCase
{
    use RefreshDatabase;

    private const array EXPENSE = [
        'expense_date' => '2026-12-20',
        'category' => 'INGREDIENT',
        'amount' => 75000,
        'description' => 'Belanja telur',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-12-24 10:00', 'Asia/Jakarta'));
    }

    public function test_corrected_expense_keeps_the_new_value_and_a_traceable_history(): void
    {
        $owner = $this->userWithRole(RoleCode::OwnerAdmin);

        $id = $this->actingAs($owner)
            ->postJson('/api/v1/expenses', self::EXPENSE, ['Idempotency-Key' => 'k1'])
            ->assertCreated()
            ->json('data.id');

        $this->actingAs($owner)
            ->putJson("/api/v1/expenses/{$id}", [...self::EXPENSE, 'amount' => 57000, 'reason' => 'Salah ketik', 'lock_version' => 0])
            ->assertOk()
            ->assertJsonPath('data.amount', 57000);

        $this->actingAs($owner)->getJson('/api/v1/expenses?from=2026-12-01&to=2026-12-31')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.amount', 57000)
            ->assertJsonPath('data.0.corrections.0.before.amount', 75000)
            ->assertJsonPath('data.0.corrections.0.after.amount', 57000)
            ->assertJsonPath('data.0.corrections.0.after.reason', 'Salah ketik')
            ->assertJsonPath('data.0.corrections.0.corrected_by_name', $owner->name);

        $this->actingAs($owner)
            ->putJson("/api/v1/expenses/{$id}", [...self::EXPENSE, 'reason' => 'Data lama', 'lock_version' => 0])
            ->assertConflict();
    }

    public function test_pressing_save_twice_records_one_expense(): void
    {
        $owner = $this->userWithRole(RoleCode::OwnerAdmin);

        $this->actingAs($owner)->postJson('/api/v1/expenses', self::EXPENSE, ['Idempotency-Key' => 'k1'])->assertCreated();
        $this->actingAs($owner)->postJson('/api/v1/expenses', self::EXPENSE, ['Idempotency-Key' => 'k1'])->assertCreated();
        $this->assertSame(1, Expense::query()->count());

        $this->actingAs($owner)
            ->postJson('/api/v1/expenses', [...self::EXPENSE, 'amount' => 1], ['Idempotency-Key' => 'k1'])
            ->assertConflict();
        $this->assertSame(75000.0, Expense::query()->sole()->amount);
    }

    public function test_invalid_expense_is_rejected(): void
    {
        $this->actingAs($this->userWithRole(RoleCode::OwnerAdmin))
            ->postJson('/api/v1/expenses', [
                'expense_date' => '2026-12-25',
                'category' => 'LAIN',
                'amount' => 0,
                'description' => '',
            ], ['Idempotency-Key' => 'k1'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['expense_date', 'category', 'amount', 'description']);
    }

    public function test_cash_flow_matches_source_transactions_and_uses_the_local_business_day(): void
    {
        $owner = $this->userWithRole(RoleCode::OwnerAdmin);
        $payments = [
            ['2026-12-19 23:59', 1000, 'CASH'],
            ['2026-12-20 00:00', 50000, 'CASH'],
            ['2026-12-20 12:00', 100000, 'QRIS'],
            ['2026-12-21 23:59', 25000, 'CASH'],
            ['2026-12-22 00:00', 2000, 'CASH'],
        ];
        foreach ($payments as [$time, $amount, $method]) {
            Payment::factory()->create([
                'paid_at' => Carbon::parse($time, 'Asia/Jakarta')->utc(),
                'amount' => $amount,
                'payment_method' => $method,
            ]);
        }
        Expense::factory()->create(['expense_date' => '2026-12-19', 'amount' => 3000]);
        Expense::factory()->create(['expense_date' => '2026-12-20', 'amount' => 75000]);
        Expense::factory()->create(['expense_date' => '2026-12-21', 'amount' => 20000, 'category' => 'VEHICLE']);

        $this->actingAs($owner)->getJson('/api/v1/reports/cash-flow?from=2026-12-20&to=2026-12-21')
            ->assertOk()
            ->assertExactJson([
                'period' => ['from' => '2026-12-20', 'to' => '2026-12-21'],
                'income' => ['total' => 175000, 'by_method' => ['CASH' => 75000, 'QRIS' => 100000]],
                'expense' => ['total' => 95000, 'by_category' => ['INGREDIENT' => 75000, 'VEHICLE' => 20000]],
                'net' => 80000,
            ]);

        $this->actingAs($owner)->getJson('/api/v1/reports/cash-flow?from=2026-12-21&to=2026-12-20')->assertUnprocessable();
    }

    public function test_only_the_owner_can_access_expenses_and_cash_flow(): void
    {
        foreach ([RoleCode::OrderClerk, RoleCode::Delivery] as $role) {
            $user = $this->userWithRole($role);
            $this->actingAs($user)->postJson('/api/v1/expenses', self::EXPENSE, ['Idempotency-Key' => 'k1'])->assertForbidden();
            $this->actingAs($user)->getJson('/api/v1/expenses?from=2026-12-01&to=2026-12-31')->assertForbidden();
            $this->actingAs($user)->getJson('/api/v1/reports/cash-flow?from=2026-12-01&to=2026-12-31')->assertForbidden();
        }
    }

    private function userWithRole(RoleCode $roleCode): User
    {
        $user = User::factory()->create();
        $role = Role::query()->firstOrCreate(['code' => $roleCode], ['name' => $roleCode->value]);
        $user->roles()->attach($role);

        return $user;
    }
}
