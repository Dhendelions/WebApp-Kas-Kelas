<?php

namespace Tests\Feature;

use App\Livewire\GroupClassCash;
use App\Livewire\GroupMembers;
use App\Models\Group;
use App\Models\GroupClassCashStudent;
use App\Models\GroupMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class GroupClassCashTest extends TestCase
{
    use RefreshDatabase;

    private function createGroupWithMembers(): array
    {
        $admin = User::factory()->create();
        $member = User::factory()->create();
        $group = Group::create(['name' => 'XII A', 'description' => 'Kas kelas', 'created_by' => $admin->id]);
        GroupMember::create(['group_id' => $group->id, 'user_id' => $admin->id, 'role' => Group::ROLE_ADMIN, 'status' => 'active']);
        GroupMember::create(['group_id' => $group->id, 'user_id' => $member->id, 'role' => Group::ROLE_MEMBER, 'status' => 'active']);

        return [$group, $admin, $member];
    }

    public function test_default_students_are_created_once_per_group_and_remain_deleted_after_revisit(): void
    {
        [$group, $admin] = $this->createGroupWithMembers();

        $this->actingAs($admin)->get(route('groups.class-cash', $group))->assertOk();
        $this->assertSame(
            ['Ahmad', 'Budi', 'Citra', 'Dinda', 'Eka'],
            $group->classCashStudents()->orderBy('id')->pluck('name')->all()
        );

        $group->classCashStudents()->delete();
        $this->actingAs($admin)->get(route('groups.class-cash', $group))->assertOk();

        $this->assertSame(0, $group->classCashStudents()->count());
        $this->assertNotNull($group->fresh()->class_cash_initialized_at);
    }

    public function test_admin_can_create_update_change_status_delete_and_view_live_summary(): void
    {
        [$group, $admin] = $this->createGroupWithMembers();

        Livewire::actingAs($admin)
            ->test(GroupClassCash::class, ['group' => $group])
            ->assertSee('Ahmad')
            ->assertSee('Total siswa')
            ->call('openCreateStudent')
            ->set('studentName', 'Farah')
            ->set('studentArrears', '125000')
            ->set('studentPaid', false)
            ->call('saveStudent')
            ->assertHasNoErrors()
            ->assertSee('Farah')
            ->assertSee('125.000');

        $student = $group->classCashStudents()->where('name', 'Farah')->firstOrFail();

        Livewire::actingAs($admin)
            ->test(GroupClassCash::class, ['group' => $group])
            ->call('openEditStudent', $student->id)
            ->set('studentName', 'Farah Putri')
            ->set('studentArrears', '200000')
            ->set('studentPaid', true)
            ->call('saveStudent')
            ->assertHasNoErrors()
            ->assertSee('Farah Putri')
            ->assertSee('200.000')
            ->assertSee('Rp 0');

        $student->refresh();
        $this->assertTrue($student->is_paid);
        $this->assertSame(200000, $student->arrears_idr);

        Livewire::actingAs($admin)
            ->test(GroupClassCash::class, ['group' => $group])
            ->call('togglePaymentStatus', $student->id)
            ->assertSee('Farah Putri')
            ->assertSee('Rp 200.000');

        $student->refresh();
        $this->assertFalse($student->is_paid);
        $this->assertSame(200000, $student->arrears_idr);

        Livewire::actingAs($admin)
            ->test(GroupClassCash::class, ['group' => $group])
            ->call('confirmDeleteStudent', $student->id)
            ->assertSet('showDeleteConfirmation', true)
            ->call('deleteStudent')
            ->assertSet('showDeleteConfirmation', false);

        $this->assertDatabaseMissing('group_class_cash_students', ['id' => $student->id]);
    }

    public function test_invalid_cash_inputs_and_non_admin_mutations_are_rejected(): void
    {
        [$group, $admin, $member] = $this->createGroupWithMembers();
        $student = GroupClassCashStudent::create([
            'group_id' => $group->id,
            'name' => 'Existing student',
            'arrears_idr' => 0,
            'is_paid' => false,
        ]);

        Livewire::actingAs($admin)
            ->test(GroupClassCash::class, ['group' => $group])
            ->call('openCreateStudent')
            ->set('studentName', '')
            ->set('studentArrears', '-1')
            ->call('saveStudent')
            ->assertHasErrors(['studentName', 'studentArrears']);

        $student = $group->classCashStudents()->where('name', 'Existing student')->firstOrFail();
        Livewire::actingAs($member)
            ->test(GroupClassCash::class, ['group' => $group])
            ->assertSee('Ahmad')
            ->call('togglePaymentStatus', $student->id)
            ->assertForbidden();

        $this->assertFalse($student->fresh()->is_paid);
        $this->assertSame(1, $group->classCashStudents()->where('name', 'Existing student')->count());
        $this->actingAs($member)->get(route('groups.class-cash', $group))->assertOk();
    }

    public function test_students_are_isolated_between_groups_and_non_members_cannot_open_cash_page(): void
    {
        [$group, $admin] = $this->createGroupWithMembers();
        $secondGroup = Group::create(['name' => 'XII B', 'created_by' => $admin->id]);
        GroupMember::create(['group_id' => $secondGroup->id, 'user_id' => $admin->id, 'role' => Group::ROLE_ADMIN, 'status' => 'active']);

        $this->actingAs($admin)->get(route('groups.class-cash', $group))->assertOk();
        $this->assertSame(5, $group->classCashStudents()->count());
        $this->assertSame(0, $secondGroup->classCashStudents()->count());

        $outsider = User::factory()->create();
        $this->actingAs($outsider)->get(route('groups.class-cash', $group))->assertForbidden();
    }

    public function test_only_group_admin_can_edit_identity_and_group_avatar_is_member_only(): void
    {
        Storage::fake('local');
        [$group, $admin, $member] = $this->createGroupWithMembers();
        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');

        Livewire::actingAs($admin)
            ->test(GroupMembers::class, ['group' => $group])
            ->call('openSettingsModal')
            ->set('editGroupName', 'XII A Baru')
            ->set('editGroupDescription', 'Deskripsi baru')
            ->set('editGroupAvatar', UploadedFile::fake()->createWithContent('group.png', $pngBytes))
            ->call('saveGroupSettings')
            ->assertHasNoErrors();

        $group->refresh();
        $this->assertSame('XII A Baru', $group->name);
        $this->assertSame('Deskripsi baru', $group->description);
        Storage::disk('local')->assertExists($group->avatar_path);

        Livewire::actingAs($member)
            ->test(GroupMembers::class, ['group' => $group])
            ->call('saveGroupSettings')
            ->assertForbidden();

        $this->actingAs($member)->get(route('groups.avatar', $group))->assertOk();
        $this->assertSame('XII A Baru', $group->fresh()->name);
    }

    public function test_group_navigation_keeps_group_info_and_members_out_of_feature_tabs(): void
    {
        [$group, $admin] = $this->createGroupWithMembers();

        $response = $this->actingAs($admin)->get(route('groups.chat', $group))->assertOk();
        $response->assertSee('Kas Kelas')
            ->assertSee('Lihat informasi grup')
            ->assertSee(route('groups.info', $group), false)
            ->assertDontSee('role="dialog"', false)
            ->assertDontSee('Anggota grup')
            ->assertDontSee('<span class="truncate">Info Grup</span>', false)
            ->assertDontSee('<span class="truncate">Anggota</span>', false);
    }

    public function test_group_info_has_a_dedicated_page_with_members_and_admin_only_identity_editing(): void
    {
        [$group, $admin, $member] = $this->createGroupWithMembers();

        $this->actingAs($admin)
            ->get(route('groups.info', $group))
            ->assertOk()
            ->assertSee('Kas kelas')
            ->assertSee('Anggota grup')
            ->assertSee($member->name)
            ->assertSee('Edit informasi grup');

        $this->actingAs($member)
            ->get(route('groups.info', $group))
            ->assertOk()
            ->assertSee('Kas kelas')
            ->assertSee($admin->name)
            ->assertDontSee('Edit informasi grup');

        $outsider = User::factory()->create();
        $this->actingAs($outsider)->get(route('groups.info', $group))->assertForbidden();
    }
}
