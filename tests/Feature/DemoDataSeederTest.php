<?php

namespace Tests\Feature;

use App\Models\Ingredient;
use App\Models\Order;
use App\Models\OrderRequirement;
use App\Models\StockMovement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoDataSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_empty_database_is_seeded_completely_with_enough_stock_for_every_sample_order(): void
    {
        $this->seed();

        $this->assertSame(5, Order::query()->count());
        $this->assertSame(0, Order::query()->where('order_status', 'DRAFT')->count());
        $this->assertSame(0, OrderRequirement::query()->where('shortage_quantity', '>', 0)->count());
        $this->assertSame(1, StockMovement::query()->where('movement_type', 'WASTE')->count());

        $chicken = Ingredient::query()->where('code', 'AYM-002')->firstOrFail();
        $this->assertEquals(50, (float) $chicken->physical_quantity);
        $this->assertEquals(43, (float) $chicken->allocated_quantity);
    }
}
