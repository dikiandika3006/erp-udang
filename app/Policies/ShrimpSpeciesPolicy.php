<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\ShrimpSpecies;
use Illuminate\Auth\Access\HandlesAuthorization;

class ShrimpSpeciesPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:ShrimpSpecies');
    }

    public function view(AuthUser $authUser, ShrimpSpecies $shrimpSpecies): bool
    {
        return $authUser->can('View:ShrimpSpecies');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:ShrimpSpecies');
    }

    public function update(AuthUser $authUser, ShrimpSpecies $shrimpSpecies): bool
    {
        return $authUser->can('Update:ShrimpSpecies');
    }

    public function delete(AuthUser $authUser, ShrimpSpecies $shrimpSpecies): bool
    {
        return $authUser->can('Delete:ShrimpSpecies');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:ShrimpSpecies');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:ShrimpSpecies');
    }

}