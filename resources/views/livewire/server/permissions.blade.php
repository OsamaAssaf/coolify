<div>
    <x-slot:title>
        Server Permissions | Coolify
    </x-slot>
    <livewire:server.navbar :server="$server" />
    <div class="flex flex-col h-full gap-8 sm:flex-row">
        <x-server.sidebar :server="$server" activeMenu="permissions" />
        <div class="w-full">
            <h2>Resource Permissions</h2>
            <div class="subtitle">
                Manage permissions for this Server. Assign specific permissions to users or permission templates.
            </div>

            <!-- Assign Permission Form -->
            <div class="pb-8">
                <h3 class="pb-4">Assign Permission</h3>
                <form wire:submit="assignPermission" class="space-y-4 p-4 bg-white dark:bg-coolgray-100 rounded-lg border border-gray-200 dark:border-coolgray-200">
                    <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
                        <div>
                            <label class="block text-sm font-medium mb-2">User or Template</label>
                            <select wire:model="selectedUser" class="w-full">
                                <option value="">Select User</option>
                                @foreach ($teamMembers as $member)
                                    <option value="{{ $member->id }}">{{ $member->name }} ({{ $member->email }})</option>
                                @endforeach
                            </select>
                            <select wire:model="selectedTemplate" class="w-full mt-2">
                                <option value="">Or Select Template</option>
                                @foreach ($templates as $template)
                                    <option value="{{ $template->id }}">{{ $template->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-2">Permission</label>
                            <select wire:model="selectedPermission" class="w-full" required>
                                <option value="">Select Permission</option>
                                @foreach ($permissions as $permission)
                                    <option value="{{ $permission->name }}">{{ $permission->name }} - {{ $permission->description }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-2">Access</label>
                            <select wire:model="granted" class="w-full">
                                <option value="1">Granted</option>
                                <option value="0">Denied</option>
                            </select>
                        </div>
                    </div>
                    <x-forms.button type="submit">Assign Permission</x-forms.button>
                </form>
            </div>

            <!-- Current Permissions -->
            <div class="pb-8">
                <h3 class="pb-4">Current Permissions</h3>
                <div class="overflow-x-auto">
                    <table class="min-w-full">
                        <thead>
                            <tr>
                                <th class="px-5 py-3 text-xs font-medium text-left uppercase">Assignee</th>
                                <th class="px-5 py-3 text-xs font-medium text-left uppercase">Permission</th>
                                <th class="px-5 py-3 text-xs font-medium text-center uppercase">Status</th>
                                <th class="px-5 py-3 text-xs font-medium text-center uppercase">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($currentPermissions as $key => $perms)
                                @php
                                    [$type, $id] = explode(':', $key);
                                    $assignee = $type === 'App\Models\User' 
                                        ? $teamMembers->firstWhere('id', $id)
                                        : $templates->firstWhere('id', $id);
                                @endphp
                                @if ($assignee)
                                    @foreach ($perms as $permName => $granted)
                                        <tr class="dark:bg-coolblack dark:hover:bg-coolgray-100">
                                            <td class="px-5 py-4 text-sm">
                                                {{ $assignee->name }}
                                                <div class="text-xs text-gray-500">
                                                    {{ $type === 'App\Models\User' ? 'User' : 'Template' }}
                                                </div>
                                            </td>
                                            <td class="px-5 py-4 text-sm">{{ $permName }}</td>
                                            <td class="px-5 py-4 text-center">
                                                @if ($granted)
                                                    <span class="text-green-600 dark:text-green-400">Granted</span>
                                                @else
                                                    <span class="text-red-600 dark:text-red-400">Denied</span>
                                                @endif
                                            </td>
                                            <td class="px-5 py-4 text-center">
                                                @can('update', $server)
                                                    <x-forms.button 
                                                        wire:click="removePermission('{{ $type }}', {{ $id }}, '{{ $permName }}')"
                                                        isError
                                                        small>
                                                        Remove
                                                    </x-forms.button>
                                                @endcan
                                            </td>
                                        </tr>
                                    @endforeach
                                @endif
                            @empty
                                <tr>
                                    <td colspan="4" class="px-5 py-4 text-center text-gray-500">
                                        No custom permissions assigned. Permissions will use role defaults.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
