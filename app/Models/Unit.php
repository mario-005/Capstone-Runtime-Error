<?php

namespace App\Models;

use Database\Factories\UnitFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['code', 'name', 'dimension', 'decimal_places', 'active'])]
class Unit extends Model
{
    /** @use HasFactory<UnitFactory> */
    use HasFactory, HasUuids;

    /**
     * @return HasMany<Ingredient, $this>
     */
    public function baseIngredients(): HasMany
    {
        return $this->hasMany(Ingredient::class, 'base_unit_id');
    }

    /**
     * @return HasMany<Ingredient, $this>
     */
    public function purchaseIngredients(): HasMany
    {
        return $this->hasMany(Ingredient::class, 'purchase_unit_id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'decimal_places' => 'integer',
            'active' => 'boolean',
        ];
    }
}
