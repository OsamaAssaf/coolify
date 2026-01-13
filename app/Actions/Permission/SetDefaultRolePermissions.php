<?php

namespace App\Actions\Permission;

use App\Models\Permission;
use App\Models\PermissionRole;
use Lorisleiva\Actions\Concerns\AsAction;

class SetDefaultRolePermissions
{
    use AsAction;

    /**
     * Initialize default permissions for roles.
     * This is typically run during migration/seeding.
     */
    public function handle(): void
    {
        $permissions = Permission::all();

        foreach ($permissions as $permission) {
            // Owner: All permissions granted
            PermissionRole::firstOrCreate(
                [
                    'permission_id' => $permission->id,
                    'role' => 'owner',
                ],
                [
                    'granted' => true,
                ]
            );

            // Admin: Most permissions, but some restrictions
            $adminGranted = true;
            
            // Admins cannot delete servers or projects
            if (($permission->resource_type === 'server' || $permission->resource_type === 'project') 
                && $permission->action === 'delete') {
                $adminGranted = false;
            }

            PermissionRole::firstOrCreate(
                [
                    'permission_id' => $permission->id,
                    'role' => 'admin',
                ],
                [
                    'granted' => $adminGranted,
                ]
            );

            // Member: Only view permissions by default
            $memberGranted = $permission->action === 'view';

            PermissionRole::firstOrCreate(
                [
                    'permission_id' => $permission->id,
                    'role' => 'member',
                ],
                [
                    'granted' => $memberGranted,
                ]
            );
        }
    }
}
