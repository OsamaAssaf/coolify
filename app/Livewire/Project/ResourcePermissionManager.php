<?php

namespace App\Livewire\Project;

use App\Actions\Permission\AssignPermissionToResource;
use App\Models\Permission;
use App\Models\PermissionTemplate;
use App\Models\ResourcePermission;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Component;

class ResourcePermissionManager extends Component
{
    use AuthorizesRequests;

    public Model $resource;
    public $resourceType;
    public $permissions = [];
    public $teamMembers = [];
    public $templates = [];
    public $currentPermissions = [];
    public $selectedUser = null;
    public $selectedTemplate = null;
    public $selectedPermission = null;
    public $granted = true;

    public function mount()
    {
        $this->loadResourceFromRoute();
        $this->authorize('update', $this->resource);
        $this->resourceType = $this->getResourceType();
        $this->loadData();
    }

    protected function loadResourceFromRoute()
    {
        $parameters = get_route_parameters();
        
        if (isset($parameters['application_uuid'])) {
            $this->resource = \App\Models\Application::where('uuid', $parameters['application_uuid'])->firstOrFail();
        } elseif (isset($parameters['database_uuid'])) {
            $this->resource = getResourceByUuid($parameters['database_uuid'], currentTeam()->id);
            if (!$this->resource) {
                abort(404);
            }
        } elseif (isset($parameters['service_uuid'])) {
            $this->resource = \App\Models\Service::where('uuid', $parameters['service_uuid'])->firstOrFail();
        } elseif (isset($parameters['server_uuid'])) {
            $this->resource = \App\Models\Server::where('uuid', $parameters['server_uuid'])->firstOrFail();
        } elseif (isset($parameters['project_uuid'])) {
            $this->resource = \App\Models\Project::where('uuid', $parameters['project_uuid'])->firstOrFail();
        } else {
            abort(404, 'Resource not found in route parameters');
        }
    }

    protected function getResourceType(): string
    {
        $class = get_class($this->resource);
        $parts = explode('\\', $class);
        $modelName = strtolower(end($parts));
        
        // Map model names to resource types
        $mapping = [
            'application' => 'application',
            'standalonepostgresql' => 'database',
            'standalonemysql' => 'database',
            'standalonemariadb' => 'database',
            'standalonemongodb' => 'database',
            'standaloneredis' => 'database',
            'standalonekeydb' => 'database',
            'standalonedragonfly' => 'database',
            'standaloneclickhouse' => 'database',
            'server' => 'server',
            'project' => 'project',
            'service' => 'service',
        ];

        return $mapping[$modelName] ?? 'application';
    }

    public function loadData()
    {
        $team = $this->getResourceTeam();
        if (!$team) {
            return;
        }

        $this->permissions = Permission::where('resource_type', $this->resourceType)->get();
        $this->teamMembers = $team->members()->get();
        $this->templates = $team->permissionTemplates()->get();
        $this->loadCurrentPermissions();
    }

    protected function getResourceTeam()
    {
        if (method_exists($this->resource, 'team')) {
            return $this->resource->team;
        }

        if (method_exists($this->resource, 'environment')) {
            $env = $this->resource->environment;
            if ($env && method_exists($env, 'project')) {
                return $env->project->team ?? null;
            }
        }

        if (method_exists($this->resource, 'project')) {
            return $this->resource->project->team ?? null;
        }

        return null;
    }

    public function loadCurrentPermissions()
    {
        $permissions = ResourcePermission::where('resource_type', $this->resource->getMorphClass())
            ->where('resource_id', $this->resource->id)
            ->with(['permission'])
            ->get();

        $this->currentPermissions = [];
        foreach ($permissions as $rp) {
            $key = $rp->assignee_type . ':' . $rp->assignee_id;
            if (!isset($this->currentPermissions[$key])) {
                $this->currentPermissions[$key] = [];
            }
            $this->currentPermissions[$key][$rp->permission->name] = $rp->granted;
        }
    }

    public function assignPermission()
    {
        $this->validate([
            'selectedPermission' => 'required|string',
            'granted' => 'required',
        ]);

        if (!$this->selectedUser && !$this->selectedTemplate) {
            $this->dispatch('error', 'Please select a user or template.');
            return;
        }

        try {
            $assignee = $this->selectedUser 
                ? User::findOrFail($this->selectedUser)
                : PermissionTemplate::findOrFail($this->selectedTemplate);

            AssignPermissionToResource::run(
                $this->resource,
                $assignee,
                $this->selectedPermission,
                (bool) $this->granted
            );

            $this->selectedUser = null;
            $this->selectedTemplate = null;
            $this->selectedPermission = null;
            $this->granted = true;
            $this->loadCurrentPermissions();
            $this->dispatch('success', 'Permission assigned.');
        } catch (\Exception $e) {
            $this->dispatch('error', $e->getMessage());
        }
    }

    public function removePermission($assigneeType, $assigneeId, $permissionName)
    {
        $this->authorize('update', $this->resource);

        $assignee = $assigneeType === User::class
            ? User::findOrFail($assigneeId)
            : PermissionTemplate::findOrFail($assigneeId);

        app(\App\Services\PermissionService::class)->removePermissionFromResource(
            $this->resource,
            $assignee,
            $permissionName
        );

        $this->loadCurrentPermissions();
        $this->dispatch('success', 'Permission removed.');
    }

    public function render()
    {
        return view('livewire.project.resource-permission-manager');
    }
}
