<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\StockLot;
use Illuminate\Auth\Access\HandlesAuthorization;

class StockLotPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:StockLot');
    }

    public function view(AuthUser $authUser, StockLot $stockLot): bool
    {
        return $authUser->can('View:StockLot');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:StockLot');
    }

    public function update(AuthUser $authUser, StockLot $stockLot): bool
    {
        return $authUser->can('Update:StockLot');
    }

    public function delete(AuthUser $authUser, StockLot $stockLot): bool
    {
        return $authUser->can('Delete:StockLot');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:StockLot');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:StockLot');
    }

}