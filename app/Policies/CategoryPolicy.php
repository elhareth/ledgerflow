<?php

namespace App\Policies;

use App\Models\Category;
use App\Models\User;

class CategoryPolicy
{

    public function viewAny(User $user): bool
    {
        return $user->hasRole(['Administrator', 'Sales User', 'Inventory User']);
    }

    public function view(User $user, Category $model): bool
    {
        return $user->hasRole(['Administrator', 'Sales User', 'Inventory User']);
    }

    public function create(User $user): bool
    {
        return $user->hasRole('Administrator');
    }

    public function update(User $user, Category $model): bool
    {
        return $user->hasRole('Administrator');
    }

    public function delete(User $user, Category $model): bool
    {
        return $user->hasRole('Administrator');
    }

    public function restore(User $user, Category $model): bool
    {
        return $user->hasRole('Administrator');
    }

    public function forceDelete(User $user, Category $model): bool
    {
        return $user->hasRole('Administrator');
    }
}
