<?php

namespace App\Http\Resources;

use App\Models\OrderDelivery;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin OrderDelivery
 */
class OrderDeliveryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'address' => $this->address,
            'recipient_contact' => $this->recipient_contact,
            'courier_id' => $this->courier_id,
            'courier_name' => $this->courier?->name,
            'delivery_status' => $this->delivery_status,
            'dispatched_at' => $this->dispatched_at?->toISOString(),
            'delivered_at' => $this->delivered_at?->toISOString(),
        ];
    }
}
