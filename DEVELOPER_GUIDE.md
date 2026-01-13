# Coolify Developer Guide

## Table of Contents

1. [Introduction](#introduction)
2. [Project Overview](#project-overview)
3. [Architecture Overview](#architecture-overview)
4. [Core Concepts](#core-concepts)
5. [Key Workflows](#key-workflows)
6. [Development Setup](#development-setup)
7. [Code Organization](#code-organization)
8. [Adding New Features](#adding-new-features)
9. [Testing Guidelines](#testing-guidelines)
10. [Common Patterns](#common-patterns)
11. [Troubleshooting](#troubleshooting)

---

## Introduction

This guide is designed for developers who want to contribute to Coolify. It provides a comprehensive overview of how the codebase works, the architecture, key concepts, and how to build new features that integrate with existing functionality.

**Prerequisites:**
- Familiarity with Laravel framework
- Understanding of Docker and containerization
- Basic knowledge of Git workflows
- Understanding of SSH and server management

---

## Project Overview

### What is Coolify?

Coolify is an **open-source, self-hostable alternative to Heroku/Netlify/Vercel**. It allows you to:

- Deploy applications from Git repositories to your own servers
- Manage multiple servers via SSH
- Orchestrate Docker containers
- Manage databases (PostgreSQL, MySQL, MongoDB, Redis, etc.)
- Handle SSL certificates automatically
- Monitor resources and deployments
- Support team collaboration with multi-tenancy

### Technology Stack

**Backend:**
- **Laravel 12.4.1** (PHP 8.4.7)
- **PostgreSQL 15** (Primary database)
- **Redis 7** (Caching, queues, sessions)
- **Laravel Horizon 5.30.3** (Queue management)

**Frontend:**
- **Livewire 3.5.20** (Server-side reactive components)
- **Alpine.js** (Lightweight client-side interactions)
- **Tailwind CSS 4.1.4** (Utility-first styling)

**Infrastructure:**
- **Docker & Docker Compose** (Containerization)
- **Soketi** (WebSocket server for real-time updates)
- **Nginx/Traefik/Caddy** (Reverse proxy)

**Key Packages:**
- `phpseclib/phpseclib` - SSH communication
- `spatie/laravel-activitylog` - Audit logging
- `laravel/sanctum` - API authentication
- `laravel/fortify` - Authentication scaffolding
- `pusher/pusher-php-server` - Real-time broadcasting

---

## Architecture Overview

### High-Level Architecture

```
┌─────────────────────────────────────────────────────────────┐
│                     Coolify Application                      │
│  (Laravel + Livewire + Alpine.js + Tailwind CSS)            │
└─────────────────────────────────────────────────────────────┘
                            │
        ┌───────────────────┼───────────────────┐
        │                   │                   │
        ▼                   ▼                   ▼
┌──────────────┐   ┌──────────────┐   ┌──────────────┐
│  PostgreSQL  │   │    Redis     │   │   Soketi     │
│  (Database)  │   │  (Cache/     │   │ (WebSockets) │
│              │   │   Queues)    │   │              │
└──────────────┘   └──────────────┘   └──────────────┘
                            │
                            ▼
                    ┌──────────────┐
                    │   Horizon    │
                    │ (Queue Jobs) │
                    └──────────────┘
                            │
                            ▼
        ┌───────────────────────────────────┐
        │      Remote Servers (SSH)         │
        │  ┌──────────┐  ┌──────────┐      │
        │  │  Docker  │  │  Proxy   │      │
        │  │ Containers│ │ (Traefik)│      │
        │  └──────────┘  └──────────┘      │
        └───────────────────────────────────┘
```

### Request Flow

1. **User Request** → Routes (`routes/web.php` or `routes/api.php`)
2. **Middleware** → Authentication, authorization, team context
3. **Livewire Component** → Server-side component handling
4. **Action/Service** → Business logic execution
5. **Model/Repository** → Data persistence
6. **Response** → Livewire reactive update (no page refresh)

### Background Job Flow

1. **Job Dispatch** → Queue system (Redis)
2. **Horizon Processing** → Job execution
3. **Action Execution** → Business logic
4. **SSH Communication** → Remote server operations
5. **Event Broadcasting** → Real-time updates via WebSocket
6. **Notification** → User feedback

---

## Core Concepts

### 1. Multi-Tenancy (Teams)

Coolify uses **team-based multi-tenancy** for resource isolation:

```php
// Every major resource belongs to a team
Team (id: 1)
  ├── Projects
  │   ├── Environments
  │   │   ├── Applications
  │   │   ├── Services
  │   │   └── Databases
  │   └── Shared Variables
  ├── Servers
  ├── Private Keys
  └── Team Members (Users with roles: owner, admin, member)
```

**Key Models:**
- `Team` - Organization unit
- `User` - Can belong to multiple teams
- `TeamInvitation` - Secure team collaboration

**Authorization Pattern:**
```php
// Always scope queries by team
$applications = Application::ownedByCurrentTeamCached();
$servers = Server::ownedByCurrentTeamCached();

// Check permissions
$this->authorize('update', $application);
```

### 2. Project & Environment Hierarchy

```
Team
  └── Project (e.g., "My Web App")
      ├── Environment: production
      │   ├── Application: api
      │   ├── Application: frontend
      │   └── Database: postgres
      └── Environment: staging
          ├── Application: api
          └── Database: postgres
```

**Key Models:**
- `Project` - Groups related resources
- `Environment` - Isolates deployments (production, staging, development)
- `Application` - Deployed application instance
- `Service` - Multi-container Docker Compose service
- `Database` - Standalone database instance

### 3. Server Management

**Server Model** (`app/Models/Server.php`):
- Represents a physical/virtual server
- Managed via SSH connection
- Has Docker daemon installed
- Can run multiple applications/databases
- Supports proxy configuration (Traefik/Caddy)

**Key Features:**
- SSH key-based authentication
- Connection multiplexing for efficiency
- Resource monitoring
- Docker installation and management
- Proxy configuration generation

**SSH Communication:**
```php
// Execute command on remote server
instant_remote_process(
    ['docker ps', 'docker images'],
    $server
);

// Copy files to server
instant_scp($localPath, $remotePath, $server);
```

### 4. Application Deployment

**Deployment Flow:**

```
1. Git Webhook Trigger
   ↓
2. ApplicationDeploymentJob (Queue Job)
   ↓
3. Clone Repository
   ↓
4. Build Docker Image
   ├── Dockerfile build
   ├── Nixpacks buildpack
   ├── Static site build
   └── Docker Compose build
   ↓
5. Push to Registry (optional)
   ↓
6. Deploy Container
   ├── Generate docker-compose.yml
   ├── Create volumes/networks
   ├── Start containers
   └── Health checks
   ↓
7. Update Proxy Configuration
   ↓
8. Real-time Status Updates
```

**Key Models:**
- `Application` - Application configuration and state
- `ApplicationDeploymentQueue` - Deployment job tracking
- `ApplicationPreview` - Preview deployments for PRs

**Deployment Job:**
- `app/Jobs/ApplicationDeploymentJob.php` - Main deployment orchestration
- Handles build, push, deploy, and rollback
- Supports multiple build packs (Dockerfile, Nixpacks, Static, Docker Compose)

### 5. Database Management

**Supported Databases:**
- PostgreSQL, MySQL, MariaDB
- MongoDB
- Redis, KeyDB, Dragonfly
- ClickHouse

**Key Features:**
- Automated backup scheduling
- S3-compatible storage integration
- Connection string generation
- Health monitoring
- Standalone or service-integrated databases

**Key Models:**
- `StandalonePostgresql`, `StandaloneMysql`, etc. - Database instances
- `ScheduledDatabaseBackup` - Backup configuration
- `ScheduledDatabaseBackupExecution` - Backup execution tracking

### 6. Environment Variables

**Hierarchy (Cascading):**
```
1. Team Shared Variables (lowest priority)
   ↓
2. Project Shared Variables
   ↓
3. Environment Shared Variables
   ↓
4. Application Variables (highest priority)
```

**Types:**
- **Build-time variables** - Available during Docker build
- **Runtime variables** - Available in running container
- **Encrypted variables** - Stored encrypted at rest

**Key Model:**
- `EnvironmentVariable` - Polymorphic relationship to resources

---

## Key Workflows

### 1. Application Deployment Workflow

**Trigger:**
- Git push to configured branch
- Manual deployment via UI
- API call
- Scheduled deployment

**Process:**

```php
// 1. Webhook receives push event
Route::post('/webhooks/github', [GithubWebhookController::class, 'handle']);

// 2. Create deployment queue entry
$deployment = ApplicationDeploymentQueue::create([
    'application_id' => $application->id,
    'status' => 'queued',
]);

// 3. Dispatch deployment job
ApplicationDeploymentJob::dispatch($deployment, $application);

// 4. Job executes deployment
class ApplicationDeploymentJob {
    public function handle() {
        $this->clone_repository();
        $this->build_image();
        $this->deploy_container();
        $this->update_proxy();
    }
}
```

**Key Files:**
- `app/Http/Controllers/Webhook/Github.php` - Webhook handling
- `app/Jobs/ApplicationDeploymentJob.php` - Deployment logic
- `app/Actions/Application/` - Deployment actions

### 2. Server Management Workflow

**Adding a Server:**

```php
// 1. User provides SSH credentials
$server = Server::create([
    'name' => 'Production Server',
    'ip' => '192.168.1.100',
    'user' => 'root',
    'port' => 22,
    'private_key_id' => $privateKey->id,
]);

// 2. Validate connection
ValidateAndInstallServerJob::dispatch($server);

// 3. Install Docker (if needed)
InstallDocker::run($server);

// 4. Start proxy
StartProxy::run($server);
```

**Server Monitoring:**

```php
// Scheduled job checks server health
ServerCheckJob::dispatch($server);

// Updates:
// - Container statuses
// - Resource usage (CPU, memory, disk)
// - Network status
// - Docker daemon health
```

**Key Files:**
- `app/Models/Server.php` - Server model
- `app/Jobs/ServerCheckJob.php` - Health monitoring
- `app/Actions/Server/` - Server management actions
- `bootstrap/helpers/remoteProcess.php` - SSH helpers

### 3. Database Backup Workflow

**Scheduled Backups:**

```php
// 1. Create backup schedule
$backup = ScheduledDatabaseBackup::create([
    'database_id' => $database->id,
    'frequency' => 'daily',
    'time' => '02:00',
    'save_s3' => true,
    's3_storage_id' => $s3Storage->id,
]);

// 2. Scheduled job triggers backup
ScheduledJobManager::dispatch();

// 3. Execute backup
$execution = ScheduledDatabaseBackupExecution::create([
    'scheduled_database_backup_id' => $backup->id,
    'status' => 'running',
]);

// 4. Perform backup via SSH
BackupDatabase::run($database, $execution);

// 5. Upload to S3 (if configured)
UploadToS3::run($execution);
```

**Key Files:**
- `app/Models/ScheduledDatabaseBackup.php` - Backup configuration
- `app/Jobs/ScheduledJobManager.php` - Cron job scheduler
- `app/Actions/Database/` - Backup actions

### 4. Real-Time Updates Workflow

**WebSocket Broadcasting:**

```php
// 1. Event occurs (deployment status change)
event(new ApplicationDeploymentStatusChanged($deployment));

// 2. Event broadcasts to team channel
class ApplicationDeploymentStatusChanged implements ShouldBroadcast {
    public function broadcastOn() {
        return new PrivateChannel("team.{$this->team->id}");
    }
}

// 3. Frontend receives update via Livewire
// Livewire automatically handles WebSocket updates
```

**Key Files:**
- `app/Events/` - Event classes
- `config/broadcasting.php` - Broadcasting configuration
- `resources/js/` - Frontend WebSocket client

---

## Development Setup

### Prerequisites

- PHP 8.4.7+
- Composer
- Node.js & npm
- Docker & Docker Compose
- PostgreSQL 15
- Redis 7

### Installation

```bash
# 1. Clone repository
git clone https://github.com/coollabsio/coolify.git
cd coolify

# 2. Install PHP dependencies
composer install

# 3. Install frontend dependencies
npm install

# 4. Copy environment file
cp .env.example .env

# 5. Generate application key
php artisan key:generate

# 6. Configure database in .env
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=coolify
DB_USERNAME=postgres
DB_PASSWORD=password

# 7. Run migrations
php artisan migrate

# 8. Start development server
php artisan serve

# 9. Start frontend build (in separate terminal)
npm run dev
```

### Docker Development

```bash
# Start all services
docker-compose up -d

# Run commands inside container
docker exec coolify php artisan migrate
docker exec coolify php artisan test

# View logs
docker-compose logs -f coolify
```

### Common Commands

```bash
# Code formatting
./vendor/bin/pint

# Run tests
./vendor/bin/pest tests/Unit          # Unit tests (no database)
docker exec coolify php artisan test   # Feature tests (requires database)

# Static analysis
./vendor/bin/phpstan

# Queue worker
php artisan horizon

# Clear caches
php artisan cache:clear
php artisan config:clear
php artisan route:clear
php artisan view:clear
```

---

## Code Organization

### Directory Structure

```
app/
├── Actions/              # Business logic (Action pattern)
│   ├── Application/    # Application deployment actions
│   ├── Database/        # Database management actions
│   ├── Server/          # Server management actions
│   └── Service/         # Service orchestration actions
├── Console/             # Artisan commands
├── Data/                # Data Transfer Objects (DTOs)
├── Enums/               # Enumeration classes
├── Events/              # Event classes
├── Exceptions/          # Custom exceptions
├── Helpers/             # Helper classes
├── Http/                # HTTP layer
│   ├── Controllers/    # API controllers
│   ├── Middleware/     # HTTP middleware
│   └── Requests/       # Form request validation
├── Jobs/                # Queue jobs
├── Livewire/            # Frontend components
├── Models/              # Eloquent models
├── Notifications/       # Notification classes
├── Policies/            # Authorization policies
├── Providers/           # Service providers
├── Repositories/        # Repository pattern
├── Services/            # Service layer
└── Traits/              # Reusable traits

bootstrap/
└── helpers/             # Global helper functions
    ├── docker.php       # Docker helpers
    ├── remoteProcess.php # SSH helpers
    └── parsers.php      # Configuration parsers

resources/
├── views/               # Blade templates
│   └── livewire/       # Livewire component views
└── js/                  # JavaScript (minimal)

routes/
├── web.php              # Web routes
├── api.php              # API routes
├── webhooks.php         # Webhook routes
└── channels.php         # Broadcasting channels
```

### Key Patterns

#### 1. Action Pattern

Business logic is encapsulated in Action classes:

```php
// app/Actions/Application/DeployApplication.php
class DeployApplication extends Action
{
    public function handle(Application $application): void
    {
        // Deployment logic
        $deployment = ApplicationDeploymentQueue::create([...]);
        ApplicationDeploymentJob::dispatch($deployment, $application);
    }
}

// Usage
DeployApplication::run($application);
```

#### 2. Livewire Components

Frontend is built with Livewire (server-side reactive):

```php
// app/Livewire/Project/Application/Configuration.php
class Configuration extends Component
{
    use AuthorizesRequests;
    
    public Application $application;
    
    public function mount(Application $application)
    {
        $this->authorize('view', $application);
    }
    
    public function deploy()
    {
        $this->authorize('deploy', $this->application);
        DeployApplication::run($this->application);
        $this->dispatch('deployment-started');
    }
    
    public function render()
    {
        return view('livewire.project.application.configuration');
    }
}
```

**CRITICAL:** Livewire component views **MUST** have exactly ONE root element.

#### 3. Form Authorization

All form components support built-in authorization:

```blade
{{-- Automatically disabled if user lacks permission --}}
<x-forms.input 
    canGate="update" 
    :canResource="$application" 
    id="name" 
    label="Application Name" 
/>
```

#### 4. Team-Scoped Queries

Always use team-scoped queries:

```php
// ✅ CORRECT - Uses request-level cache
$applications = Application::ownedByCurrentTeamCached();

// ❌ WRONG - Causes duplicate queries
$applications = Application::ownedByCurrentTeam()->get();
```

---

## Adding New Features

### Step-by-Step Guide

#### 1. **Plan Your Feature**

- Identify which models it affects
- Determine authorization requirements
- Plan database changes (migrations)
- Consider real-time updates needed

#### 2. **Create Database Migration**

```bash
php artisan make:migration add_feature_column_to_applications_table
```

```php
// database/migrations/xxxx_add_feature_column.php
public function up()
{
    Schema::table('applications', function (Blueprint $table) {
        $table->string('new_feature')->nullable();
    });
}
```

**IMPORTANT:** Always update model's `$fillable` array:

```php
// app/Models/Application.php
protected $fillable = [
    // ... existing fields
    'new_feature',
];
```

#### 3. **Create/Update Models**

```php
// Add relationships, accessors, mutators
class Application extends BaseModel
{
    public function newFeature(): HasOne
    {
        return $this->hasOne(NewFeature::class);
    }
    
    public function getNewFeatureAttribute($value)
    {
        // Accessor logic
    }
}
```

#### 4. **Create Actions (Business Logic)**

```php
// app/Actions/Application/HandleNewFeature.php
class HandleNewFeature extends Action
{
    public function handle(Application $application, array $data): void
    {
        // Business logic here
        $application->update(['new_feature' => $data['value']]);
        
        // Dispatch events if needed
        event(new NewFeatureUpdated($application));
    }
}
```

#### 5. **Create/Update Livewire Components**

```php
// app/Livewire/Project/Application/NewFeature.php
class NewFeature extends Component
{
    use AuthorizesRequests;
    
    public Application $application;
    public string $featureValue = '';
    
    public function mount(Application $application)
    {
        $this->authorize('view', $application);
        $this->application = $application;
        $this->featureValue = $application->new_feature ?? '';
    }
    
    public function save()
    {
        $this->authorize('update', $this->application);
        
        HandleNewFeature::run($this->application, [
            'value' => $this->featureValue,
        ]);
        
        $this->dispatch('feature-saved');
    }
    
    public function render()
    {
        return view('livewire.project.application.new-feature');
    }
}
```

#### 6. **Create Blade View**

```blade
{{-- resources/views/livewire/project/application/new-feature.blade.php --}}
<div>
    <x-forms.input 
        canGate="update" 
        :canResource="$application" 
        id="featureValue" 
        label="New Feature" 
        wire:model="featureValue" 
    />
    
    <x-forms.button 
        canGate="update" 
        :canResource="$application" 
        wire:click="save"
    >
        Save
    </x-forms.button>
</div>
```

#### 7. **Add Routes**

```php
// routes/web.php
Route::prefix('project/{project_uuid}/environment/{environment_uuid}/application/{application_uuid}')
    ->group(function () {
        Route::get('/new-feature', NewFeature::class)
            ->name('project.application.new-feature');
    });
```

#### 8. **Add Authorization Policy**

```php
// app/Policies/ApplicationPolicy.php
public function viewNewFeature(User $user, Application $application): bool
{
    return $user->teams->contains('id', $application->team_id);
}
```

#### 9. **Write Tests**

```php
// tests/Feature/Application/NewFeatureTest.php
test('user can save new feature', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create();
    $user->teams()->attach($team, ['role' => 'admin']);
    
    $application = Application::factory()->create([
        'team_id' => $team->id,
    ]);
    
    $this->actingAs($user)
        ->livewire(NewFeature::class, ['application' => $application])
        ->set('featureValue', 'test value')
        ->call('save')
        ->assertDispatched('feature-saved');
    
    expect($application->fresh()->new_feature)->toBe('test value');
});
```

#### 10. **Run Code Quality Checks**

```bash
./vendor/bin/pint
./vendor/bin/phpstan
./vendor/bin/pest
```

### Integration Points

When adding features that depend on existing functionality:

1. **Deployment Integration:**
   - Hook into `ApplicationDeploymentJob`
   - Add steps to deployment workflow
   - Update deployment logs

2. **Server Integration:**
   - Use SSH helpers (`instant_remote_process`, `instant_scp`)
   - Follow server management patterns
   - Handle connection errors gracefully

3. **Database Integration:**
   - Use Eloquent relationships
   - Follow team-scoping patterns
   - Use transactions for critical operations

4. **Real-Time Updates:**
   - Create event classes
   - Implement `ShouldBroadcast`
   - Update Livewire components to listen

5. **Authorization:**
   - Add policy methods
   - Use `canGate` on form components
   - Check permissions in actions

---

## Testing Guidelines

### Test Structure

```
tests/
├── Feature/          # Integration tests (require database)
├── Unit/             # Unit tests (no database, use mocking)
└── Browser/          # Dusk browser tests
```

### Test Execution

**CRITICAL:** Database-dependent tests MUST run inside Docker:

```bash
# Unit tests (no database, outside Docker)
./vendor/bin/pest tests/Unit

# Feature tests (requires database, inside Docker)
docker exec coolify php artisan test
```

### Test Patterns

#### Unit Tests (Mocking)

```php
// tests/Unit/Actions/DeployApplicationTest.php
test('deploys application successfully', function () {
    $application = Mockery::mock(Application::class);
    $application->shouldReceive('update')->once();
    
    ApplicationDeploymentJob::shouldReceive('dispatch')->once();
    
    DeployApplication::run($application);
});
```

#### Feature Tests (Database)

```php
// tests/Feature/Application/DeploymentTest.php
test('application can be deployed', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create();
    $server = Server::factory()->create(['team_id' => $team->id]);
    $application = Application::factory()->create([
        'team_id' => $team->id,
        'server_id' => $server->id,
    ]);
    
    $this->actingAs($user)
        ->post(route('application.deploy', $application))
        ->assertRedirect();
    
    expect(ApplicationDeploymentQueue::count())->toBe(1);
});
```

### Test Best Practices

1. **Use Factories:**
   ```php
   $application = Application::factory()->create();
   ```

2. **Mock External Services:**
   ```php
   Http::fake([
       'api.github.com/*' => Http::response(['ok' => true]),
   ]);
   ```

3. **Test Authorization:**
   ```php
   test('unauthorized user cannot deploy', function () {
       $user = User::factory()->create();
       $application = Application::factory()->create();
       
       $this->actingAs($user)
           ->post(route('application.deploy', $application))
           ->assertForbidden();
   });
   ```

4. **Test Real-Time Updates:**
   ```php
   Event::fake();
   
   DeployApplication::run($application);
   
   Event::assertDispatched(ApplicationDeploymentStarted::class);
   ```

---

## Common Patterns

### 1. SSH Command Execution

```php
// Execute command on remote server
$output = instant_remote_process(
    ['docker ps', 'docker images'],
    $server
);

// Copy file to server
instant_scp($localPath, $remotePath, $server);

// Execute with error handling
try {
    $result = instant_remote_process(['command'], $server);
} catch (\Exception $e) {
    // Handle error
}
```

### 2. Docker Operations

```php
// Generate docker-compose.yml
$compose = generateDockerCompose($application);

// Execute docker command
$output = instant_remote_process(
    [executeInDocker($deploymentUuid, 'docker ps')],
    $server
);
```

### 3. Environment Variables

```php
// Get all environment variables (with hierarchy)
$variables = $application->environment_variables()
    ->merge($application->environment->shared_variables())
    ->merge($application->environment->project->shared_variables())
    ->merge($application->environment->project->team->shared_variables());

// Get build-time variables only
$buildVars = $variables->where('is_build_time', true);

// Get runtime variables only
$runtimeVars = $variables->where('is_build_time', false);
```

### 4. Real-Time Updates

```php
// Dispatch event
event(new ApplicationStatusChanged($application));

// In Event class
class ApplicationStatusChanged implements ShouldBroadcast
{
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel("team.{$this->application->team_id}"),
        ];
    }
}

// In Livewire component (automatic)
// Livewire automatically listens to events
```

### 5. Queue Jobs

```php
// Dispatch job
ApplicationDeploymentJob::dispatch($deployment, $application);

// Dispatch with delay
ApplicationDeploymentJob::dispatch($deployment, $application)
    ->delay(now()->addMinutes(5));

// Dispatch on specific queue
ApplicationDeploymentJob::dispatch($deployment, $application)
    ->onQueue('deployments');
```

### 6. Error Handling

```php
// Use handleError helper
try {
    // Operation
} catch (\Exception $e) {
    handleError($e, $context = [
        'application_id' => $application->id,
        'server_id' => $server->id,
    ]);
}

// Log and notify
Log::error('Deployment failed', [
    'application' => $application->uuid,
    'error' => $e->getMessage(),
]);

// Notify user
$application->team->notify(new DeploymentFailed($application, $e));
```

### 7. Configuration Generation

```php
// Generate docker-compose.yml
$generator = app(ConfigurationGenerator::class);
$compose = $generator->generateDockerCompose($application);

// Generate proxy configuration
$proxyConfig = $generator->generateProxyConfig($application);
```

---

## Troubleshooting

### Common Issues

#### 1. **Database Connection Errors in Tests**

**Problem:** Feature tests fail with database connection errors.

**Solution:** Always run feature tests inside Docker:
```bash
docker exec coolify php artisan test
```

#### 2. **SSH Connection Failures**

**Problem:** Cannot connect to remote server.

**Solution:**
- Verify SSH key is correct
- Check server IP and port
- Ensure SSH key has proper permissions
- Test connection manually: `ssh user@server`

#### 3. **Livewire Component Not Updating**

**Problem:** Component doesn't react to changes.

**Solution:**
- Ensure view has exactly ONE root element
- Check `wire:model` bindings
- Verify event dispatching
- Check browser console for errors

#### 4. **Authorization Failures**

**Problem:** User can't access resource.

**Solution:**
- Verify team membership
- Check policy methods
- Ensure `canGate` is set on form components
- Verify `authorize()` calls in components

#### 5. **Queue Jobs Not Processing**

**Problem:** Jobs stuck in queue.

**Solution:**
- Check Horizon is running: `php artisan horizon`
- Verify Redis connection
- Check job logs: `php artisan horizon:status`
- Restart Horizon: `php artisan horizon:terminate`

### Debugging Tips

1. **Enable Debug Mode:**
   ```php
   // .env
   APP_DEBUG=true
   ```

2. **View Logs:**
   ```bash
   tail -f storage/logs/laravel.log
   ```

3. **Tinker (Interactive Shell):**
   ```bash
   php artisan tinker
   ```

4. **Database Queries:**
   ```php
   DB::enableQueryLog();
   // ... your code ...
   dd(DB::getQueryLog());
   ```

5. **Livewire Debugging:**
   - Add `@dump($variable)` in Blade
   - Check browser DevTools → Network → XHR
   - Use `$this->dispatch('debug', $data)` in component

---

## Additional Resources

### Documentation

- **Main Documentation:** `.ai/` directory contains comprehensive docs
- **CLAUDE.md:** Quick reference for AI assistants
- **Technology Stack:** `.ai/core/technology-stack.md`
- **Architecture:** `.ai/core/application-architecture.md`
- **Deployment:** `.ai/core/deployment-architecture.md`

### Key Files to Study

1. **Models:**
   - `app/Models/Application.php` - Application deployment
   - `app/Models/Server.php` - Server management
   - `app/Models/Team.php` - Multi-tenancy

2. **Jobs:**
   - `app/Jobs/ApplicationDeploymentJob.php` - Deployment orchestration
   - `app/Jobs/ServerCheckJob.php` - Server monitoring

3. **Actions:**
   - `app/Actions/Application/` - Application actions
   - `app/Actions/Server/` - Server actions

4. **Helpers:**
   - `bootstrap/helpers/remoteProcess.php` - SSH helpers
   - `bootstrap/helpers/docker.php` - Docker helpers

### Contributing

1. **Fork the repository**
2. **Create a feature branch:** `git checkout -b feature/my-feature`
3. **Make your changes**
4. **Run tests:** `./vendor/bin/pest` and `docker exec coolify php artisan test`
5. **Format code:** `./vendor/bin/pint`
6. **Commit changes:** `git commit -m "Add my feature"`
7. **Push to branch:** `git push origin feature/my-feature`
8. **Create Pull Request**

### Code Style

- Follow **PSR-12** coding standards
- Use **Laravel Pint** for formatting
- Write **descriptive variable names**
- Keep **methods small and focused**
- Add **comments for complex logic**

---

## Conclusion

This guide provides a comprehensive overview of Coolify's architecture and development patterns. When building new features:

1. **Understand the existing patterns** - Study similar features
2. **Follow the established structure** - Use Actions, Livewire, Models
3. **Test thoroughly** - Write unit and feature tests
4. **Consider authorization** - Always check permissions
5. **Handle errors gracefully** - Use proper error handling
6. **Update documentation** - Document your changes

For more detailed information, refer to the `.ai/` directory documentation files.

Happy coding! 🚀
