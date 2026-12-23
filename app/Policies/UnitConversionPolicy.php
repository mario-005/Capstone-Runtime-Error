<?php

namespace App\Policies;

use App\Models\UnitConversion;
use App\Models\User;
use App\RoleCode;

class UnitConversionPolicy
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
    public function view(User $user, UnitConversion $conversion): bool
    {
        return $user->hasAnyRole(RoleCode::cases());
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->hasAnyRole([RoleCode::OwnerAdmin, RoleCode::Inventory]);
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, UnitConversion $conversion): bool
    {
        return $user->hasAnyRole([RoleCode::OwnerAdmin, RoleCode::Inventory]);
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, UnitConversion $conversion): bool
    {
        return false;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, UnitConversion $conversion): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, UnitConversion $conversion): bool
    {
        return false;
    }
}
