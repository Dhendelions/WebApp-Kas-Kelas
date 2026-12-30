<?php

namespace Tests\Feature;

use App\Livewire\GroupHome;
use App\Livewire\GroupMembers;
use App\Models\Group;
use App\Models\GroupInvitation;
use App\Models\GroupMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class GroupInvitationsAndMembersTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_regenerate_and_revoke_invitations_with_activity_logs(): void
    {
        $admin = User::factory()->create(['name' => 'Admin Utama']);
        $group = Group::create([
            'name' => 'XII IPA 1',
            'created_by' => $admin->id,
        ]);
        GroupMember::create(['group_id' => $group->id, 'user_id' => $admin->id, 'role' => Group::ROLE_ADMIN, 'status' => 'active']);

        $oldInvite = GroupInvitation::create([
            'group_id' => $group->id,
            'created_by' => $admin->id,
            'code' => 'KLS-OLDCODE1',
            'expires_at' => now()->addDays(7),
        ]);

        // Regenerate revokes old invite and creates new unpredictable code
        Livewire::actingAs($admin)
            ->test(GroupMembers::class, ['group' => $group])
            ->call('openInviteSheet')
            ->set('inviteExpiryDays', '14')
            ->set('inviteMaxUses', '25')
            ->call('regenerateInvitation')
            ->assertHasNoErrors();

        $this->assertNotNull($oldInvite->fresh()->revoked_at);
        $newInvite = GroupInvitation::where('group_id', $group->id)->whereNull('revoked_at')->firstOrFail();
        $this->assertNotSame($oldInvite->code, $newInvite->code);
        $this->assertSame(25, $newInvite->max_uses);
        $this->assertDatabaseHas('group_activity_logs', [
            'group_id' => $group->id,
            'action' => 'invitation.regenerated',
        ]);

        // Revoke active invitation
        Livewire::actingAs($admin)
            ->test(GroupMembers::class, ['group' => $group])
            ->call('revokeActiveInvitation');

        $this->assertNotNull($newInvite->fresh()->revoked_at);
        $this->assertDatabaseHas('group_activity_logs', [
            'group_id' => $group->id,
            'action' => 'invitation.revoked',
        ]);

        // Revoked invite cannot be joined
        $joiner = User::factory()->create();
        Livewire::actingAs($joiner)
            ->test(GroupHome::class)
            ->set('inviteInput', $newInvite->code)
            ->call('lookupInvitation')
            ->assertSet('joinPreview', null)
            ->assertSet('joinError', 'Undangan ini telah dicabut oleh Admin grup.');
    }

    public function test_unauthenticated_invite_link_redirects_to_login_without_exposing_group(): void
    {
        $admin = User::factory()->create();
        $group = Group::create(['name' => 'Grup Rahasia', 'created_by' => $admin->id]);
        $inv = GroupInvitation::create([
            'group_id' => $group->id,
            'created_by' => $admin->id,
            'code' => 'KLS-SECRET99',
        ]);

        $response = $this->get(route('invite.show', ['code' => $inv->code]));
        $response->assertRedirect('/login');
    }

    public function test_admin_can_promote_demote_remove_members_and_last_admin_is_protected(): void
    {
        $admin = User::factory()->create(['name' => 'Admin Pertama']);
        $member = User::factory()->create(['name' => 'Siswa Kedua']);

        $group = Group::create(['name' => 'Kelas XII', 'created_by' => $admin->id]);
        $adminMembership = GroupMember::create(['group_id' => $group->id, 'user_id' => $admin->id, 'role' => Group::ROLE_ADMIN, 'status' => 'active']);
        $memberMembership = GroupMember::create(['group_id' => $group->id, 'user_id' => $member->id, 'role' => Group::ROLE_MEMBER, 'status' => 'active']);

        // Last Admin cannot manage their own row or demote/remove themselves
        Livewire::actingAs($admin)
            ->test(GroupMembers::class, ['group' => $group])
            ->call('openMemberMenu', $adminMembership->id)
            ->assertForbidden();

        Livewire::actingAs($admin)
            ->test(GroupMembers::class, ['group' => $group])
            ->call('promptMemberAction', $adminMembership->id, 'demote')
            ->assertForbidden();

        $this->assertSame(Group::ROLE_ADMIN, $adminMembership->fresh()->role);
        $this->assertSame('active', $adminMembership->fresh()->status);

        // Promote member -> admin
        Livewire::actingAs($admin)
            ->test(GroupMembers::class, ['group' => $group])
            ->call('promptMemberAction', $memberMembership->id, 'promote')
            ->call('executeMemberAction')
            ->assertHasNoErrors();

        $this->assertSame(Group::ROLE_ADMIN, $memberMembership->fresh()->role);

        // Demote back -> member
        Livewire::actingAs($admin)
            ->test(GroupMembers::class, ['group' => $group])
            ->call('promptMemberAction', $memberMembership->id, 'demote')
            ->call('executeMemberAction')
            ->assertHasNoErrors();

        $this->assertSame(Group::ROLE_MEMBER, $memberMembership->fresh()->role);

        // Remove member
        Livewire::actingAs($admin)
            ->test(GroupMembers::class, ['group' => $group])
            ->call('promptMemberAction', $memberMembership->id, 'remove')
            ->call('executeMemberAction')
            ->assertHasNoErrors();

        $this->assertSame('removed', $memberMembership->fresh()->status);
        $this->assertDatabaseHas('group_activity_logs', ['group_id' => $group->id, 'action' => 'member.role_changed']);
        $this->assertDatabaseHas('group_activity_logs', ['group_id' => $group->id, 'action' => 'member.removed']);
    }

    public function test_member_cannot_promote_self_manage_members_invitations_or_group_settings(): void
    {
        $admin = User::factory()->create();
        $member = User::factory()->create();

        $group = Group::create(['name' => 'Grup Uji', 'created_by' => $admin->id]);
        GroupMember::create(['group_id' => $group->id, 'user_id' => $admin->id, 'role' => Group::ROLE_ADMIN, 'status' => 'active']);
        $memberMembership = GroupMember::create(['group_id' => $group->id, 'user_id' => $member->id, 'role' => Group::ROLE_MEMBER, 'status' => 'active']);

        Livewire::actingAs($member)
            ->test(GroupMembers::class, ['group' => $group])
            ->call('openInviteSheet')
            ->assertForbidden();

        Livewire::actingAs($member)
            ->test(GroupMembers::class, ['group' => $group])
            ->call('promptMemberAction', $memberMembership->id, 'promote')
            ->assertForbidden();

        Livewire::actingAs($member)
            ->test(GroupMembers::class, ['group' => $group])
            ->call('openSettingsModal')
            ->assertForbidden();

        $this->assertSame(Group::ROLE_MEMBER, $memberMembership->fresh()->role);
    }

    public function test_admin_can_update_group_settings_and_activity_log_records_it(): void
    {
        $admin = User::factory()->create();
        $group = Group::create([
            'name' => 'Grup Lama',
            'balance_visibility' => Group::VISIBILITY_PUBLIC,
            'created_by' => $admin->id,
        ]);
        GroupMember::create(['group_id' => $group->id, 'user_id' => $admin->id, 'role' => Group::ROLE_ADMIN, 'status' => 'active']);

        Livewire::actingAs($admin)
            ->test(GroupMembers::class, ['group' => $group])
            ->call('openSettingsModal')
            ->set('editGroupName', 'Grup Baru')
            ->set('editBalanceVisibility', Group::VISIBILITY_ADMIN_ONLY)
            ->call('saveGroupSettings')
            ->assertHasNoErrors();

        $this->assertSame('Grup Baru', $group->fresh()->name);
        $this->assertSame(Group::VISIBILITY_ADMIN_ONLY, $group->fresh()->balance_visibility);
        $this->assertDatabaseHas('group_activity_logs', [
            'group_id' => $group->id,
            'action' => 'group.settings_updated',
        ]);
    }

    public function test_admin_cannot_manage_own_account_even_when_another_admin_exists(): void
    {
        $adminA = User::factory()->create(['name' => 'Admin A']);
        $adminB = User::factory()->create(['name' => 'Admin B']);

        $group = Group::create(['name' => 'Grup Dua Admin', 'created_by' => $adminA->id]);
        $membershipA = GroupMember::create(['group_id' => $group->id, 'user_id' => $adminA->id, 'role' => Group::ROLE_ADMIN, 'status' => 'active']);
        $membershipB = GroupMember::create(['group_id' => $group->id, 'user_id' => $adminB->id, 'role' => Group::ROLE_ADMIN, 'status' => 'active']);

        // Admin A cannot open 3-dot menu or self-remove via backend payload
        Livewire::actingAs($adminA)
            ->test(GroupMembers::class, ['group' => $group])
            ->assertDontSee('Aksi Anggota: ' . $adminA->name)
            ->assertSee('Aksi Anggota: ' . $adminB->name)
            ->call('openMemberMenu', $membershipA->id)
            ->assertForbidden();

        Livewire::actingAs($adminA)
            ->test(GroupMembers::class, ['group' => $group])
            ->call('promptMemberAction', $membershipA->id, 'remove')
            ->assertForbidden();

        // Admin A can still remove Admin B
        Livewire::actingAs($adminA)
            ->test(GroupMembers::class, ['group' => $group])
            ->call('openMemberMenu', $membershipB->id)
            ->assertSet('menuMemberId', $membershipB->id)
            ->call('promptMemberAction', $membershipB->id, 'remove')
            ->call('executeMemberAction')
            ->assertHasNoErrors();

        $this->assertSame('active', $membershipA->fresh()->status);
        $this->assertSame('removed', $membershipB->fresh()->status);
        $this->assertDatabaseHas('group_activity_logs', [
            'group_id' => $group->id,
            'action' => 'member.removed',
        ]);
    }

    public function test_group_creator_cannot_be_demoted_or_removed_by_another_admin(): void
    {
        $creator = User::factory()->create(['name' => 'Pemilik Grup']);
        $admin = User::factory()->create(['name' => 'Admin Biasa']);
        $otherAdmin = User::factory()->create(['name' => 'Admin Lain']);

        $group = Group::create(['name' => 'Grup Terproteksi', 'created_by' => $creator->id]);
        $creatorMembership = GroupMember::create(['group_id' => $group->id, 'user_id' => $creator->id, 'role' => Group::ROLE_ADMIN, 'status' => 'active']);
        GroupMember::create(['group_id' => $group->id, 'user_id' => $admin->id, 'role' => Group::ROLE_ADMIN, 'status' => 'active']);
        $otherMembership = GroupMember::create(['group_id' => $group->id, 'user_id' => $otherAdmin->id, 'role' => Group::ROLE_ADMIN, 'status' => 'active']);

        $this->assertTrue($group->isGroupCreator($creator));
        $this->assertTrue($group->isAdmin($creator));

        Livewire::actingAs($admin)
            ->test(GroupMembers::class, ['group' => $group])
            ->call('openMemberMenu', $creatorMembership->id)
            ->assertForbidden();

        Livewire::actingAs($admin)
            ->test(GroupMembers::class, ['group' => $group])
            ->call('promptMemberAction', $creatorMembership->id, 'demote')
            ->assertForbidden();

        Livewire::actingAs($admin)
            ->test(GroupMembers::class, ['group' => $group])
            ->call('promptMemberAction', $creatorMembership->id, 'remove')
            ->assertForbidden();

        $this->assertSame(Group::ROLE_ADMIN, $creatorMembership->fresh()->role);
        $this->assertSame('active', $creatorMembership->fresh()->status);

        Livewire::actingAs($admin)
            ->test(GroupMembers::class, ['group' => $group])
            ->call('promptMemberAction', $otherMembership->id, 'demote')
            ->call('executeMemberAction')
            ->assertHasNoErrors();

        $this->assertSame(Group::ROLE_MEMBER, $otherMembership->fresh()->role);
    }
}
