<?php

namespace App\Models;

use Database\Factories\MenuFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['code', 'name', 'price', 'active'])]
class Menu extends Model
{
    /** @use HasFactory<MenuFactory> */
    use HasFactory, HasUuids;

    /**
     * @return HasMany<RecipeVersion, $this>
     */
    public function recipeVersions(): HasMany
    {
        return $this->hasMany(RecipeVersion::class);
    }

    /**
     * @return HasOne<RecipeVersion, $this>
     */
    public function activeRecipeVersion(): HasOne
    {
        return $this->hasOne(RecipeVersion::class)->where('active', true);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['price' => 'decimal:2', 'active' => 'boolean'];
    }
}
