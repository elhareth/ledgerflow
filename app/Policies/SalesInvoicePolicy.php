<?php

namespace App\Policies;

use App\Models\SalesInvoice;
use App\Models\User;

class SalesInvoicePolicy
{

    public function viewAny(User $user): bool
    {
        return $user->hasRole(['Administrator', 'Sales User']);
    }

    public function view(User $user, SalesInvoice $salesInvoice): bool
    {
        return $user->hasRole(['Administrator', 'Sales User']);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(['Administrator', 'Sales User']);
    }

    public function update(User $user, SalesInvoice $salesInvoice): bool
    {
        if ($salesInvoice->status !== 'draft') {
            return false;
        }
        return $user->hasRole(['Administrator', 'Sales User']);
    }

    public function delete(User $user, SalesInvoice $salesInvoice): bool
    {
        if ($salesInvoice->status !== 'draft') {
            return false;
        }
        return $user->hasRole(['Administrator', 'Sales User']);
    }

    public function restore(User $user, SalesInvoice $salesInvoice): bool
    {
        return $user->hasRole(['Administrator', 'Sales User']);
    }

    public function forceDelete(User $user, SalesInvoice $salesInvoice): bool
    {
        return $user->hasRole(['Administrator', 'Sales User']);
    }

    public function confirm(User $user, SalesInvoice $salesInvoice): bool
    {
        return $user->hasRole(['Administrator', 'Sales User']);
    }

    public function cancel(User $user, SalesInvoice $salesInvoice): bool
    {
        return $user->hasRole(['Administrator', 'Sales User']);
    }
}
