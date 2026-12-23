<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\LockVersionRequest;
use App\Http\Requests\Api\V1\SaveDeliveryRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Models\User;
use App\RoleCode;
use App\Services\DeliveryService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class DeliveryController extends Controller
{
    public function __construct(
        public DeliveryService $deliveryService,
    ) {}

    /**
     * Orders to deliver, earliest target first. With status=DELIVERED: received orders, latest first.
     */
    public function index(): AnonymousResourceCollection
    {
        if (! request()->user()->hasAnyRole([RoleCode::Delivery, RoleCode::OrderClerk, RoleCode::OwnerAdmin])) {
            throw new AccessDeniedHttpException('Anda tidak memiliki akses ke daftar pengantaran.');
        }

        $isDelivered = request()->string('status')->upper()->toString() === 'DELIVERED';

        $query = Order::query()
            ->with(['items', 'payments.recorder', 'delivery.courier'])
            ->whereHas('delivery')
            ->where('order_status', $isDelivered ? 'HANDED_OVER' : 'READY')
            ->orderBy($isDelivered ? 'handed_over_at' : 'target_at', $isDelivered ? 'desc' : 'asc');

        $perPage = min(max(request()->integer('per_page', 50), 1), 100);

        return OrderResource::collection($query->paginate($perPage));
    }

    public function save(SaveDeliveryRequest $request, Order $order): OrderResource
    {
        if (! $request->user()->hasAnyRole([RoleCode::OrderClerk, RoleCode::OwnerAdmin])) {
            throw new AccessDeniedHttpException('Hanya kasir atau owner yang dapat mengisi alamat pengantaran.');
        }

        return new OrderResource($this->deliveryService->saveDestination(
            order: $order,
            lockVersion: $request->integer('lock_version'),
            data: $request->safe(['address', 'recipient_contact']),
        ));
    }

    public function start(LockVersionRequest $request, Order $order): OrderResource
    {
        $this->ensureCanDeliver($request->user());

        return new OrderResource($this->deliveryService->start($order, $request->user(), $request->integer('lock_version')));
    }

    public function complete(LockVersionRequest $request, Order $order): OrderResource
    {
        $this->ensureCanDeliver($request->user());

        return new OrderResource($this->deliveryService->complete($order, $request->user(), $request->integer('lock_version')));
    }

    private function ensureCanDeliver(User $user): void
    {
        if (! $user->hasAnyRole([RoleCode::Delivery, RoleCode::OwnerAdmin])) {
            throw new AccessDeniedHttpException('Hanya petugas pengantaran atau owner yang dapat memperbarui status pengantaran.');
        }
    }
}
