<?php

namespace App\Models;

use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'order_number',
    'order_type',
    'customer_name',
    'target_at',
    'order_status',
    'payment_status',
    'notes',
    'created_by',
    'confirmed_at',
    'ready_at',
    'handed_over_at',
    'cancelled_at',
    'cancelled_by',
    'cancellation_reason',
    'lock_version',
])]
class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory, HasUuids;

    /**
     * @return HasMany<OrderItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * @return HasOne<Production, $this>
     */
    public function production(): HasOne
    {
        return $this->hasOne(Production::class);
    }

    /**
     * @return HasManyThrough<OrderRequirement, OrderItem, $this>
     */
    public function requirements(): HasManyThrough
    {
        return $this->hasManyThrough(OrderRequirement::class, OrderItem::class);
    }

    /**
     * @return HasMany<MaterialAllocation, $this>
     */
    public function allocations(): HasMany
    {
        return $this->hasMany(MaterialAllocation::class);
    }

    /**
     * @return HasOne<OrderDelivery, $this>
     */
    public function delivery(): HasOne
    {
        return $this->hasOne(OrderDelivery::class);
    }

    /**
     * @return HasMany<Payment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->orderBy('paid_at');
    }

    public function totalAmount(): float
    {
        return round($this->items->sum(
            fn (OrderItem $item): float => (float) $item->quantity * (float) $item->unit_price,
        ), 2);
    }

    public function paidAmount(): float
    {
        return round((float) $this->payments->sum('amount'), 2);
    }

    /**
     * Orders marked PAID before payments were recorded have no payment rows, so they owe nothing.
     */
    public function remainingAmount(): float
    {
        return $this->payment_status === 'PAID'
            ? 0.0
            : max(0.0, round($this->totalAmount() - $this->paidAmount(), 2));
    }

    /**
     * An order is late once its hand-over, or the current time while it is still open, passes the target time.
     */
    public function isLate(): bool
    {
        if (in_array($this->order_status, ['DRAFT', 'CANCELLED'], true) || $this->target_at === null) {
            return false;
        }

        return ($this->handed_over_at ?? now())->greaterThan($this->target_at);
    }

    /**
     * @param  Builder<Order>  $query
     */
    #[Scope]
    protected function late(Builder $query): void
    {
        $query->whereNotIn('order_status', ['DRAFT', 'CANCELLED'])
            ->where(fn (Builder $query) => $query
                ->whereColumn('handed_over_at', '>', 'target_at')
                ->orWhere(fn (Builder $query) => $query->whereNull('handed_over_at')->where('target_at', '<', now())));
    }

    /**
     * @return HasMany<OrderStatusHistory, $this>
     */
    public function statusHistories(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function canceller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'target_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'ready_at' => 'datetime',
            'handed_over_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'lock_version' => 'integer',
        ];
    }
}
