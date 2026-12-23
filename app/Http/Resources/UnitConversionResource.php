<?php

namespace App\Http\Resources;

use App\Models\UnitConversion;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin UnitConversion
 */
class UnitConversionResource extends JsonResource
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
            'ingredient_id' => $this->ingredient_id,
            'ingredient' => new IngredientResource($this->whenLoaded('ingredient')),
            'from_unit_id' => $this->from_unit_id,
            'from_unit' => new UnitResource($this->whenLoaded('fromUnit')),
            'to_unit_id' => $this->to_unit_id,
            'to_unit' => new UnitResource($this->whenLoaded('toUnit')),
            'factor' => (float) $this->factor,
            'source_note' => $this->source_note,
            'verified_by' => $this->verified_by,
            'verified_at' => $this->verified_at?->toISOString(),
            'active' => $this->active,
        ];
    }
}
