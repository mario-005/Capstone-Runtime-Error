<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\DeliveryController;
use App\Http\Controllers\Api\V1\ExpenseController;
use App\Http\Controllers\Api\V1\IngredientController;
use App\Http\Controllers\Api\V1\InventoryController;
use App\Http\Controllers\Api\V1\MenuController;
use App\Http\Controllers\Api\V1\OrderController;
use App\Http\Controllers\Api\V1\PaymentController;
use App\Http\Controllers\Api\V1\ProductionController;
use App\Http\Controllers\Api\V1\RecipeVersionController;
use App\Http\Controllers\Api\V1\ReportController;
use App\Http\Controllers\Api\V1\UnitController;
use App\Http\Controllers\Api\V1\UnitConversionController;
use App\Http\Controllers\Api\V1\WhatsAppSettingController;
use App\Http\Controllers\Api\V1\WhatsAppWebhookController;
use App\RoleCode;
use Illuminate\Support\Facades\Route;

$authenticatedRoles = implode(',', array_map(
    static fn (RoleCode $role): string => $role->value,
    RoleCode::cases(),
));

Route::prefix('v1')->group(function () use ($authenticatedRoles): void {
    Route::post('integrations/whatsapp/webhook', WhatsAppWebhookController::class)
        ->name('api.v1.integrations.whatsapp.webhook');

    Route::post('/auth/login', [AuthController::class, 'login'])
        ->middleware('throttle:login')
        ->name('api.v1.auth.login');

    Route::middleware(['auth:sanctum', 'role:'.$authenticatedRoles])->group(function (): void {
        Route::post('/auth/logout', [AuthController::class, 'logout'])
            ->name('api.v1.auth.logout');
        Route::get('/me', [AuthController::class, 'me'])
            ->name('api.v1.me');
        Route::apiResource('menus', MenuController::class)->only(['index', 'store', 'show', 'update']);
        Route::apiResource('units', UnitController::class)->only(['index', 'store', 'show', 'update']);
        Route::apiResource('ingredients', IngredientController::class)->only(['index', 'store', 'show', 'update', 'destroy']);
        Route::apiResource('unit-conversions', UnitConversionController::class)->only(['index', 'store', 'show', 'update']);

        Route::get('menus/{menu}/recipe-versions', [RecipeVersionController::class, 'index'])
            ->name('menus.recipe-versions.index');
        Route::post('menus/{menu}/recipe-versions', [RecipeVersionController::class, 'store'])
            ->name('menus.recipe-versions.store');
        Route::get('menus/{menu}/recipe-versions/{recipeVersion}', [RecipeVersionController::class, 'show'])
            ->name('menus.recipe-versions.show');
        Route::post('menus/{menu}/recipe-versions/{recipeVersion}/activate', [RecipeVersionController::class, 'activate'])
            ->name('menus.recipe-versions.activate');

        Route::apiResource('orders', OrderController::class)->only(['index', 'store', 'show', 'update']);
        Route::post('orders/{order}/confirm', [OrderController::class, 'confirm'])
            ->name('orders.confirm');
        Route::post('orders/{order}/cancel', [OrderController::class, 'cancel'])
            ->name('orders.cancel');

        Route::get('kitchen/queue', [ProductionController::class, 'queue'])
            ->name('kitchen.queue');
        Route::post('orders/{order}/production/start', [ProductionController::class, 'start'])
            ->name('orders.production.start');
        Route::post('orders/{order}/production/usage', [ProductionController::class, 'usage'])
            ->name('orders.production.usage');
        Route::post('orders/{order}/production/fulfillments', [ProductionController::class, 'fulfillment'])
            ->name('orders.production.fulfillments');
        Route::post('orders/{order}/production/ready', [ProductionController::class, 'ready'])
            ->name('orders.production.ready');
        Route::post('orders/{order}/hand-over', [ProductionController::class, 'handOver'])
            ->name('orders.hand-over');

        Route::get('deliveries', [DeliveryController::class, 'index'])
            ->name('deliveries.index');
        Route::put('orders/{order}/delivery', [DeliveryController::class, 'save'])
            ->name('orders.delivery.save');
        Route::post('orders/{order}/delivery/start', [DeliveryController::class, 'start'])
            ->name('orders.delivery.start');
        Route::post('orders/{order}/delivery/complete', [DeliveryController::class, 'complete'])
            ->name('orders.delivery.complete');

        Route::post('orders/{order}/payments', [PaymentController::class, 'store'])
            ->name('orders.payments.store');
        Route::apiResource('expenses', ExpenseController::class)->only(['index', 'store', 'update']);

        Route::get('inventory/balances', [InventoryController::class, 'balances'])
            ->name('inventory.balances');
        Route::get('inventory/movements', [InventoryController::class, 'movements'])
            ->name('inventory.movements');
        Route::post('inventory/receipts', [InventoryController::class, 'receipt'])
            ->name('inventory.receipts');
        Route::post('inventory/waste', [InventoryController::class, 'waste'])
            ->name('inventory.waste');
        Route::post('inventory/adjustments', [InventoryController::class, 'adjustment'])
            ->name('inventory.adjustments');

        Route::get('audit-logs', [InventoryController::class, 'auditLogs'])
            ->name('audit-logs.index');

        Route::get('settings/whatsapp', [WhatsAppSettingController::class, 'show'])
            ->name('settings.whatsapp.show');
        Route::put('settings/whatsapp', [WhatsAppSettingController::class, 'update'])
            ->name('settings.whatsapp.update');

        Route::get('reports/operations', [ReportController::class, 'operations'])
            ->name('reports.operations');
        Route::get('reports/cash-flow', [ReportController::class, 'cashFlow'])
            ->name('reports.cash-flow');
    });
});
