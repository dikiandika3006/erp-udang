<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\ShrinkageStandard;
use Illuminate\Auth\Access\HandlesAuthorization;

class ShrinkageStandardPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:ShrinkageStandard');
    }

    public function view(AuthUser $authUser, ShrinkageStandard $shrinkageStandard): bool
    {
        return $authUser->can('View:ShrinkageStandard');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:ShrinkageStandard');
    }

    public function update(AuthUser $authUser, ShrinkageStandard $shrinkageStandard): bool
    {
        return $authUser->can('Update:ShrinkageStandard');
    }

    public function delete(AuthUser $authUser, ShrinkageStandard $shrinkageStandard): bool
    {
        return $authUser->can('Delete:ShrinkageStandard');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:ShrinkageStandard');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:ShrinkageStandard');
    }

}