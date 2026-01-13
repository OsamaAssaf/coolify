<?php

use App\Models\Permission;
use App\Models\PermissionRole;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $permissions = $this->getDefaultPermissions();
        
        foreach ($permissions as $permissionData) {
            $permission = Permission::create($permissionData);
            
            // Set default role permissions
            $this->setRolePermissions($permission, $permissionData['resource_type'], $permissionData['action']);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        PermissionRole::truncate();
        Permission::truncate();
    }

    /**
     * Get all default permissions to create.
     */
    protected function getDefaultPermissions(): array
    {
        $resourceTypes = ['application', 'database', 'server', 'project', 'service'];
        $actions = [
            'view' => 'View resource',
            'create' => 'Create new resource',
            'update' => 'Update resource',
            'delete' => 'Delete resource',
            'deploy' => 'Deploy/start resource',
            'stop' => 'Stop resource',
            'configure' => 'Configure resource settings',
            'manage_backups' => 'Manage backups',
            'view_logs' => 'View resource logs',
            'terminal_access' => 'Access terminal/execute commands',
        ];

        $permissions = [];

        foreach ($resourceTypes as $resourceType) {
            foreach ($actions as $action => $description) {
                // Skip certain actions for certain resource types
                if ($resourceType === 'project' && in_array($action, ['deploy', 'stop', 'manage_backups', 'view_logs', 'terminal_access'])) {
                    continue;
                }

                $permissions[] = [
                    'name' => "{$resourceType}s.{$action}",
                    'resource_type' => $resourceType,
                    'action' => $action,
                    'description' => $description,
                ];
            }
        }

        return $permissions;
    }

    /**
     * Set default permissions for roles based on resource type and action.
     */
    protected function setRolePermissions(Permission $permission, string $resourceType, string $action): void
    {
        // Owner: All permissions granted
        PermissionRole::create([
            'permission_id' => $permission->id,
            'role' => 'owner',
            'granted' => true,
        ]);

        // Admin: Most permissions, but some restrictions
        $adminGranted = true;
        
        // Admins cannot delete servers or projects
        if (($resourceType === 'server' || $resourceType === 'project') && $action === 'delete') {
            $adminGranted = false;
        }

        PermissionRole::create([
            'permission_id' => $permission->id,
            'role' => 'admin',
            'granted' => $adminGranted,
        ]);

        // Member: Only view permissions by default
        $memberGranted = $action === 'view';

        PermissionRole::create([
            'permission_id' => $permission->id,
            'role' => 'member',
            'granted' => $memberGranted,
        ]);
    }
};
