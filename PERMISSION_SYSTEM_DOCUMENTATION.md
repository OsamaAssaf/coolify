# Granular Permission System Documentation

## Overview

This document describes the comprehensive granular permission system implemented for Coolify. The system allows teams to configure detailed permissions for team members and resources (applications, databases, servers, services, projects) with support for:

- **Default role-based permissions** (owner, admin, member)
- **Custom permission templates** (reusable permission sets)
- **Resource-specific permissions** (override defaults per resource)
- **User-specific permissions** (override defaults per user per resource)

## System Architecture

### Permission Resolution Order

When checking if a user has permission on a resource, the system checks in this order:

1. **Direct Permission** - Explicit permission assigned to user on resource
2. **Template Permission** - Permission from template assigned to user on resource
3. **Role Default** - Default permission for user's role (owner/admin/member)
4. **Deny** - If none found, access is denied

### Database Schema

#### 1. `permissions` Table
Stores all available permissions in the system.

```php
Schema::create('permissions', function (Blueprint $table) {
    $table->id();
    $table->string('name')->unique(); // e.g., 'applications.view'
    $table->string('resource_type'); // 'application', 'database', 'server', 'project', 'service'
    $table->string('action'); // 'view', 'create', 'update', 'delete', 'deploy', etc.
    $table->text('description')->nullable();
    $table->timestamps();
});
```

**Migration:** `database/migrations/XXXX_create_permissions_table.php`

#### 2. `permission_role` Table
Stores default permissions for each role (owner, admin, member).

```php
Schema::create('permission_role', function (Blueprint $table) {
    $table->id();
    $table->foreignId('permission_id')->constrained()->cascadeOnDelete();
    $table->string('role'); // 'owner', 'admin', 'member'
    $table->boolean('granted')->default(true);
    $table->timestamps();
    $table->unique(['permission_id', 'role']);
});
```

**Migration:** `database/migrations/XXXX_create_permission_role_table.php`

#### 3. `permission_templates` Table
Stores custom permission templates created by teams.

```php
Schema::create('permission_templates', function (Blueprint $table) {
    $table->id();
    $table->foreignId('team_id')->constrained()->cascadeOnDelete();
    $table->string('name'); // e.g., 'Developer', 'Viewer', 'DevOps'
    $table->text('description')->nullable();
    $table->timestamps();
    $table->unique(['team_id', 'name']);
});
```

**Migration:** `database/migrations/XXXX_create_permission_templates_table.php`

#### 4. `permission_template_permission` Table
Pivot table linking permissions to templates.

```php
Schema::create('permission_template_permission', function (Blueprint $table) {
    $table->id();
    $table->foreignId('permission_template_id')->constrained()->cascadeOnDelete();
    $table->foreignId('permission_id')->constrained()->cascadeOnDelete();
    $table->boolean('granted')->default(true);
    $table->timestamps();
    $table->unique(['permission_template_id', 'permission_id']);
});
```

**Migration:** `database/migrations/XXXX_create_permission_template_permission_table.php`

#### 5. `resource_permissions` Table
Stores permissions assigned to specific resources (polymorphic).

```php
Schema::create('resource_permissions', function (Blueprint $table) {
    $table->id();
    $table->morphs('resource'); // resource_type, resource_id
    $table->nullableMorphs('assignee'); // Can be User or PermissionTemplate
    $table->foreignId('permission_id')->constrained()->cascadeOnDelete();
    $table->boolean('granted')->default(true);
    $table->timestamps();
    $table->unique(['resource_type', 'resource_id', 'assignee_type', 'assignee_id', 'permission_id']);
});
```

**Migration:** `database/migrations/XXXX_create_resource_permissions_table.php`

#### 6. `team_user` Table (Modified)
Added `permission_template_id` column to assign templates to team members.

```php
Schema::table('team_user', function (Blueprint $table) {
    $table->foreignId('permission_template_id')
        ->nullable()
        ->after('role')
        ->constrained('permission_templates')
        ->nullOnDelete();
});
```

**Migration:** `database/migrations/XXXX_add_permission_template_to_team_user_table.php`

#### 7. Seeder Migration
Seeds all permissions and default role permissions.

**Migration:** `database/migrations/XXXX_seed_default_permissions_and_roles.php`

**Default Permissions:**
- **Owner**: All permissions granted
- **Admin**: Most permissions (excluding server/project deletion)
- **Member**: View-only permissions by default

## Models

### 1. `app/Models/Permission.php`
Represents individual permissions.

**Key Methods:**
- `rolePermissions()` - Relationship to `PermissionRole`
- `templates()` - Relationship to `PermissionTemplate`

### 2. `app/Models/PermissionTemplate.php`
Represents custom permission templates.

**Key Methods:**
- `team()` - Belongs to `Team`
- `permissions()` - Many-to-many with `Permission`

### 3. `app/Models/ResourcePermission.php`
Links permissions to resources and assignees.

**Key Methods:**
- `resource()` - MorphTo relationship
- `assignee()` - MorphTo relationship (User or PermissionTemplate)
- `permission()` - Belongs to `Permission`

### 4. `app/Models/PermissionRole.php`
Represents the pivot table for role defaults.

**Key Methods:**
- `permission()` - Belongs to `Permission`

### 5. `app/Models/Team.php` (Updated)
Added relationship to permission templates.

**New Methods:**
- `permissionTemplates()` - Has many `PermissionTemplate`
- `members()` - Updated to include `permission_template_id` in pivot

### 6. `app/Models/User.php` (Updated)
Added permission checking methods.

**New Methods:**
- `hasPermissionOnResource($resource, $permissionName)` - Check if user has permission
- `getPermissionTemplateForTeam($team)` - Get assigned template for team
- `teams()` - Updated to include `permission_template_id` in pivot

## Services

### `app/Services/PermissionService.php`
Central service for permission checking and management.

**Key Methods:**
- `check($user, $resource, $permissionName)` - Main permission check (implements resolution order)
- `getPermissionsForResource($user, $resource)` - Get all permissions for user on resource
- `assignPermissionToResource($resource, $assignee, $permissionName, $granted)` - Assign permission
- `removePermissionFromResource($resource, $assignee, $permissionName)` - Remove permission
- `getResourceTeam($resource)` - Get team that owns the resource
- `clearPermissionCache()` - Clear permission cache

**Permission Resolution Logic:**
```php
1. Check direct permission (ResourcePermission where assignee = user)
2. Check template permission (ResourcePermission where assignee = user's template)
3. Check role default (PermissionRole where role = user's role)
4. Return false (deny)
```

## Actions

### `app/Actions/Permission/AssignPermissionToResource.php`
Encapsulates logic for assigning permissions to resources.

### `app/Actions/Permission/CreatePermissionTemplate.php`
Handles creation of permission templates with associated permissions.

### `app/Actions/Permission/SetDefaultRolePermissions.php`
Initializes default permissions for roles (used in seeding).

## Policies (Updated)

All resource policies have been updated to use `PermissionService`:

- `app/Policies/ApplicationPolicy.php`
- `app/Policies/DatabasePolicy.php`
- `app/Policies/ServerPolicy.php`
- `app/Policies/ProjectPolicy.php`
- `app/Policies/ServicePolicy.php`

**Updated Methods:**
- `view()`, `create()`, `update()`, `delete()`, `deploy()`, `stop()`, `configure()`, `manageBackups()`, `manageEnvironment()`, `viewSecurity()`, `accessTerminal()`

**Example:**
```php
public function view(User $user, Application $application)
{
    return app(PermissionService::class)->check($user, $application, 'applications.view');
}
```

**Note:** `create()` methods use a temporary resource model since the resource doesn't exist yet.

## Livewire Components

### 1. `app/Livewire/Team/PermissionManager.php`
Manages team-level permissions and templates.

**Features:**
- View/edit default role permissions
- Create permission templates
- Delete templates
- Filter by resource type

**View:** `resources/views/livewire/team/permission-manager.blade.php`

**Route:** `GET /team/permissions` → `team.permissions.index`

### 2. `app/Livewire/Project/ResourcePermissionManager.php`
Manages permissions for individual resources.

**Features:**
- Assign permissions to users or templates
- View current permissions
- Remove permissions
- Works with applications, databases, servers, services, projects

**View:** `resources/views/livewire/project/resource-permission-manager.blade.php`

**Routes:**
- `GET /project/{uuid}/environment/{uuid}/application/{uuid}/permissions` → `project.application.permissions`
- `GET /project/{uuid}/environment/{uuid}/database/{uuid}/permissions` → `project.database.permissions`
- `GET /project/{uuid}/environment/{uuid}/service/{uuid}/permissions` → `project.service.permissions`
- `GET /server/{uuid}/permissions` → `server.permissions`

### 3. `app/Livewire/Server/Permissions.php`
Extends `ResourcePermissionManager` for server-specific permissions.

**View:** `resources/views/livewire/server/permissions.blade.php`

### 4. `app/Livewire/Team/Member.php` (Updated)
Added template assignment functionality.

**New Properties:**
- `$selectedTemplateId`
- `$availableTemplates`

**New Methods:**
- `loadTemplates()` - Load available templates
- `loadCurrentTemplate()` - Load member's current template
- `assignTemplate()` - Assign template to member
- `removeTemplate()` - Remove template from member

**View:** `resources/views/livewire/team/member.blade.php` (Updated with template dropdown)

## Routes

### Team Routes (`routes/web.php`)
```php
Route::prefix('team')->group(function () {
    Route::get('/permissions', \App\Livewire\Team\PermissionManager::class)
        ->name('team.permissions.index');
});
```

### Resource Permission Routes
```php
// Applications
Route::get('/permissions', \App\Livewire\Project\ResourcePermissionManager::class)
    ->name('project.application.permissions');

// Databases
Route::get('/permissions', \App\Livewire\Project\ResourcePermissionManager::class)
    ->name('project.database.permissions');

// Services
Route::get('/permissions', \App\Livewire\Project\ResourcePermissionManager::class)
    ->name('project.service.permissions');

// Servers
Route::get('/permissions', \App\Livewire\Server\Permissions::class)
    ->name('server.permissions');
```

## Views

### Navigation Updates

#### Team Navbar (`resources/views/components/team/navbar.blade.php`)
Added "Permissions" tab link:
```blade
@can('update', currentTeam())
    <a href="{{ route('team.permissions.index') }}">Permissions</a>
@endcan
```

#### Application Configuration (`resources/views/livewire/project/application/configuration.blade.php`)
Added "Permissions" menu item before "Danger Zone".

#### Database Configuration (`resources/views/livewire/project/database/configuration.blade.php`)
Added "Permissions" menu item before "Danger Zone".

#### Service Configuration (`resources/views/livewire/project/service/configuration.blade.php`)
Added "Permissions" menu item before "Danger Zone".

#### Server Navbar (`resources/views/livewire/server/navbar.blade.php`)
Added "Permissions" link in navigation.

#### Server Sidebar (`resources/views/components/server/sidebar.blade.php`)
Added "Permissions" menu item.

### View Files Created

1. `resources/views/livewire/team/permission-manager.blade.php`
   - Team permission management interface
   - Role permission toggles
   - Template creation/management

2. `resources/views/livewire/project/resource-permission-manager.blade.php`
   - Resource-specific permission assignment
   - Permission list with assignee information

3. `resources/views/livewire/server/permissions.blade.php`
   - Server-specific permission management
   - Wraps ResourcePermissionManager with server layout

4. `resources/views/livewire/team/member.blade.php` (Updated)
   - Added template dropdown in member row
   - Shows current template assignment

## Permission Types and Actions

### Resource Types
- `application`
- `database`
- `server`
- `project`
- `service`

### Actions (per resource type)
- `view` - View the resource
- `create` - Create new resources of this type
- `update` - Update resource configuration
- `delete` - Delete the resource
- `deploy` - Deploy/start the resource
- `stop` - Stop the resource
- `configure` - Configure resource settings
- `manage_backups` - Manage backups
- `view_logs` - View resource logs
- `terminal_access` - Access resource terminal

## Usage Examples

### Checking Permissions in Code

```php
use App\Services\PermissionService;

$permissionService = app(PermissionService::class);

// Check if user can view application
if ($permissionService->check($user, $application, 'applications.view')) {
    // User has permission
}

// Check if user can deploy
if ($permissionService->check($user, $application, 'applications.deploy')) {
    // User can deploy
}
```

### Assigning Permissions Programmatically

```php
use App\Actions\Permission\AssignPermissionToResource;

// Assign permission to user
AssignPermissionToResource::run(
    $application,
    $user,
    'applications.deploy',
    true // granted
);

// Assign permission to template
AssignPermissionToResource::run(
    $application,
    $permissionTemplate,
    'applications.view',
    true
);
```

### Creating Permission Templates

```php
use App\Actions\Permission\CreatePermissionTemplate;

$template = CreatePermissionTemplate::run(
    $team,
    'Developer',
    'Full access except deletion',
    ['applications.view', 'applications.create', 'applications.update', 'applications.deploy']
);
```

## Testing

### Unit Tests
- `tests/Unit/Services/PermissionServiceTest.php`
  - Tests permission resolution order
  - Tests direct vs template vs role permissions
  - Tests assignment/removal logic

### Feature Tests
- `tests/Feature/Permission/ResourcePermissionTest.php`
  - Tests end-to-end permission workflows
  - Tests role-based defaults
  - Tests direct assignments
  - Tests template assignments
  - Tests overrides for different resource types

**Run Tests:**
```bash
# Unit tests (no database needed)
./vendor/bin/pest tests/Unit

# Feature tests (requires Docker)
docker exec coolify php artisan test tests/Feature/Permission
```

## UI Access Points

### 1. Team Permissions
- **URL:** `http://localhost:8000/team/permissions`
- **Navigation:** Teams → Permissions tab
- **Features:**
  - Manage default role permissions
  - Create/edit/delete permission templates
  - Filter by resource type

### 2. Team Members
- **URL:** `http://localhost:8000/team/members`
- **Navigation:** Teams → Members tab
- **Features:**
  - Assign permission templates to members
  - View current template assignments

### 3. Resource Permissions
- **Navigation:** Any resource → Sidebar → Permissions
- **Examples:**
  - Application: `/project/{uuid}/environment/{uuid}/application/{uuid}/permissions`
  - Database: `/project/{uuid}/environment/{uuid}/database/{uuid}/permissions`
  - Server: `/server/{uuid}/permissions`
  - Service: `/project/{uuid}/environment/{uuid}/service/{uuid}/permissions`
- **Features:**
  - Assign permissions to users/templates per resource
  - View all current permissions
  - Remove permissions

## Configuration

### Environment Variables
No special environment variables required. The system uses existing Laravel configuration.

### Cache
Permissions are cached for performance. Clear cache when permissions change:
```php
app(PermissionService::class)->clearPermissionCache();
```

Or manually:
```bash
php artisan cache:clear
```

## Migration Order

If running migrations from scratch, run in this order:

1. `create_permissions_table`
2. `create_permission_role_table`
3. `create_permission_templates_table`
4. `create_permission_template_permission_table`
5. `create_resource_permissions_table`
6. `add_permission_template_to_team_user_table`
7. `seed_default_permissions_and_roles`

## Common Patterns

### Adding New Permission

1. Add permission to seeder migration or create manually:
```php
Permission::create([
    'name' => 'applications.custom_action',
    'resource_type' => 'application',
    'action' => 'custom_action',
    'description' => 'Perform custom action on applications'
]);
```

2. Add to role defaults in `SetDefaultRolePermissions` action or manually:
```php
PermissionRole::create([
    'permission_id' => $permission->id,
    'role' => 'admin',
    'granted' => true
]);
```

3. Add policy method:
```php
public function customAction(User $user, Application $application)
{
    return app(PermissionService::class)->check($user, $application, 'applications.custom_action');
}
```

### Adding New Resource Type

1. Add resource type to `getResourceType()` mapping in `ResourcePermissionManager`
2. Create/update policy for the resource
3. Add permission routes if needed
4. Add navigation links in views

## Troubleshooting

### Permission Not Working
1. Check if permission exists in `permissions` table
2. Check if role default is set in `permission_role` table
3. Check for conflicting resource-specific permissions
4. Clear permission cache
5. Check user's role in `team_user` table
6. Check if template is assigned and has the permission

### Template Not Showing
1. Verify template belongs to the correct team
2. Check `team_user.permission_template_id` is set
3. Verify template has permissions assigned

### Resource Permission Not Loading
1. Check route parameters match expected format
2. Verify resource exists and user has access
3. Check `loadResourceFromRoute()` method handles the resource type

## Future Enhancements

Potential improvements for the permission system:

1. **Permission Groups** - Group related permissions together
2. **Permission Inheritance** - Templates inherit from other templates
3. **Time-based Permissions** - Permissions that expire after a certain time
4. **Audit Logging** - Track all permission changes
5. **Bulk Operations** - Assign permissions to multiple resources at once
6. **Permission Presets** - Pre-configured permission sets for common roles
7. **API Endpoints** - REST API for permission management
8. **Permission Analytics** - Reports on permission usage

## Files Changed/Created Summary

### Migrations
- `database/migrations/XXXX_create_permissions_table.php`
- `database/migrations/XXXX_create_permission_role_table.php`
- `database/migrations/XXXX_create_permission_templates_table.php`
- `database/migrations/XXXX_create_permission_template_permission_table.php`
- `database/migrations/XXXX_create_resource_permissions_table.php`
- `database/migrations/XXXX_add_permission_template_to_team_user_table.php`
- `database/migrations/XXXX_seed_default_permissions_and_roles.php`

### Models
- `app/Models/Permission.php` (NEW)
- `app/Models/PermissionTemplate.php` (NEW)
- `app/Models/ResourcePermission.php` (NEW)
- `app/Models/PermissionRole.php` (NEW)
- `app/Models/Team.php` (UPDATED)
- `app/Models/User.php` (UPDATED)

### Services
- `app/Services/PermissionService.php` (NEW)

### Actions
- `app/Actions/Permission/AssignPermissionToResource.php` (NEW)
- `app/Actions/Permission/CreatePermissionTemplate.php` (NEW)
- `app/Actions/Permission/SetDefaultRolePermissions.php` (NEW)

### Policies (All Updated)
- `app/Policies/ApplicationPolicy.php`
- `app/Policies/DatabasePolicy.php`
- `app/Policies/ServerPolicy.php`
- `app/Policies/ProjectPolicy.php`
- `app/Policies/ServicePolicy.php`

### Livewire Components
- `app/Livewire/Team/PermissionManager.php` (NEW)
- `app/Livewire/Project/ResourcePermissionManager.php` (NEW)
- `app/Livewire/Server/Permissions.php` (NEW)
- `app/Livewire/Team/Member.php` (UPDATED)

### Views
- `resources/views/livewire/team/permission-manager.blade.php` (NEW)
- `resources/views/livewire/project/resource-permission-manager.blade.php` (NEW)
- `resources/views/livewire/server/permissions.blade.php` (NEW)
- `resources/views/livewire/team/member.blade.php` (UPDATED)
- `resources/views/components/team/navbar.blade.php` (UPDATED)
- `resources/views/livewire/project/application/configuration.blade.php` (UPDATED)
- `resources/views/livewire/project/database/configuration.blade.php` (UPDATED)
- `resources/views/livewire/project/service/configuration.blade.php` (UPDATED)
- `resources/views/livewire/server/navbar.blade.php` (UPDATED)
- `resources/views/components/server/sidebar.blade.php` (UPDATED)

### Routes
- `routes/web.php` (UPDATED - added permission routes)

### Tests
- `tests/Unit/Services/PermissionServiceTest.php` (NEW)
- `tests/Feature/Permission/ResourcePermissionTest.php` (NEW)

## Notes for AI Agents

When continuing work on this permission system:

1. **Always use `PermissionService`** for permission checks - don't bypass it
2. **Follow the resolution order** - direct → template → role → deny
3. **Update policies** when adding new actions to resources
4. **Clear cache** after permission changes in tests
5. **Use actions** (`AssignPermissionToResource`, etc.) rather than direct model manipulation
6. **Test with different roles** - owner, admin, member
7. **Test with templates** - ensure template permissions work correctly
8. **Test resource-specific overrides** - ensure they override defaults
9. **Check authorization** - all permission management requires `update` permission on resource/team
10. **Maintain backward compatibility** - existing role-based checks should still work

## Key Design Decisions

1. **Polymorphic Relationships** - Used for `ResourcePermission` to support multiple resource types and assignee types
2. **Service Pattern** - Centralized permission logic in `PermissionService` for consistency
3. **Action Pattern** - Business logic encapsulated in actions for reusability
4. **Template System** - Allows teams to create reusable permission sets
5. **Resolution Order** - Explicit order ensures predictable behavior
6. **Backward Compatible** - Existing role system still works as defaults

---

**Last Updated:** 2026-01-13
**Version:** 1.0.0
**Status:** Production Ready
