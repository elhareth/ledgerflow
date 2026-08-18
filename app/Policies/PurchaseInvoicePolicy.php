<?php

namespace App\Policies;

use App\Models\PurchaseInvoice;
use App\Models\User;

class PurchaseInvoicePolicy
{

    public function viewAny(User $user): bool
    {
        return $user->hasRole(['Administrator', 'Inventory User']);
    }

    public function view(User $user, PurchaseInvoice $model): bool
    {
        return $user->hasRole(['Administrator', 'Inventory User']);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(['Administrator', 'Inventory User']);
    }

    public function update(User $user, PurchaseInvoice $model): bool
    {
        if ($model->status !== 'draft') {
            return false;
        }
        return $user->hasRole(['Administrator', 'Inventory User']);
    }

    public function delete(User $user, PurchaseInvoice $model): bool
    {
        if ($model->status !== 'draft') {
            return false;
        }
        return $user->hasRole(['Administrator', 'Inventory User']);
    }

    public function restore(User $user, PurchaseInvoice $model): bool
    {
        return $user->hasRole(['Administrator', 'Inventory User']);
    }

    public function forceDelete(User $user, PurchaseInvoice $model): bool
    {
        return $user->hasRole(['Administrator', 'Inventory User']);
    }

    public function confirm(User $user, PurchaseInvoice $model): bool
    {
        return $user->hasRole(['Administrator', 'Inventory User']);
    }

    public function cancel(User $user, PurchaseInvoice $model): bool
    {
        return $user->hasRole(['Administrator', 'Inventory User']);
    }
}
