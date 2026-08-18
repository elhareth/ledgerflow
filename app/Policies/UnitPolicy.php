<?php

namespace App\Policies;

use App\Models\Unit;
use App\Models\User;

class UnitPolicy
{

    public function viewAny(User $user): bool
    {
        return $user->hasRole(['Administrator', 'Sales User', 'Inventory User']);
    }

    public function view(User $user, Unit $model): bool
    {
        return $user->hasRole(['Administrator', 'Sales User', 'Inventory User']);
    }

    public function create(User $user): bool
    {
        return $user->hasRole('Administrator');
    }

    public function update(User $user, Unit $model): bool
    {
        return $user->hasRole('Administrator');
    }

    public function delete(User $user, Unit $model): bool
    {
        return $user->hasRole('Administrator');
    }

    public function restore(User $user, Unit $model): bool
    {
        return $user->hasRole('Administrator');
    }

    public function forceDelete(User $user, Unit $model): bool
    {
        return $user->hasRole('Administrator');
    }
}
