<?php

namespace App\Models;

use Database\Factories\MaterialAllocationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'order_id',
    'ingredient_id',
    'allocated_quantity',
    'consumed_quantity',
    'released_quantity',
    'status',
])]
class MaterialAllocation extends Model
{
    /** @use HasFactory<MaterialAllocationFactory> */
    use HasFactory, HasUuids;

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * @return BelongsTo<Ingredient, $this>
     */
    public function ingredient(): BelongsTo
    {
        return $this->belongsTo(Ingredient::class);
    }

    /**
     * @return Attribute<float, never>
     */
    protected function remainingQuantity(): Attribute
    {
        return Attribute::make(
            get: fn (): float => max(
                0,
                (float) $this->allocated_quantity - (float) $this->consumed_quantity - (float) $this->released_quantity,
            ),
        );
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'allocated_quantity' => 'decimal:3',
            'consumed_quantity' => 'decimal:3',
            'released_quantity' => 'decimal:3',
        ];
    }
}
