<?php

namespace App\Policies;

use App\Models\Customer;
use App\Models\User;

class CustomerPolicy
{

    public function viewAny(User $user): bool
    {
        return $user->hasRole(['Administrator', 'Sales User']);
    }

    public function view(User $user, Customer $model): bool
    {
        return $user->hasRole(['Administrator', 'Sales User']);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(['Administrator', 'Sales User']);
    }

    public function update(User $user, Customer $model): bool
    {
        return $user->hasRole(['Administrator', 'Sales User']);
    }

    public function delete(User $user, Customer $model): bool
    {
        return $user->hasRole(['Administrator', 'Sales User']);
    }

    public function restore(User $user, Customer $model): bool
    {
        return $user->hasRole(['Administrator', 'Sales User']);
    }

    public function forceDelete(User $user, Customer $model): bool
    {
        return $user->hasRole(['Administrator', 'Sales User']);
    }
}
