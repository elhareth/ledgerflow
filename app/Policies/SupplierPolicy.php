<?php

namespace App\Policies;

use App\Models\Supplier;
use App\Models\User;

class SupplierPolicy
{

    public function viewAny(User $user): bool
    {
        return $user->hasRole(['Administrator', 'Inventory User']);
    }

    public function view(User $user, Supplier $model): bool
    {
        return $user->hasRole(['Administrator', 'Inventory User']);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(['Administrator', 'Inventory User']);
    }

    public function update(User $user, Supplier $model): bool
    {
        return $user->hasRole(['Administrator', 'Inventory User']);
    }

    public function delete(User $user, Supplier $model): bool
    {
        return $user->hasRole(['Administrator', 'Inventory User']);
    }

    public function restore(User $user, Supplier $model): bool
    {
        return $user->hasRole(['Administrator', 'Inventory User']);
    }

    public function forceDelete(User $user, Supplier $model): bool
    {
        return $user->hasRole(['Administrator', 'Inventory User']);
    }
}
