<?php

namespace App\Http\Resources;

use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin StockMovement
 */
class StockMovementResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'ingredient_id' => $this->ingredient_id,
            'ingredient' => new IngredientResource($this->whenLoaded('ingredient')),
            'movement_type' => $this->movement_type,
            'direction' => $this->direction,
            'source_quantity' => (float) $this->source_quantity,
            'source_unit_id' => $this->source_unit_id,
            'source_unit' => new UnitResource($this->whenLoaded('sourceUnit')),
            'conversion_factor' => (float) $this->conversion_factor,
            'quantity' => (float) $this->quantity,
            'reason' => $this->reason,
            'reference_number' => $this->reference_number,
            'reference_type' => $this->reference_type,
            'created_by' => $this->created_by,
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
