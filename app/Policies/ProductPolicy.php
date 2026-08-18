<?php

namespace App\Policies;

use App\Models\Product;
use App\Models\User;

class ProductPolicy
{

    public function viewAny(User $user): bool
    {
        return $user->hasRole(['Administrator', 'Sales User', 'Inventory User']);
    }

    public function view(User $user, Product $model): bool
    {
        return $user->hasRole(['Administrator', 'Sales User', 'Inventory User']);
    }

    public function create(User $user): bool
    {
        return $user->hasRole('Administrator');
    }

    public function update(User $user, Product $model): bool
    {
        return $user->hasRole('Administrator');
    }

    public function delete(User $user, Product $model): bool
    {
        return $user->hasRole('Administrator');
    }

    public function restore(User $user, Product $model): bool
    {
        return $user->hasRole('Administrator');
    }

    public function forceDelete(User $user, Product $model): bool
    {
        return $user->hasRole('Administrator');
    }
}
