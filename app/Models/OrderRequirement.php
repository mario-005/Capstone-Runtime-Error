<?php

namespace App\Models;

use Database\Factories\OrderRequirementFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'order_item_id',
    'ingredient_id',
    'recipe_version_id',
    'source_quantity',
    'source_unit_id',
    'conversion_factor',
    'required_quantity',
    'rounding_mode',
    'rounded_quantity',
    'base_unit_id',
    'shortage_quantity',
])]
class OrderRequirement extends Model
{
    /** @use HasFactory<OrderRequirementFactory> */
    use HasFactory, HasUuids;

    public $timestamps = false;

    /**
     * @return BelongsTo<OrderItem, $this>
     */
    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    /**
     * @return BelongsTo<Ingredient, $this>
     */
    public function ingredient(): BelongsTo
    {
        return $this->belongsTo(Ingredient::class);
    }

    /**
     * @return BelongsTo<RecipeVersion, $this>
     */
    public function recipeVersion(): BelongsTo
    {
        return $this->belongsTo(RecipeVersion::class);
    }

    /**
     * @return BelongsTo<Unit, $this>
     */
    public function sourceUnit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'source_unit_id');
    }

    /**
     * @return BelongsTo<Unit, $this>
     */
    public function baseUnit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'base_unit_id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'source_quantity' => 'decimal:4',
            'conversion_factor' => 'decimal:6',
            'required_quantity' => 'decimal:4',
            'rounded_quantity' => 'decimal:4',
            'shortage_quantity' => 'decimal:4',
        ];
    }
}
