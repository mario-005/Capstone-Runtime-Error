<?php

namespace App\Http\Resources;

use App\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin OrderItem
 */
class OrderItemResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'order_id' => $this->order_id,
            'menu_id' => $this->menu_id,
            'menu_name_snapshot' => $this->menu_name_snapshot,
            'quantity' => (float) $this->quantity,
            'fulfilled_quantity' => (float) $this->fulfilled_quantity,
            'notes' => $this->notes,
            'unit_price' => $this->unit_price !== null ? (float) $this->unit_price : null,
            'requirements' => OrderRequirementResource::collection($this->whenLoaded('requirements')),
        ];
    }
}
