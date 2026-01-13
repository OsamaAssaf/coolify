<?php

namespace App\Actions\Permission;

use App\Models\Permission;
use App\Models\PermissionTemplate;
use App\Models\Team;
use Lorisleiva\Actions\Concerns\AsAction;

class CreatePermissionTemplate
{
    use AsAction;

    public function handle(
        Team $team,
        string $name,
        array $permissionNames,
        ?string $description = null
    ): PermissionTemplate {
        // Validate that all permissions exist
        $permissions = Permission::whereIn('name', $permissionNames)->get();
        
        if ($permissions->count() !== count($permissionNames)) {
            $foundNames = $permissions->pluck('name')->toArray();
            $missing = array_diff($permissionNames, $foundNames);
            throw new \InvalidArgumentException("Permissions not found: " . implode(', ', $missing));
        }

        // Create the template
        $template = PermissionTemplate::create([
            'team_id' => $team->id,
            'name' => $name,
            'description' => $description,
        ]);

        // Attach permissions
        $template->permissions()->attach(
            $permissions->pluck('id')->toArray(),
            ['granted' => true]
        );

        return $template->load('permissions');
    }
}
