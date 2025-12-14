<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\SalesInvoiceDetail;
use Illuminate\Auth\Access\HandlesAuthorization;

class SalesInvoiceDetailPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:SalesInvoiceDetail');
    }

    public function view(AuthUser $authUser, SalesInvoiceDetail $salesInvoiceDetail): bool
    {
        return $authUser->can('View:SalesInvoiceDetail');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:SalesInvoiceDetail');
    }

    public function update(AuthUser $authUser, SalesInvoiceDetail $salesInvoiceDetail): bool
    {
        return $authUser->can('Update:SalesInvoiceDetail');
    }

    public function delete(AuthUser $authUser, SalesInvoiceDetail $salesInvoiceDetail): bool
    {
        return $authUser->can('Delete:SalesInvoiceDetail');
    }

    public function restore(AuthUser $authUser, SalesInvoiceDetail $salesInvoiceDetail): bool
    {
        return $authUser->can('Restore:SalesInvoiceDetail');
    }

    public function forceDelete(AuthUser $authUser, SalesInvoiceDetail $salesInvoiceDetail): bool
    {
        return $authUser->can('ForceDelete:SalesInvoiceDetail');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:SalesInvoiceDetail');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:SalesInvoiceDetail');
    }

    public function replicate(AuthUser $authUser, SalesInvoiceDetail $salesInvoiceDetail): bool
    {
        return $authUser->can('Replicate:SalesInvoiceDetail');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:SalesInvoiceDetail');
    }

}