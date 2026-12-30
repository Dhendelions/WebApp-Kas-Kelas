<?php

namespace Tests\Feature;

use App\Livewire\GroupChat;
use App\Livewire\GroupCommunity;
use App\Models\Group;
use App\Models\GroupMember;
use App\Models\GroupMessage;
use App\Models\GroupMessageAttachment;
use App\Models\GroupSuggestion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class GroupWorkspaceAndChatTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_members_cannot_access_any_group_workspace_tab(): void
    {
        $admin = User::factory()->create();
        $outsider = User::factory()->create();

        $group = Group::create([
            'name' => 'Grup Privat',
            'created_by' => $admin->id,
        ]);
        GroupMember::create(['group_id' => $group->id, 'user_id' => $admin->id, 'role' => Group::ROLE_ADMIN, 'status' => 'active']);

        $this->actingAs($outsider)->get(route('groups.overview', $group))->assertForbidden();
        $this->actingAs($outsider)->get(route('groups.chat', $group))->assertForbidden();
        $this->actingAs($outsider)->get(route('groups.finance', $group))->assertForbidden();
        $this->actingAs($outsider)->get(route('groups.transactions', $group))->assertForbidden();
        $this->actingAs($outsider)->get(route('groups.members', $group))->assertForbidden();
    }

    public function test_workspace_tabs_render_for_members_and_member_management_is_in_group_info(): void
    {
        $admin = User::factory()->create(['name' => 'Admin Satu']);
        $member = User::factory()->create(['name' => 'Anggota Satu']);

        $group = Group::create([
            'name' => 'XII IPA 2',
            'balance_visibility' => Group::VISIBILITY_PUBLIC,
            'cached_balance_idr' => 500000,
            'created_by' => $admin->id,
            'last_activity_at' => now(),
        ]);
        GroupMember::create(['group_id' => $group->id, 'user_id' => $admin->id, 'role' => Group::ROLE_ADMIN, 'status' => 'active']);
        GroupMember::create(['group_id' => $group->id, 'user_id' => $member->id, 'role' => Group::ROLE_MEMBER, 'status' => 'active']);

        foreach ([
            route('groups.overview', $group),
            route('groups.chat', $group),
            route('groups.finance', $group),
            route('groups.class-cash', $group),
            route('groups.transactions', $group),
            route('groups.members', $group),
        ] as $url) {
            $this->actingAs($member)
                ->get($url)
                ->assertOk()
                ->assertSee('XII IPA 2')
                ->assertSee('2 anggota')
                ->assertSee('Chat')
                ->assertSee('Keuangan')
                ->assertSee('Kas Kelas')
                ->assertSee('Transaksi')
                ->assertSee('Lihat informasi grup');
        }
    }

    public function test_admin_and_member_can_send_messages_reply_and_see_admin_badge(): void
    {
        $admin = User::factory()->create(['name' => 'Admin Alya']);
        $member = User::factory()->create(['name' => 'Member Raka']);

        $group = Group::create(['name' => 'Obrolan XII', 'created_by' => $admin->id]);
        GroupMember::create(['group_id' => $group->id, 'user_id' => $admin->id, 'role' => Group::ROLE_ADMIN, 'status' => 'active']);
        GroupMember::create(['group_id' => $group->id, 'user_id' => $member->id, 'role' => Group::ROLE_MEMBER, 'status' => 'active']);

        Livewire::actingAs($admin)
            ->test(GroupChat::class, ['group' => $group])
            ->set('body', 'Halo semua, rapat jam 3 ya!')
            ->call('sendMessage')
            ->assertHasNoErrors();

        $adminMsg = GroupMessage::where('group_id', $group->id)->firstOrFail();

        Livewire::actingAs($member)
            ->test(GroupChat::class, ['group' => $group])
            ->assertSee('Admin Alya')
            ->assertSee('Halo semua, rapat jam 3 ya!')
            ->call('setReplyTo', $adminMsg->id)
            ->set('body', 'Siap, hadir!')
            ->call('sendMessage')
            ->assertHasNoErrors()
            ->assertSee('Siap, hadir!');

        $this->assertDatabaseHas('group_messages', [
            'group_id' => $group->id,
            'user_id' => $member->id,
            'reply_to_message_id' => $adminMsg->id,
            'body' => 'Siap, hadir!',
        ]);
    }

    public function test_cross_group_reply_id_cannot_be_attached_to_message(): void
    {
        $user = User::factory()->create();
        $groupA = Group::create(['name' => 'Grup A', 'created_by' => $user->id]);
        $groupB = Group::create(['name' => 'Grup B', 'created_by' => $user->id]);

        GroupMember::create(['group_id' => $groupA->id, 'user_id' => $user->id, 'role' => Group::ROLE_ADMIN, 'status' => 'active']);
        GroupMember::create(['group_id' => $groupB->id, 'user_id' => $user->id, 'role' => Group::ROLE_ADMIN, 'status' => 'active']);

        $msgInA = GroupMessage::create(['group_id' => $groupA->id, 'user_id' => $user->id, 'body' => 'Rahasia A']);

        Livewire::actingAs($user)
            ->test(GroupChat::class, ['group' => $groupB])
            ->set('replyToId', $msgInA->id)
            ->set('body', 'Pesan B')
            ->call('sendMessage');

        $this->assertDatabaseHas('group_messages', [
            'group_id' => $groupB->id,
            'body' => 'Pesan B',
            'reply_to_message_id' => null,
        ]);
    }

    public function test_private_chat_attachments_are_validated_stored_privately_and_authorized(): void
    {
        Storage::fake('local');

        $admin = User::factory()->create();
        $member = User::factory()->create();
        $outsider = User::factory()->create();

        $group = Group::create(['name' => 'Grup File', 'created_by' => $admin->id]);
        GroupMember::create(['group_id' => $group->id, 'user_id' => $admin->id, 'role' => Group::ROLE_ADMIN, 'status' => 'active']);
        GroupMember::create(['group_id' => $group->id, 'user_id' => $member->id, 'role' => Group::ROLE_MEMBER, 'status' => 'active']);

        // Disallowed executable file rejected
        $badFile = UploadedFile::fake()->create('malware.exe', 100, 'application/x-msdownload');
        Livewire::actingAs($member)
            ->test(GroupChat::class, ['group' => $group])
            ->set('attachmentFile', $badFile)
            ->assertHasErrors('attachmentFile');

        // Valid image uploaded to private local disk
        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        $image = UploadedFile::fake()->createWithContent('struk.png', $pngBytes);
        Livewire::actingAs($member)
            ->test(GroupChat::class, ['group' => $group])
            ->set('imageFile', $image)
            ->set('body', 'Bukti beli spidol')
            ->call('sendMessage')
            ->assertHasNoErrors();

        $attachment = GroupMessageAttachment::where('group_id', $group->id)->firstOrFail();
        $this->assertSame('local', $attachment->disk);
        $this->assertTrue($attachment->is_image);
        Storage::disk('local')->assertExists($attachment->path);

        // Group member & admin can access attachment; outsider gets 403
        $this->actingAs($admin)->get($attachment->previewUrl())->assertOk();
        $this->actingAs($member)->get($attachment->downloadUrl())->assertOk();
        $this->actingAs($outsider)->get($attachment->previewUrl())->assertForbidden();

        // Valid PDF attachment uploaded to private local disk
        $pdf = UploadedFile::fake()->create('catatan.pdf', 50, 'application/pdf');
        Livewire::actingAs($admin)
            ->test(GroupChat::class, ['group' => $group])
            ->set('attachmentFile', $pdf)
            ->set('body', 'Dokumen catatan kelas')
            ->call('sendMessage')
            ->assertHasNoErrors();

        $pdfAtt = GroupMessageAttachment::where('original_name', 'catatan.pdf')->firstOrFail();
        $this->assertFalse($pdfAtt->is_image);
        $this->actingAs($member)->get($pdfAtt->downloadUrl())->assertOk();
        $this->actingAs($outsider)->get($pdfAtt->downloadUrl())->assertForbidden();
    }

    public function test_chat_composer_consolidates_attachments_into_single_paperclip_menu(): void
    {
        $admin = User::factory()->create();
        $group = Group::create(['name' => 'Grup Menu Lampiran', 'created_by' => $admin->id]);
        GroupMember::create(['group_id' => $group->id, 'user_id' => $admin->id, 'role' => Group::ROLE_ADMIN, 'status' => 'active']);

        Livewire::actingAs($admin)
            ->test(GroupChat::class, ['group' => $group])
            ->assertSee('aria-haspopup="menu"', false)
            ->assertSee('role="menu"', false)
            ->assertSee('wire:model="imageFile"', false)
            ->assertSee('wire:model="attachmentFile"', false)
            ->assertSee('Unggah gambar')
            ->assertSee('Lampirkan file');
    }

    public function test_message_read_info_lists_only_members_who_share_read_receipts(): void
    {
        $owner = User::factory()->create(['name' => 'Pengirim Pesan']);
        $reader = User::factory()->create(['name' => 'Pembaca Pesan']);
        $hiddenReader = User::factory()->create([
            'name' => 'Pembaca Privat',
            'privacy_preferences' => ['show_read_receipts' => false],
        ]);

        $group = Group::create(['name' => 'Info Baca', 'created_by' => $owner->id]);
        GroupMember::create(['group_id' => $group->id, 'user_id' => $owner->id, 'role' => Group::ROLE_ADMIN, 'status' => 'active']);
        $readerMembership = GroupMember::create(['group_id' => $group->id, 'user_id' => $reader->id, 'role' => Group::ROLE_MEMBER, 'status' => 'active']);
        $hiddenMembership = GroupMember::create(['group_id' => $group->id, 'user_id' => $hiddenReader->id, 'role' => Group::ROLE_MEMBER, 'status' => 'active']);
        $message = GroupMessage::create(['group_id' => $group->id, 'user_id' => $owner->id, 'body' => 'Pesan yang perlu dilihat']);
        $readerMembership->forceFill(['last_read_message_id' => $message->id, 'last_read_at' => now()])->save();
        $hiddenMembership->forceFill(['last_read_message_id' => $message->id, 'last_read_at' => now()])->save();

        Livewire::actingAs($owner)
            ->test(GroupChat::class, ['group' => $group])
            ->call('openReadInfo', $message->id)
            ->assertSee('Pembaca Pesan')
            ->assertDontSee('Pembaca Privat')
            ->assertSee('1 anggota sudah melihat');
    }

    public function test_group_information_identifies_owner_and_keeps_actions_hidden_from_members(): void
    {
        $creator = User::factory()->create(['name' => 'Pemilik Kelas']);
        $member = User::factory()->create(['name' => 'Anggota Kelas']);
        $group = Group::create(['name' => 'Info Kelas', 'description' => 'Deskripsi singkat', 'created_by' => $creator->id]);
        GroupMember::create(['group_id' => $group->id, 'user_id' => $creator->id, 'role' => Group::ROLE_ADMIN, 'status' => 'active']);
        GroupMember::create(['group_id' => $group->id, 'user_id' => $member->id, 'role' => Group::ROLE_MEMBER, 'status' => 'active']);

        $this->actingAs($creator)
            ->get(route('groups.info', $group))
            ->assertOk()
            ->assertSee('Pemilik Grup')
            ->assertSee('Pemilik Kelas')
            ->assertSee('Deskripsi singkat')
            ->assertSee('Edit informasi grup');

        Livewire::actingAs($creator)
            ->test(\App\Livewire\GroupMembers::class, ['group' => $group, 'embedded' => true])
            ->dispatch('open-group-settings')
            ->assertSet('showSettingsModal', true);

        $this->actingAs($member)
            ->get(route('groups.info', $group))
            ->assertOk()
            ->assertSee('Anggota Kelas')
            ->assertDontSee('Aksi Anggota: Pemilik Kelas')
            ->assertDontSee('Edit informasi grup');
    }

    public function test_message_deletion_requires_confirmation_and_admin_cannot_edit_another_members_message(): void
    {
        $creator = User::factory()->create();
        $admin = User::factory()->create();
        $author = User::factory()->create();
        $group = Group::create(['name' => 'Aksi Pesan', 'created_by' => $creator->id]);
        GroupMember::create(['group_id' => $group->id, 'user_id' => $creator->id, 'role' => Group::ROLE_ADMIN, 'status' => 'active']);
        GroupMember::create(['group_id' => $group->id, 'user_id' => $admin->id, 'role' => Group::ROLE_ADMIN, 'status' => 'active']);
        GroupMember::create(['group_id' => $group->id, 'user_id' => $author->id, 'role' => Group::ROLE_MEMBER, 'status' => 'active']);
        $message = GroupMessage::create(['group_id' => $group->id, 'user_id' => $author->id, 'body' => 'Catatan dari anggota']);

        Livewire::actingAs($admin)
            ->test(GroupChat::class, ['group' => $group])
            ->call('startEditMessage', $message->id)
            ->assertForbidden();

        Livewire::actingAs($author)
            ->test(GroupChat::class, ['group' => $group])
            ->call('startEditMessage', $message->id)
            ->set('editingBody', 'Catatan anggota yang diperbarui')
            ->call('saveEditedMessage')
            ->assertHasNoErrors();

        $this->assertSame('Catatan anggota yang diperbarui', $message->fresh()->body);
        $this->assertNotNull($message->fresh()->edited_at);

        Livewire::actingAs($author)
            ->test(GroupChat::class, ['group' => $group])
            ->call('togglePinMessage', $message->id)
            ->assertForbidden();

        Livewire::actingAs($admin)
            ->test(GroupChat::class, ['group' => $group])
            ->call('togglePinMessage', $message->id)
            ->assertHasNoErrors();

        $this->assertNotNull($message->fresh()->pinned_at);

        Livewire::actingAs($admin)
            ->test(GroupChat::class, ['group' => $group])
            ->call('requestDeleteMessage', $message->id)
            ->assertSet('pendingDeleteMessageId', $message->id);

        $this->assertDatabaseHas('group_messages', ['id' => $message->id]);

        Livewire::actingAs($admin)
            ->test(GroupChat::class, ['group' => $group])
            ->set('pendingDeleteMessageId', $message->id)
            ->call('confirmDeleteMessage')
            ->assertHasNoErrors();

        $this->assertDatabaseMissing('group_messages', ['id' => $message->id]);
    }

    public function test_community_suggestion_edits_are_owner_only_and_admin_moderation_deletes_with_confirmation(): void
    {
        $creator = User::factory()->create(['name' => 'Pemilik Grup']);
        $admin = User::factory()->create(['name' => 'Admin']);
        $author = User::factory()->create(['name' => 'Penulis']);

        $group = Group::create(['name' => 'Komunitas', 'created_by' => $creator->id]);
        GroupMember::create(['group_id' => $group->id, 'user_id' => $creator->id, 'role' => Group::ROLE_ADMIN, 'status' => 'active']);
        GroupMember::create(['group_id' => $group->id, 'user_id' => $admin->id, 'role' => Group::ROLE_ADMIN, 'status' => 'active']);
        GroupMember::create(['group_id' => $group->id, 'user_id' => $author->id, 'role' => Group::ROLE_MEMBER, 'status' => 'active']);

        $suggestion = GroupSuggestion::create([
            'group_id' => $group->id,
            'user_id' => $author->id,
            'title' => 'Beli bola',
            'description' => 'Bola untuk kegiatan olahraga.',
        ]);

        Livewire::actingAs($admin)
            ->test(GroupCommunity::class, ['group' => $group])
            ->call('startEditSuggestion', $suggestion->id)
            ->assertForbidden();

        Livewire::actingAs($author)
            ->test(GroupCommunity::class, ['group' => $group])
            ->call('startEditSuggestion', $suggestion->id)
            ->set('editingSuggestionTitle', 'Beli bola baru')
            ->set('editingSuggestionDescription', 'Bola baru untuk kegiatan olahraga.')
            ->call('saveEditedSuggestion')
            ->assertHasNoErrors();

        $this->assertSame($author->id, $suggestion->fresh()->user_id);
        $this->assertSame('Beli bola baru', $suggestion->fresh()->title);

        Livewire::actingAs($admin)
            ->test(GroupCommunity::class, ['group' => $group])
            ->call('requestDeleteSuggestion', $suggestion->id)
            ->assertSet('pendingDeleteSuggestionId', $suggestion->id)
            ->call('confirmDeleteSuggestion')
            ->assertHasNoErrors();

        $this->assertDatabaseMissing('group_suggestions', ['id' => $suggestion->id]);
        $this->assertDatabaseHas('group_activity_logs', ['group_id' => $group->id, 'action' => 'suggestion.deleted']);
    }
}
