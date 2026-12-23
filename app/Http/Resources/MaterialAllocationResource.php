<?php

namespace App\Http\Resources;

use App\Models\MaterialAllocation;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin MaterialAllocation
 */
class MaterialAllocationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'order_id' => $this->order_id,
            'ingredient_id' => $this->ingredient_id,
            'ingredient' => new IngredientResource($this->whenLoaded('ingredient')),
            'allocated_quantity' => (float) $this->allocated_quantity,
            'consumed_quantity' => (float) $this->consumed_quantity,
            'released_quantity' => (float) $this->released_quantity,
            'remaining_quantity' => (float) $this->remaining_quantity,
            'status' => $this->status,
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
