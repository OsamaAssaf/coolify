<?php

namespace App\Livewire\Team;

use App\Enums\Role;
use App\Models\PermissionTemplate;
use App\Models\User;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Cache;
use Livewire\Component;

class Member extends Component
{
    use AuthorizesRequests;

    public User $member;

    public function makeAdmin()
    {
        try {
            $this->authorize('manageMembers', currentTeam());

            if (Role::from(auth()->user()->role())->lt(Role::ADMIN)
                || Role::from($this->getMemberRole())->gt(auth()->user()->role())) {
                throw new \Exception('You are not authorized to perform this action.');
            }
            $this->member->teams()->updateExistingPivot(currentTeam()->id, ['role' => Role::ADMIN->value]);
            $this->dispatch('reloadWindow');
        } catch (\Exception $e) {
            $this->dispatch('error', $e->getMessage());
        }
    }

    public function makeOwner()
    {
        try {
            $this->authorize('manageMembers', currentTeam());

            if (Role::from(auth()->user()->role())->lt(Role::OWNER)
                || Role::from($this->getMemberRole())->gt(auth()->user()->role())) {
                throw new \Exception('You are not authorized to perform this action.');
            }
            $this->member->teams()->updateExistingPivot(currentTeam()->id, ['role' => Role::OWNER->value]);
            $this->dispatch('reloadWindow');
        } catch (\Exception $e) {
            $this->dispatch('error', $e->getMessage());
        }
    }

    public function makeReadonly()
    {
        try {
            $this->authorize('manageMembers', currentTeam());

            if (Role::from(auth()->user()->role())->lt(Role::ADMIN)
                || Role::from($this->getMemberRole())->gt(auth()->user()->role())) {
                throw new \Exception('You are not authorized to perform this action.');
            }
            $this->member->teams()->updateExistingPivot(currentTeam()->id, ['role' => Role::MEMBER->value]);
            $this->dispatch('reloadWindow');
        } catch (\Exception $e) {
            $this->dispatch('error', $e->getMessage());
        }
    }

    public function remove()
    {
        try {
            $this->authorize('manageMembers', currentTeam());

            if (Role::from(auth()->user()->role())->lt(Role::ADMIN)
                || Role::from($this->getMemberRole())->gt(auth()->user()->role())) {
                throw new \Exception('You are not authorized to perform this action.');
            }
            $this->member->teams()->detach(currentTeam());
            Cache::forget("team:{$this->member->id}");
            Cache::remember('team:'.$this->member->id, 3600, function () {
                return $this->member->teams()->first();
            });
            $this->dispatch('reloadWindow');
        } catch (\Exception $e) {
            $this->dispatch('error', $e->getMessage());
        }
    }

    public $selectedTemplateId = null;
    public $availableTemplates = [];

    public function mount()
    {
        $this->loadTemplates();
        $this->loadCurrentTemplate();
    }

    public function loadTemplates()
    {
        $this->availableTemplates = currentTeam()->permissionTemplates()->get();
    }

    public function loadCurrentTemplate()
    {
        $team = $this->member->teams()->where('teams.id', currentTeam()->id)->first();
        $this->selectedTemplateId = $team?->pivot?->permission_template_id;
    }

    public function assignTemplate()
    {
        try {
            $this->authorize('manageMembers', currentTeam());

            $this->member->teams()->updateExistingPivot(
                currentTeam()->id,
                ['permission_template_id' => $this->selectedTemplateId]
            );

            Cache::forget("team:{$this->member->id}");
            $this->dispatch('reloadWindow');
            $this->dispatch('success', 'Permission template assigned.');
        } catch (\Exception $e) {
            $this->dispatch('error', $e->getMessage());
        }
    }

    public function removeTemplate()
    {
        try {
            $this->authorize('manageMembers', currentTeam());

            $this->member->teams()->updateExistingPivot(
                currentTeam()->id,
                ['permission_template_id' => null]
            );

            $this->selectedTemplateId = null;
            Cache::forget("team:{$this->member->id}");
            $this->dispatch('reloadWindow');
            $this->dispatch('success', 'Permission template removed.');
        } catch (\Exception $e) {
            $this->dispatch('error', $e->getMessage());
        }
    }

    private function getMemberRole()
    {
        return $this->member->teams()->where('teams.id', currentTeam()->id)->first()?->pivot?->role;
    }
}
