<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\DeliveryOrder;
use Illuminate\Auth\Access\HandlesAuthorization;

class DeliveryOrderPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:DeliveryOrder');
    }

    public function view(AuthUser $authUser, DeliveryOrder $deliveryOrder): bool
    {
        return $authUser->can('View:DeliveryOrder');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:DeliveryOrder');
    }

    public function update(AuthUser $authUser, DeliveryOrder $deliveryOrder): bool
    {
        return $authUser->can('Update:DeliveryOrder');
    }

    public function delete(AuthUser $authUser, DeliveryOrder $deliveryOrder): bool
    {
        return $authUser->can('Delete:DeliveryOrder');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:DeliveryOrder');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:DeliveryOrder');
    }

}