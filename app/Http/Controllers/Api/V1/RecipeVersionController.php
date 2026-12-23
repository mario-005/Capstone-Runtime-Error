<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ActivateRecipeVersionRequest;
use App\Http\Requests\Api\V1\StoreRecipeVersionRequest;
use App\Http\Resources\RecipeVersionResource;
use App\Models\Menu;
use App\Models\RecipeItem;
use App\Models\RecipeVersion;
use App\Services\ConversionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

class RecipeVersionController extends Controller
{
    public function __construct(
        public ConversionService $conversionService,
    ) {}

    public function index(Menu $menu): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', RecipeVersion::class);

        $versions = $menu->recipeVersions()
            ->with(['yieldUnit', 'items.ingredient.baseUnit', 'items.unit'])
            ->orderByDesc('version_no')
            ->get();

        return RecipeVersionResource::collection($versions);
    }

    public function store(StoreRecipeVersionRequest $request, Menu $menu): JsonResponse
    {
        Gate::authorize('create', RecipeVersion::class);

        $version = DB::transaction(function () use ($request, $menu): RecipeVersion {
            $nextVersionNo = ((int) $menu->recipeVersions()->max('version_no')) + 1;

            /** @var RecipeVersion $recipeVersion */
            $recipeVersion = RecipeVersion::query()->create([
                'menu_id' => $menu->id,
                'version_no' => $nextVersionNo,
                'recipe_type' => $request->string('recipe_type')->toString(),
                'yield_quantity' => $request->input('yield_quantity'),
                'yield_unit_id' => $request->string('yield_unit_id')->toString(),
                'active' => false,
                'created_by' => $request->user()->id,
                'created_at' => now(),
            ]);

            /** @var array<int, array{ingredient_id: string, quantity: numeric, unit_id: string}> $items */
            $items = $request->input('items', []);

            foreach ($items as $item) {
                RecipeItem::query()->create([
                    'recipe_version_id' => $recipeVersion->id,
                    'ingredient_id' => $item['ingredient_id'],
                    'quantity' => $item['quantity'],
                    'unit_id' => $item['unit_id'],
                ]);
            }

            return $recipeVersion;
        });

        return (new RecipeVersionResource($version->load(['yieldUnit', 'items.ingredient.baseUnit', 'items.unit'])))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function show(Menu $menu, RecipeVersion $recipeVersion): RecipeVersionResource
    {
        if ($recipeVersion->menu_id !== $menu->id) {
            abort(Response::HTTP_NOT_FOUND);
        }

        Gate::authorize('view', $recipeVersion);

        return new RecipeVersionResource(
            $recipeVersion->load(['yieldUnit', 'items.ingredient.baseUnit', 'items.unit']),
        );
    }

    public function activate(
        ActivateRecipeVersionRequest $request,
        Menu $menu,
        RecipeVersion $recipeVersion,
    ): JsonResponse|RecipeVersionResource {
        if ($recipeVersion->menu_id !== $menu->id) {
            abort(Response::HTTP_NOT_FOUND);
        }

        Gate::authorize('activate', $recipeVersion);

        $recipeVersion->load(['items.ingredient.baseUnit', 'items.unit']);

        foreach ($recipeVersion->items as $item) {
            $baseUnitId = $item->ingredient->base_unit_id;

            if (! $this->conversionService->canConvert($item->unit_id, $baseUnitId, $item->ingredient_id)) {
                return response()->json([
                    'error' => [
                        'code' => 'INVALID_CONVERSION',
                        'message' => "Bahan '{$item->ingredient->name}' tidak memiliki konversi valid dari satuan '{$item->unit->name}' ke base unit '{$item->ingredient->baseUnit->name}'.",
                    ],
                ], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
        }

        DB::transaction(function () use ($menu, $recipeVersion): void {
            RecipeVersion::query()
                ->where('menu_id', $menu->id)
                ->where('active', true)
                ->update(['active' => false]);

            $recipeVersion->update(['active' => true]);
        });

        return new RecipeVersionResource(
            $recipeVersion->refresh()->load(['yieldUnit', 'items.ingredient.baseUnit', 'items.unit']),
        );
    }
}
