<?php

namespace App\Livewire;

use App\Models\Group;
use App\Models\GroupActivityLog;
use App\Models\GroupMember;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app')]
class GroupActivity extends Component
{
    use WithPagination;

    public Group $group;

    public string $filterType = 'all';

    public string $filterUserId = '';

    public string $filterDate = '';

    public string $search = '';

    public string $sortDirection = 'desc';

    public ?int $detailLogId = null;

    public function mount(Group $group): void
    {
        Gate::authorize('viewActivityLog', $group);
        $this->group = $group;
    }

    public function setFilterType(string $type): void
    {
        if (in_array($type, ['cash', 'transaction', 'community'], true)) {
            $this->filterType = $type;
            $this->resetPage();
        }
    }

    public function updatedFilterUserId(): void
    {
        $this->resetPage();
    }

    public function updatedFilterDate(): void
    {
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function toggleSortDirection(): void
    {
        $this->sortDirection = $this->sortDirection === 'desc' ? 'asc' : 'desc';
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->filterType = 'all';
        $this->filterUserId = '';
        $this->filterDate = '';
        $this->search = '';
        $this->sortDirection = 'desc';
        $this->resetPage();
    }

    public function openLogDetail(int $logId): void
    {
        Gate::authorize('viewActivityLog', $this->group);

        $log = GroupActivityLog::where('group_id', $this->group->id)->findOrFail($logId);
        if ($log->visibility !== 'public' && ! $this->group->isAdmin(auth()->user())) {
            abort(403, 'Anda tidak memiliki izin melihat detail aktivitas privat Admin.');
        }

        $this->detailLogId = $log->id;
    }

    public function closeLogDetail(): void
    {
        $this->detailLogId = null;
    }

    public function render()
    {
        Gate::authorize('viewActivityLog', $this->group);

        $user = auth()->user();
        $isAdmin = $this->group->isAdmin($user);
        $memberCount = $this->group->activeMemberships()->count();

        $adminIds = GroupMember::where('group_id', $this->group->id)
            ->where('status', 'active')
            ->where('role', Group::ROLE_ADMIN)
            ->pluck('user_id')
            ->all();

        // Populate user filter only from real visible actors in this group (never leaks anonymous authors).
        $actorIds = GroupActivityLog::query()
            ->where('group_id', $this->group->id)
            ->whereNotNull('actor_id')
            ->when(! $isAdmin, fn ($q) => $q->where('visibility', 'public'))
            ->distinct()
            ->pluck('actor_id');

        $actorOptions = User::query()
            ->whereIn('id', $actorIds)
            ->orderBy('name')
            ->get(['id', 'name'])
            ->pluck('name', 'id')
            ->all();

        $cleanSearch = trim($this->search);
        $cleanUserId = ctype_digit($this->filterUserId) ? (int) $this->filterUserId : null;
        $cleanDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', $this->filterDate) ? $this->filterDate : null;
        $dir = $this->sortDirection === 'asc' ? 'asc' : 'desc';

        $query = GroupActivityLog::query()
            ->where('group_id', $this->group->id)
            ->with('actor:id,name')
            ->when(! $isAdmin, fn ($q) => $q->where('visibility', 'public'))
            ->when($this->filterType === 'cash', fn ($q) => $q->where(function ($sub) {
                $sub->where('action', 'like', 'budget.%')
                    ->orWhere('action', 'like', 'group.%');
            }))
            ->when($this->filterType === 'transaction', fn ($q) => $q->where('action', 'like', 'transaction.%'))
            ->when($this->filterType === 'community', fn ($q) => $q->where(function ($sub) {
                $sub->where('action', 'like', 'suggestion.%')
                    ->orWhere('action', 'like', 'poll.%');
            }))
            ->when($cleanUserId !== null, fn ($q) => $q->where('actor_id', $cleanUserId))
            ->when($cleanDate !== null, fn ($q) => $q->whereDate('created_at', $cleanDate))
            ->when($cleanSearch !== '', function ($q) use ($cleanSearch) {
                $like = '%' . $cleanSearch . '%';
                $q->where(function ($sub) use ($like) {
                    $sub->where('summary', 'like', $like)
                        ->orWhere('action', 'like', $like)
                        ->orWhereHas('actor', fn ($a) => $a->where('name', 'like', $like));
                });
            })
            ->orderBy('created_at', $dir)
            ->orderBy('id', $dir);

        $logs = $query->paginate(15);

        $detailLog = null;
        if ($this->detailLogId) {
            $candidate = GroupActivityLog::where('group_id', $this->group->id)
                ->with('actor:id,name')
                ->find($this->detailLogId);

            if ($candidate && ($candidate->visibility === 'public' || $isAdmin)) {
                $detailLog = $candidate;
            }
        }

        $hasActiveFilters = $this->filterType !== 'all'
            || $cleanUserId !== null
            || $cleanDate !== null
            || $cleanSearch !== '';

        return view('livewire.group-activity', [
            'memberCount' => $memberCount,
            'isAdmin' => $isAdmin,
            'adminIds' => $adminIds,
            'actorOptions' => $actorOptions,
            'logs' => $logs,
            'detailLog' => $detailLog,
            'hasActiveFilters' => $hasActiveFilters,
        ])->title($this->group->name . ' — ' . __('kaskelas.activity.title') . ' | KasKelas');
    }
}
