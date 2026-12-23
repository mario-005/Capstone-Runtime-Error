<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\CancelOrderRequest;
use App\Http\Requests\Api\V1\ConfirmOrderRequest;
use App\Http\Requests\Api\V1\StoreOrderRequest;
use App\Http\Requests\Api\V1\UpdateOrderRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

class OrderController extends Controller
{
    public function __construct(
        public OrderService $orderService,
    ) {}

    public function index(): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Order::class);

        $query = Order::query()
            ->with(['items.requirements', 'allocations', 'delivery.courier'])
            ->orderByDesc('created_at');

        if (request()->filled('q')) {
            $search = '%'.request()->string('q')->trim()->toString().'%';
            $query->where(function ($query) use ($search): void {
                $query->whereLike('order_number', $search)
                    ->orWhereLike('customer_name', $search);
            });
        }

        if (request()->filled('order_type')) {
            $query->where('order_type', strtoupper(request()->string('order_type')->trim()->toString()));
        }

        if (request()->filled('order_status')) {
            $query->where('order_status', strtoupper(request()->string('order_status')->trim()->toString()));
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

    public function store(StoreOrderRequest $request): JsonResponse
    {
        Gate::authorize('create', Order::class);

        $order = $this->orderService->createDraftOrder(
            actor: $request->user(),
            data: $request->validated(),
        );

        return (new OrderResource($order))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function show(Order $order): OrderResource
    {
        Gate::authorize('view', $order);

        return new OrderResource(
            $order->load([
                'items.requirements.sourceUnit',
                'items.requirements.baseUnit',
                'items.requirements.ingredient',
                'allocations.ingredient.baseUnit',
                'production.usages',
                'payments.recorder',
                'delivery.courier',
            ]),
        );
    }

    public function update(UpdateOrderRequest $request, Order $order): OrderResource
    {
        Gate::authorize('update', $order);

        return new OrderResource($this->orderService->updateOrder(
            order: $order,
            actor: $request->user(),
            data: $request->validated(),
            lockVersion: $request->integer('lock_version'),
        ));
    }

    public function confirm(ConfirmOrderRequest $request, Order $order): OrderResource
    {
        Gate::authorize('confirm', $order);

        $confirmed = $this->orderService->confirmOrder(
            order: $order,
            actor: $request->user(),
            lockVersion: $request->integer('lock_version'),
            allowShortage: $request->boolean('allow_shortage', false),
        );

        return new OrderResource($confirmed);
    }

    public function cancel(CancelOrderRequest $request, Order $order): OrderResource
    {
        Gate::authorize('cancel', $order);

        $cancelled = $this->orderService->cancelOrder(
            order: $order,
            actor: $request->user(),
            lockVersion: $request->integer('lock_version'),
            reason: $request->filled('reason') ? $request->string('reason')->toString() : null,
        );

        return new OrderResource($cancelled);
    }
}
