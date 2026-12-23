<?php

namespace App\Http\Resources;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Order
 */
class OrderResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'order_number' => $this->order_number,
            'order_type' => $this->order_type,
            'customer_name' => $this->customer_name,
            'target_at' => $this->target_at?->toISOString(),
            'order_status' => $this->order_status,
            'is_late' => $this->isLate(),
            'payment_status' => $this->payment_status,
            'notes' => $this->notes,
            'created_by' => $this->created_by,
            'confirmed_at' => $this->confirmed_at?->toISOString(),
            'ready_at' => $this->ready_at?->toISOString(),
            'handed_over_at' => $this->handed_over_at?->toISOString(),
            'cancelled_at' => $this->cancelled_at?->toISOString(),
            'cancellation_reason' => $this->cancellation_reason,
            'lock_version' => $this->lock_version,
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
            'items' => OrderItemResource::collection($this->whenLoaded('items')),
            'allocations' => MaterialAllocationResource::collection($this->whenLoaded('allocations')),
            'production' => new ProductionResource($this->whenLoaded('production')),
            'delivery' => new OrderDeliveryResource($this->whenLoaded('delivery')),
            'payments' => PaymentResource::collection($this->whenLoaded('payments')),
            'billing' => $this->when(
                $this->relationLoaded('payments') && $this->relationLoaded('items'),
                fn (): array => [
                    'total_amount' => $this->totalAmount(),
                    'paid_amount' => $this->paidAmount(),
                    'remaining_amount' => $this->remainingAmount(),
                ],
            ),
        ];
    }
}
