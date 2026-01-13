<?php

use App\Actions\Permission\AssignPermissionToResource;
use App\Actions\Permission\CreatePermissionTemplate;
use App\Models\Application;
use App\Models\Permission;
use App\Models\PermissionRole;
use App\Models\PermissionTemplate;
use App\Models\Project;
use App\Models\ResourcePermission;
use App\Models\Server;
use App\Models\Team;
use App\Models\User;
use App\Services\PermissionService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->team = Team::factory()->create();
    $this->owner = User::factory()->create();
    $this->admin = User::factory()->create();
    $this->member = User::factory()->create();
    
    $this->team->members()->attach($this->owner->id, ['role' => 'owner']);
    $this->team->members()->attach($this->admin->id, ['role' => 'admin']);
    $this->team->members()->attach($this->member->id, ['role' => 'member']);
    
    $this->service = app(PermissionService::class);
    
    // Create default permissions
    $this->viewPermission = Permission::create([
        'name' => 'applications.view',
        'resource_type' => 'application',
        'action' => 'view',
        'description' => 'View applications',
    ]);
    
    $this->deployPermission = Permission::create([
        'name' => 'applications.deploy',
        'resource_type' => 'application',
        'action' => 'deploy',
        'description' => 'Deploy applications',
    ]);
    
    // Set default role permissions
    PermissionRole::create(['permission_id' => $this->viewPermission->id, 'role' => 'member', 'granted' => true]);
    PermissionRole::create(['permission_id' => $this->deployPermission->id, 'role' => 'admin', 'granted' => true]);
    PermissionRole::create(['permission_id' => $this->deployPermission->id, 'role' => 'member', 'granted' => false]);
});

test('owner can deploy application by default', function () {
    $application = Application::factory()->create();
    $application->environment->project->update(['team_id' => $this->team->id]);
    
    $result = $this->service->check($this->owner, 'applications.deploy', $application);
    
    expect($result)->toBeTrue();
});

test('admin can deploy application by default', function () {
    $application = Application::factory()->create();
    $application->environment->project->update(['team_id' => $this->team->id]);
    
    $result = $this->service->check($this->admin, 'applications.deploy', $application);
    
    expect($result)->toBeTrue();
});

test('member cannot deploy application by default', function () {
    $application = Application::factory()->create();
    $application->environment->project->update(['team_id' => $this->team->id]);
    
    $result = $this->service->check($this->member, 'applications.deploy', $application);
    
    expect($result)->toBeFalse();
});

test('can assign direct permission to user on resource', function () {
    $application = Application::factory()->create();
    $application->environment->project->update(['team_id' => $this->team->id]);
    
    AssignPermissionToResource::run($application, $this->member, 'applications.deploy', true);
    
    $result = $this->service->check($this->member, 'applications.deploy', $application);
    
    expect($result)->toBeTrue();
    expect(ResourcePermission::where([
        'resource_type' => Application::class,
        'resource_id' => $application->id,
        'assignee_type' => User::class,
        'assignee_id' => $this->member->id,
        'permission_id' => $this->deployPermission->id,
    ])->exists())->toBeTrue();
});

test('can create permission template and assign to user', function () {
    $template = CreatePermissionTemplate::run(
        $this->team,
        'Developer',
        ['applications.view', 'applications.deploy'],
        'Developer template with deploy access'
    );
    
    expect($template)->toBeInstanceOf(PermissionTemplate::class);
    expect($template->name)->toBe('Developer');
    expect($template->permissions)->toHaveCount(2);
    
    // Assign template to member
    $this->member->teams()->updateExistingPivot($this->team->id, [
        'permission_template_id' => $template->id
    ]);
    
    $application = Application::factory()->create();
    $application->environment->project->update(['team_id' => $this->team->id]);
    
    // Assign template permission to resource
    AssignPermissionToResource::run($application, $template, 'applications.deploy', true);
    
    $result = $this->service->check($this->member, 'applications.deploy', $application);
    
    expect($result)->toBeTrue();
});

test('direct permission overrides template permission', function () {
    $template = CreatePermissionTemplate::run(
        $this->team,
        'Developer',
        ['applications.deploy'],
        'Developer template'
    );
    
    $this->member->teams()->updateExistingPivot($this->team->id, [
        'permission_template_id' => $template->id
    ]);
    
    $application = Application::factory()->create();
    $application->environment->project->update(['team_id' => $this->team->id]);
    
    // Template permission (granted)
    AssignPermissionToResource::run($application, $template, 'applications.deploy', true);
    
    // Direct permission (denied) - should override
    AssignPermissionToResource::run($application, $this->member, 'applications.deploy', false);
    
    $result = $this->service->check($this->member, 'applications.deploy', $application);
    
    expect($result)->toBeFalse();
});

test('permission checking works for different resource types', function () {
    $serverPermission = Permission::create([
        'name' => 'servers.view',
        'resource_type' => 'server',
        'action' => 'view',
        'description' => 'View servers',
    ]);
    
    PermissionRole::create([
        'permission_id' => $serverPermission->id,
        'role' => 'member',
        'granted' => true,
    ]);
    
    $server = Server::factory()->create(['team_id' => $this->team->id]);
    
    $result = $this->service->check($this->member, 'servers.view', $server);
    
    expect($result)->toBeTrue();
});

test('permission checking works for projects', function () {
    $projectPermission = Permission::create([
        'name' => 'projects.update',
        'resource_type' => 'project',
        'action' => 'update',
        'description' => 'Update projects',
    ]);
    
    PermissionRole::create([
        'permission_id' => $projectPermission->id,
        'role' => 'admin',
        'granted' => true,
    ]);
    
    $project = Project::factory()->create(['team_id' => $this->team->id]);
    
    $result = $this->service->check($this->admin, 'projects.update', $project);
    
    expect($result)->toBeTrue();
});
