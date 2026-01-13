<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\Response;

class DatabasePolicy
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
    public function view(User $user, $database): bool
    {
        return app(\App\Services\PermissionService::class)->check(
            $user,
            'databases.view',
            $database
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

        // Create a temporary database model to check permissions
        $tempDatabase = new \App\Models\StandalonePostgresql(['team_id' => $team->id]);
        $tempDatabase->id = 0;
        
        return app(\App\Services\PermissionService::class)->check(
            $user,
            'databases.create',
            $tempDatabase
        );
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, $database)
    {
        $hasPermission = app(\App\Services\PermissionService::class)->check(
            $user,
            'databases.update',
            $database
        );

        return $hasPermission
            ? Response::allow()
            : Response::deny('You do not have permission to update this database.');
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, $database): bool
    {
        // return $user->isAdmin() && $user->teams->contains('id', $database->team()->first()->id);
        return true;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, $database): bool
    {
        // return $user->isAdmin() && $user->teams->contains('id', $database->team()->first()->id);
        return true;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, $database): bool
    {
        // return $user->isAdmin() && $user->teams->contains('id', $database->team()->first()->id);
        return true;
    }

    /**
     * Determine whether the user can start/stop the database.
     */
    public function manage(User $user, $database): bool
    {
        return app(\App\Services\PermissionService::class)->check(
            $user,
            'databases.deploy',
            $database
        ) || app(\App\Services\PermissionService::class)->check(
            $user,
            'databases.stop',
            $database
        );
    }

    /**
     * Determine whether the user can manage database backups.
     */
    public function manageBackups(User $user, $database): bool
    {
        return app(\App\Services\PermissionService::class)->check(
            $user,
            'databases.manage_backups',
            $database
        );
    }

    /**
     * Determine whether the user can manage environment variables.
     */
    public function manageEnvironment(User $user, $database): bool
    {
        return app(\App\Services\PermissionService::class)->check(
            $user,
            'databases.configure',
            $database
        );
    }
}
