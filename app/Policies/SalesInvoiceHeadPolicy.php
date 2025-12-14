<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\SalesInvoiceHead;
use Illuminate\Auth\Access\HandlesAuthorization;

class SalesInvoiceHeadPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:SalesInvoiceHead');
    }

    public function view(AuthUser $authUser, SalesInvoiceHead $salesInvoiceHead): bool
    {
        return $authUser->can('View:SalesInvoiceHead');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:SalesInvoiceHead');
    }

    public function update(AuthUser $authUser, SalesInvoiceHead $salesInvoiceHead): bool
    {
        return $authUser->can('Update:SalesInvoiceHead');
    }

    public function delete(AuthUser $authUser, SalesInvoiceHead $salesInvoiceHead): bool
    {
        return $authUser->can('Delete:SalesInvoiceHead');
    }

    public function restore(AuthUser $authUser, SalesInvoiceHead $salesInvoiceHead): bool
    {
        return $authUser->can('Restore:SalesInvoiceHead');
    }

    public function forceDelete(AuthUser $authUser, SalesInvoiceHead $salesInvoiceHead): bool
    {
        return $authUser->can('ForceDelete:SalesInvoiceHead');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:SalesInvoiceHead');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:SalesInvoiceHead');
    }

    public function replicate(AuthUser $authUser, SalesInvoiceHead $salesInvoiceHead): bool
    {
        return $authUser->can('Replicate:SalesInvoiceHead');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:SalesInvoiceHead');
    }

}