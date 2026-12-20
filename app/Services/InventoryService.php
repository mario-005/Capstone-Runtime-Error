<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Ingredient;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

class InventoryService
{
    public function __construct(
        public ConversionService $conversionService,
    ) {}

    /**
     * @param  array{
     *     ingredient_id: string,
     *     source_quantity: numeric,
     *     source_unit_id: string,
     *     reference_number?: ?string,
     *     reason?: ?string
     * }  $data
     */
    public function recordReceipt(User $actor, array $data): StockMovement
    {
        return DB::transaction(function () use ($actor, $data): StockMovement {
            /** @var Ingredient $ingredient */
            $ingredient = Ingredient::query()->with('baseUnit')->findOrFail($data['ingredient_id']);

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

            /** @var StockMovement $movement */
            $movement = StockMovement::query()->create([
                'ingredient_id' => $ingredient->id,
                'movement_type' => 'RECEIPT',
                'direction' => 'IN',
                'source_quantity' => $sourceQty,
                'source_unit_id' => $data['source_unit_id'],
                'conversion_factor' => $factor,
                'quantity' => $roundedQty,
                'reason' => $data['reason'] ?? 'Penerimaan bahan baku',
                'reference_number' => $data['reference_number'] ?? null,
                'reference_type' => 'PURCHASE',
                'created_by' => $actor->id,
                'created_at' => now(),
            ]);

            $ingredient->physical_quantity = (float) $ingredient->physical_quantity + $roundedQty;
            $ingredient->save();

            return $movement->load(['ingredient.baseUnit', 'sourceUnit']);
        });
    }

    /**
     * @param  array{
     *     ingredient_id: string,
     *     source_quantity: numeric,
     *     source_unit_id: string,
     *     reason: string
     * }  $data
     */
    public function recordWaste(User $actor, array $data): StockMovement
    {
        return DB::transaction(function () use ($actor, $data): StockMovement {
            /** @var Ingredient $ingredient */
            $ingredient = Ingredient::query()->with('baseUnit')->findOrFail($data['ingredient_id']);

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

            $available = (float) $ingredient->physical_quantity - (float) $ingredient->allocated_quantity;
            if ($roundedQty > $available) {
                throw new UnprocessableEntityHttpException(
                    "Jumlah terbuang/waste ({$roundedQty}) melebihi stok yang tersedia ({$available}).",
                );
            }

            /** @var StockMovement $movement */
            $movement = StockMovement::query()->create([
                'ingredient_id' => $ingredient->id,
                'movement_type' => 'WASTE',
                'direction' => 'OUT',
                'source_quantity' => $sourceQty,
                'source_unit_id' => $data['source_unit_id'],
                'conversion_factor' => $factor,
                'quantity' => $roundedQty,
                'reason' => $data['reason'],
                'created_by' => $actor->id,
                'created_at' => now(),
            ]);

            $ingredient->physical_quantity = max(0, (float) $ingredient->physical_quantity - $roundedQty);
            $ingredient->save();

            return $movement->load(['ingredient.baseUnit', 'sourceUnit']);
        });
    }

    /**
     * @param  array{
     *     ingredient_id: string,
     *     direction: string,
     *     source_quantity: numeric,
     *     source_unit_id: string,
     *     reason: string
     * }  $data
     */
    public function recordAdjustment(User $actor, array $data): StockMovement
    {
        return DB::transaction(function () use ($actor, $data): StockMovement {
            /** @var Ingredient $ingredient */
            $ingredient = Ingredient::query()->with('baseUnit')->findOrFail($data['ingredient_id']);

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
            $direction = strtoupper($data['direction']);

            $beforeState = [
                'physical_quantity' => (float) $ingredient->physical_quantity,
                'allocated_quantity' => (float) $ingredient->allocated_quantity,
            ];

            if ($direction === 'OUT') {
                $available = round((float) $ingredient->physical_quantity - (float) $ingredient->allocated_quantity, $ingredient->baseUnit->decimal_places ?? 3);
                if ($roundedQty > $available) {
                    throw new UnprocessableEntityHttpException(
                        "Penyesuaian pengurangan ({$roundedQty}) melebihi stok yang tersedia ({$available}).",
                    );
                }
                $ingredient->physical_quantity = max(0, (float) $ingredient->physical_quantity - $roundedQty);
            } else {
                $ingredient->physical_quantity = (float) $ingredient->physical_quantity + $roundedQty;
            }

            $ingredient->save();

            $afterState = [
                'physical_quantity' => (float) $ingredient->physical_quantity,
                'allocated_quantity' => (float) $ingredient->allocated_quantity,
            ];

            /** @var StockMovement $movement */
            $movement = StockMovement::query()->create([
                'ingredient_id' => $ingredient->id,
                'movement_type' => 'ADJUSTMENT',
                'direction' => $direction,
                'source_quantity' => $sourceQty,
                'source_unit_id' => $data['source_unit_id'],
                'conversion_factor' => $factor,
                'quantity' => $roundedQty,
                'reason' => $data['reason'],
                'created_by' => $actor->id,
                'created_at' => now(),
            ]);

            AuditLog::query()->create([
                'actor_id' => $actor->id,
                'request_id' => (string) Str::uuid(),
                'action' => 'STOCK_ADJUSTMENT',
                'entity_type' => 'ingredients',
                'entity_id' => $ingredient->id,
                'before_json' => $beforeState,
                'after_json' => $afterState,
                'created_at' => now(),
            ]);

            return $movement->load(['ingredient.baseUnit', 'sourceUnit']);
        });
    }
}
