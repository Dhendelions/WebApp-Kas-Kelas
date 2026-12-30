<?php

namespace App\Livewire;

use App\Models\Group;
use App\Models\GroupMember;
use App\Models\GroupNotification;
use App\Models\GroupPoll;
use App\Models\GroupPollOption;
use App\Models\GroupPollVote;
use App\Models\GroupSuggestion;
use App\Models\GroupSuggestionSupport;
use App\Services\GroupActivityLogger;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class GroupCommunity extends Component
{
    public Group $group;

    // Create Suggestion Form
    public string $suggestionTitle = '';

    public string $suggestionEstimate = '';

    public string $suggestionDescription = '';

    public bool $isAnonymous = false;

    // Admin Create Poll Modal
    public bool $showPollModal = false;

    public string $pollTitle = '';

    public string $pollDescription = '';

    public string $pollClosesAt = '';

    public ?int $pollFromSuggestionId = null;

    public bool $pollAllowChange = false;

    /** @var array<int, string> */
    public array $pollOptions = ['', '', ''];

    // Admin Respond Suggestion Modal
    public ?int $respondingSuggestionId = null;

    public string $responseStatus = GroupSuggestion::STATUS_REVIEWING;

    public string $responseText = '';

    // Suggestion Detail Modal
    public ?int $detailSuggestionId = null;

    public ?int $openSuggestionMenuId = null;

    public ?int $editingSuggestionId = null;

    public string $editingSuggestionTitle = '';

    public string $editingSuggestionEstimate = '';

    public string $editingSuggestionDescription = '';

    public ?int $pendingDeleteSuggestionId = null;

    public function mount(Group $group): void
    {
        Gate::authorize('view', $group);
        $this->group = $group;
        $this->pollClosesAt = now()->addDays(3)->format('Y-m-d\TH:i');
    }

    public function setAnonymous(bool $anon): void
    {
        $this->isAnonymous = $anon;
    }

    public function submitSuggestion(GroupActivityLogger $logger): void
    {
        Gate::authorize('createSuggestion', $this->group);

        $digits = preg_replace('/\D+/', '', $this->suggestionEstimate) ?? '';
        $estimateInt = $digits !== '' ? (int) $digits : null;

        $validated = $this->validate([
            'suggestionTitle' => ['required', 'string', 'min:3', 'max:140'],
            'suggestionDescription' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'suggestionTitle.required' => 'Judul usulan wajib diisi.',
            'suggestionDescription.required' => 'Alasan & keterangan usulan wajib diisi.',
        ]);

        if ($estimateInt !== null && $estimateInt > 1000000000000) {
            $this->addError('suggestionEstimate', 'Estimasi biaya melebihi batas wajar.');
            return;
        }

        $user = auth()->user();

        $suggestion = GroupSuggestion::create([
            'group_id' => $this->group->id,
            'user_id' => $user->id,
            'title' => trim($validated['suggestionTitle']),
            'description' => trim($validated['suggestionDescription']),
            'estimated_amount_idr' => $estimateInt,
            'is_anonymous' => $this->isAnonymous,
            'status' => GroupSuggestion::STATUS_REVIEWING,
        ]);

        $actorLabel = $this->isAnonymous ? 'Anggota Anonim' : $user->name;
        $logger->log(
            $this->group,
            $this->isAnonymous ? null : $user,
            'suggestion.created',
            "{$actorLabel} menyampaikan usulan baru: \"{$suggestion->title}\".",
            ['suggestion_id' => $suggestion->id, 'is_anonymous' => $this->isAnonymous],
            'public'
        );

        $this->suggestionTitle = '';
        $this->suggestionEstimate = '';
        $this->suggestionDescription = '';
        $this->isAnonymous = false;
        $this->resetValidation();

        $this->dispatch('toast', variant: 'success', title: 'Usulan Terkirim', message: 'Aspirasi Anda telah ditambahkan ke daftar grup.');
    }

    public function toggleSupport(int $suggestionId): void
    {
        Gate::authorize('createSuggestion', $this->group);

        $user = auth()->user();
        $suggestion = GroupSuggestion::where('group_id', $this->group->id)->findOrFail($suggestionId);

        $existing = GroupSuggestionSupport::where('suggestion_id', $suggestion->id)
            ->where('user_id', $user->id)
            ->first();

        if ($existing) {
            $existing->delete();
        } else {
            GroupSuggestionSupport::create([
                'group_id' => $this->group->id,
                'suggestion_id' => $suggestion->id,
                'user_id' => $user->id,
                'created_at' => now(),
            ]);
        }
    }

    public function openSuggestionDetail(int $suggestionId): void
    {
        Gate::authorize('view', $this->group);
        GroupSuggestion::where('group_id', $this->group->id)->findOrFail($suggestionId);
        $this->detailSuggestionId = $suggestionId;
    }

    public function closeSuggestionDetail(): void
    {
        $this->detailSuggestionId = null;
    }

    public function toggleSuggestionMenu(int $suggestionId): void
    {
        Gate::authorize('view', $this->group);
        GroupSuggestion::where('group_id', $this->group->id)->findOrFail($suggestionId);
        $this->openSuggestionMenuId = $this->openSuggestionMenuId === $suggestionId ? null : $suggestionId;
    }

    public function closeSuggestionMenu(): void
    {
        $this->openSuggestionMenuId = null;
    }

    public function startEditSuggestion(int $suggestionId): void
    {
        Gate::authorize('view', $this->group);
        $suggestion = GroupSuggestion::where('group_id', $this->group->id)->findOrFail($suggestionId);
        abort_unless((int) $suggestion->user_id === (int) auth()->id(), 403);

        $this->editingSuggestionId = $suggestion->id;
        $this->editingSuggestionTitle = $suggestion->title;
        $this->editingSuggestionEstimate = $suggestion->estimated_amount_idr !== null
            ? (string) $suggestion->estimated_amount_idr
            : '';
        $this->editingSuggestionDescription = $suggestion->description;
        $this->closeSuggestionMenu();
    }

    public function saveEditedSuggestion(GroupActivityLogger $logger): void
    {
        Gate::authorize('view', $this->group);
        abort_unless($this->editingSuggestionId, 422);
        $suggestion = GroupSuggestion::where('group_id', $this->group->id)->findOrFail($this->editingSuggestionId);
        abort_unless((int) $suggestion->user_id === (int) auth()->id(), 403);

        $validated = $this->validate([
            'editingSuggestionTitle' => ['required', 'string', 'min:3', 'max:140'],
            'editingSuggestionEstimate' => ['nullable', 'string', 'max:20'],
            'editingSuggestionDescription' => ['required', 'string', 'min:5', 'max:1000'],
        ]);
        $digits = preg_replace('/\D+/', '', $validated['editingSuggestionEstimate']) ?? '';
        $estimateInt = $digits !== '' ? (int) $digits : null;

        if ($estimateInt !== null && $estimateInt > 1000000000000) {
            $this->addError('editingSuggestionEstimate', 'Estimasi biaya melebihi batas wajar.');
            return;
        }

        $suggestion->update([
            'title' => trim($validated['editingSuggestionTitle']),
            'description' => trim($validated['editingSuggestionDescription']),
            'estimated_amount_idr' => $estimateInt,
        ]);

        $logger->log(
            $this->group,
            auth()->user(),
            'suggestion.edited',
            'Usulan diperbarui oleh pemiliknya.',
            ['suggestion_id' => $suggestion->id],
            'public'
        );

        $this->editingSuggestionId = null;
        $this->editingSuggestionTitle = '';
        $this->editingSuggestionEstimate = '';
        $this->editingSuggestionDescription = '';
        $this->dispatch('toast', variant: 'success', title: 'Usulan diperbarui', message: 'Perubahan usulan berhasil disimpan.');
    }

    public function cancelEditSuggestion(): void
    {
        $this->editingSuggestionId = null;
        $this->editingSuggestionTitle = '';
        $this->editingSuggestionEstimate = '';
        $this->editingSuggestionDescription = '';
        $this->resetValidation(['editingSuggestionTitle', 'editingSuggestionEstimate', 'editingSuggestionDescription']);
    }

    public function requestDeleteSuggestion(int $suggestionId): void
    {
        Gate::authorize('view', $this->group);
        $suggestion = GroupSuggestion::where('group_id', $this->group->id)->findOrFail($suggestionId);
        $user = auth()->user();
        abort_unless($this->group->isAdmin($user) || (int) $suggestion->user_id === (int) $user->id, 403);
        $this->pendingDeleteSuggestionId = $suggestion->id;
        $this->closeSuggestionMenu();
    }

    public function cancelDeleteSuggestion(): void
    {
        $this->pendingDeleteSuggestionId = null;
    }

    public function confirmDeleteSuggestion(GroupActivityLogger $logger): void
    {
        Gate::authorize('view', $this->group);
        abort_unless($this->pendingDeleteSuggestionId, 422);
        $suggestion = GroupSuggestion::where('group_id', $this->group->id)->findOrFail($this->pendingDeleteSuggestionId);
        $user = auth()->user();
        abort_unless($this->group->isAdmin($user) || (int) $suggestion->user_id === (int) $user->id, 403);
        $title = $suggestion->title;
        $suggestionId = $suggestion->id;
        $suggestion->delete();

        if ($this->detailSuggestionId === $suggestion->id) {
            $this->detailSuggestionId = null;
        }
        $this->pendingDeleteSuggestionId = null;

        $logger->log(
            $this->group,
            $user,
            'suggestion.deleted',
            "Usulan \"{$title}\" dihapus.",
            ['suggestion_id' => $suggestionId],
            'admin_only'
        );

        $this->dispatch('toast', variant: 'info', title: 'Usulan Dihapus', message: "Usulan \"{$title}\" telah dihapus.");
    }

    public function openRespondModal(int $suggestionId): void
    {
        Gate::authorize('manageSuggestions', $this->group);
        $s = GroupSuggestion::where('group_id', $this->group->id)->findOrFail($suggestionId);
        $this->resetValidation();
        $this->respondingSuggestionId = $s->id;
        $this->responseStatus = $s->status;
        $this->responseText = (string) ($s->admin_response ?? '');
    }

    public function saveSuggestionResponse(GroupActivityLogger $logger): void
    {
        Gate::authorize('manageSuggestions', $this->group);

        if (! $this->respondingSuggestionId) {
            return;
        }

        $validated = $this->validate([
            'responseStatus' => ['required', 'in:pending,reviewing,in_voting,approved,rejected'],
            'responseText' => ['required', 'string', 'min:3', 'max:500'],
        ], [
            'responseText.required' => 'Tanggapan Admin wajib diisi.',
        ]);

        $admin = auth()->user();
        $suggestion = GroupSuggestion::where('group_id', $this->group->id)->findOrFail($this->respondingSuggestionId);

        $suggestion->forceFill([
            'status' => $validated['responseStatus'],
            'admin_response' => trim($validated['responseText']),
            'responded_by' => $admin->id,
            'responded_at' => now(),
        ])->save();

        $logger->log(
            $this->group,
            $admin,
            'suggestion.responded',
            "Admin menanggapi usulan \"{$suggestion->title}\" ({$suggestion->status}).",
            ['suggestion_id' => $suggestion->id, 'status' => $suggestion->status],
            'public'
        );

        $this->respondingSuggestionId = null;
        $this->responseText = '';
        $this->dispatch('toast', variant: 'success', title: 'Tanggapan Disimpan', message: 'Status dan tanggapan usulan telah diperbarui.');
    }

    public function openPollModal(?int $fromSuggestionId = null): void
    {
        Gate::authorize('managePolls', $this->group);
        $this->resetValidation();

        $this->pollFromSuggestionId = $fromSuggestionId;
        if ($fromSuggestionId) {
            $s = GroupSuggestion::where('group_id', $this->group->id)->findOrFail($fromSuggestionId);
            $this->pollTitle = $s->title;
            $this->pollDescription = $s->description;
        } else {
            $this->pollTitle = '';
            $this->pollDescription = '';
        }

        $this->pollClosesAt = now()->addDays(3)->format('Y-m-d\TH:i');
        $this->pollAllowChange = false;
        $this->pollOptions = ['', '', ''];
        $this->showPollModal = true;
    }

    public function addPollOption(): void
    {
        if (count($this->pollOptions) < 5) {
            $this->pollOptions[] = '';
        }
    }

    public function createPoll(GroupActivityLogger $logger): void
    {
        Gate::authorize('managePolls', $this->group);

        $cleanOptions = collect($this->pollOptions)
            ->map(fn ($o) => trim((string) $o))
            ->filter(fn ($o) => $o !== '')
            ->values();

        if ($cleanOptions->count() < 2) {
            $this->addError('pollOptions', 'Sediakan minimal 2 pilihan voting.');
            return;
        }

        $validated = $this->validate([
            'pollTitle' => ['required', 'string', 'min:3', 'max:160'],
            'pollDescription' => ['nullable', 'string', 'max:500'],
            'pollClosesAt' => ['required', 'date', 'after:now'],
        ], [
            'pollTitle.required' => 'Judul voting wajib diisi.',
            'pollClosesAt.after' => 'Batas waktu voting harus di masa mendatang.',
        ]);

        $admin = auth()->user();

        $poll = DB::transaction(function () use ($validated, $cleanOptions, $admin, $logger): GroupPoll {
            $poll = GroupPoll::create([
                'group_id' => $this->group->id,
                'created_by' => $admin->id,
                'suggestion_id' => $this->pollFromSuggestionId,
                'title' => trim($validated['pollTitle']),
                'description' => filled($validated['pollDescription']) ? trim($validated['pollDescription']) : null,
                'closes_at' => CarbonImmutable::parse($validated['pollClosesAt']),
                'status' => GroupPoll::STATUS_ACTIVE,
                'allow_change' => $this->pollAllowChange,
            ]);

            foreach ($cleanOptions as $idx => $label) {
                GroupPollOption::create([
                    'poll_id' => $poll->id,
                    'label' => $label,
                    'sort_order' => $idx,
                ]);
            }

            if ($this->pollFromSuggestionId) {
                GroupSuggestion::where('group_id', $this->group->id)
                    ->where('id', $this->pollFromSuggestionId)
                    ->update(['status' => GroupSuggestion::STATUS_IN_VOTING]);
            }

            $logger->log(
                $this->group,
                $admin,
                'poll.created',
                "Voting dibuka: \"{$poll->title}\" (batas " . $poll->closes_at->translatedFormat('d M Y') . ').',
                ['poll_id' => $poll->id],
                'public'
            );

            return $poll;
        });

        // Notify active group members cleanly
        $memberIds = GroupMember::where('group_id', $this->group->id)
            ->where('status', 'active')
            ->where('user_id', '!=', $admin->id)
            ->pluck('user_id');

        foreach ($memberIds as $uid) {
            GroupNotification::create([
                'user_id' => $uid,
                'group_id' => $this->group->id,
                'type' => 'poll_opened',
                'category' => 'voting',
                'title' => "Voting dibuka: {$poll->title}",
                'body' => $this->group->name . ' · Berakhir ' . $poll->closes_at->translatedFormat('d M Y, H.i'),
                'action_url' => route('groups.community', ['group' => $this->group->id]),
            ]);
        }

        $this->showPollModal = false;
        $this->pollFromSuggestionId = null;
        $this->dispatch('toast', variant: 'success', title: 'Voting Dibuka', message: "Sesi voting \"{$poll->title}\" siap menerima suara anggota.");
    }

    public function castVote(int $pollId, int $optionId, GroupActivityLogger $logger): void
    {
        Gate::authorize('votePoll', $this->group);

        $user = auth()->user();

        $result = DB::transaction(function () use ($pollId, $optionId, $user, $logger): array {
            /** @var GroupPoll $poll */
            $poll = GroupPoll::query()
                ->where('group_id', $this->group->id)
                ->where('id', $pollId)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $poll->isOpen()) {
                return ['ok' => false, 'message' => 'Sesi voting sudah ditutup atau melewati batas waktu.'];
            }

            $option = GroupPollOption::where('poll_id', $poll->id)->findOrFail($optionId);

            $existing = GroupPollVote::query()
                ->where('poll_id', $poll->id)
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                if (! $poll->allow_change) {
                    return ['ok' => false, 'message' => 'Anda sudah memberikan suara pada voting ini (tidak dapat memilih ulang).'];
                }

                $prevOption = GroupPollOption::where('poll_id', $poll->id)->find($existing->option_id);
                $existing->forceFill(['option_id' => $option->id])->save();

                $logger->log(
                    $this->group,
                    $user,
                    'poll.voted',
                    "{$user->name} memperbarui pilihan pada voting \"{$poll->title}\".",
                    [
                        'poll_id' => $poll->id,
                        'before_option' => $prevOption?->label,
                        'after_option' => $option->label,
                    ],
                    'public',
                    null,
                    'poll',
                    $poll->id
                );

                return ['ok' => true, 'message' => 'Pilihan voting Anda diperbarui.'];
            }

            GroupPollVote::create([
                'group_id' => $this->group->id,
                'poll_id' => $poll->id,
                'option_id' => $option->id,
                'user_id' => $user->id,
            ]);

            $logger->log(
                $this->group,
                $user,
                'poll.voted',
                "{$user->name} memberikan suara pada voting \"{$poll->title}\".",
                [
                    'poll_id' => $poll->id,
                    'after_option' => $option->label,
                ],
                'public',
                null,
                'poll',
                $poll->id
            );

            return ['ok' => true, 'message' => 'Suara Anda berhasil dicatat.'];
        });

        $this->dispatch(
            'toast',
            variant: $result['ok'] ? 'success' : 'warning',
            title: $result['ok'] ? 'Voting Tercatat' : 'Tidak Dapat Memilih',
            message: $result['message']
        );
    }

    public function closePoll(int $pollId, GroupActivityLogger $logger): void
    {
        Gate::authorize('managePolls', $this->group);

        $poll = GroupPoll::where('group_id', $this->group->id)->findOrFail($pollId);
        $poll->forceFill(['status' => GroupPoll::STATUS_CLOSED])->save();

        $logger->log(
            $this->group,
            auth()->user(),
            'poll.closed',
            "Voting \"{$poll->title}\" ditutup oleh Admin.",
            ['poll_id' => $poll->id],
            'public'
        );

        $this->dispatch('toast', variant: 'info', title: 'Voting Ditutup', message: 'Sesi voting telah diselesaikan.');
    }

    public function render()
    {
        Gate::authorize('view', $this->group);

        $user = auth()->user();
        $isAdmin = $this->group->isAdmin($user);
        $memberCount = $this->group->activeMemberships()->count();

        $polls = GroupPoll::query()
            ->where('group_id', $this->group->id)
            ->with(['options' => fn ($q) => $q->withCount('votes')])
            ->withCount('votes')
            ->orderByRaw("CASE WHEN status = 'active' THEN 0 ELSE 1 END")
            ->orderByDesc('created_at')
            ->get();

        $userVotesByPoll = GroupPollVote::query()
            ->where('group_id', $this->group->id)
            ->where('user_id', $user->id)
            ->pluck('option_id', 'poll_id')
            ->all();

        $suggestions = GroupSuggestion::query()
            ->where('group_id', $this->group->id)
            ->with(['author:id,name', 'responder:id,name'])
            ->withCount('supports')
            ->orderByDesc('created_at')
            ->get();

        $userSupportedIds = GroupSuggestionSupport::query()
            ->where('group_id', $this->group->id)
            ->where('user_id', $user->id)
            ->pluck('suggestion_id')
            ->all();

        $detailSuggestion = $this->detailSuggestionId
            ? GroupSuggestion::where('group_id', $this->group->id)
                ->with(['author:id,name', 'responder:id,name', 'polls' => fn ($q) => $q->latest('id')])
                ->withCount('supports')
                ->find($this->detailSuggestionId)
            : null;

        $pendingDeleteSuggestion = $this->pendingDeleteSuggestionId
            ? GroupSuggestion::where('group_id', $this->group->id)->find($this->pendingDeleteSuggestionId)
            : null;

        return view('livewire.group-community', [
            'memberCount' => $memberCount,
            'isAdmin' => $isAdmin,
            'isCreator' => $this->group->isGroupCreator($user),
            'polls' => $polls,
            'userVotesByPoll' => $userVotesByPoll,
            'suggestions' => $suggestions,
            'userSupportedIds' => $userSupportedIds,
            'detailSuggestion' => $detailSuggestion,
            'pendingDeleteSuggestion' => $pendingDeleteSuggestion,
        ])->title($this->group->name . ' — Komunitas | KasKelas');
    }
}
