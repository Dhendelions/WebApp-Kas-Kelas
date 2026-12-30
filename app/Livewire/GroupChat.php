<?php

namespace App\Livewire;

use App\Models\Group;
use App\Models\GroupMember;
use App\Models\GroupMessage;
use App\Models\GroupMessageAttachment;
use App\Services\GroupActivityLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('components.layouts.app')]
class GroupChat extends Component
{
    use WithFileUploads;

    public Group $group;

    public string $body = '';

    public ?int $replyToId = null;

    public $attachmentFile = null;

    public $imageFile = null;

    /**
     * Captures the member's previous read cursor on entry so an unread divider can be shown.
     */
    public ?int $entryLastReadId = null;
    public ?int $editingMessageId = null;
    public string $editingBody = '';
    public ?int $pendingDeleteMessageId = null;
    public ?int $readInfoMessageId = null;

    public function mount(Group $group): void
    {
        Gate::authorize('view', $group);

        $this->group = $group;
        $user = auth()->user();

        $membership = $this->group->membershipFor($user);
        $this->entryLastReadId = $membership?->last_read_message_id;

        if ($user) {
            $user->forceFill([
                'last_visited_chat_group_id' => $this->group->id,
                'last_visited_chat_at' => now(),
            ])->save();
        }

        $this->markMessagesAsRead();
    }

    public function setReplyTo(int $messageId): void
    {
        Gate::authorize('view', $this->group);

        $message = GroupMessage::where('group_id', $this->group->id)
            ->where('id', $messageId)
            ->first();

        if ($message) {
            $this->replyToId = $messageId;
        }
    }

    public function clearReply(): void
    {
        $this->replyToId = null;
    }

    public function startEditMessage(int $messageId): void
    {
        $message = GroupMessage::where('group_id', $this->group->id)->findOrFail($messageId);
        Gate::authorize('manageMessage', [$this->group, $message]);
        $this->editingMessageId = $message->id;
        $this->editingBody = (string) $message->body;
    }

    public function saveEditedMessage(GroupActivityLogger $logger): void
    {
        abort_unless($this->editingMessageId, 422);
        $message = GroupMessage::where('group_id', $this->group->id)->findOrFail($this->editingMessageId);
        Gate::authorize('manageMessage', [$this->group, $message]);
        $this->validate(['editingBody' => ['required', 'string', 'max:2000']]);
        $message->update(['body' => trim($this->editingBody), 'edited_at' => now()]);
        $logger->log($this->group, auth()->user(), 'message.edited', 'Pesan chat diperbarui.', ['message_id' => $message->id], 'public');
        $this->editingMessageId = null;
        $this->editingBody = '';
    }

    public function requestDeleteMessage(int $messageId): void
    {
        $message = GroupMessage::where('group_id', $this->group->id)->findOrFail($messageId);
        Gate::authorize('deleteMessage', [$this->group, $message]);
        $this->pendingDeleteMessageId = $message->id;
    }

    public function cancelDeleteMessage(): void
    {
        $this->pendingDeleteMessageId = null;
    }

    public function confirmDeleteMessage(GroupActivityLogger $logger): void
    {
        abort_unless($this->pendingDeleteMessageId, 422);
        $message = GroupMessage::where('group_id', $this->group->id)->findOrFail($this->pendingDeleteMessageId);
        Gate::authorize('deleteMessage', [$this->group, $message]);
        $messageId = $message->id;
        $message->delete();
        $logger->log($this->group, auth()->user(), 'message.deleted', 'Pesan chat dihapus.', ['message_id' => $messageId], 'public');
        $this->pendingDeleteMessageId = null;
    }

    public function openReadInfo(int $messageId): void
    {
        Gate::authorize('view', $this->group);
        $message = GroupMessage::where('group_id', $this->group->id)->findOrFail($messageId);
        abort_unless((int) $message->user_id === (int) auth()->id(), 403);
        $this->readInfoMessageId = $message->id;
    }

    public function closeReadInfo(): void
    {
        $this->readInfoMessageId = null;
    }

    public function togglePinMessage(int $messageId, GroupActivityLogger $logger): void
    {
        Gate::authorize('pinMessage', $this->group);
        $message = GroupMessage::where('group_id', $this->group->id)->findOrFail($messageId);
        $pinned = $message->pinned_at === null;
        $message->update($pinned ? ['pinned_at' => now(), 'pinned_by' => auth()->id()] : ['pinned_at' => null, 'pinned_by' => null]);
        $logger->log($this->group, auth()->user(), $pinned ? 'message.pinned' : 'message.unpinned', $pinned ? 'Pesan chat disematkan.' : 'Sematan pesan dilepas.', ['message_id' => $messageId], 'public');
    }

    public function clearAttachments(): void
    {
        $this->attachmentFile = null;
        $this->imageFile = null;
        $this->resetValidation(['attachmentFile', 'imageFile']);
    }

    public function updatedImageFile(): void
    {
        $this->validateOnly('imageFile', [
            'imageFile' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:5120'],
        ], [
            'imageFile.image' => 'File gambar tidak valid.',
            'imageFile.mimes' => 'Format gambar yang didukung: JPG, PNG, WebP, atau GIF.',
            'imageFile.max' => 'Ukuran gambar maksimal 5 MB.',
        ]);

        if ($this->imageFile) {
            $this->attachmentFile = null;
        }
    }

    public function updatedAttachmentFile(): void
    {
        $this->validateOnly('attachmentFile', [
            'attachmentFile' => ['nullable', 'file', 'mimes:pdf,doc,docx,xls,xlsx,txt,csv,zip,jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'attachmentFile.file' => 'Lampiran tidak valid.',
            'attachmentFile.mimes' => 'Format lampiran yang didukung: PDF, Word, Excel, CSV, TXT, ZIP, atau gambar.',
            'attachmentFile.max' => 'Ukuran lampiran maksimal 5 MB.',
        ]);

        if ($this->attachmentFile) {
            $this->imageFile = null;
        }
    }

    public function sendMessage(): void
    {
        Gate::authorize('sendMessage', $this->group);

        $this->validate([
            'body' => ['nullable', 'string', 'max:2000'],
            'imageFile' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:5120'],
            'attachmentFile' => ['nullable', 'file', 'mimes:pdf,doc,docx,xls,xlsx,txt,csv,zip,jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'body.max' => 'Pesan maksimal 2000 karakter.',
            'imageFile.image' => 'File gambar tidak valid.',
            'imageFile.mimes' => 'Format gambar yang didukung: JPG, PNG, WebP, atau GIF.',
            'imageFile.max' => 'Ukuran gambar maksimal 5 MB.',
            'attachmentFile.mimes' => 'Format file tidak diizinkan.',
            'attachmentFile.max' => 'Ukuran lampiran maksimal 5 MB.',
        ]);

        $cleanBody = trim($this->body);
        $uploadedFile = $this->imageFile ?? $this->attachmentFile;

        if ($cleanBody === '' && ! $uploadedFile) {
            $this->addError('body', 'Tulis pesan atau pilih lampiran terlebih dahulu.');
            return;
        }

        $replyId = null;
        if ($this->replyToId !== null) {
            $replyValid = GroupMessage::where('group_id', $this->group->id)
                ->where('id', $this->replyToId)
                ->exists();
            if ($replyValid) {
                $replyId = $this->replyToId;
            }
        }

        $user = auth()->user();

        $message = DB::transaction(function () use ($user, $cleanBody, $uploadedFile, $replyId): GroupMessage {
            $message = GroupMessage::create([
                'group_id' => $this->group->id,
                'user_id' => $user->id,
                'reply_to_message_id' => $replyId,
                'body' => $cleanBody !== '' ? $cleanBody : null,
                'message_type' => $uploadedFile ? GroupMessage::TYPE_ATTACHMENT : GroupMessage::TYPE_TEXT,
            ]);

            if ($uploadedFile) {
                $mime = (string) ($uploadedFile->getMimeType() ?: 'application/octet-stream');
                $isImage = str_starts_with($mime, 'image/');
                $storedPath = $uploadedFile->store('group-attachments/' . $this->group->id, 'local');

                GroupMessageAttachment::create([
                    'group_message_id' => $message->id,
                    'group_id' => $this->group->id,
                    'uploaded_by' => $user->id,
                    'disk' => 'local',
                    'path' => $storedPath,
                    'original_name' => $uploadedFile->getClientOriginalName(),
                    'mime_type' => $mime,
                    'size_bytes' => (int) $uploadedFile->getSize(),
                    'is_image' => $isImage,
                ]);
            }

            $this->group->forceFill(['last_activity_at' => now()])->save();

            GroupMember::where('group_id', $this->group->id)
                ->where('user_id', $user->id)
                ->update([
                    'last_read_message_id' => $message->id,
                    'last_read_at' => now(),
                ]);

            return $message;
        });

        $this->entryLastReadId = $message->id;
        $this->body = '';
        $this->replyToId = null;
        $this->attachmentFile = null;
        $this->imageFile = null;
        $this->resetValidation();
    }

    public function markMessagesAsRead(): void
    {
        $latestId = GroupMessage::where('group_id', $this->group->id)->max('id');
        if (! $latestId) {
            return;
        }

        GroupMember::where('group_id', $this->group->id)
            ->where('user_id', auth()->id())
            ->where(function ($query) use ($latestId) {
                $query->whereNull('last_read_message_id')
                    ->orWhere('last_read_message_id', '<', $latestId);
            })
            ->update([
                'last_read_message_id' => $latestId,
                'last_read_at' => now(),
            ]);
    }

    public function render()
    {
        Gate::authorize('view', $this->group);

        $user = auth()->user();

        $activeMembers = $this->group->activeMemberships()
            ->with('user:id,name,privacy_preferences')
            ->get(['user_id', 'role', 'last_read_message_id', 'last_read_at']);
        $roleMap = $activeMembers->pluck('role', 'user_id');
        $otherReadCursor = (int) ($activeMembers
            ->filter(fn (GroupMember $member) => (int) $member->user_id !== (int) $user->id
                && ($member->user?->privacySettings()['show_read_receipts'] ?? true))
            ->max('last_read_message_id') ?? 0);

        $messages = GroupMessage::query()
            ->where('group_id', $this->group->id)
            ->with(['sender:id,name,avatar_path', 'replyTo.sender:id,name', 'attachments'])
            ->orderBy('id')
            ->limit(150)
            ->get();

        $readInfoMessage = $this->readInfoMessageId
            ? $messages->firstWhere('id', $this->readInfoMessageId)
            : null;
        if ($readInfoMessage && (int) $readInfoMessage->user_id === (int) $user->id) {
            $readers = $activeMembers
                ->filter(fn (GroupMember $member) => (int) $member->user_id !== (int) $user->id
                    && $member->last_read_message_id !== null
                    && $member->last_read_message_id >= $readInfoMessage->id
                    && ($member->user?->privacySettings()['show_read_receipts'] ?? true))
                ->sortBy('last_read_at')
                ->values();
        } else {
            $readInfoMessage = null;
            $readers = collect();
        }

        $replyPreview = $this->replyToId
            ? $messages->firstWhere('id', $this->replyToId)
            : null;

        return view('livewire.group-chat', [
            'messages' => $messages,
            'roleMap' => $roleMap,
            'otherReadCursor' => $otherReadCursor,
            'memberCount' => $activeMembers->count(),
            'replyPreview' => $replyPreview,
            'isAdmin' => $this->group->isAdmin($user),
            'readInfoMessage' => $readInfoMessage,
            'readers' => $readers,
        ])->title($this->group->name . ' — Chat | KasKelas');
    }
}
