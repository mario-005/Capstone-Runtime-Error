<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;
use App\RoleCode;

class OrderPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(RoleCode::cases());
    }

    public function view(User $user, Order $order): bool
    {
        return $user->hasAnyRole(RoleCode::cases());
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole([RoleCode::OwnerAdmin, RoleCode::OrderClerk]);
    }

    public function update(User $user, Order $order): bool
    {
        return $user->hasAnyRole([RoleCode::OwnerAdmin, RoleCode::OrderClerk]);
    }

    public function confirm(User $user, Order $order): bool
    {
        return $user->hasAnyRole([RoleCode::OwnerAdmin, RoleCode::OrderClerk]);
    }

    public function cancel(User $user, Order $order): bool
    {
        return $user->hasAnyRole([RoleCode::OwnerAdmin, RoleCode::OrderClerk]);
    }

    public function delete(User $user, Order $order): bool
    {
        return false;
    }
}
