<?php

namespace App\Livewire\Team;

use App\Actions\Permission\CreatePermissionTemplate;
use App\Models\Permission;
use App\Models\PermissionRole;
use App\Models\PermissionTemplate;
use App\Models\Team;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Component;

class PermissionManager extends Component
{
    use AuthorizesRequests;

    public Team $team;
    public $templates = [];
    public $rolePermissions = [];
    public $permissions = [];
    public $selectedResourceType = 'application';
    public $showCreateTemplate = false;
    public $templateName = '';
    public $templateDescription = '';
    public $selectedPermissions = [];

    public function mount(Team $team)
    {
        $this->authorize('update', $team);
        $this->team = $team;
        $this->loadData();
    }

    public function loadData()
    {
        $this->templates = $this->team->permissionTemplates()->with('permissions')->get();
        $this->permissions = Permission::where('resource_type', $this->selectedResourceType)->get();
        $this->loadRolePermissions();
    }

    public function loadRolePermissions()
    {
        $this->rolePermissions = [];
        $roles = ['owner', 'admin', 'member'];
        
        foreach ($roles as $role) {
            $this->rolePermissions[$role] = PermissionRole::where('role', $role)
                ->whereHas('permission', function ($query) {
                    $query->where('resource_type', $this->selectedResourceType);
                })
                ->with('permission')
                ->get()
                ->mapWithKeys(function ($pr) {
                    return [$pr->permission->name => $pr->granted];
                })
                ->toArray();
        }
    }

    public function updatedSelectedResourceType()
    {
        $this->loadData();
    }

    public function toggleRolePermission($role, $permissionName)
    {
        $this->authorize('update', $this->team);
        
        $permission = Permission::where('name', $permissionName)->firstOrFail();
        
        PermissionRole::updateOrCreate(
            [
                'permission_id' => $permission->id,
                'role' => $role,
            ],
            [
                'granted' => !($this->rolePermissions[$role][$permissionName] ?? false),
            ]
        );

        $this->loadRolePermissions();
        $this->dispatch('success', 'Role permission updated.');
    }

    public function createTemplate()
    {
        $this->validate([
            'templateName' => 'required|string|max:255',
            'templateDescription' => 'nullable|string|max:1000',
            'selectedPermissions' => 'required|array|min:1',
        ]);

        try {
            CreatePermissionTemplate::run(
                $this->team,
                $this->templateName,
                $this->selectedPermissions,
                $this->templateDescription
            );

            $this->showCreateTemplate = false;
            $this->templateName = '';
            $this->templateDescription = '';
            $this->selectedPermissions = [];
            $this->loadData();
            $this->dispatch('success', 'Permission template created.');
        } catch (\Exception $e) {
            $this->dispatch('error', $e->getMessage());
        }
    }

    public function deleteTemplate($templateId)
    {
        $this->authorize('update', $this->team);
        
        $template = PermissionTemplate::findOrFail($templateId);
        $template->delete();
        
        $this->loadData();
        $this->dispatch('success', 'Permission template deleted.');
    }

    public function render()
    {
        return view('livewire.team.permission-manager');
    }
}
