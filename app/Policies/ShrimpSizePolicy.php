<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\ShrimpSize;
use Illuminate\Auth\Access\HandlesAuthorization;

class ShrimpSizePolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:ShrimpSize');
    }

    public function view(AuthUser $authUser, ShrimpSize $shrimpSize): bool
    {
        return $authUser->can('View:ShrimpSize');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:ShrimpSize');
    }

    public function update(AuthUser $authUser, ShrimpSize $shrimpSize): bool
    {
        return $authUser->can('Update:ShrimpSize');
    }

    public function delete(AuthUser $authUser, ShrimpSize $shrimpSize): bool
    {
        return $authUser->can('Delete:ShrimpSize');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:ShrimpSize');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:ShrimpSize');
    }

}