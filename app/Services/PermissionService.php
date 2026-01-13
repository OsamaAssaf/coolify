<?php

namespace App\Services;

use App\Enums\Role;
use App\Models\Permission;
use App\Models\PermissionTemplate;
use App\Models\ResourcePermission;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class PermissionService
{
    /**
     * Check if a user has a specific permission on a resource.
     * 
     * Resolution order:
     * 1. Direct user permission on resource (highest priority)
     * 2. Template permission assigned to resource
     * 3. Role-based default from team role
     * 4. Deny (lowest priority)
     */
    public function check(User $user, string $permissionName, Model $resource): bool
    {
        $cacheKey = "permission:{$user->id}:{$permissionName}:{$resource->getMorphClass()}:{$resource->id}";
        
        return Cache::remember($cacheKey, 3600, function () use ($user, $permissionName, $resource) {
            // Get the permission record
            $permission = Permission::where('name', $permissionName)->first();
            
            if (!$permission) {
                return false;
            }

            // Get user's team role for this resource's team
            $team = $this->getResourceTeam($resource);
            if (!$team) {
                return false;
            }

            // Get user's team membership with pivot data
            $userTeam = $user->teams()->where('teams.id', $team->id)->first();
            if (!$userTeam) {
                return false;
            }

            $userRole = $userTeam->pivot->role ?? 'member';
            $userTemplate = $userTeam->pivot->permission_template_id ?? null;

            // 1. Check direct user permission on resource (highest priority)
            $directPermission = ResourcePermission::where('resource_type', $resource->getMorphClass())
                ->where('resource_id', $resource->id)
                ->where('assignee_type', User::class)
                ->where('assignee_id', $user->id)
                ->where('permission_id', $permission->id)
                ->first();

            if ($directPermission) {
                return $directPermission->granted;
            }

            // 2. Check template permission assigned to resource
            if ($userTemplate) {
                $templatePermission = ResourcePermission::where('resource_type', $resource->getMorphClass())
                    ->where('resource_id', $resource->id)
                    ->where('assignee_type', PermissionTemplate::class)
                    ->where('assignee_id', $userTemplate)
                    ->where('permission_id', $permission->id)
                    ->first();

                if ($templatePermission) {
                    return $templatePermission->granted;
                }

                // Also check if template has this permission by default
                $template = PermissionTemplate::find($userTemplate);
                if ($template) {
                    $templateHasPermission = $template->permissions()
                        ->where('permissions.id', $permission->id)
                        ->wherePivot('granted', true)
                        ->exists();

                    if ($templateHasPermission) {
                        return true;
                    }
                }
            }

            // 3. Check role-based default
            $rolePermission = \App\Models\PermissionRole::where('permission_id', $permission->id)
                ->where('role', $userRole)
                ->first();

            if ($rolePermission) {
                return $rolePermission->granted;
            }

            // 4. Default deny
            return false;
        });
    }

    /**
     * Get all permissions a user has on a resource.
     */
    public function getPermissionsForResource(User $user, Model $resource): Collection
    {
        $permissions = Permission::where('resource_type', $resource->getMorphClass())->get();
        
        return $permissions->map(function ($permission) use ($user, $resource) {
            return [
                'permission' => $permission,
                'granted' => $this->check($user, $permission->name, $resource),
            ];
        });
    }

    /**
     * Assign a permission to a user or template on a resource.
     */
    public function assignPermissionToResource(
        Model $resource,
        Model $assignee,
        string $permissionName,
        bool $granted = true
    ): ResourcePermission {
        $permission = Permission::where('name', $permissionName)->firstOrFail();

        // Clear cache for this permission check
        $this->clearPermissionCache($resource, $permissionName);

        return ResourcePermission::updateOrCreate(
            [
                'resource_type' => $resource->getMorphClass(),
                'resource_id' => $resource->id,
                'assignee_type' => $assignee->getMorphClass(),
                'assignee_id' => $assignee->id,
                'permission_id' => $permission->id,
            ],
            [
                'granted' => $granted,
            ]
        );
    }

    /**
     * Remove a permission from a user or template on a resource.
     */
    public function removePermissionFromResource(
        Model $resource,
        Model $assignee,
        string $permissionName
    ): bool {
        $permission = Permission::where('name', $permissionName)->firstOrFail();

        // Clear cache for this permission check
        $this->clearPermissionCache($resource, $permissionName);

        return ResourcePermission::where('resource_type', $resource->getMorphClass())
            ->where('resource_id', $resource->id)
            ->where('assignee_type', $assignee->getMorphClass())
            ->where('assignee_id', $assignee->id)
            ->where('permission_id', $permission->id)
            ->delete() > 0;
    }

    /**
     * Get the team that owns a resource.
     */
    protected function getResourceTeam(Model $resource): ?\App\Models\Team
    {
        // Most resources have a team() method that uses data_get to access nested relationships
        if (method_exists($resource, 'team')) {
            $team = $resource->team();
            // team() method returns the Team model directly via data_get
            if ($team instanceof \App\Models\Team) {
                return $team;
            }
        }

        // For Server, it has team_id directly
        if ($resource instanceof \App\Models\Server && isset($resource->team_id)) {
            return \App\Models\Team::find($resource->team_id);
        }

        // Fallback: Try to load relationships and get team
        if (method_exists($resource, 'environment')) {
            if (!$resource->relationLoaded('environment')) {
                $resource->load('environment.project.team');
            }
            $team = $resource->environment->project->team ?? null;
            if ($team) {
                return $team;
            }
        }

        return null;
    }

    /**
     * Clear permission cache for a resource.
     */
    protected function clearPermissionCache(Model $resource, string $permissionName): void
    {
        // Clear cache using a pattern that matches the cache key structure
        // Cache keys are: "permission:{user_id}:{permission_name}:{resource_type}:{resource_id}"
        // We'll clear all permission caches for this resource
        $pattern = "permission:*:{$permissionName}:{$resource->getMorphClass()}:{$resource->id}";
        
        // Laravel doesn't support pattern-based cache clearing, so we'll use tags if available
        // For now, we'll clear the entire cache - in production, consider using cache tags
        Cache::flush();
    }
}
