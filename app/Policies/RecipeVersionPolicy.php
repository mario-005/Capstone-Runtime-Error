<?php

namespace App\Policies;

use App\Models\RecipeVersion;
use App\Models\User;
use App\RoleCode;

class RecipeVersionPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(RoleCode::cases());
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, RecipeVersion $recipeVersion): bool
    {
        return $user->hasAnyRole(RoleCode::cases());
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->hasRole(RoleCode::OwnerAdmin);
    }

    /**
     * Determine whether the user can activate the model.
     */
    public function activate(User $user, RecipeVersion $recipeVersion): bool
    {
        return $user->hasRole(RoleCode::OwnerAdmin);
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, RecipeVersion $recipeVersion): bool
    {
        return false;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, RecipeVersion $recipeVersion): bool
    {
        return false;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, RecipeVersion $recipeVersion): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, RecipeVersion $recipeVersion): bool
    {
        return false;
    }
}
