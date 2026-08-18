<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{

    public function viewAny(User $user): bool
    {
        return $user->hasRole('Administrator');
    }

    public function view(User $user, User $model): bool
    {
        return $user->hasRole('Administrator');
    }

    public function create(User $user): bool
    {
        return $user->hasRole('Administrator');
    }

    public function update(User $user, User $model): bool
    {
        return $user->hasRole('Administrator');
    }

    public function delete(User $user, User $model): bool
    {
        return $user->hasRole('Administrator');
    }

    public function restore(User $user, User $model): bool
    {
        return $user->hasRole('Administrator');
    }

    public function forceDelete(User $user, User $model): bool
    {
        return $user->hasRole('Administrator');
    }
}
