<?php

namespace App\Livewire;

use App\Models\Group;
use App\Models\GroupActivityLog;
use App\Models\GroupInvitation;
use App\Models\GroupMember;
use App\Services\GroupActivityLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

#[Layout('components.layouts.app')]
class GroupMembers extends Component
{
    use WithPagination;
    use WithFileUploads;

    public Group $group;

    public bool $embedded = false;

    public string $search = '';

    // Invite sheet state
    public bool $showInviteSheet = false;

    public string $inviteExpiryDays = '30';

    public string $inviteMaxUses = '';

    // Group Settings modal state (Admin only)
    public bool $showSettingsModal = false;

    public string $editGroupName = '';

    public string $editGroupDescription = '';

    public $editGroupAvatar = null;


    // Member action menu modal & destructive/role-change confirmation state
    public ?int $menuMemberId = null;

    public ?int $confirmMemberId = null;

    public string $confirmActionType = ''; // 'promote' | 'demote' | 'remove'

    public function mount(Group $group): void
    {
        Gate::authorize('view', $group);

        $this->group = $group;
        $this->editGroupName = $group->name;
        $this->editGroupDescription = (string) ($group->description ?? '');
    }

    #[On('group-identity-updated')]
    public function refreshGroupIdentity(): void
    {
        $this->group = $this->group->fresh();
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function openInviteSheet(): void
    {
        Gate::authorize('manageInvitations', $this->group);
        $this->resetValidation();
        $this->showInviteSheet = true;
    }

    public function regenerateInvitation(GroupActivityLogger $logger): void
    {
        Gate::authorize('manageInvitations', $this->group);

        $validated = $this->validate([
            'inviteExpiryDays' => ['required', 'integer', 'min:1', 'max:365'],
            'inviteMaxUses' => ['nullable', 'integer', 'min:1', 'max:1000'],
        ]);

        $admin = auth()->user();

        $invitation = DB::transaction(function () use ($admin, $validated, $logger): GroupInvitation {
            $hadActive = GroupInvitation::where('group_id', $this->group->id)
                ->whereNull('revoked_at')
                ->exists();

            GroupInvitation::where('group_id', $this->group->id)
                ->whereNull('revoked_at')
                ->update(['revoked_at' => now()]);

            $inv = GroupInvitation::create([
                'group_id' => $this->group->id,
                'created_by' => $admin->id,
                'code' => GroupInvitation::generateUniqueCode(),
                'expires_at' => now()->addDays((int) $validated['inviteExpiryDays']),
                'max_uses' => $validated['inviteMaxUses'] !== null && $validated['inviteMaxUses'] !== ''
                    ? (int) $validated['inviteMaxUses']
                    : null,
            ]);

            $action = $hadActive ? 'invitation.regenerated' : 'invitation.created';
            $summary = $hadActive
                ? "Undangan grup dibuat ulang ({$inv->code})."
                : "Undangan grup dibuat ({$inv->code}).";

            $logger->log($this->group, $admin, $action, $summary, [
                'invitation_id' => $inv->id,
                'expires_at' => $inv->expires_at?->toIso8601String(),
                'max_uses' => $inv->max_uses,
            ], 'admin_only');

            return $inv;
        });

        $this->dispatch('toast', variant: 'success', title: __('kaskelas.toasts.invite_regenerated_title'), message: __('kaskelas.toasts.invite_regenerated_msg'));
    }

    public function revokeActiveInvitation(GroupActivityLogger $logger): void
    {
        Gate::authorize('manageInvitations', $this->group);

        $admin = auth()->user();

        $revoked = DB::transaction(function () use ($admin, $logger): int {
            $count = GroupInvitation::where('group_id', $this->group->id)
                ->whereNull('revoked_at')
                ->update(['revoked_at' => now()]);

            if ($count > 0) {
                $logger->log(
                    $this->group,
                    $admin,
                    'invitation.revoked',
                    'Undangan aktif grup dicabut oleh Admin.',
                    ['revoked_count' => $count],
                    'admin_only'
                );
            }

            return $count;
        });

        if ($revoked > 0) {
            $this->dispatch('toast', variant: 'info', title: __('kaskelas.toasts.invite_revoked_title'), message: __('kaskelas.toasts.invite_revoked_msg'));
        }
    }

    #[On('open-group-settings')]
    public function openSettingsModal(): void
    {
        Gate::authorize('manageSettings', $this->group);
        $this->editGroupName = $this->group->name;
        $this->editGroupDescription = (string) ($this->group->description ?? '');
        $this->editGroupAvatar = null;
        $this->resetValidation();
        $this->showSettingsModal = true;
    }

    public function saveGroupSettings(GroupActivityLogger $logger): void
    {
        Gate::authorize('manageSettings', $this->group);

        $validated = $this->validate([
            'editGroupName' => ['required', 'string', 'min:2', 'max:120'],
            'editGroupDescription' => ['nullable', 'string', 'max:300'],
            'editGroupAvatar' => ['nullable', 'image', 'max:2048'],
        ]);

        $admin = auth()->user();
        $newAvatarPath = $this->editGroupAvatar
            ? $this->editGroupAvatar->store('group-avatars/' . $this->group->id, 'local')
            : null;

        $oldAvatarPath = $this->group->avatar_path;

        DB::transaction(function () use ($validated, $admin, $logger, $newAvatarPath): void {
            /** @var Group $lockedGroup */
            $lockedGroup = Group::whereKey($this->group->id)->lockForUpdate()->firstOrFail();

            $oldName = $lockedGroup->name;
            $lockedGroup->forceFill([
                'name' => trim($validated['editGroupName']),
                'description' => filled($validated['editGroupDescription']) ? trim($validated['editGroupDescription']) : null,
                'balance_visibility' => Group::VISIBILITY_PUBLIC,
                ...($newAvatarPath ? ['avatar_path' => $newAvatarPath] : []),
            ])->save();

            $this->group = $lockedGroup->fresh();

            $logger->log(
                $lockedGroup,
                $admin,
                'group.settings_updated',
                'Informasi grup diperbarui.',
                [
                    'old_name' => $oldName,
                    'new_name' => $lockedGroup->name,
                ],
                'public',
                null,
                'group',
                $lockedGroup->id
            );
        });

        if ($newAvatarPath && $oldAvatarPath) {
            Storage::disk('local')->delete($oldAvatarPath);
        }

        $this->showSettingsModal = false;
        $this->editGroupAvatar = null;
        $this->dispatch('group-identity-updated');
        $this->dispatch('toast', variant: 'success', title: __('kaskelas.toasts.group_settings_saved_title'), message: __('kaskelas.toasts.group_settings_saved_msg'));
    }

    public function openMemberMenu(int $memberId): void
    {
        Gate::authorize('manageMembers', $this->group);

        $target = GroupMember::query()
            ->where('group_id', $this->group->id)
            ->where('id', $memberId)
            ->where('status', 'active')
            ->firstOrFail();

        if ((int) $target->user_id === (int) auth()->id()) {
            abort(403, __('kaskelas.members.cannot_manage_self'));
        }

        abort_if((int) $target->user_id === (int) $this->group->created_by, 403);

        $this->resetValidation();
        $this->menuMemberId = $target->id;
    }

    public function closeMemberMenu(): void
    {
        $this->menuMemberId = null;
    }

    public function promptMemberAction(int $memberId, string $action): void
    {
        Gate::authorize('manageMembers', $this->group);

        abort_unless(in_array($action, ['promote', 'demote', 'remove'], true), 422);

        $target = GroupMember::query()
            ->where('group_id', $this->group->id)
            ->where('id', $memberId)
            ->where('status', 'active')
            ->firstOrFail();

        if ((int) $target->user_id === (int) auth()->id()) {
            abort(403, __('kaskelas.members.cannot_manage_self'));
        }

        abort_if(
            (int) $target->user_id === (int) $this->group->created_by
            || ($action === 'promote' && $target->role !== Group::ROLE_MEMBER)
            || ($action === 'demote' && $target->role !== Group::ROLE_ADMIN)
            || ($action === 'remove' && $target->role === Group::ROLE_ADMIN && ! $this->group->isGroupCreator(auth()->user())),
            403
        );

        $this->menuMemberId = null;
        $this->resetValidation();
        $this->confirmMemberId = $memberId;
        $this->confirmActionType = $action;
    }

    public function cancelMemberAction(): void
    {
        $this->confirmMemberId = null;
        $this->confirmActionType = '';
        $this->resetValidation('memberAction');
    }

    public function executeMemberAction(GroupActivityLogger $logger): void
    {
        Gate::authorize('manageMembers', $this->group);

        abort_unless(
            $this->confirmMemberId && in_array($this->confirmActionType, ['promote', 'demote', 'remove'], true),
            422
        );

        $admin = auth()->user();
        $action = $this->confirmActionType;
        $memberId = $this->confirmMemberId;

        $error = DB::transaction(function () use ($memberId, $action, $admin, $logger): ?string {
            /** @var Group $lockedGroup */
            $lockedGroup = Group::whereKey($this->group->id)->lockForUpdate()->firstOrFail();
            Gate::authorize('manageMembers', $lockedGroup);

            /** @var GroupMember|null $target */
            $target = GroupMember::query()
                ->where('group_id', $lockedGroup->id)
                ->where('id', $memberId)
                ->where('status', 'active')
                ->with('user:id,name')
                ->lockForUpdate()
                ->first();

            if (! $target) {
                return 'Anggota tidak ditemukan atau sudah tidak aktif.';
            }

            if ((int) $target->user_id === (int) $admin->id) {
                return __('kaskelas.members.cannot_manage_self');
            }

            if (
                (int) $target->user_id === (int) $lockedGroup->created_by
                || ($action === 'promote' && $target->role !== Group::ROLE_MEMBER)
                || ($action === 'demote' && $target->role !== Group::ROLE_ADMIN)
                || ($action === 'remove' && $target->role === Group::ROLE_ADMIN && ! $lockedGroup->isGroupCreator($admin))
            ) {
                abort(403);
            }

            $activeAdminCount = GroupMember::query()
                ->where('group_id', $lockedGroup->id)
                ->where('status', 'active')
                ->where('role', Group::ROLE_ADMIN)
                ->lockForUpdate()
                ->count();

            $targetName = $target->user?->name ?? 'Anggota';

            if ($action === 'promote') {
                if ($target->role === Group::ROLE_ADMIN) {
                    return null;
                }

                $target->forceFill(['role' => Group::ROLE_ADMIN])->save();
                $logger->log(
                    $lockedGroup,
                    $admin,
                    'member.role_changed',
                    "{$targetName} dijadikan Admin grup.",
                    ['target_user_id' => $target->user_id, 'new_role' => Group::ROLE_ADMIN],
                    'public'
                );

                return null;
            }

            if ($action === 'demote') {
                if ($target->role !== Group::ROLE_ADMIN) {
                    return null;
                }

                if ($activeAdminCount <= 1) {
                    return 'Tidak dapat menurunkan Admin terakhir. Tetapkan Admin lain terlebih dahulu.';
                }

                $target->forceFill(['role' => Group::ROLE_MEMBER])->save();
                $logger->log(
                    $lockedGroup,
                    $admin,
                    'member.role_changed',
                    "{$targetName} diubah perannya menjadi Anggota.",
                    ['target_user_id' => $target->user_id, 'new_role' => Group::ROLE_MEMBER],
                    'public'
                );

                return null;
            }

            // Remove member
            if ($target->role === Group::ROLE_ADMIN && $activeAdminCount <= 1) {
                return 'Admin terakhir grup tidak dapat dikeluarkan sebelum menunjuk Admin pengganti.';
            }

            $target->forceFill(['status' => 'removed'])->save();
            $logger->log(
                $lockedGroup,
                $admin,
                'member.removed',
                "{$targetName} dikeluarkan dari grup.",
                ['target_user_id' => $target->user_id],
                'public'
            );

            return null;
        });

        if ($error !== null) {
            $this->addError('memberAction', $error);
            return;
        }

        $this->confirmMemberId = null;
        $this->confirmActionType = '';

        if ($action === 'remove' && ! $this->group->isActiveMember($admin)) {
            $this->redirectRoute('home');
            return;
        }

        $this->dispatch('toast', variant: 'success', title: $action === 'remove' ? __('kaskelas.toasts.member_removed') : __('kaskelas.toasts.member_role_updated'), message: __('kaskelas.members.action_note'));
    }

    public function render()
    {
        Gate::authorize('view', $this->group);

        $user = auth()->user();
        $isAdmin = $this->group->isAdmin($user);
        $isCreator = $this->group->isGroupCreator($user);
        $search = trim($this->search);

        $allActive = $this->group->activeMemberships();
        $totalCount = (clone $allActive)->count();
        $adminCount = (clone $allActive)->where('role', Group::ROLE_ADMIN)->count();
        $memberCount = (clone $allActive)->where('role', Group::ROLE_MEMBER)->count();

        $members = $this->group->activeMemberships()
            ->with('user:id,name,avatar_path,phone_e164,privacy_preferences')
            ->when($search !== '', function ($q) use ($search) {
                $like = '%' . $search . '%';
                $q->whereHas('user', fn ($u) => $u->where('name', 'like', $like));
            })
            ->orderByRaw("CASE WHEN role = 'admin' THEN 0 ELSE 1 END")
            ->orderBy('joined_at')
            ->paginate(15);

        $latestInvitation = $isAdmin
            ? $this->group->invitations()->latest('id')->first()
            : null;

        $menuMember = ($isAdmin && $this->menuMemberId)
            ? GroupMember::where('group_id', $this->group->id)
                ->where('user_id', '!=', $user->id)
                ->with('user:id,name')
                ->find($this->menuMemberId)
            : null;

        if ($menuMember && (
            (int) $menuMember->user_id === (int) $this->group->created_by
        )) {
            $menuMember = null;
        }

        $confirmMember = $this->confirmMemberId
            ? GroupMember::where('group_id', $this->group->id)
                ->where('user_id', '!=', $user->id)
                ->with('user:id,name')
                ->find($this->confirmMemberId)
            : null;

        if ($confirmMember && (
            (int) $confirmMember->user_id === (int) $this->group->created_by
        )) {
            $confirmMember = null;
        }

        $activityLogs = $this->embedded
            ? collect()
            : GroupActivityLog::query()
                ->where('group_id', $this->group->id)
                ->when(! $isAdmin, fn ($q) => $q->where('visibility', 'public'))
                ->with('actor:id,name')
                ->orderByDesc('id')
                ->limit(15)
                ->get();

        return view('livewire.group-members', [
            'isAdmin' => $isAdmin,
            'isCreator' => $isCreator,
            'totalCount' => $totalCount,
            'adminCount' => $adminCount,
            'memberRoleCount' => $memberCount,
            'members' => $members,
            'latestInvitation' => $latestInvitation,
            'menuMember' => $menuMember,
            'confirmMember' => $confirmMember,
            'activityLogs' => $activityLogs,
        ])->title($this->embedded ? $this->group->name . ' | KasKelas' : $this->group->name . ' — ' . __('kaskelas.members.title') . ' | KasKelas');
    }
}
