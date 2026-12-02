<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\ProcessStage;
use Illuminate\Auth\Access\HandlesAuthorization;

class ProcessStagePolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:ProcessStage');
    }

    public function view(AuthUser $authUser, ProcessStage $processStage): bool
    {
        return $authUser->can('View:ProcessStage');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:ProcessStage');
    }

    public function update(AuthUser $authUser, ProcessStage $processStage): bool
    {
        return $authUser->can('Update:ProcessStage');
    }

    public function delete(AuthUser $authUser, ProcessStage $processStage): bool
    {
        return $authUser->can('Delete:ProcessStage');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:ProcessStage');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:ProcessStage');
    }

}