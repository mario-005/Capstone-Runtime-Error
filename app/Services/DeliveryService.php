<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderDelivery;
use App\Models\User;
use App\RoleCode;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class DeliveryService
{
    public function __construct(
        public ProductionService $productionService,
    ) {}

    /**
     * Set or change the destination. Allowed until the courier leaves.
     *
     * @param  array{address: string, recipient_contact: string}  $data
     */
    public function saveDestination(Order $order, int $lockVersion, array $data): Order
    {
        return DB::transaction(function () use ($order, $lockVersion, $data): Order {
            $order = $this->lockOrder($order, $lockVersion);

            if (in_array($order->order_status, ['HANDED_OVER', 'CANCELLED'], true)) {
                throw new ConflictHttpException('Alamat tidak dapat diubah karena pesanan sudah selesai atau dibatalkan.');
            }

            if ($order->delivery && $order->delivery->delivery_status !== 'PENDING') {
                throw new ConflictHttpException('Alamat tidak dapat diubah karena pesanan sudah dalam pengantaran.');
            }

            $order->delivery()->updateOrCreate([], [
                'address' => $data['address'],
                'recipient_contact' => $data['recipient_contact'],
            ]);

            return $this->bumpVersion($order);
        });
    }

    /**
     * The courier who starts the delivery becomes responsible for it.
     */
    public function start(Order $order, User $actor, int $lockVersion): Order
    {
        return DB::transaction(function () use ($order, $actor, $lockVersion): Order {
            $order = $this->lockOrder($order, $lockVersion);
            $delivery = $this->deliveryOf($order);

            if ($order->order_status !== 'READY' || $delivery->delivery_status !== 'PENDING') {
                throw new ConflictHttpException('Pengantaran hanya dapat dimulai untuk pesanan berstatus Siap yang belum diantar.');
            }

            $delivery->update([
                'delivery_status' => 'IN_TRANSIT',
                'courier_id' => $actor->id,
                'dispatched_at' => now(),
            ]);

            return $this->bumpVersion($order);
        });
    }

    public function complete(Order $order, User $actor, int $lockVersion): Order
    {
        return DB::transaction(function () use ($order, $actor, $lockVersion): Order {
            $order = $this->lockOrder($order, $lockVersion);
            $delivery = $this->deliveryOf($order);

            if ($delivery->delivery_status !== 'IN_TRANSIT') {
                throw new ConflictHttpException('Pesanan harus berstatus Dalam Pengantaran sebelum ditandai Telah Diterima.');
            }

            if ($delivery->courier_id !== $actor->id && ! $actor->hasRole(RoleCode::OwnerAdmin)) {
                throw new AccessDeniedHttpException('Pesanan ini sedang diantar oleh petugas lain.');
            }

            $delivery->update(['delivery_status' => 'DELIVERED', 'delivered_at' => now()]);

            return $this->productionService
                ->markHandedOver($order, $actor, $lockVersion)
                ->load(['items', 'delivery.courier']);
        });
    }

    private function lockOrder(Order $order, int $lockVersion): Order
    {
        $order = Order::query()->lockForUpdate()->findOrFail($order->id);

        if ($order->lock_version !== $lockVersion) {
            throw new ConflictHttpException('Versi data pesanan sudah berubah (stale version). Silakan muat ulang data.');
        }

        return $order;
    }

    private function deliveryOf(Order $order): OrderDelivery
    {
        return $order->delivery
            ?? throw new ConflictHttpException('Pesanan ini tidak memiliki alamat pengantaran.');
    }

    private function bumpVersion(Order $order): Order
    {
        $order->lock_version += 1;
        $order->save();

        return $order->load(['items', 'delivery.courier']);
    }
}
