<?php

namespace App\Http\Resources;

use App\Models\OrderRequirement;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin OrderRequirement
 */
class OrderRequirementResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'order_item_id' => $this->order_item_id,
            'ingredient_id' => $this->ingredient_id,
            'ingredient' => new IngredientResource($this->whenLoaded('ingredient')),
            'recipe_version_id' => $this->recipe_version_id,
            'source_quantity' => (float) $this->source_quantity,
            'source_unit_id' => $this->source_unit_id,
            'source_unit' => new UnitResource($this->whenLoaded('sourceUnit')),
            'conversion_factor' => (float) $this->conversion_factor,
            'required_quantity' => (float) $this->required_quantity,
            'rounding_mode' => $this->rounding_mode,
            'rounded_quantity' => (float) $this->rounded_quantity,
            'base_unit_id' => $this->base_unit_id,
            'base_unit' => new UnitResource($this->whenLoaded('baseUnit')),
            'shortage_quantity' => (float) $this->shortage_quantity,
        ];
    }
}
