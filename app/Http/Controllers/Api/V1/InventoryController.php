<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreAdjustmentRequest;
use App\Http\Requests\Api\V1\StoreReceiptRequest;
use App\Http\Requests\Api\V1\StoreWasteRequest;
use App\Http\Resources\IngredientResource;
use App\Http\Resources\StockMovementResource;
use App\Models\AuditLog;
use App\Models\Ingredient;
use App\Models\StockMovement;
use App\RoleCode;
use App\Services\InventoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class InventoryController extends Controller
{
    public function __construct(
        public InventoryService $inventoryService,
    ) {}

    public function balances(): AnonymousResourceCollection
    {
        $query = Ingredient::query()
            ->with(['baseUnit', 'purchaseUnit'])
            ->where('active', true)
            ->orderBy('name');

        if (request()->filled('q')) {
            $search = '%'.request()->string('q')->trim()->toString().'%';
            $query->where(function ($query) use ($search): void {
                $query->whereLike('name', $search)->orWhereLike('code', $search);
            });
        }

        if (request()->string('availability')->toString() === 'critical') {
            $query->whereRaw('physical_quantity - allocated_quantity <= 0');
        }

        $perPage = min(max(request()->integer('per_page', 20), 1), 100);

        return IngredientResource::collection($query->paginate($perPage));
    }

    public function movements(): AnonymousResourceCollection
    {
        $query = StockMovement::query()
            ->with(['ingredient.baseUnit', 'sourceUnit'])
            ->orderByDesc('created_at');

        if (request()->filled('ingredient_id')) {
            $query->where('ingredient_id', request()->string('ingredient_id')->toString());
        }

        if (request()->filled('movement_type')) {
            $query->where('movement_type', strtoupper(request()->string('movement_type')->trim()->toString()));
        }

        if (request()->filled('from')) {
            $query->where('created_at', '>=', request()->string('from')->toString());
        }

        if (request()->filled('to')) {
            $query->where('created_at', '<=', request()->string('to')->toString());
        }

        $perPage = min(max(request()->integer('per_page', 20), 1), 100);

        return StockMovementResource::collection($query->paginate($perPage));
    }

    public function receipt(StoreReceiptRequest $request): JsonResponse
    {
        $user = $request->user();
        if (! $user->hasAnyRole([RoleCode::OwnerAdmin, RoleCode::Inventory])) {
            throw new AccessDeniedHttpException('Anda tidak memiliki akses untuk mencatat penerimaan.');
        }

        $movement = $this->inventoryService->recordReceipt(
            actor: $user,
            data: $request->validated(),
        );

        return (new StockMovementResource($movement))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function waste(StoreWasteRequest $request): JsonResponse
    {
        $user = $request->user();
        if (! $user->hasAnyRole([RoleCode::OwnerAdmin, RoleCode::Inventory])) {
            throw new AccessDeniedHttpException('Anda tidak memiliki akses untuk mencatat waste/barang rusak.');
        }

        $movement = $this->inventoryService->recordWaste(
            actor: $user,
            data: $request->validated(),
        );

        return (new StockMovementResource($movement))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function adjustment(StoreAdjustmentRequest $request): JsonResponse
    {
        $user = $request->user();
        if (! $user->hasRole(RoleCode::OwnerAdmin)) {
            throw new AccessDeniedHttpException('Penyesuaian stok hanya boleh dilakukan oleh Owner/Admin.');
        }

        $movement = $this->inventoryService->recordAdjustment(
            actor: $user,
            data: $request->validated(),
        );

        return (new StockMovementResource($movement))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function auditLogs(): JsonResponse
    {
        $user = request()->user();
        if (! $user->hasRole(RoleCode::OwnerAdmin)) {
            throw new AccessDeniedHttpException('Akses audit log hanya untuk Owner/Admin.');
        }

        $query = AuditLog::query()->with('actor')->orderByDesc('created_at');

        if (request()->filled('action')) {
            $query->where('action', request()->string('action')->toString());
        }

        if (request()->filled('entity_type')) {
            $query->where('entity_type', request()->string('entity_type')->toString());
        }

        $perPage = min(max(request()->integer('per_page', 20), 1), 100);

        return response()->json($query->paginate($perPage));
    }
}
