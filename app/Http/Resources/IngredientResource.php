<?php

namespace App\Http\Resources;

use App\Models\Ingredient;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Ingredient
 */
class IngredientResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'name' => $this->name,
            'base_unit_id' => $this->base_unit_id,
            'base_unit' => new UnitResource($this->whenLoaded('baseUnit')),
            'purchase_unit_id' => $this->purchase_unit_id,
            'purchase_unit' => new UnitResource($this->whenLoaded('purchaseUnit')),
            'purchase_pack_quantity' => $this->purchase_pack_quantity !== null ? (float) $this->purchase_pack_quantity : null,
            'physical_quantity' => (float) $this->physical_quantity,
            'allocated_quantity' => (float) $this->allocated_quantity,
            'available_quantity' => (float) $this->available_quantity,
            'active' => $this->active,
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
