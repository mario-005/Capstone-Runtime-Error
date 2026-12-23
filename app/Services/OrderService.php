<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Ingredient;
use App\Models\MaterialAllocation;
use App\Models\Menu;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderRequirement;
use App\Models\OrderStatusHistory;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

class OrderService
{
    public function __construct(
        public ConversionService $conversionService,
    ) {}

    /**
     * @param  array{
     *     order_type: string,
     *     customer_name?: ?string,
     *     target_at: string,
     *     payment_status?: ?string,
     *     notes?: ?string,
     *     delivery?: ?array{address: string, recipient_contact: string},
     *     items: array<int, array{menu_id: string, quantity: numeric, unit_price?: ?numeric, notes?: ?string}>
     * }  $data
     */
    public function createDraftOrder(User $actor, array $data): Order
    {
        return DB::transaction(function () use ($actor, $data): Order {
            $orderNumber = 'ORD-'.now()->format('ymd').'-'.strtoupper(Str::random(5));

            /** @var Order $order */
            $order = Order::query()->create([
                'order_number' => $orderNumber,
                'order_type' => $data['order_type'],
                'customer_name' => $data['customer_name'] ?? null,
                'target_at' => $data['target_at'],
                'order_status' => 'DRAFT',
                'payment_status' => $data['payment_status'] ?? 'UNPAID',
                'notes' => $data['notes'] ?? null,
                'created_by' => $actor->id,
                'lock_version' => 0,
            ]);

            if (isset($data['delivery'])) {
                $order->delivery()->create([
                    'address' => $data['delivery']['address'],
                    'recipient_contact' => $data['delivery']['recipient_contact'],
                ]);
            }

            $this->ensureStockIsSufficient($this->addItems($order, $data['items']), 'dibuat');

            OrderStatusHistory::query()->create([
                'order_id' => $order->id,
                'from_status' => null,
                'to_status' => 'DRAFT',
                'changed_by' => $actor->id,
                'changed_at' => now(),
                'reason' => 'Pembuatan draf pesanan',
            ]);

            return $order->load(['items.requirements.sourceUnit', 'items.requirements.baseUnit', 'items.requirements.ingredient']);
        });
    }

    /**
     * Save the ordered menus and their ingredient requirements, and return the total need per ingredient.
     *
     * @param  array<int, array{menu_id: string, quantity: numeric, unit_price?: ?numeric, notes?: ?string}>  $items
     * @return array<string, array{ingredient: Ingredient, needed: float}>
     */
    private function addItems(Order $order, array $items): array
    {
        $neededByIngredient = [];

        foreach ($items as $itemData) {
            /** @var Menu $menu */
            $menu = Menu::query()->with('activeRecipeVersion.items.ingredient.baseUnit', 'activeRecipeVersion.yieldUnit')->findOrFail($itemData['menu_id']);
            $recipeVersion = $menu->activeRecipeVersion;

            if (! $recipeVersion) {
                throw ValidationException::withMessages([
                    'items' => ["Menu '{$menu->name}' belum memiliki resep aktif."],
                ]);
            }

            /** @var OrderItem $orderItem */
            $orderItem = OrderItem::query()->create([
                'order_id' => $order->id,
                'menu_id' => $menu->id,
                'menu_name_snapshot' => $menu->name,
                'quantity' => $itemData['quantity'],
                'fulfilled_quantity' => 0,
                'notes' => $itemData['notes'] ?? null,
                'unit_price' => $itemData['unit_price'] ?? $menu->price,
            ]);

            foreach ($recipeVersion->items as $recipeItem) {
                $ingredient = $recipeItem->ingredient;
                $itemQty = (float) $itemData['quantity'];
                $yieldQty = (float) $recipeVersion->yield_quantity;

                if ($recipeVersion->recipe_type === 'PER_PORTION') {
                    $factor = $itemQty / $yieldQty;
                    $sourceQty = (float) $recipeItem->quantity * $factor;
                } else {
                    $batches = ceil($itemQty / $yieldQty);
                    $sourceQty = (float) $recipeItem->quantity * $batches;
                }

                $conversionFactor = $this->conversionService->getConversionFactor(
                    $recipeItem->unit_id,
                    $ingredient->base_unit_id,
                    $ingredient->id,
                );

                if ($conversionFactor === null) {
                    throw ValidationException::withMessages([
                        'items' => ["Konversi satuan tidak ditemukan untuk bahan '{$ingredient->name}'."],
                    ]);
                }

                $requiredQty = $sourceQty * $conversionFactor;
                $decimalPlaces = $ingredient->baseUnit->decimal_places ?? 3;
                $roundedQty = round($requiredQty, $decimalPlaces);
                if ($roundedQty <= 0 && $requiredQty > 0) {
                    $roundedQty = max($requiredQty, 10 ** -$decimalPlaces);
                }

                $available = max(0, (float) $ingredient->physical_quantity - (float) $ingredient->allocated_quantity);
                $shortage = max(0, $roundedQty - $available);

                OrderRequirement::query()->create([
                    'order_item_id' => $orderItem->id,
                    'ingredient_id' => $ingredient->id,
                    'recipe_version_id' => $recipeVersion->id,
                    'source_quantity' => $sourceQty,
                    'source_unit_id' => $recipeItem->unit_id,
                    'conversion_factor' => $conversionFactor,
                    'required_quantity' => $requiredQty,
                    'rounding_mode' => 'NONE',
                    'rounded_quantity' => $roundedQty,
                    'base_unit_id' => $ingredient->base_unit_id,
                    'shortage_quantity' => $shortage,
                ]);

                $neededByIngredient[$ingredient->id] = [
                    'ingredient' => $ingredient,
                    'needed' => ($neededByIngredient[$ingredient->id]['needed'] ?? 0.0) + $roundedQty,
                ];
            }
        }

        return $neededByIngredient;
    }

    /**
     * Reject the order when any ingredient's available stock cannot cover the total need across all items.
     *
     * @param  array<string, array{ingredient: Ingredient, needed: float}>  $neededByIngredient
     */
    private function ensureStockIsSufficient(array $neededByIngredient, string $action): void
    {
        $shortages = [];

        foreach ($neededByIngredient as $entry) {
            $ingredient = $entry['ingredient'];
            $available = max(0, (float) $ingredient->physical_quantity - (float) $ingredient->allocated_quantity);

            if ($available < $entry['needed']) {
                $unitCode = $ingredient->baseUnit?->code;
                $suffix = $unitCode ? " {$unitCode}" : '';
                $shortages[] = "'{$ingredient->name}' (tersedia: {$available}{$suffix}, dibutuhkan: {$entry['needed']}{$suffix})";
            }
        }

        if ($shortages !== []) {
            throw new UnprocessableEntityHttpException(
                "Pesanan tidak dapat {$action} karena stok bahan baku tidak mencukupi: ".implode(', ', $shortages).'.',
            );
        }
    }

    public function confirmOrder(Order $order, User $actor, int $lockVersion, bool $allowShortage = false): Order
    {
        return DB::transaction(function () use ($order, $actor, $lockVersion, $allowShortage): Order {
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);

            if ($order->order_status !== 'DRAFT') {
                throw new ConflictHttpException("Pesanan berstatus '{$order->order_status}' tidak dapat dikonfirmasi.");
            }

            if ($order->lock_version !== $lockVersion) {
                throw new ConflictHttpException('Versi data pesanan sudah berubah (stale version). Silakan muat ulang data.');
            }

            $this->allocateRequirements($order, $allowShortage);

            $order->order_status = 'CONFIRMED';
            $order->confirmed_at = now();
            $order->lock_version += 1;
            $order->save();

            OrderStatusHistory::query()->create([
                'order_id' => $order->id,
                'from_status' => 'DRAFT',
                'to_status' => 'CONFIRMED',
                'changed_by' => $actor->id,
                'changed_at' => now(),
                'reason' => 'Konfirmasi pesanan dan alokasi bahan baku',
            ]);

            return $order->refresh()->load([
                'items.requirements.sourceUnit',
                'items.requirements.baseUnit',
                'items.requirements.ingredient',
                'allocations.ingredient',
            ]);
        });
    }

    /**
     * Change an order before cooking starts. When the menus or portions change, the old allocation is released and the new need is reserved.
     *
     * @param  array{customer_name?: ?string, target_at: string, notes?: ?string, items: array<int, array{menu_id: string, quantity: numeric}>}  $data
     */
    public function updateOrder(Order $order, User $actor, array $data, int $lockVersion): Order
    {
        return DB::transaction(function () use ($order, $actor, $data, $lockVersion): Order {
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);

            if ($order->lock_version !== $lockVersion) {
                throw new ConflictHttpException('Pesanan sudah berubah. Silakan muat ulang data.');
            }

            if (! in_array($order->order_status, ['DRAFT', 'CONFIRMED'], true)) {
                throw new ConflictHttpException('Pesanan hanya dapat diubah sebelum mulai dimasak.');
            }

            $before = $this->editableValues($order);

            $order->fill([
                'customer_name' => $data['customer_name'] ?? null,
                'target_at' => $data['target_at'],
                'notes' => $data['notes'] ?? null,
            ]);

            if ($this->portionsByMenu($order) !== $this->portionsByMenu($data['items'])) {
                $this->replaceItems($order, $data['items']);
            }

            $order->lock_version += 1;
            $order->save();

            AuditLog::query()->create([
                'actor_id' => $actor->id,
                'request_id' => (string) Str::uuid(),
                'action' => 'ORDER_UPDATE',
                'entity_type' => 'orders',
                'entity_id' => $order->id,
                'before_json' => $before,
                'after_json' => $this->editableValues($order),
                'created_at' => now(),
            ]);

            return $order->refresh()->load([
                'items.requirements.sourceUnit',
                'items.requirements.baseUnit',
                'items.requirements.ingredient',
                'allocations.ingredient.baseUnit',
                'payments',
            ]);
        });
    }

    /**
     * Menus that stay on the order keep the price agreed when it was made.
     *
     * @param  array<int, array{menu_id: string, quantity: numeric}>  $newItems
     */
    private function replaceItems(Order $order, array $newItems): void
    {
        $oldTotal = $order->totalAmount();
        $oldItems = $order->items->keyBy('menu_id');

        $this->lockIngredients($order, array_column($newItems, 'menu_id'));
        $this->releaseAllocations($order);

        OrderRequirement::query()->whereIn('order_item_id', $order->items->modelKeys())->delete();
        $order->items()->delete();

        $neededByIngredient = $this->addItems($order, array_map(fn (array $item): array => [
            'menu_id' => $item['menu_id'],
            'quantity' => $item['quantity'],
            'unit_price' => $oldItems->get($item['menu_id'])?->unit_price,
            'notes' => $oldItems->get($item['menu_id'])?->notes,
        ], $newItems));
        $this->ensureStockIsSufficient($neededByIngredient, 'diubah');

        if ($order->order_status === 'CONFIRMED') {
            $this->allocateRequirements($order, allowShortage: false);
        }

        $order->unsetRelation('items');
        $this->updatePaymentStatus($order, $oldTotal);
    }

    /**
     * Lock every ingredient of the old and new menus in a fixed order, so concurrent changes cannot deadlock.
     *
     * @param  array<int, string>  $newMenuIds
     */
    private function lockIngredients(Order $order, array $newMenuIds): void
    {
        $newIngredientIds = Menu::query()
            ->with('activeRecipeVersion.items')
            ->findMany($newMenuIds)
            ->flatMap(fn (Menu $menu) => $menu->activeRecipeVersion?->items->pluck('ingredient_id') ?? []);

        Ingredient::query()
            ->whereKey($order->allocations()->pluck('ingredient_id')->merge($newIngredientIds)->unique()->values())
            ->orderBy('id')
            ->lockForUpdate()
            ->get();
    }

    private function updatePaymentStatus(Order $order, float $oldTotal): void
    {
        $newTotal = $order->totalAmount();
        $paid = $order->paidAmount();

        if ($paid <= 0) {
            if ($order->payment_status === 'PAID' && $newTotal !== $oldTotal) {
                throw new ConflictHttpException('Pesanan sudah ditandai lunas tanpa rincian pembayaran, sehingga totalnya tidak dapat diubah.');
            }

            return;
        }

        if ($newTotal < $paid) {
            throw new UnprocessableEntityHttpException(
                'Total baru lebih kecil dari pembayaran yang sudah diterima (Rp'.number_format($paid, 0, ',', '.').').',
            );
        }

        $order->payment_status = $newTotal > $paid ? 'PARTIAL' : 'PAID';
    }

    /**
     * @param  Order|array<int, array{menu_id: string, quantity: numeric}>  $source
     * @return array<string, float>
     */
    private function portionsByMenu(Order|array $source): array
    {
        $portions = [];

        foreach ($source instanceof Order ? $source->items : $source as $item) {
            $portions[$item['menu_id']] = ($portions[$item['menu_id']] ?? 0.0) + (float) $item['quantity'];
        }

        ksort($portions);

        return $portions;
    }

    /**
     * @return array{customer_name: ?string, target_at: ?string, notes: ?string, items: array<int, array{menu: string, quantity: float}>}
     */
    private function editableValues(Order $order): array
    {
        return [
            'customer_name' => $order->customer_name,
            'target_at' => $order->target_at?->toISOString(),
            'notes' => $order->notes,
            'items' => $order->items->map(fn (OrderItem $item): array => [
                'menu' => $item->menu_name_snapshot,
                'quantity' => (float) $item->quantity,
            ])->all(),
        ];
    }

    public function cancelOrder(Order $order, User $actor, int $lockVersion, ?string $reason = null): Order
    {
        return DB::transaction(function () use ($order, $actor, $lockVersion, $reason): Order {
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);

            if ($order->lock_version !== $lockVersion) {
                throw new ConflictHttpException('Versi data pesanan sudah berubah (stale version). Silakan muat ulang data.');
            }

            if (in_array($order->order_status, ['READY', 'HANDED_OVER', 'CANCELLED'], true)) {
                throw new ConflictHttpException("Pesanan berstatus '{$order->order_status}' tidak dapat dibatalkan.");
            }

            $fromStatus = $order->order_status;

            $this->releaseAllocations($order);

            $order->order_status = 'CANCELLED';
            $order->cancelled_at = now();
            $order->cancelled_by = $actor->id;
            $order->cancellation_reason = $reason;
            $order->lock_version += 1;
            $order->save();

            OrderStatusHistory::query()->create([
                'order_id' => $order->id,
                'from_status' => $fromStatus,
                'to_status' => 'CANCELLED',
                'changed_by' => $actor->id,
                'changed_at' => now(),
                'reason' => $reason ?? 'Pembatalan pesanan',
            ]);

            return $order->refresh()->load([
                'items.requirements',
                'allocations.ingredient',
            ]);
        });
    }

    private function allocateRequirements(Order $order, bool $allowShortage): void
    {
        $requirements = OrderRequirement::query()
            ->whereIn('order_item_id', $order->items()->pluck('id'))
            ->get();

        // Group requirements by ingredient_id
        /** @var array<string, float> $neededByIngredient */
        $neededByIngredient = [];
        foreach ($requirements as $req) {
            $neededByIngredient[$req->ingredient_id] = ($neededByIngredient[$req->ingredient_id] ?? 0.0) + (float) $req->rounded_quantity;
        }

        // Lock ingredients in a fixed order so concurrent confirmations cannot deadlock or overwrite each other.
        ksort($neededByIngredient);

        foreach ($neededByIngredient as $ingredientId => $totalNeeded) {
            /** @var Ingredient $ingredient */
            $ingredient = Ingredient::query()->lockForUpdate()->findOrFail($ingredientId);
            $available = max(0, (float) $ingredient->physical_quantity - (float) $ingredient->allocated_quantity);

            if ($available < $totalNeeded && ! $allowShortage) {
                throw new UnprocessableEntityHttpException(
                    "Stok bahan '{$ingredient->name}' tidak mencukupi (tersedia: {$available}, dibutuhkan: {$totalNeeded}).",
                );
            }

            $toAllocate = min($available, $totalNeeded);
            $shortage = max(0, $totalNeeded - $toAllocate);

            if ($toAllocate > 0) {
                MaterialAllocation::query()->create([
                    'order_id' => $order->id,
                    'ingredient_id' => $ingredient->id,
                    'allocated_quantity' => $toAllocate,
                    'consumed_quantity' => 0,
                    'released_quantity' => 0,
                    'status' => 'ACTIVE',
                ]);

                $ingredient->allocated_quantity = (float) $ingredient->allocated_quantity + $toAllocate;
                $ingredient->save();
            }

            // Update requirement shortage
            $ingredientReqs = $requirements->where('ingredient_id', $ingredientId);
            $remainingShortage = $shortage;
            foreach ($ingredientReqs as $iReq) {
                $itemShare = min($remainingShortage, (float) $iReq->rounded_quantity);
                $iReq->shortage_quantity = $itemShare;
                $iReq->save();
                $remainingShortage -= $itemShare;
            }
        }
    }

    private function releaseAllocations(Order $order): void
    {
        $allocations = $order->allocations()->where('status', 'ACTIVE')->orderBy('ingredient_id')->get();
        foreach ($allocations as $allocation) {
            $remaining = max(
                0,
                (float) $allocation->allocated_quantity - (float) $allocation->consumed_quantity - (float) $allocation->released_quantity,
            );

            if ($remaining > 0) {
                $ingredient = Ingredient::query()->lockForUpdate()->find($allocation->ingredient_id);
                if ($ingredient) {
                    $ingredient->allocated_quantity = max(0, (float) $ingredient->allocated_quantity - $remaining);
                    $ingredient->save();
                }
                $allocation->released_quantity = (float) $allocation->released_quantity + $remaining;
            }

            $allocation->status = 'RELEASED';
            $allocation->save();
        }
    }
}
