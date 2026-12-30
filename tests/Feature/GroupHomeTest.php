<?php

namespace Tests\Feature;

use App\Livewire\GroupHome;
use App\Models\Group;
use App\Models\GroupInvitation;
use App\Models\GroupMember;
use App\Models\GroupMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class GroupHomeTest extends TestCase
{
    use RefreshDatabase;

    public function test_group_home_renders_header_actions_and_bottom_navigation(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/home')
            ->assertOk()
            ->assertSee('Kas</span>', false)
            ->assertSee(' Kita</span>', false)
            ->assertSee('font-bold', false)
            ->assertSee('text-kk-income', false)
            ->assertSee('Ruang obrolan grup dan pencatatan kas kelas yang transparan.')
            ->assertSee('Buat Grup')
            ->assertSee('Gabung Grup')
            ->assertSee('Beranda')
            ->assertSee('Notifikasi')
            ->assertSee('Pengaturan');
    }

    public function test_user_can_create_group_and_becomes_admin(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(GroupHome::class)
            ->call('openCreateSheet')
            ->set('newGroupName', 'XII MIPA 1')
            ->set('newGroupDescription', 'Kas kelas semester genap')
            ->call('createGroup')
            ->assertHasNoErrors();

        $group = Group::where('name', 'XII MIPA 1')->firstOrFail();
        $this->assertSame(Group::VISIBILITY_PUBLIC, $group->balance_visibility);
        $this->assertTrue($group->isAdmin($user));
        $this->assertDatabaseHas('group_invitations', ['group_id' => $group->id]);
    }

    public function test_group_list_shows_only_group_identity_and_description(): void
    {
        $admin = User::factory()->create(['name' => 'Admin Kelas']);
        $member = User::factory()->create(['name' => 'Siswa Biasa']);

        $group = Group::create([
            'name' => 'Kelas Rahasia',
            'description' => 'Koordinasi kegiatan kelas.',
            'balance_visibility' => Group::VISIBILITY_ADMIN_ONLY,
            'cached_balance_idr' => 2750000,
            'created_by' => $admin->id,
            'last_activity_at' => now(),
        ]);

        GroupMember::create(['group_id' => $group->id, 'user_id' => $admin->id, 'role' => Group::ROLE_ADMIN, 'status' => 'active']);
        GroupMember::create(['group_id' => $group->id, 'user_id' => $member->id, 'role' => Group::ROLE_MEMBER, 'status' => 'active']);

        GroupMessage::create([
            'group_id' => $group->id,
            'user_id' => $admin->id,
            'body' => 'Jangan lupa iuran minggu ini',
            'message_type' => 'text',
        ]);

        $this->actingAs($admin)
            ->get('/home')
            ->assertOk()
            ->assertSee('Kelas Rahasia')
            ->assertSee('Koordinasi kegiatan kelas.')
            ->assertDontSee('2.750.000')
            ->assertDontSee('Jangan lupa iuran minggu ini')
            ->assertDontSee('Hanya Admin');

        $this->actingAs($member)
            ->get('/home')
            ->assertOk()
            ->assertSee('Kelas Rahasia')
            ->assertSee('Koordinasi kegiatan kelas.')
            ->assertDontSee('2.750.000')
            ->assertDontSee('Jangan lupa iuran minggu ini');
    }

    public function test_join_group_validates_preview_handles_invalid_expired_used_and_joins_as_member(): void
    {
        $admin = User::factory()->create();
        $joiner = User::factory()->create();

        $group = Group::create([
            'name' => 'XII IPS 3',
            'description' => 'Grup kas bersama',
            'balance_visibility' => Group::VISIBILITY_PUBLIC,
            'created_by' => $admin->id,
            'last_activity_at' => now(),
        ]);
        GroupMember::create(['group_id' => $group->id, 'user_id' => $admin->id, 'role' => Group::ROLE_ADMIN, 'status' => 'active']);

        $expired = GroupInvitation::create([
            'group_id' => $group->id,
            'created_by' => $admin->id,
            'code' => 'KLS-EXPIRE',
            'expires_at' => now()->subDay(),
        ]);

        $exhausted = GroupInvitation::create([
            'group_id' => $group->id,
            'created_by' => $admin->id,
            'code' => 'KLS-FULL01',
            'max_uses' => 1,
            'uses_count' => 1,
        ]);

        $valid = GroupInvitation::create([
            'group_id' => $group->id,
            'created_by' => $admin->id,
            'code' => 'KLS-VALID1',
            'expires_at' => now()->addDays(7),
        ]);

        // Invalid code
        Livewire::actingAs($joiner)
            ->test(GroupHome::class)
            ->set('inviteInput', 'KLS-NOPE99')
            ->call('lookupInvitation')
            ->assertSet('joinPreview', null)
            ->assertSet('joinError', 'Kode atau tautan undangan tidak ditemukan.');

        // Expired code
        Livewire::actingAs($joiner)
            ->test(GroupHome::class)
            ->set('inviteInput', $expired->code)
            ->call('lookupInvitation')
            ->assertSet('joinPreview', null)
            ->assertSet('joinError', 'Undangan ini sudah kedaluwarsa.');

        // Exhausted code
        Livewire::actingAs($joiner)
            ->test(GroupHome::class)
            ->set('inviteInput', $exhausted->code)
            ->call('lookupInvitation')
            ->assertSet('joinPreview', null)
            ->assertSet('joinError', 'Undangan ini sudah mencapai batas penggunaan.');

        // Valid invite URL pasted -> previews group -> confirms join as Member
        Livewire::actingAs($joiner)
            ->test(GroupHome::class)
            ->set('inviteInput', 'https://kaskelas.test/invite/' . $valid->code)
            ->call('lookupInvitation')
            ->assertSet('joinError', null)
            ->assertSet('joinPreview.name', 'XII IPS 3')
            ->call('confirmJoinGroup')
            ->assertRedirect(route('groups.overview', ['group' => $group->id]));

        $this->assertDatabaseHas('group_members', [
            'group_id' => $group->id,
            'user_id' => $joiner->id,
            'role' => Group::ROLE_MEMBER,
            'status' => 'active',
        ]);
        $this->assertSame(1, $valid->fresh()->uses_count);
    }

    public function test_group_search_filters_users_groups(): void
    {
        $user = User::factory()->create();

        $alpha = Group::create([
            'name' => 'Alpha Class',
            'description' => 'KeywordRahasiaDeskripsi',
            'created_by' => $user->id,
            'last_activity_at' => now(),
        ]);
        $beta = Group::create([
            'name' => 'Beta Club',
            'description' => 'Deskripsi lainnya',
            'created_by' => $user->id,
            'last_activity_at' => now(),
        ]);
        GroupMember::create(['group_id' => $alpha->id, 'user_id' => $user->id, 'role' => Group::ROLE_ADMIN, 'status' => 'active']);
        GroupMember::create(['group_id' => $beta->id, 'user_id' => $user->id, 'role' => Group::ROLE_ADMIN, 'status' => 'active']);

        Livewire::actingAs($user)
            ->test(GroupHome::class)
            ->assertSee('placeholder="Cari nama grup..."', false)
            ->assertDontSee('>Reset<', false)
            ->set('search', 'Beta')
            ->assertSee('Beta Club')
            ->assertDontSee('Alpha Class')
            ->set('search', 'KeywordRahasiaDeskripsi')
            ->assertDontSee('Alpha Class')
            ->assertDontSee('Beta Club');
    }

    public function test_group_search_stays_open_when_cleared_and_closes_on_other_actions(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(GroupHome::class)
            ->assertSet('showSearch', false)
            ->set('showSearch', true)
            ->set('search', 'Beta')
            ->assertSet('showSearch', true)
            ->set('search', '')
            ->assertSet('showSearch', true)
            ->call('openCreateSheet')
            ->assertSet('showSearch', false)
            ->set('showSearch', true)
            ->call('openJoinSheet')
            ->assertSet('showSearch', false);
    }

    public function test_create_and_join_modals_have_empty_placeholders(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(GroupHome::class)
            ->call('openCreateSheet')
            ->assertDontSee('Contoh: XII IPA 2')
            ->assertDontSee('Contoh: Koordinasi kegiatan')
            ->call('openJoinSheet')
            ->assertDontSee('Contoh: KLS-AB12CD');
    }

    public function test_theme_preference_persists_to_authenticated_user_record(): void
    {
        $user = User::factory()->create(['theme_preference' => 'dark']);

        $this->actingAs($user)
            ->postJson('/preferences/theme', ['theme' => 'light'])
            ->assertOk()
            ->assertJson(['theme' => 'light']);

        $this->assertSame('light', $user->fresh()->theme_preference);
    }

    public function test_group_home_displays_group_count_without_financial_summaries(): void
    {
        $member = User::factory()->create();
        $admin = User::factory()->create();

        $publicGroup = Group::create([
            'name' => 'Kas Terbuka',
            'balance_visibility' => Group::VISIBILITY_PUBLIC,
            'created_by' => $admin->id,
            'last_activity_at' => now(),
        ]);
        $privateGroup = Group::create([
            'name' => 'Kas Tertutup',
            'balance_visibility' => Group::VISIBILITY_ADMIN_ONLY,
            'created_by' => $admin->id,
            'last_activity_at' => now()->subMinute(),
        ]);

        GroupMember::create(['group_id' => $publicGroup->id, 'user_id' => $member->id, 'role' => Group::ROLE_MEMBER, 'status' => 'active']);
        GroupMember::create(['group_id' => $privateGroup->id, 'user_id' => $member->id, 'role' => Group::ROLE_MEMBER, 'status' => 'active']);

        \App\Models\GroupTransaction::create([
            'group_id' => $publicGroup->id,
            'recorded_by' => $admin->id,
            'type' => 'income',
            'amount_idr' => 150000,
            'category' => 'Iuran',
            'description' => 'Saldo awal publik',
            'visibility' => 'public',
            'occurred_at' => now(),
        ]);
        \App\Models\GroupTransaction::create([
            'group_id' => $privateGroup->id,
            'recorded_by' => $admin->id,
            'type' => 'income',
            'amount_idr' => 999000,
            'category' => 'Iuran',
            'description' => 'Saldo rahasia',
            'visibility' => 'public',
            'occurred_at' => now(),
        ]);

        Livewire::actingAs($member)
            ->test(GroupHome::class)
            ->assertSee('Daftar Grup Anda (2)')
            ->assertSee('Kas Terbuka')
            ->assertSee('Kas Tertutup')
            ->assertDontSee('150.000')
            ->assertDontSee('999.000');
    }

    public function test_group_avatar_is_visible_only_to_active_group_members(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('groups/private/avatar.png', 'image-content');

        $admin = User::factory()->create();
        $member = User::factory()->create();
        $stranger = User::factory()->create();
        $group = Group::create([
            'name' => 'Grup Privat',
            'avatar_path' => 'groups/private/avatar.png',
            'created_by' => $admin->id,
        ]);
        GroupMember::create(['group_id' => $group->id, 'user_id' => $admin->id, 'role' => Group::ROLE_ADMIN, 'status' => 'active']);
        GroupMember::create(['group_id' => $group->id, 'user_id' => $member->id, 'role' => Group::ROLE_MEMBER, 'status' => 'active']);

        $this->actingAs($member)
            ->get(route('groups.avatar', $group))
            ->assertOk();

        $this->actingAs($stranger)
            ->get(route('groups.avatar', $group))
            ->assertForbidden();
    }
}
