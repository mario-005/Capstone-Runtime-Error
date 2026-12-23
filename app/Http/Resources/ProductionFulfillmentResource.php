<?php

namespace App\Http\Resources;

use App\Models\ProductionFulfillment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin ProductionFulfillment
 */
class ProductionFulfillmentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'production_id' => $this->production_id,
            'order_item_id' => $this->order_item_id,
            'order_item' => new OrderItemResource($this->whenLoaded('orderItem')),
            'quantity' => (float) $this->quantity,
            'recorded_by' => $this->recorded_by,
            'recorded_at' => $this->recorded_at?->toISOString(),
            'reason' => $this->reason,
        ];
    }
}
