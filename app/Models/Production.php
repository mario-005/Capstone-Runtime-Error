<?php

namespace App\Models;

use Database\Factories\ProductionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'order_id',
    'production_status',
    'started_at',
    'completed_at',
    'notes',
    'lock_version',
])]
class Production extends Model
{
    /** @use HasFactory<ProductionFactory> */
    use HasFactory, HasUuids;

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * @return HasMany<ProductionFulfillment, $this>
     */
    public function fulfillments(): HasMany
    {
        return $this->hasMany(ProductionFulfillment::class);
    }

    /**
     * @return HasMany<MaterialUsage, $this>
     */
    public function usages(): HasMany
    {
        return $this->hasMany(MaterialUsage::class);
    }

    /**
     * @return HasMany<ProductionStatusHistory, $this>
     */
    public function statusHistories(): HasMany
    {
        return $this->hasMany(ProductionStatusHistory::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
            'lock_version' => 'integer',
        ];
    }
}
