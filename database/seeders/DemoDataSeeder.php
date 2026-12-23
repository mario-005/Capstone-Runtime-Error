<?php

namespace Database\Seeders;

use App\Models\Ingredient;
use App\Models\Menu;
use App\Models\RecipeItem;
use App\Models\RecipeVersion;
use App\Models\Role;
use App\Models\StockMovement;
use App\Models\Unit;
use App\Models\UnitConversion;
use App\Models\User;
use App\RoleCode;
use App\Services\OrderService;
use App\Services\ProductionService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(DeliveryUserSeeder::class);

        // 1. Create standard users
        $adminRole = Role::query()->where('code', RoleCode::OwnerAdmin->value)->firstOrFail();
        $clerkRole = Role::query()->where('code', RoleCode::OrderClerk->value)->firstOrFail();
        $kitchenRole = Role::query()->where('code', RoleCode::Kitchen->value)->firstOrFail();
        $inventoryRole = Role::query()->where('code', RoleCode::Inventory->value)->firstOrFail();

        $admin = User::query()->updateOrCreate(
            ['email' => 'admin@silihasih.com'],
            [
                'name' => 'Bang Ajiz',
                'password_hash' => Hash::make('password'),
                'active' => true,
            ]
        );
        $admin->roles()->sync([$adminRole->id]);

        $clerk = User::query()->updateOrCreate(
            ['email' => 'kasir@silihasih.com'],
            [
                'name' => 'Teh Indah',
                'password_hash' => Hash::make('password'),
                'active' => true,
            ]
        );
        $clerk->roles()->sync([$clerkRole->id]);

        $kitchen = User::query()->updateOrCreate(
            ['email' => 'dapur@silihasih.com'],
            [
                'name' => 'Mama Alek',
                'password_hash' => Hash::make('password'),
                'active' => true,
            ]
        );
        $kitchen->roles()->sync([$kitchenRole->id]);

        $inventory = User::query()->updateOrCreate(
            ['email' => 'gudang@silihasih.com'],
            [
                'name' => 'Mama Alek',
                'password_hash' => Hash::make('password'),
                'active' => true,
            ]
        );
        $inventory->roles()->sync([$inventoryRole->id]);

        $testUser = User::query()->updateOrCreate(
            ['email' => 'test@example.com'],
            [
                'name' => 'Test User',
                'password_hash' => Hash::make('password'),
                'active' => true,
            ]
        );
        $testUser->roles()->sync([$adminRole->id]);

        // 2. Units of measurement
        $kg = Unit::query()->updateOrCreate(['code' => 'kg'], ['name' => 'Kilogram', 'dimension' => 'MASS', 'decimal_places' => 3, 'active' => true]);
        $gr = Unit::query()->updateOrCreate(['code' => 'gr'], ['name' => 'Gram', 'dimension' => 'MASS', 'decimal_places' => 2, 'active' => true]);
        $liter = Unit::query()->updateOrCreate(['code' => 'liter'], ['name' => 'Liter', 'dimension' => 'VOLUME', 'decimal_places' => 3, 'active' => true]);
        $ml = Unit::query()->updateOrCreate(['code' => 'ml'], ['name' => 'Mililiter', 'dimension' => 'VOLUME', 'decimal_places' => 2, 'active' => true]);
        $porsi = Unit::query()->updateOrCreate(['code' => 'porsi'], ['name' => 'Porsi', 'dimension' => 'COUNT', 'decimal_places' => 0, 'active' => true]);
        $butir = Unit::query()->updateOrCreate(['code' => 'butir'], ['name' => 'Butir', 'dimension' => 'COUNT', 'decimal_places' => 0, 'active' => true]);

        // 3. Conversions
        UnitConversion::query()->updateOrCreate(
            ['from_unit_id' => $kg->id, 'to_unit_id' => $gr->id, 'ingredient_id' => null],
            ['factor' => 1000.0, 'source_note' => 'Standar metrik massa', 'verified_by' => $admin->id, 'verified_at' => now(), 'active' => true]
        );
        UnitConversion::query()->updateOrCreate(
            ['from_unit_id' => $gr->id, 'to_unit_id' => $kg->id, 'ingredient_id' => null],
            ['factor' => 0.001, 'source_note' => 'Standar metrik massa', 'verified_by' => $admin->id, 'verified_at' => now(), 'active' => true]
        );
        UnitConversion::query()->updateOrCreate(
            ['from_unit_id' => $liter->id, 'to_unit_id' => $ml->id, 'ingredient_id' => null],
            ['factor' => 1000.0, 'source_note' => 'Standar metrik volume', 'verified_by' => $admin->id, 'verified_at' => now(), 'active' => true]
        );
        UnitConversion::query()->updateOrCreate(
            ['from_unit_id' => $ml->id, 'to_unit_id' => $liter->id, 'ingredient_id' => null],
            ['factor' => 0.001, 'source_note' => 'Standar metrik volume', 'verified_by' => $admin->id, 'verified_at' => now(), 'active' => true]
        );

        // 4. Ingredients
        $ingredientsData = [
            ['code' => 'BRS-001', 'name' => 'Beras Premium', 'base_unit_id' => $kg->id, 'purchase_unit_id' => $kg->id, 'physical_quantity' => 85.0],
            ['code' => 'AYM-002', 'name' => 'Daging Ayam Segar', 'base_unit_id' => $kg->id, 'purchase_unit_id' => $kg->id, 'physical_quantity' => 50.0],
            ['code' => 'MNY-003', 'name' => 'Minyak Goreng', 'base_unit_id' => $liter->id, 'purchase_unit_id' => $liter->id, 'physical_quantity' => 35.0],
            ['code' => 'SAP-004', 'name' => 'Daging Sapi Has', 'base_unit_id' => $kg->id, 'purchase_unit_id' => $kg->id, 'physical_quantity' => 18.0],
            ['code' => 'STN-005', 'name' => 'Santan Kental', 'base_unit_id' => $liter->id, 'purchase_unit_id' => $liter->id, 'physical_quantity' => 6.0],
            ['code' => 'TLR-006', 'name' => 'Telur Ayam', 'base_unit_id' => $butir->id, 'purchase_unit_id' => $butir->id, 'physical_quantity' => 150.0],
            ['code' => 'BMB-007', 'name' => 'Bumbu Putih / Rempah', 'base_unit_id' => $gr->id, 'purchase_unit_id' => $kg->id, 'physical_quantity' => 8000.0],
            ['code' => 'GUL-008', 'name' => 'Gula Pasir', 'base_unit_id' => $kg->id, 'purchase_unit_id' => $kg->id, 'physical_quantity' => 20.0],
            ['code' => 'TEH-009', 'name' => 'Teh Melati Tubruk', 'base_unit_id' => $gr->id, 'purchase_unit_id' => $kg->id, 'physical_quantity' => 3500.0],
            ['code' => 'JRK-010', 'name' => 'Jeruk Segar', 'base_unit_id' => $kg->id, 'purchase_unit_id' => $kg->id, 'physical_quantity' => 15.0],
        ];

        $ingredientModels = [];
        foreach ($ingredientsData as $ing) {
            $model = Ingredient::query()->updateOrCreate(
                ['code' => $ing['code']],
                [
                    'name' => $ing['name'],
                    'base_unit_id' => $ing['base_unit_id'],
                    'purchase_unit_id' => $ing['purchase_unit_id'],
                    'purchase_pack_quantity' => 1.0,
                    'physical_quantity' => $ing['physical_quantity'],
                    'allocated_quantity' => 0.0,
                    'active' => true,
                ]
            );

            // Record initial movement if none exists
            if (! StockMovement::query()->where('ingredient_id', $model->id)->exists()) {
                StockMovement::query()->create([
                    'ingredient_id' => $model->id,
                    'movement_type' => 'RECEIPT',
                    'direction' => 'IN',
                    'source_quantity' => $ing['physical_quantity'],
                    'source_unit_id' => $model->base_unit_id,
                    'conversion_factor' => 1.0,
                    'quantity' => $ing['physical_quantity'],
                    'created_by' => $admin->id,
                    'reference_number' => 'INIT-STOCK',
                    'reason' => 'Saldo awal stok operasional Silih Asih',
                    'created_at' => now()->subDays(5),
                ]);
            }

            $ingredientModels[$ing['code']] = $model;
        }

        // 5. Menus and Active Recipe Versions
        $menusData = [
            [
                'code' => 'MNU-AYM-01',
                'name' => 'Nasi Ayam Bakar',
                'price' => 28000,
                'items' => [
                    ['code' => 'AYM-002', 'qty' => 0.25, 'unit' => $kg->id],
                    ['code' => 'BRS-001', 'qty' => 0.15, 'unit' => $kg->id],
                    ['code' => 'MNY-003', 'qty' => 0.02, 'unit' => $liter->id],
                    ['code' => 'BMB-007', 'qty' => 30.0, 'unit' => $gr->id],
                ],
            ],
            [
                'code' => 'MNU-NAS-02',
                'name' => 'Nasi Goreng Spesial',
                'price' => 25000,
                'items' => [
                    ['code' => 'BRS-001', 'qty' => 0.15, 'unit' => $kg->id],
                    ['code' => 'TLR-006', 'qty' => 1.0, 'unit' => $butir->id],
                    ['code' => 'MNY-003', 'qty' => 0.02, 'unit' => $liter->id],
                    ['code' => 'BMB-007', 'qty' => 20.0, 'unit' => $gr->id],
                ],
            ],
            [
                'code' => 'MNU-SOT-03',
                'name' => 'Soto Bandung Kuah Bening',
                'price' => 30000,
                'items' => [
                    ['code' => 'SAP-004', 'qty' => 0.15, 'unit' => $kg->id],
                    ['code' => 'MNY-003', 'qty' => 0.01, 'unit' => $liter->id],
                    ['code' => 'BMB-007', 'qty' => 25.0, 'unit' => $gr->id],
                ],
            ],
            [
                'code' => 'MNU-KTG-01',
                'name' => 'Paket Nasi Kotak Ayam Bakar',
                'price' => 35000,
                'items' => [
                    ['code' => 'AYM-002', 'qty' => 0.25, 'unit' => $kg->id],
                    ['code' => 'BRS-001', 'qty' => 0.20, 'unit' => $kg->id],
                    ['code' => 'MNY-003', 'qty' => 0.03, 'unit' => $liter->id],
                    ['code' => 'BMB-007', 'qty' => 35.0, 'unit' => $gr->id],
                ],
            ],
            [
                'code' => 'MNU-TEH-01',
                'name' => 'Es Teh Manis Melati',
                'price' => 5000,
                'items' => [
                    ['code' => 'TEH-009', 'qty' => 10.0, 'unit' => $gr->id],
                    ['code' => 'GUL-008', 'qty' => 0.02, 'unit' => $kg->id],
                ],
            ],
            [
                'code' => 'MNU-JRK-02',
                'name' => 'Es Jeruk Segar',
                'price' => 7000,
                'items' => [
                    ['code' => 'JRK-010', 'qty' => 0.15, 'unit' => $kg->id],
                    ['code' => 'GUL-008', 'qty' => 0.02, 'unit' => $kg->id],
                ],
            ],
        ];

        $menuModels = [];
        foreach ($menusData as $m) {
            $menu = Menu::query()->updateOrCreate(
                ['code' => $m['code']],
                ['name' => $m['name'], 'price' => $m['price'], 'active' => true]
            );

            // Active recipe version
            $recipeVersion = RecipeVersion::query()->where('menu_id', $menu->id)->where('active', true)->first();
            if (! $recipeVersion) {
                $recipeVersion = RecipeVersion::query()->create([
                    'menu_id' => $menu->id,
                    'version_no' => 1,
                    'recipe_type' => 'PER_PORTION',
                    'yield_quantity' => 1.0,
                    'yield_unit_id' => $porsi->id,
                    'active' => true,
                    'created_by' => $admin->id,
                    'created_at' => now()->subDays(10),
                ]);

                foreach ($m['items'] as $it) {
                    RecipeItem::query()->create([
                        'recipe_version_id' => $recipeVersion->id,
                        'ingredient_id' => $ingredientModels[$it['code']]->id,
                        'quantity' => $it['qty'],
                        'unit_id' => $it['unit'],
                    ]);
                }
            }

            $menuModels[$m['code']] = $menu;
        }

        // 6. Sample Live Orders for Dashboard
        $orderService = app(OrderService::class);
        $productionService = app(ProductionService::class);

        // Order 1: Waiting / Confirmed (in kitchen queue)
        $order1 = $orderService->createDraftOrder($admin, [
            'order_type' => 'DIRECT',
            'customer_name' => 'Meja 04 - Rian',
            'target_at' => now()->addMinutes(20)->toISOString(),
            'payment_status' => 'PAID',
            'notes' => 'Ayam bakar tidak terlalu manis, es teh manis es sedang',
            'items' => [
                ['menu_id' => $menuModels['MNU-AYM-01']->id, 'quantity' => 2, 'unit_price' => 28000],
                ['menu_id' => $menuModels['MNU-TEH-01']->id, 'quantity' => 1, 'unit_price' => 5000],
            ],
        ]);
        $order1 = $orderService->confirmOrder($order1, $admin, $order1->lock_version);

        // Order 2: In Preparation / Cooking (in kitchen queue)
        $order2 = $orderService->createDraftOrder($admin, [
            'order_type' => 'DIRECT',
            'customer_name' => 'Meja 02 - Siska',
            'target_at' => now()->addMinutes(15)->toISOString(),
            'payment_status' => 'PAID',
            'notes' => 'Soto Bandung kuah panas, daun bawang dipisah',
            'items' => [
                ['menu_id' => $menuModels['MNU-SOT-03']->id, 'quantity' => 1, 'unit_price' => 30000],
                ['menu_id' => $menuModels['MNU-JRK-02']->id, 'quantity' => 1, 'unit_price' => 7000],
            ],
        ]);
        $order2 = $orderService->confirmOrder($order2, $admin, $order2->lock_version);
        $productionService->startProduction($order2, $kitchen, $order2->lock_version);

        // Order 3: Ready for pickup / serve
        $order3 = $orderService->createDraftOrder($admin, [
            'order_type' => 'DIRECT',
            'customer_name' => 'Takeaway - Dika',
            'target_at' => now()->subMinutes(5)->toISOString(),
            'payment_status' => 'PAID',
            'notes' => 'Bungkus terpisah dengan kerupuk',
            'items' => [
                ['menu_id' => $menuModels['MNU-NAS-02']->id, 'quantity' => 3, 'unit_price' => 25000],
            ],
        ]);
        $order3 = $orderService->confirmOrder($order3, $admin, $order3->lock_version);
        $productionService->startProduction($order3, $kitchen, $order3->lock_version);
        foreach ($order3->refresh()->items as $item) {
            $productionService->recordFulfillment(
                $order3->refresh(),
                $kitchen,
                ['order_item_id' => $item->id, 'quantity' => $item->quantity],
                $order3->refresh()->lock_version
            );
        }
        $productionService->markReady($order3->refresh(), $kitchen, $order3->refresh()->lock_version);

        // Order 4: Catering order for today
        $order4 = $orderService->createDraftOrder($admin, [
            'order_type' => 'CATERING',
            'customer_name' => 'Himpunan Mahasiswa Teknik UI (Ibu Siska)',
            'target_at' => now()->addHours(2)->toISOString(),
            'payment_status' => 'PARTIAL',
            'notes' => 'Pengantaran ke Aula Lantai 3, sertakan sendok dan tisu',
            'items' => [
                ['menu_id' => $menuModels['MNU-KTG-01']->id, 'quantity' => 50, 'unit_price' => 35000],
            ],
        ]);
        $orderService->confirmOrder($order4, $admin, $order4->lock_version, allowShortage: true);

        // Order 5: Catering order for upcoming event
        $order5 = $orderService->createDraftOrder($admin, [
            'order_type' => 'CATERING',
            'customer_name' => 'Dies Natalis Fakultas Ekonomi (Bpk. Mulyadi)',
            'target_at' => now()->addDays(2)->toISOString(),
            'payment_status' => 'PARTIAL',
            'notes' => 'Acara siang jam 11:30',
            'items' => [
                ['menu_id' => $menuModels['MNU-KTG-01']->id, 'quantity' => 120, 'unit_price' => 35000],
            ],
        ]);
        $orderService->confirmOrder($order5, $admin, $order5->lock_version, allowShortage: true);

        // 7. Record some sample waste and usage so reports have live graphs
        StockMovement::query()->create([
            'ingredient_id' => $ingredientModels['AYM-002']->id,
            'movement_type' => 'USAGE',
            'direction' => 'OUT',
            'source_quantity' => 12.5,
            'source_unit_id' => $kg->id,
            'conversion_factor' => 1.0,
            'quantity' => 12.5,
            'created_by' => $kitchen->id,
            'reason' => 'Pemakaian pengerjaan dapur',
            'created_at' => now()->subDay(),
        ]);

        StockMovement::query()->create([
            'ingredient_id' => $ingredientModels['BRS-001']->id,
            'movement_type' => 'USAGE',
            'direction' => 'OUT',
            'source_quantity' => 25.0,
            'source_unit_id' => $kg->id,
            'conversion_factor' => 1.0,
            'quantity' => 25.0,
            'created_by' => $kitchen->id,
            'reason' => 'Pemakaian operasional harian',
            'created_at' => now()->subDay(),
        ]);

        StockMovement::query()->create([
            'ingredient_id' => $ingredientModels['AYM-002']->id,
            'movement_type' => 'WASTE',
            'direction' => 'OUT',
            'source_quantity' => 1.2,
            'source_unit_id' => $kg->id,
            'conversion_factor' => 1.0,
            'quantity' => 1.2,
            'created_by' => $inventory->id,
            'reason' => 'Bagian lemak & tulang berlebih saat trimming',
            'created_at' => now()->subDays(2),
        ]);
    }
}
