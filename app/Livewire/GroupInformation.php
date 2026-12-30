<?php

namespace App\Livewire;

use App\Models\Group;
use App\Models\GroupInvitation;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Component;

#[Layout('components.layouts.app')]
class GroupInformation extends Component
{
    public Group $group;

    public function mount(Group $group): void
    {
        Gate::authorize('view', $group);
        $this->group = $group;
    }

    #[On('group-identity-updated')]
    public function refreshGroup(): void
    {
        $this->group = $this->group->fresh();
    }

    public function openGroupSettings(): void
    {
        Gate::authorize('manageSettings', $this->group);
        $this->dispatch('open-group-settings');
    }

    public function render()
    {
        Gate::authorize('view', $this->group);

        return view('livewire.group-information', [
            'memberCount' => $this->group->activeMemberships()->count(),
            'role' => $this->group->membershipFor(auth()->user())?->role ?? Group::ROLE_MEMBER,
            'isCreator' => $this->group->isGroupCreator(auth()->user()),
            'invitation' => GroupInvitation::query()
                ->where('group_id', $this->group->id)
                ->latest('id')
                ->first(),
        ])->title($this->group->name . ' — ' . __('kaskelas.overview.badge') . ' | KasKelas');
    }
}
