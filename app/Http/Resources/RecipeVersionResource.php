<?php

namespace App\Http\Resources;

use App\Models\RecipeVersion;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin RecipeVersion
 */
class RecipeVersionResource extends JsonResource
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
            'menu_id' => $this->menu_id,
            'version_no' => $this->version_no,
            'recipe_type' => $this->recipe_type,
            'yield_quantity' => (float) $this->yield_quantity,
            'yield_unit_id' => $this->yield_unit_id,
            'yield_unit' => new UnitResource($this->whenLoaded('yieldUnit')),
            'active' => $this->active,
            'created_by' => $this->created_by,
            'created_at' => $this->created_at?->toISOString(),
            'items' => RecipeItemResource::collection($this->whenLoaded('items')),
        ];
    }
}
