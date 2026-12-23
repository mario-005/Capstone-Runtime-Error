<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreIngredientRequest;
use App\Http\Requests\Api\V1\UpdateIngredientRequest;
use App\Http\Resources\IngredientResource;
use App\Models\Ingredient;
use App\Models\RecipeItem;
use App\Services\InventoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class IngredientController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Ingredient::class);

        $query = Ingredient::query()
            ->with(['baseUnit', 'purchaseUnit'])
            ->orderBy('name');

        if (request()->filled('q')) {
            $search = '%'.request()->string('q')->trim()->toString().'%';
            $query->where(function ($query) use ($search): void {
                $query->whereLike('name', $search)->orWhereLike('code', $search);
            });
        }

        if (request()->has('active')) {
            $query->where('active', request()->boolean('active'));
        }

        $perPage = min(max(request()->integer('per_page', 20), 1), 100);

        return IngredientResource::collection($query->paginate($perPage));
    }

    public function store(StoreIngredientRequest $request, InventoryService $inventoryService): JsonResponse
    {
        Gate::authorize('create', Ingredient::class);

        $ingredient = DB::transaction(function () use ($request, $inventoryService): Ingredient {
            $ingredient = Ingredient::query()->create($request->safe()->except('initial_quantity'));
            $quantity = (float) $request->input('initial_quantity', 0);

            if (! is_finite($quantity) || round($quantity, $ingredient->baseUnit->decimal_places) !== $quantity) {
                throw ValidationException::withMessages(['initial_quantity' => 'Jumlah stok melebihi ketelitian satuan yang dipilih.']);
            }

            if ($quantity > 0) {
                $inventoryService->recordReceipt($request->user(), [
                    'ingredient_id' => $ingredient->id,
                    'source_quantity' => $quantity,
                    'source_unit_id' => $ingredient->base_unit_id,
                    'reason' => 'Stok awal bahan baku',
                ]);
            }

            return $ingredient;
        });

        return (new IngredientResource($ingredient->refresh()->load(['baseUnit', 'purchaseUnit'])))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function show(Ingredient $ingredient): IngredientResource
    {
        Gate::authorize('view', $ingredient);

        return new IngredientResource($ingredient->load(['baseUnit', 'purchaseUnit']));
    }

    public function update(UpdateIngredientRequest $request, Ingredient $ingredient, InventoryService $inventoryService): IngredientResource
    {
        Gate::authorize('update', $ingredient);

        $ingredient = DB::transaction(function () use ($request, $ingredient, $inventoryService): Ingredient {
            $ingredient = Ingredient::query()->lockForUpdate()->findOrFail($ingredient->id);

            if ($request->has('physical_quantity')) {
                $quantity = (float) $request->input('physical_quantity');
                if (! is_finite($quantity) || round($quantity, $ingredient->baseUnit->decimal_places) !== $quantity) {
                    throw ValidationException::withMessages(['physical_quantity' => 'Jumlah stok melebihi ketelitian satuan yang dipilih.']);
                }
                if ($quantity < (float) $ingredient->allocated_quantity) {
                    throw ValidationException::withMessages(['physical_quantity' => 'Stok tidak boleh kurang dari jumlah yang dialokasikan ke pesanan.']);
                }
                $difference = $quantity - (float) $ingredient->physical_quantity;
                if ($difference != 0) {
                    $inventoryService->recordAdjustment($request->user(), [
                        'ingredient_id' => $ingredient->id,
                        'source_quantity' => abs($difference),
                        'source_unit_id' => $ingredient->base_unit_id,
                        'direction' => $difference > 0 ? 'IN' : 'OUT',
                        'reason' => 'Perubahan stok melalui edit bahan baku',
                    ]);
                }
            }

            $ingredient->update($request->safe()->except('physical_quantity'));

            return $ingredient;
        });

        return new IngredientResource($ingredient->refresh()->load(['baseUnit', 'purchaseUnit']));
    }

    public function destroy(Ingredient $ingredient): Response
    {
        Gate::authorize('delete', $ingredient);

        DB::transaction(function () use ($ingredient): void {
            $ingredient = Ingredient::query()->lockForUpdate()->findOrFail($ingredient->id);
            if ((float) $ingredient->allocated_quantity > 0 || RecipeItem::query()->where('ingredient_id', $ingredient->id)->whereHas('recipeVersion', fn ($query) => $query->where('active', true))->exists()) {
                throw ValidationException::withMessages(['ingredient' => 'Bahan masih digunakan oleh resep aktif atau dialokasikan ke pesanan.']);
            }
            $ingredient->update(['active' => false]);
        });

        return response()->noContent();
    }
}
