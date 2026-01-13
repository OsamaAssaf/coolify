<?php

namespace App\Policies;

use App\Models\Application;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ApplicationPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        // Authorization temporarily disabled
        /*
        return true;
        */
        return true;
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Application $application): bool
    {
        return app(\App\Services\PermissionService::class)->check(
            $user,
            'applications.view',
            $application
        );
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        // For create, we check against the current team
        $team = $user->currentTeam();
        if (!$team) {
            return false;
        }

        // Create a temporary application model to check permissions
        $tempApplication = new Application(['team_id' => $team->id]);
        $tempApplication->id = 0; // Dummy ID for permission check
        
        return app(\App\Services\PermissionService::class)->check(
            $user,
            'applications.create',
            $tempApplication
        );
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Application $application): Response
    {
        $hasPermission = app(\App\Services\PermissionService::class)->check(
            $user,
            'applications.update',
            $application
        );

        return $hasPermission
            ? Response::allow()
            : Response::deny('You do not have permission to update this application.');
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Application $application): bool
    {
        return app(\App\Services\PermissionService::class)->check(
            $user,
            'applications.delete',
            $application
        );
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Application $application): bool
    {
        // Authorization temporarily disabled
        /*
        return true;
        */
        return true;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Application $application): bool
    {
        // Authorization temporarily disabled
        /*
        return $user->isAdmin() && $user->teams->contains('id', $application->team()->first()->id);
        */
        return true;
    }

    /**
     * Determine whether the user can deploy the application.
     */
    public function deploy(User $user, Application $application): bool
    {
        return app(\App\Services\PermissionService::class)->check(
            $user,
            'applications.deploy',
            $application
        );
    }

    /**
     * Determine whether the user can manage deployments.
     */
    public function manageDeployments(User $user, Application $application): bool
    {
        // Authorization temporarily disabled
        /*
        return $user->isAdmin() && $user->teams->contains('id', $application->team()->first()->id);
        */
        return true;
    }

    /**
     * Determine whether the user can manage environment variables.
     */
    public function manageEnvironment(User $user, Application $application): bool
    {
        // Authorization temporarily disabled
        /*
        return $user->isAdmin() && $user->teams->contains('id', $application->team()->first()->id);
        */
        return true;
    }

    /**
     * Determine whether the user can cleanup deployment queue.
     */
    public function cleanupDeploymentQueue(User $user): bool
    {
        // Authorization temporarily disabled
        /*
        return $user->isAdmin();
        */
        return true;
    }
}
