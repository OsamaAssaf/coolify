<?php

use App\Models\Application;
use App\Models\Permission;
use App\Models\PermissionRole;
use App\Models\PermissionTemplate;
use App\Models\ResourcePermission;
use App\Models\Team;
use App\Models\User;
use App\Services\PermissionService;

beforeEach(function () {
    $this->service = app(PermissionService::class);
});

test('check returns false when permission does not exist', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create();
    $user->teams()->attach($team, ['role' => 'member']);
    
    $application = Application::factory()->create();
    $application->environment->project->update(['team_id' => $team->id]);

    $result = $this->service->check($user, 'nonexistent.permission', $application);

    expect($result)->toBeFalse();
});

test('check uses direct user permission when set', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create();
    $user->teams()->attach($team, ['role' => 'member']);
    
    $application = Application::factory()->create();
    $application->environment->project->update(['team_id' => $team->id]);
    
    $permission = Permission::create([
        'name' => 'applications.deploy',
        'resource_type' => 'application',
        'action' => 'deploy',
        'description' => 'Deploy application',
    ]);

    // Set direct permission (granted)
    ResourcePermission::create([
        'resource_type' => Application::class,
        'resource_id' => $application->id,
        'assignee_type' => User::class,
        'assignee_id' => $user->id,
        'permission_id' => $permission->id,
        'granted' => true,
    ]);

    $result = $this->service->check($user, 'applications.deploy', $application);

    expect($result)->toBeTrue();
});

test('check uses role default when no direct permission', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create();
    $user->teams()->attach($team, ['role' => 'admin']);
    
    $application = Application::factory()->create();
    $application->environment->project->update(['team_id' => $team->id]);
    
    $permission = Permission::create([
        'name' => 'applications.deploy',
        'resource_type' => 'application',
        'action' => 'deploy',
        'description' => 'Deploy application',
    ]);

    // Set role permission
    PermissionRole::create([
        'permission_id' => $permission->id,
        'role' => 'admin',
        'granted' => true,
    ]);

    $result = $this->service->check($user, 'applications.deploy', $application);

    expect($result)->toBeTrue();
});

test('check denies when role permission is false', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create();
    $user->teams()->attach($team, ['role' => 'member']);
    
    $application = Application::factory()->create();
    $application->environment->project->update(['team_id' => $team->id]);
    
    $permission = Permission::create([
        'name' => 'applications.deploy',
        'resource_type' => 'application',
        'action' => 'deploy',
        'description' => 'Deploy application',
    ]);

    // Set role permission to false
    PermissionRole::create([
        'permission_id' => $permission->id,
        'role' => 'member',
        'granted' => false,
    ]);

    $result = $this->service->check($user, 'applications.deploy', $application);

    expect($result)->toBeFalse();
});

test('check uses template permission when assigned', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create();
    $user->teams()->attach($team, ['role' => 'member']);
    
    $application = Application::factory()->create();
    $application->environment->project->update(['team_id' => $team->id]);
    
    $permission = Permission::create([
        'name' => 'applications.deploy',
        'resource_type' => 'application',
        'action' => 'deploy',
        'description' => 'Deploy application',
    ]);

    $template = PermissionTemplate::create([
        'team_id' => $team->id,
        'name' => 'Developer',
        'description' => 'Developer template',
    ]);
    $template->permissions()->attach($permission->id, ['granted' => true]);
    
    // Assign template to user
    $user->teams()->updateExistingPivot($team->id, ['permission_template_id' => $template->id]);

    // Set template permission on resource
    ResourcePermission::create([
        'resource_type' => Application::class,
        'resource_id' => $application->id,
        'assignee_type' => PermissionTemplate::class,
        'assignee_id' => $template->id,
        'permission_id' => $permission->id,
        'granted' => true,
    ]);

    $result = $this->service->check($user, 'applications.deploy', $application);

    expect($result)->toBeTrue();
});

test('direct permission overrides template permission', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create();
    $user->teams()->attach($team, ['role' => 'member']);
    
    $application = Application::factory()->create();
    $application->environment->project->update(['team_id' => $team->id]);
    
    $permission = Permission::create([
        'name' => 'applications.deploy',
        'resource_type' => 'application',
        'action' => 'deploy',
        'description' => 'Deploy application',
    ]);

    $template = PermissionTemplate::create([
        'team_id' => $team->id,
        'name' => 'Developer',
    ]);
    $user->teams()->updateExistingPivot($team->id, ['permission_template_id' => $template->id]);

    // Set template permission (granted)
    ResourcePermission::create([
        'resource_type' => Application::class,
        'resource_id' => $application->id,
        'assignee_type' => PermissionTemplate::class,
        'assignee_id' => $template->id,
        'permission_id' => $permission->id,
        'granted' => true,
    ]);

    // Set direct permission (denied) - should override
    ResourcePermission::create([
        'resource_type' => Application::class,
        'resource_id' => $application->id,
        'assignee_type' => User::class,
        'assignee_id' => $user->id,
        'permission_id' => $permission->id,
        'granted' => false,
    ]);

    $result = $this->service->check($user, 'applications.deploy', $application);

    expect($result)->toBeFalse(); // Direct permission should override
});

test('assign permission to resource creates resource permission', function () {
    $user = User::factory()->create();
    $application = Application::factory()->create();
    
    $permission = Permission::create([
        'name' => 'applications.deploy',
        'resource_type' => 'application',
        'action' => 'deploy',
        'description' => 'Deploy application',
    ]);

    $this->service->assignPermissionToResource($application, $user, 'applications.deploy', true);

    expect(ResourcePermission::where([
        'resource_type' => Application::class,
        'resource_id' => $application->id,
        'assignee_type' => User::class,
        'assignee_id' => $user->id,
        'permission_id' => $permission->id,
        'granted' => true,
    ])->exists())->toBeTrue();
});

test('remove permission from resource deletes resource permission', function () {
    $user = User::factory()->create();
    $application = Application::factory()->create();
    
    $permission = Permission::create([
        'name' => 'applications.deploy',
        'resource_type' => 'application',
        'action' => 'deploy',
        'description' => 'Deploy application',
    ]);

    ResourcePermission::create([
        'resource_type' => Application::class,
        'resource_id' => $application->id,
        'assignee_type' => User::class,
        'assignee_id' => $user->id,
        'permission_id' => $permission->id,
        'granted' => true,
    ]);

    $result = $this->service->removePermissionFromResource($application, $user, 'applications.deploy');

    expect($result)->toBeTrue();
    expect(ResourcePermission::where([
        'resource_type' => Application::class,
        'resource_id' => $application->id,
        'assignee_type' => User::class,
        'assignee_id' => $user->id,
        'permission_id' => $permission->id,
    ])->exists())->toBeFalse();
});
