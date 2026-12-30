<?php

namespace App\Livewire;

use App\Models\Group;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class GroupOverview extends Component
{
    public Group $group;

    public function mount(Group $group): void
    {
        Gate::authorize('view', $group);
        $this->group = $group;
    }

    public function render()
    {
        Gate::authorize('view', $this->group);

        $user = auth()->user();
        $memberCount = $this->group->activeMemberships()->count();

        return view('livewire.group-overview', [
            'memberCount' => $memberCount,
        ])->title($this->group->name . ' — ' . __('kaskelas.overview.quick_nav') . ' | KasKelas');
    }
}
