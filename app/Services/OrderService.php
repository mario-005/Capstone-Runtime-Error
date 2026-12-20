<?php

namespace App\Services;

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

            foreach ($data['items'] as $itemData) {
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
                    'unit_price' => $itemData['unit_price'] ?? null,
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
                }
            }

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

    public function confirmOrder(Order $order, User $actor, int $lockVersion, bool $allowShortage = false): Order
    {
        if ($order->order_status !== 'DRAFT') {
            throw new ConflictHttpException("Pesanan berstatus '{$order->order_status}' tidak dapat dikonfirmasi.");
        }

        if ($order->lock_version !== $lockVersion) {
            throw new ConflictHttpException('Versi data pesanan sudah berubah (stale version). Silakan muat ulang data.');
        }

        return DB::transaction(function () use ($order, $actor, $allowShortage): Order {
            $requirements = OrderRequirement::query()
                ->whereIn('order_item_id', $order->items()->pluck('id'))
                ->get();

            // Group requirements by ingredient_id
            /** @var array<string, float> $neededByIngredient */
            $neededByIngredient = [];
            foreach ($requirements as $req) {
                $neededByIngredient[$req->ingredient_id] = ($neededByIngredient[$req->ingredient_id] ?? 0.0) + (float) $req->rounded_quantity;
            }

            foreach ($neededByIngredient as $ingredientId => $totalNeeded) {
                /** @var Ingredient $ingredient */
                $ingredient = Ingredient::query()->findOrFail($ingredientId);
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

    public function cancelOrder(Order $order, User $actor, int $lockVersion, ?string $reason = null): Order
    {
        if ($order->lock_version !== $lockVersion) {
            throw new ConflictHttpException('Versi data pesanan sudah berubah (stale version). Silakan muat ulang data.');
        }

        if (in_array($order->order_status, ['READY', 'HANDED_OVER', 'CANCELLED'], true)) {
            throw new ConflictHttpException("Pesanan berstatus '{$order->order_status}' tidak dapat dibatalkan.");
        }

        return DB::transaction(function () use ($order, $actor, $reason): Order {
            $fromStatus = $order->order_status;

            // Release any active allocations
            $allocations = $order->allocations()->where('status', 'ACTIVE')->get();
            foreach ($allocations as $allocation) {
                $remaining = max(
                    0,
                    (float) $allocation->allocated_quantity - (float) $allocation->consumed_quantity - (float) $allocation->released_quantity,
                );

                if ($remaining > 0) {
                    $ingredient = Ingredient::query()->find($allocation->ingredient_id);
                    if ($ingredient) {
                        $ingredient->allocated_quantity = max(0, (float) $ingredient->allocated_quantity - $remaining);
                        $ingredient->save();
                    }
                    $allocation->released_quantity = (float) $allocation->released_quantity + $remaining;
                }

                $allocation->status = 'RELEASED';
                $allocation->save();
            }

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
}
