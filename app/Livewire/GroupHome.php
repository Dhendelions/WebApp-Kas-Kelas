<?php

namespace App\Livewire;

use App\Models\Group;
use App\Models\GroupInvitation;
use App\Models\GroupMember;
use App\Models\GroupNotification;
use App\Services\GroupActivityLogger;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Beranda Grup — KasKelas')]
class GroupHome extends Component
{
    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(as: 'invite', except: '')]
    public string $inviteInput = '';

    public bool $showSearch = false;
    public bool $showCreateSheet = false;
    public bool $showJoinSheet = false;

    // Create Group form fields
    public string $newGroupName = '';
    public string $newGroupDescription = '';
    /** @deprecated Retained only for backwards-compatible Livewire payloads; creation is always public. */
    public string $newGroupVisibility = Group::VISIBILITY_PUBLIC;
    /** @deprecated The UI no longer uses previews; joining is submitted in one step. */
    public ?array $joinPreview = null;
    public ?string $joinError = null;

    public function mount(): void
    {
        $this->showSearch = trim($this->search) !== '';

        if (trim($this->inviteInput) !== '') {
            $this->showJoinSheet = true;
            $this->joinGroup();
        }
    }

    public function openCreateSheet(): void
    {
        $this->resetValidation();
        $this->showSearch = false;
        $this->newGroupName = '';
        $this->newGroupDescription = '';
        $this->showCreateSheet = true;
    }

    public function openJoinSheet(): void
    {
        $this->resetValidation();
        $this->showSearch = false;
        $this->joinError = null;
        $this->showJoinSheet = true;

        if (trim($this->inviteInput) !== '') {
            // The user explicitly submits a code to join; do not perform a separate preview check.
        }
    }

    public function createGroup(): void
    {
        $validated = $this->validate([
            'newGroupName' => ['required', 'string', 'min:2', 'max:120'],
            'newGroupDescription' => ['nullable', 'string', 'max:300'],
        ], [
            'newGroupName.required' => 'Nama grup wajib diisi.',
            'newGroupName.min' => 'Nama grup minimal 2 karakter.',
        ]);

        $user = auth()->user();

        $group = DB::transaction(function () use ($validated, $user): Group {
            $group = Group::create([
                'name' => trim($validated['newGroupName']),
                'description' => filled($validated['newGroupDescription']) ? trim($validated['newGroupDescription']) : null,
                'balance_visibility' => Group::VISIBILITY_PUBLIC,
                'cached_balance_idr' => 0,
                'created_by' => $user->id,
                'last_activity_at' => now(),
            ]);

            GroupMember::create([
                'group_id' => $group->id,
                'user_id' => $user->id,
                'role' => Group::ROLE_ADMIN,
                'status' => 'active',
                'joined_at' => now(),
            ]);

            GroupInvitation::create([
                'group_id' => $group->id,
                'created_by' => $user->id,
                'code' => GroupInvitation::generateUniqueCode(),
                'expires_at' => now()->addDays(30),
            ]);

            GroupNotification::create([
                'user_id' => $user->id,
                'group_id' => $group->id,
                'type' => 'group_created',
                'title' => 'Grup "' . $group->name . '" berhasil dibuat',
                'body' => 'Anda menjadi Admin grup ini.',
            ]);

            app(GroupActivityLogger::class)->log(
                $group,
                $user,
                'invitation.created',
                'Grup dibuat beserta undangan awal.',
                ['role' => Group::ROLE_ADMIN],
                'public'
            );

            return $group;
        });

        $this->showCreateSheet = false;
        $this->dispatch('toast', variant: 'success', title: __('kaskelas.actions.create_group'), message: $group->name);

        $this->redirectRoute('groups.overview', ['group' => $group->id]);
    }

    /**
     * Legacy API kept for existing clients. The current interface never calls
     * this method: it submits the invitation code directly to joinGroup().
     */
    public function lookupInvitation(): void
    {
        $this->joinPreview = null;
        $this->joinError = null;
        $code = GroupInvitation::extractCode($this->inviteInput);

        if ($code === '') {
            $this->joinError = 'Masukkan kode atau tautan undangan grup.';
            return;
        }

        $invitation = GroupInvitation::with('group')->where('code', $code)->first();
        if (! $invitation || ! $invitation->group) {
            $this->joinError = 'Kode atau tautan undangan tidak ditemukan.';
            return;
        }

        if (! $invitation->isUsable()) {
            $this->joinError = match ($invitation->statusReason()) {
                'revoked' => 'Undangan ini telah dicabut oleh Admin grup.',
                'expired' => 'Undangan ini sudah kedaluwarsa.',
                'exhausted' => 'Undangan ini sudah mencapai batas penggunaan.',
                default => 'Undangan ini tidak lagi valid.',
            };
            return;
        }

        if ($invitation->group->isActiveMember(auth()->user())) {
            $this->joinError = 'Anda sudah tergabung sebagai anggota di grup "' . $invitation->group->name . '".';
            return;
        }

        $this->joinPreview = [
            'code' => $invitation->code,
            'name' => $invitation->group->name,
        ];
    }

    /** @deprecated Use joinGroup(). */
    public function confirmJoinGroup(): void
    {
        if ($this->joinPreview) {
            $this->inviteInput = $this->joinPreview['code'];
        }

        $this->joinGroup();
    }

    public function joinGroup(): void
    {
        $this->joinError = null;

        $code = GroupInvitation::extractCode($this->inviteInput);
        if ($code === '') {
            $this->joinError = 'Masukkan kode atau tautan undangan grup.';
            return;
        }

        $user = auth()->user();

        $result = DB::transaction(function () use ($code, $user): array {
            $invitation = GroupInvitation::with('group')
                ->where('code', $code)
                ->lockForUpdate()
                ->first();

            if (! $invitation || ! $invitation->group) {
                return ['ok' => false, 'error' => 'Kode undangan tidak ditemukan.'];
            }

            if (! $invitation->isUsable()) {
                $error = match ($invitation->statusReason()) {
                    'revoked' => 'Undangan ini telah dicabut oleh Admin grup.',
                    'expired' => 'Undangan ini sudah kedaluwarsa.',
                    'exhausted' => 'Undangan ini sudah mencapai batas penggunaan.',
                    default => 'Undangan ini tidak lagi valid.',
                };

                return ['ok' => false, 'error' => $error];
            }

            $group = $invitation->group;
            $existing = GroupMember::where('group_id', $group->id)
                ->where('user_id', $user->id)
                ->first();

            if ($existing && $existing->status === 'active') {
                return ['ok' => false, 'error' => 'Anda sudah menjadi anggota grup ini.'];
            }

            if ($existing) {
                $existing->forceFill([
                    'role' => Group::ROLE_MEMBER,
                    'status' => 'active',
                    'joined_at' => now(),
                ])->save();
            } else {
                GroupMember::create([
                    'group_id' => $group->id,
                    'user_id' => $user->id,
                    'role' => Group::ROLE_MEMBER,
                    'status' => 'active',
                    'joined_at' => now(),
                ]);
            }

            $invitation->increment('uses_count');
            $group->forceFill(['last_activity_at' => now()])->save();

            GroupNotification::create([
                'user_id' => $user->id,
                'group_id' => $group->id,
                'type' => 'group_joined',
                'title' => 'Berhasil bergabung ke "' . $group->name . '"',
                'body' => 'Anda bergabung sebagai Anggota.',
            ]);

            app(GroupActivityLogger::class)->log(
                $group,
                $user,
                'member.joined',
                $user->name . ' bergabung ke grup melalui undangan.',
                ['invitation_id' => $invitation->id, 'role' => Group::ROLE_MEMBER],
                'public'
            );

            return ['ok' => true, 'group' => $group];
        });

        if (! $result['ok']) {
            $this->joinError = $result['error'];
            return;
        }

        $this->showJoinSheet = false;
        $this->inviteInput = '';
        $this->joinPreview = null;

        /** @var Group $joinedGroup */
        $joinedGroup = $result['group'];
        $this->redirectRoute('groups.overview', ['group' => $joinedGroup->id]);
    }

    public function render()
    {
        $user = auth()->user();
        $searchTerm = mb_strtolower(trim($this->search));

        $memberships = GroupMember::query()
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->with('group')
            ->get()
            ->filter(fn (GroupMember $m) => $m->group !== null)
            ->sortByDesc(function (GroupMember $m) {
                return $m->group->last_activity_at?->timestamp ?? $m->group->created_at?->timestamp ?? 0;
            })
            ->values();

        $groupItems = $memberships->map(function (GroupMember $membership): array {
            $group = $membership->group;

            return [
                'id' => $group->id,
                'name' => $group->name,
                'description' => $group->description,
                'avatar_url' => $group->avatarUrl(),
            ];
        });

        if ($searchTerm !== '') {
            $groupItems = $groupItems->filter(function (array $item) use ($searchTerm): bool {
                return str_contains(mb_strtolower($item['name']), $searchTerm);
            })->values();
        }

        return view('livewire.group-home', [
            'groups' => $groupItems,
            'hasAnyGroup' => $memberships->isNotEmpty(),
        ])->title(__('kaskelas.home.title') . ' — ' . __('kaskelas.app_name'));
    }
}
