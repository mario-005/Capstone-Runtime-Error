<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\LockVersionRequest;
use App\Http\Requests\Api\V1\StoreFulfillmentRequest;
use App\Http\Requests\Api\V1\StoreUsageRequest;
use App\Http\Resources\MaterialUsageResource;
use App\Http\Resources\OrderResource;
use App\Http\Resources\ProductionFulfillmentResource;
use App\Http\Resources\ProductionResource;
use App\Models\Order;
use App\RoleCode;
use App\Services\ProductionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

class ProductionController extends Controller
{
    public function __construct(
        public ProductionService $productionService,
    ) {}

    public function queue(): AnonymousResourceCollection
    {
        $query = Order::query()
            ->with(['items.menu', 'items.requirements.ingredient', 'allocations', 'production'])
            ->whereIn('order_status', ['CONFIRMED', 'IN_PREPARATION', 'PARTIALLY_FULFILLED'])
            ->orderBy('target_at');

        if (request()->filled('order_type')) {
            $query->where('order_type', strtoupper(request()->string('order_type')->trim()->toString()));
        }

        if (request()->filled('from')) {
            $query->where('target_at', '>=', request()->string('from')->toString());
        }

        if (request()->filled('to')) {
            $query->where('target_at', '<=', request()->string('to')->toString());
        }

        $perPage = min(max(request()->integer('per_page', 20), 1), 100);

        return OrderResource::collection($query->paginate($perPage));
    }

    public function start(LockVersionRequest $request, Order $order): JsonResponse
    {
        $user = $request->user();
        if (! $user->hasAnyRole([RoleCode::Kitchen, RoleCode::OwnerAdmin])) {
            throw new AccessDeniedHttpException('Hanya petugas dapur atau owner yang dapat memulai produksi.');
        }

        $production = $this->productionService->startProduction(
            order: $order,
            actor: $user,
            lockVersion: $request->integer('lock_version'),
        );

        return (new ProductionResource($production))
            ->response()
            ->setStatusCode(Response::HTTP_OK);
    }

    public function usage(StoreUsageRequest $request, Order $order): JsonResponse
    {
        $user = $request->user();
        if (! $user->hasAnyRole([RoleCode::Kitchen, RoleCode::OwnerAdmin, RoleCode::Inventory])) {
            throw new AccessDeniedHttpException('Anda tidak memiliki akses untuk mencatat pemakaian bahan produksi.');
        }

        $idempotencyKey = trim((string) $request->header('Idempotency-Key'));
        if ($idempotencyKey === '' || strlen($idempotencyKey) > 100) {
            throw new BadRequestHttpException('Header Idempotency-Key wajib diisi (maksimal 100 karakter) agar pemakaian bahan tidak tercatat ganda.');
        }

        $usage = $this->productionService->recordUsage(
            order: $order,
            actor: $user,
            data: $request->validated(),
            lockVersion: $request->integer('lock_version'),
            idempotencyKey: $idempotencyKey,
        );

        return (new MaterialUsageResource($usage))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function fulfillment(StoreFulfillmentRequest $request, Order $order): JsonResponse
    {
        $user = $request->user();
        if (! $user->hasAnyRole([RoleCode::Kitchen, RoleCode::OwnerAdmin])) {
            throw new AccessDeniedHttpException('Hanya petugas dapur atau owner yang dapat mencatat pemenuhan produksi.');
        }

        $fulfillment = $this->productionService->recordFulfillment(
            order: $order,
            actor: $user,
            data: $request->validated(),
            lockVersion: $request->integer('lock_version'),
        );

        return (new ProductionFulfillmentResource($fulfillment))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function ready(LockVersionRequest $request, Order $order): OrderResource
    {
        $user = $request->user();
        if (! $user->hasAnyRole([RoleCode::Kitchen, RoleCode::OwnerAdmin])) {
            throw new AccessDeniedHttpException('Hanya petugas dapur atau owner yang dapat menandai pesanan siap.');
        }

        $readyOrder = $this->productionService->markReady(
            order: $order,
            actor: $user,
            lockVersion: $request->integer('lock_version'),
        );

        return new OrderResource($readyOrder);
    }

    public function handOver(LockVersionRequest $request, Order $order): OrderResource
    {
        $user = $request->user();
        if (! $user->hasAnyRole([RoleCode::OrderClerk, RoleCode::OwnerAdmin])) {
            throw new AccessDeniedHttpException('Hanya kasir atau owner yang dapat menandai pesanan telah diserahkan.');
        }

        $handedOverOrder = $this->productionService->markHandedOver(
            order: $order,
            actor: $user,
            lockVersion: $request->integer('lock_version'),
        );

        return new OrderResource($handedOverOrder);
    }
}
