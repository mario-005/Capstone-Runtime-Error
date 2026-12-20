<?php

namespace App\Http\Resources;

use App\Models\MaterialUsage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin MaterialUsage
 */
class MaterialUsageResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'production_id' => $this->production_id,
            'ingredient_id' => $this->ingredient_id,
            'ingredient' => new IngredientResource($this->whenLoaded('ingredient')),
            'source_quantity' => (float) $this->source_quantity,
            'source_unit_id' => $this->source_unit_id,
            'source_unit' => new UnitResource($this->whenLoaded('sourceUnit')),
            'conversion_factor' => (float) $this->conversion_factor,
            'quantity' => (float) $this->quantity,
            'reason' => $this->reason,
            'created_by' => $this->created_by,
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
