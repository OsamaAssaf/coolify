<?php

namespace App\Policies;

use App\Models\Server;
use App\Models\User;

class ServerPolicy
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
    public function view(User $user, Server $server): bool
    {
        return app(\App\Services\PermissionService::class)->check(
            $user,
            'servers.view',
            $server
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

        $tempServer = new Server(['team_id' => $team->id]);
        $tempServer->id = 0;
        
        return app(\App\Services\PermissionService::class)->check(
            $user,
            'servers.create',
            $tempServer
        );
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Server $server): bool
    {
        return app(\App\Services\PermissionService::class)->check(
            $user,
            'servers.update',
            $server
        );
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Server $server): bool
    {
        // return $user->isAdmin() && $user->teams->contains('id', $server->team_id);
        return true;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Server $server): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Server $server): bool
    {
        return false;
    }

    /**
     * Determine whether the user can manage proxy (start/stop/restart).
     */
    public function manageProxy(User $user, Server $server): bool
    {
        return app(\App\Services\PermissionService::class)->check(
            $user,
            'servers.configure',
            $server
        );
    }

    /**
     * Determine whether the user can manage sentinel (start/stop).
     */
    public function manageSentinel(User $user, Server $server): bool
    {
        return app(\App\Services\PermissionService::class)->check(
            $user,
            'servers.configure',
            $server
        );
    }

    /**
     * Determine whether the user can manage CA certificates.
     */
    public function manageCaCertificate(User $user, Server $server): bool
    {
        // return $user->isAdmin() && $user->teams->contains('id', $server->team_id);
        return true;
    }

    /**
     * Determine whether the user can view security views.
     */
    public function viewSecurity(User $user, Server $server): bool
    {
        return app(\App\Services\PermissionService::class)->check(
            $user,
            'servers.view',
            $server
        );
    }
}
