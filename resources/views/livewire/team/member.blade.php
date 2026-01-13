<tr @class([
    'dark:text-white text-black dark:bg-coolblack dark:hover:bg-coolgray-100',
    'dark:bg-coolgray-100 bg-neutral-200' => $member->id == Auth::id(),
])>
    <td class="px-5 py-4 text-sm whitespace-nowrap">
        {{ $member->name }}
    </td>
    <td class="px-5 py-4 text-sm whitespace-nowrap">
        {{ $member->email }}
    </td>
    <td class="px-5 py-4 text-sm whitespace-nowrap">
        <div>{{ data_get($member, 'pivot.role') }}</div>
        @if ($selectedTemplateId)
            @php
                $template = $availableTemplates->firstWhere('id', $selectedTemplateId);
            @endphp
            @if ($template)
                <div class="text-xs text-gray-500">Template: {{ $template->name }}</div>
            @endif
        @endif
    </td>
    <td class="flex flex-col gap-2 px-5 py-4 text-sm whitespace-nowrap">
        @can('manageMembers', currentTeam())
            @if ($member->id !== Auth::id())
                <!-- Permission Template Assignment -->
                <div class="flex items-center gap-2 mb-2">
                    <label class="text-xs">Permission Template:</label>
                    <select wire:model="selectedTemplateId" wire:change="assignTemplate" class="text-xs px-2 py-1 rounded border">
                        <option value="">None (Use Role Defaults)</option>
                        @foreach ($availableTemplates as $template)
                            <option value="{{ $template->id }}">{{ $template->name }}</option>
                        @endforeach
                    </select>
                    @if ($selectedTemplateId)
                        <x-forms.button wire:click="removeTemplate" small isError>Remove</x-forms.button>
                    @endif
                </div>
                @if (Auth::user()->isOwner())
                    @if (data_get($member, 'pivot.role') === 'owner')
                        <x-forms.button wire:click="makeAdmin">To Admin</x-forms.button>
                        <x-forms.button wire:click="makeReadonly">To Member</x-forms.button>
                        <x-forms.button isError wire:click="remove">Remove</x-forms.button>
                    @endif
                    @if (data_get($member, 'pivot.role') === 'admin')
                        <x-forms.button wire:click="makeOwner">To Owner</x-forms.button>
                        <x-forms.button wire:click="makeReadonly">To Member</x-forms.button>
                        <x-forms.button isError wire:click="remove">Remove</x-forms.button>
                    @endif
                    @if (data_get($member, 'pivot.role') === 'member')
                        <x-forms.button wire:click="makeOwner">To Owner</x-forms.button>
                        <x-forms.button wire:click="makeAdmin">To Admin</x-forms.button>
                        <x-forms.button isError wire:click="remove">Remove</x-forms.button>
                    @endif
                @elseif (Auth::user()->isAdmin())
                    @if (data_get($member, 'pivot.role') === 'admin')
                        <x-forms.button wire:click="makeReadonly">To Member</x-forms.button>
                        <x-forms.button isError wire:click="remove">Remove</x-forms.button>
                    @endif
                    @if (data_get($member, 'pivot.role') === 'member')
                        <x-forms.button wire:click="makeAdmin">To Admin</x-forms.button>
                        <x-forms.button isError wire:click="remove">Remove</x-forms.button>
                    @endif
                @endif
            @else
                <div>(This is you)</div>
            @endif
        @else
            @if ($member->id === Auth::id())
                <div>(This is you)</div>
            @endif
        @endcan
    </td>
</tr>
