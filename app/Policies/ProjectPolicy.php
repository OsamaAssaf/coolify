<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\User;

class ProjectPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Project $project): bool
    {
        return app(\App\Services\PermissionService::class)->check(
            $user,
            'projects.view',
            $project
        );
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        $team = $user->currentTeam();
        if (!$team) {
            return false;
        }

        $tempProject = new Project(['team_id' => $team->id]);
        $tempProject->id = 0;
        
        return app(\App\Services\PermissionService::class)->check(
            $user,
            'projects.create',
            $tempProject
        );
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Project $project): bool
    {
        // return $user->isAdmin() && $user->teams->contains('id', $project->team_id);
        return true;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Project $project): bool
    {
        return app(\App\Services\PermissionService::class)->check(
            $user,
            'projects.delete',
            $project
        );
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Project $project): bool
    {
        // return $user->isAdmin() && $user->teams->contains('id', $project->team_id);
        return true;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Project $project): bool
    {
        // return $user->isAdmin() && $user->teams->contains('id', $project->team_id);
        return true;
    }
}
