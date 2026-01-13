<?php

namespace App\Actions\Permission;

use App\Models\Permission;
use App\Services\PermissionService;
use Illuminate\Database\Eloquent\Model;
use Lorisleiva\Actions\Concerns\AsAction;

class AssignPermissionToResource
{
    use AsAction;

    public function handle(
        Model $resource,
        Model $assignee,
        string $permissionName,
        bool $granted = true
    ): \App\Models\ResourcePermission {
        $permission = Permission::where('name', $permissionName)->firstOrFail();

        return app(PermissionService::class)->assignPermissionToResource(
            $resource,
            $assignee,
            $permissionName,
            $granted
        );
    }
}
