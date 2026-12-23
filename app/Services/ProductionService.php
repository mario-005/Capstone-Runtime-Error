<?php

namespace App\Services;

use App\Models\IdempotencyKey;
use App\Models\Ingredient;
use App\Models\MaterialAllocation;
use App\Models\MaterialUsage;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Production;
use App\Models\ProductionFulfillment;
use App\Models\ProductionStatusHistory;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

class ProductionService
{
    public function __construct(
        public ConversionService $conversionService,
    ) {}

    public function startProduction(Order $order, User $actor, int $lockVersion): Production
    {
        return DB::transaction(function () use ($order, $actor, $lockVersion): Production {
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);

            if ($order->lock_version !== $lockVersion) {
                throw new ConflictHttpException('Versi data pesanan sudah berubah (stale version). Silakan muat ulang data.');
            }

            if ($order->order_status !== 'CONFIRMED') {
                throw new ConflictHttpException("Produksi hanya dapat dimulai dari status 'CONFIRMED', status saat ini: '{$order->order_status}'.");
            }

            $fromOrderStatus = $order->order_status;
            $order->order_status = 'IN_PREPARATION';
            $order->lock_version += 1;
            $order->save();

            OrderStatusHistory::query()->create([
                'order_id' => $order->id,
                'from_status' => $fromOrderStatus,
                'to_status' => 'IN_PREPARATION',
                'changed_by' => $actor->id,
                'changed_at' => now(),
                'reason' => 'Mulai pengerjaan dapur',
            ]);

            /** @var Production $production */
            $production = Production::query()->updateOrCreate(
                ['order_id' => $order->id],
                [
                    'production_status' => 'IN_PROGRESS',
                    'started_at' => now(),
                ],
            );

            ProductionStatusHistory::query()->create([
                'production_id' => $production->id,
                'from_status' => 'NOT_STARTED',
                'to_status' => 'IN_PROGRESS',
                'changed_by' => $actor->id,
                'changed_at' => now(),
                'reason' => 'Mulai produksi',
            ]);

            return $production->refresh()->load(['order', 'fulfillments', 'usages']);
        });
    }

    /**
     * @param  array{
     *     ingredient_id: string,
     *     source_quantity: numeric,
     *     source_unit_id: string,
     *     reason?: ?string
     * }  $data
     */
    public function recordUsage(Order $order, User $actor, array $data, int $lockVersion, string $idempotencyKey): MaterialUsage
    {
        return DB::transaction(function () use ($order, $actor, $data, $lockVersion, $idempotencyKey): MaterialUsage {
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);
            $fingerprint = hash('sha256', json_encode($data));

            $replayedUsage = $this->findReplayedUsage($actor, $idempotencyKey, $fingerprint);

            if ($replayedUsage !== null) {
                return $replayedUsage;
            }

            if ($order->lock_version !== $lockVersion) {
                throw new ConflictHttpException('Versi data pesanan sudah berubah (stale version). Silakan muat ulang data.');
            }

            $production = $order->production;
            if (! $production || ! in_array($production->production_status, ['IN_PROGRESS', 'PARTIAL'], true)) {
                throw new ConflictHttpException('Produksi harus dalam proses untuk mencatat pemakaian bahan.');
            }

            /** @var Ingredient $ingredient */
            $ingredient = Ingredient::query()->with('baseUnit')->lockForUpdate()->findOrFail($data['ingredient_id']);

            $factor = $this->conversionService->getConversionFactor(
                $data['source_unit_id'],
                $ingredient->base_unit_id,
                $ingredient->id,
            );

            if ($factor === null) {
                throw new UnprocessableEntityHttpException("Tidak ada konversi valid untuk satuan ke base unit '{$ingredient->baseUnit->name}'.");
            }

            $sourceQty = (float) $data['source_quantity'];
            $baseQty = $sourceQty * $factor;
            $roundedQty = round($baseQty, $ingredient->baseUnit->decimal_places ?? 3);

            // BR-04: Deduct from allocation and physical
            $allocation = $order->allocations()
                ->where('ingredient_id', $ingredient->id)
                ->where('status', 'ACTIVE')
                ->lockForUpdate()
                ->first();

            $remainingAllocated = $allocation ? $this->remainingAllocation($allocation) : 0.0;
            $freeStock = max(0, (float) $ingredient->physical_quantity - (float) $ingredient->allocated_quantity);
            $usableQty = round($remainingAllocated + $freeStock, $ingredient->baseUnit->decimal_places ?? 3);

            if ($roundedQty > $usableQty) {
                throw new UnprocessableEntityHttpException(
                    "Pemakaian bahan '{$ingredient->name}' ({$roundedQty}) melebihi alokasi pesanan ditambah stok tersedia ({$usableQty}). Stok yang dialokasikan untuk pesanan lain tidak dapat dipakai.",
                );
            }

            if ($allocation) {
                $deductAllocated = min($remainingAllocated, $roundedQty);
                $allocation->consumed_quantity = (float) $allocation->consumed_quantity + $deductAllocated;
                $allocation->save();

                $ingredient->allocated_quantity = max(0, (float) $ingredient->allocated_quantity - $deductAllocated);
            }

            $ingredient->physical_quantity = max(0, (float) $ingredient->physical_quantity - $roundedQty);
            $ingredient->save();

            // Create Idempotency Key record
            /** @var IdempotencyKey $idemRecord */
            $idemRecord = IdempotencyKey::query()->create([
                'user_id' => $actor->id,
                'scope' => 'orders.usage',
                'request_key' => $idempotencyKey,
                'fingerprint' => $fingerprint,
                'status' => 'COMPLETED',
                'response_code' => 201,
                'created_at' => now(),
                'expires_at' => now()->addDay(),
            ]);

            /** @var MaterialUsage $usage */
            $usage = MaterialUsage::query()->create([
                'production_id' => $production->id,
                'ingredient_id' => $ingredient->id,
                'source_quantity' => $sourceQty,
                'source_unit_id' => $data['source_unit_id'],
                'conversion_factor' => $factor,
                'quantity' => $roundedQty,
                'reason' => $data['reason'] ?? 'Pemakaian bahan produksi',
                'created_by' => $actor->id,
                'idempotency_key_id' => $idemRecord->id,
                'created_at' => now(),
            ]);

            StockMovement::query()->create([
                'ingredient_id' => $ingredient->id,
                'movement_type' => 'USAGE',
                'direction' => 'OUT',
                'source_quantity' => $sourceQty,
                'source_unit_id' => $data['source_unit_id'],
                'conversion_factor' => $factor,
                'quantity' => $roundedQty,
                'reason' => $data['reason'] ?? "Pemakaian dapur untuk pesanan {$order->order_number}",
                'reference_number' => $order->order_number,
                'reference_type' => 'PRODUCTION',
                'reference_id' => $production->id,
                'created_by' => $actor->id,
                'idempotency_key_id' => $idemRecord->id,
                'created_at' => now(),
            ]);

            return $usage->load(['ingredient.baseUnit', 'sourceUnit']);
        });
    }

    /**
     * @param  array{
     *     order_item_id: string,
     *     quantity: numeric,
     *     reason?: ?string
     * }  $data
     */
    public function recordFulfillment(Order $order, User $actor, array $data, int $lockVersion): ProductionFulfillment
    {
        if ($order->lock_version !== $lockVersion) {
            throw new ConflictHttpException('Versi data pesanan sudah berubah (stale version). Silakan muat ulang data.');
        }

        $production = $order->production;
        if (! $production) {
            throw new ConflictHttpException('Produksi belum dimulai.');
        }

        return DB::transaction(function () use ($order, $production, $actor, $data): ProductionFulfillment {
            /** @var OrderItem $orderItem */
            $orderItem = $order->items()->findOrFail($data['order_item_id']);

            $qty = (float) $data['quantity'];
            $newFulfilled = (float) $orderItem->fulfilled_quantity + $qty;

            if ($newFulfilled > (float) $orderItem->quantity) {
                throw new UnprocessableEntityHttpException(
                    "Jumlah pemenuhan ({$newFulfilled}) melebihi kuantitas pesanan ({$orderItem->quantity}).",
                );
            }

            $orderItem->fulfilled_quantity = $newFulfilled;
            $orderItem->save();

            /** @var ProductionFulfillment $fulfillment */
            $fulfillment = ProductionFulfillment::query()->create([
                'production_id' => $production->id,
                'order_item_id' => $orderItem->id,
                'quantity' => $qty,
                'recorded_by' => $actor->id,
                'recorded_at' => now(),
                'reason' => $data['reason'] ?? 'Pemenuhan item dapur',
            ]);

            $allFulfilled = $order->items()->whereRaw('fulfilled_quantity < quantity')->doesntExist();

            if ($allFulfilled) {
                $production->production_status = 'COMPLETED';
                $production->completed_at = now();
            } else {
                $production->production_status = 'PARTIAL';
            }
            $production->save();

            if ($order->order_status === 'IN_PREPARATION' && ! $allFulfilled) {
                $order->order_status = 'PARTIALLY_FULFILLED';
                $order->save();
            }

            return $fulfillment->load(['orderItem.menu']);
        });
    }

    public function markReady(Order $order, User $actor, int $lockVersion): Order
    {
        return DB::transaction(function () use ($order, $actor, $lockVersion): Order {
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);

            if ($order->lock_version !== $lockVersion) {
                throw new ConflictHttpException('Versi data pesanan sudah berubah (stale version). Silakan muat ulang data.');
            }

            $hasUnfulfilled = $order->items()->whereRaw('fulfilled_quantity < quantity')->exists();
            if ($hasUnfulfilled) {
                throw new UnprocessableEntityHttpException('Seluruh item pesanan harus dipenuhi sebelum pesanan ditandai siap.');
            }

            $this->closeAllocations($order);

            $fromStatus = $order->order_status;
            $order->order_status = 'READY';
            $order->ready_at = now();
            $order->lock_version += 1;
            $order->save();

            if ($order->production) {
                $order->production->production_status = 'COMPLETED';
                $order->production->completed_at = now();
                $order->production->save();
            }

            OrderStatusHistory::query()->create([
                'order_id' => $order->id,
                'from_status' => $fromStatus,
                'to_status' => 'READY',
                'changed_by' => $actor->id,
                'changed_at' => now(),
                'reason' => 'Seluruh pesanan selesai dimasak dan siap disajikan',
            ]);

            return $order->refresh()->load(['items', 'production']);
        });
    }

    /**
     * Release the unused part of every active allocation once production is finished, so leftover stock becomes available again.
     */
    private function closeAllocations(Order $order): void
    {
        $allocations = $order->allocations()
            ->where('status', 'ACTIVE')
            ->orderBy('ingredient_id')
            ->lockForUpdate()
            ->get();

        foreach ($allocations as $allocation) {
            $remaining = $this->remainingAllocation($allocation);

            if ($remaining > 0) {
                /** @var Ingredient $ingredient */
                $ingredient = Ingredient::query()->lockForUpdate()->findOrFail($allocation->ingredient_id);
                $ingredient->allocated_quantity = max(0, (float) $ingredient->allocated_quantity - $remaining);
                $ingredient->save();

                $allocation->released_quantity = (float) $allocation->released_quantity + $remaining;
            }

            $allocation->status = 'CLOSED';
            $allocation->save();
        }
    }

    private function remainingAllocation(MaterialAllocation $allocation): float
    {
        return max(
            0,
            (float) $allocation->allocated_quantity - (float) $allocation->consumed_quantity - (float) $allocation->released_quantity,
        );
    }

    /**
     * Return the usage already recorded for this idempotency key, so a repeated request never deducts stock twice.
     */
    private function findReplayedUsage(User $actor, string $idempotencyKey, string $fingerprint): ?MaterialUsage
    {
        /** @var IdempotencyKey|null $existingKey */
        $existingKey = IdempotencyKey::query()
            ->where('user_id', $actor->id)
            ->where('scope', 'orders.usage')
            ->where('request_key', $idempotencyKey)
            ->lockForUpdate()
            ->first();

        if ($existingKey === null) {
            return null;
        }

        if ($existingKey->fingerprint !== $fingerprint) {
            throw new ConflictHttpException('Idempotency-Key sudah dipakai untuk permintaan pemakaian bahan yang berbeda.');
        }

        return MaterialUsage::query()
            ->where('idempotency_key_id', $existingKey->id)
            ->firstOrFail()
            ->load(['ingredient.baseUnit', 'sourceUnit']);
    }

    public function markHandedOver(Order $order, User $actor, int $lockVersion): Order
    {
        if ($order->lock_version !== $lockVersion) {
            throw new ConflictHttpException('Versi data pesanan sudah berubah (stale version). Silakan muat ulang data.');
        }

        if ($order->order_status !== 'READY') {
            throw new ConflictHttpException("Pesanan hanya dapat diserahkan dari status 'READY', status saat ini: '{$order->order_status}'.");
        }

        if ($order->delivery && $order->delivery->delivery_status !== 'DELIVERED') {
            throw new ConflictHttpException('Pesanan antar diselesaikan melalui menu Pengantaran.');
        }

        return DB::transaction(function () use ($order, $actor): Order {
            $fromStatus = $order->order_status;
            $order->order_status = 'HANDED_OVER';
            $order->handed_over_at = now();
            $order->lock_version += 1;
            $order->save();

            OrderStatusHistory::query()->create([
                'order_id' => $order->id,
                'from_status' => $fromStatus,
                'to_status' => 'HANDED_OVER',
                'changed_by' => $actor->id,
                'changed_at' => now(),
                'reason' => 'Pesanan telah diserahkan kepada pelanggan',
            ]);

            return $order->refresh()->load(['items', 'production']);
        });
    }
}
