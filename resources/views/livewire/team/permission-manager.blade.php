<div>
    <x-slot:title>
        Team Permissions | Coolify
    </x-slot>
    <x-team.navbar />

    <h2>Permission Management</h2>
    <div class="subtitle">
        Manage default role permissions and create custom permission templates for your team.
    </div>

    <!-- Resource Type Selector -->
    <div class="pb-6">
        <label class="block text-sm font-medium mb-2">Resource Type</label>
        <select wire:model.live="selectedResourceType" class="w-full max-w-xs">
            <option value="application">Applications</option>
            <option value="database">Databases</option>
            <option value="server">Servers</option>
            <option value="project">Projects</option>
            <option value="service">Services</option>
        </select>
    </div>

    <!-- Default Role Permissions -->
    <div class="pb-8">
        <h3 class="pb-4">Default Role Permissions</h3>
        <div class="subtitle pb-4">
            Set default permissions for owner, admin, and member roles. These apply when no custom permissions are set.
        </div>
        
        <div class="overflow-x-auto">
            <table class="min-w-full">
                <thead>
                    <tr>
                        <th class="px-5 py-3 text-xs font-medium text-left uppercase">Permission</th>
                        <th class="px-5 py-3 text-xs font-medium text-center uppercase">Owner</th>
                        <th class="px-5 py-3 text-xs font-medium text-center uppercase">Admin</th>
                        <th class="px-5 py-3 text-xs font-medium text-center uppercase">Member</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($permissions as $permission)
                        <tr class="dark:bg-coolblack dark:hover:bg-coolgray-100">
                            <td class="px-5 py-4 text-sm">
                                <div class="font-medium">{{ $permission->name }}</div>
                                <div class="text-xs text-gray-500">{{ $permission->description }}</div>
                            </td>
                            <td class="px-5 py-4 text-center">
                                <input type="checkbox" 
                                    checked="{{ $rolePermissions['owner'][$permission->name] ?? false }}"
                                    wire:click="toggleRolePermission('owner', '{{ $permission->name }}')"
                                    class="rounded">
                            </td>
                            <td class="px-5 py-4 text-center">
                                <input type="checkbox" 
                                    checked="{{ $rolePermissions['admin'][$permission->name] ?? false }}"
                                    wire:click="toggleRolePermission('admin', '{{ $permission->name }}')"
                                    class="rounded">
                            </td>
                            <td class="px-5 py-4 text-center">
                                <input type="checkbox" 
                                    checked="{{ $rolePermissions['member'][$permission->name] ?? false }}"
                                    wire:click="toggleRolePermission('member', '{{ $permission->name }}')"
                                    class="rounded">
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- Permission Templates -->
    <div class="pb-8">
        <div class="flex items-center justify-between pb-4">
            <div>
                <h3>Permission Templates</h3>
                <div class="subtitle">
                    Create reusable permission sets that can be assigned to team members or resources.
                </div>
            </div>
            @can('update', $team)
                <x-forms.button wire:click="$set('showCreateTemplate', true)">
                    + Create Template
                </x-forms.button>
            @endcan
        </div>

        @if ($showCreateTemplate)
            <div class="p-4 mb-4 bg-white dark:bg-coolgray-100 rounded-lg border border-gray-200 dark:border-coolgray-200">
                <h4 class="pb-4">Create New Permission Template</h4>
                <form wire:submit="createTemplate" class="space-y-4">
                    <x-forms.input wire:model="templateName" label="Template Name" required />
                    <x-forms.textarea wire:model="templateDescription" label="Description" />
                    
                    <div>
                        <label class="block text-sm font-medium mb-2">Select Permissions</label>
                        <div class="grid grid-cols-2 gap-2 max-h-64 overflow-y-auto">
                            @foreach ($permissions as $permission)
                                <label class="flex items-center gap-2">
                                    <input type="checkbox" 
                                        wire:model="selectedPermissions" 
                                        value="{{ $permission->name }}"
                                        class="rounded">
                                    <span class="text-sm">{{ $permission->name }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div class="flex gap-2">
                        <x-forms.button type="submit">Create Template</x-forms.button>
                        <x-forms.button wire:click="$set('showCreateTemplate', false)" type="button">
                            Cancel
                        </x-forms.button>
                    </div>
                </form>
            </div>
        @endif

        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
            @forelse ($templates as $template)
                <div class="p-4 bg-white dark:bg-coolgray-100 rounded-lg border border-gray-200 dark:border-coolgray-200">
                    <div class="flex items-center justify-between mb-2">
                        <h4 class="font-semibold">{{ $template->name }}</h4>
                        @can('update', $team)
                            <x-forms.button 
                                wire:click="deleteTemplate({{ $template->id }})"
                                isError
                                small>
                                Delete
                            </x-forms.button>
                        @endcan
                    </div>
                    @if ($template->description)
                        <p class="text-sm text-gray-500 mb-3">{{ $template->description }}</p>
                    @endif
                    <div class="text-sm">
                        <strong>Permissions:</strong>
                        <ul class="list-disc list-inside mt-1">
                            @foreach ($template->permissions as $perm)
                                <li>{{ $perm->name }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @empty
                <div class="col-span-2 text-gray-500">
                    No permission templates created yet. Create one to get started.
                </div>
            @endforelse
        </div>
    </div>
</div>
