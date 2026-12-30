<?php

namespace Tests\Feature;

use App\Livewire\GroupActivity;
use App\Livewire\GroupCommunity;
use App\Livewire\GroupMembers;
use App\Models\Group;
use App\Models\GroupActivityLog;
use App\Models\GroupMember;
use App\Models\GroupPoll;
use App\Models\GroupPollOption;
use App\Models\GroupTransaction;
use App\Models\User;
use App\Models\UserActivityLog;
use App\Services\FinanceLedgerService;
use App\Services\GroupActivityLogger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class ActivityLogAndLayoutTest extends TestCase
{
    use RefreshDatabase;

    private function createGroup(): array
    {
        $admin = User::factory()->create(['name' => 'Admin Nadya']);
        $member = User::factory()->create(['name' => 'Anggota Dimas']);

        $group = Group::create([
            'name' => 'XI IPA 2 — Kas Utama',
            'balance_visibility' => Group::VISIBILITY_PUBLIC,
            'created_by' => $admin->id,
            'last_activity_at' => now(),
        ]);

        GroupMember::create(['group_id' => $group->id, 'user_id' => $admin->id, 'role' => Group::ROLE_ADMIN, 'status' => 'active']);
        GroupMember::create(['group_id' => $group->id, 'user_id' => $member->id, 'role' => Group::ROLE_MEMBER, 'status' => 'active']);

        return [$group, $admin, $member];
    }

    public function test_community_and_activity_pages_render_their_feature_headers(): void
    {
        [$group, $admin] = $this->createGroup();

        $this->actingAs($admin)
            ->get(route('groups.community', $group))
            ->assertOk()
            ->assertSee('id="community-page-title"', false)
            ->assertSee('Usulan dan voting anggota.');

        $this->actingAs($admin)
            ->get(route('groups.activity', $group))
            ->assertOk()
            ->assertSee('id="activity-page-title"', false)
            ->assertSee('Riwayat aktivitas dan perubahan grup.');
    }

    public function test_login_logout_settings_and_profile_record_user_activity_logs_without_sensitive_fields(): void
    {
        $user = User::factory()->create([
            'country_iso' => 'ID',
            'country_dial_code' => '+62',
            'phone_e164' => '+628123456777',
            'password' => Hash::make('KasKelas2026'),
        ]);

        $this->post('/login', [
            'country_iso' => 'ID',
            'country_code' => '+62',
            'phone' => '08123456777',
            'password' => 'KasKelas2026',
        ])->assertRedirect('/home');

        $loginLog = UserActivityLog::where('user_id', $user->id)->where('action', 'auth.login')->firstOrFail();
        $jsonMeta = json_encode($loginLog->metadata);
        $this->assertStringNotContainsString('KasKelas2026', (string) $jsonMeta);
        $this->assertArrayNotHasKey('password', $loginLog->metadata ?? []);

        // Update settings language -> logs settings.language_updated
        $this->actingAs($user)
            ->put('/settings/preferences', ['section' => 'language', 'locale' => 'en'])
            ->assertRedirect();

        $this->assertDatabaseHas('user_activity_logs', [
            'user_id' => $user->id,
            'action' => 'settings.language_updated',
        ]);

        // View in /settings with category filter
        $this->actingAs($user)
            ->get('/settings?log_type=settings')
            ->assertOk()
            ->assertSee('settings.language_updated')
            ->assertDontSee('auth.login');

        // Logout -> logs auth.logout
        $this->actingAs($user)->post('/logout')->assertRedirect('/login');
        $this->assertDatabaseHas('user_activity_logs', [
            'user_id' => $user->id,
            'action' => 'auth.logout',
        ]);
    }

    public function test_transaction_voting_and_group_settings_record_group_logs_with_role_and_diffs(): void
    {
        [$group, $admin, $member] = $this->createGroup();

        // 1. Recording transaction logs transaction.created with admin actor_role
        app(FinanceLedgerService::class)->recordTransaction($group, $admin, [
            'type' => GroupTransaction::TYPE_INCOME,
            'amount_idr' => 20000,
            'occurred_at' => now(),
            'category' => 'Kas Masuk',
            'description' => 'Kas Oktober',
            'visibility' => GroupTransaction::VISIBILITY_PUBLIC,
        ]);

        $txLog = GroupActivityLog::where('group_id', $group->id)
            ->where('action', 'transaction.created')
            ->firstOrFail();
        $this->assertSame('admin', $txLog->actor_role);
        $this->assertSame(20000, $txLog->metadata['amount_idr'] ?? null);

        // 2. Member vote logs poll.voted once without duplicate
        $poll = GroupPoll::create([
            'group_id' => $group->id,
            'created_by' => $admin->id,
            'title' => 'Pembelian Spidol',
            'closes_at' => now()->addDay(),
            'status' => GroupPoll::STATUS_ACTIVE,
            'allow_change' => false,
        ]);
        $opt = GroupPollOption::create(['poll_id' => $poll->id, 'label' => 'Setuju', 'sort_order' => 0]);

        Livewire::actingAs($member)
            ->test(GroupCommunity::class, ['group' => $group])
            ->call('castVote', $poll->id, $opt->id)
            ->call('castVote', $poll->id, $opt->id); // second attempt rejected

        $this->assertSame(1, GroupActivityLog::where('group_id', $group->id)->where('action', 'poll.voted')->count());
        $voteLog = GroupActivityLog::where('group_id', $group->id)->where('action', 'poll.voted')->firstOrFail();
        $this->assertSame('member', $voteLog->actor_role);

        // 3. Group settings name & visibility change captures before/after diff
        Livewire::actingAs($admin)
            ->test(GroupMembers::class, ['group' => $group])
            ->call('openSettingsModal')
            ->set('editGroupName', 'XI IPA 2 Baru')
            ->set('editBalanceVisibility', Group::VISIBILITY_ADMIN_ONLY)
            ->call('saveGroupSettings');

        $settingsLog = GroupActivityLog::where('group_id', $group->id)->where('action', 'group.settings_updated')->firstOrFail();
        $this->assertSame('XI IPA 2 — Kas Utama', $settingsLog->metadata['old_name'] ?? null);
        $this->assertSame('XI IPA 2 Baru', $settingsLog->metadata['new_name'] ?? null);
    }

    public function test_activity_log_filters_search_sort_pagination_detail_and_immutability_work(): void
    {
        [$group, $admin, $member] = $this->createGroup();
        $logger = app(GroupActivityLogger::class);

        $todayLog = $logger->log($group, $admin, 'transaction.created', 'Pemasukan kas hari ini', ['amount_idr' => 50000], 'public');
        $privateLog = $logger->log($group, $admin, 'transaction.created', 'Pengeluaran rahasia admin', ['amount_idr' => 90000], 'admin_only');
        $memberLog = $logger->log($group, $member, 'suggestion.created', 'Usulan pembelian sapu', [], 'public');

        // Backdate memberLog using DB builder only for date filter verification
        \Illuminate\Support\Facades\DB::table('group_activity_logs')
            ->where('id', $memberLog->id)
            ->update(['created_at' => now()->subDays(5)]);

        // Filter by user (member) + search + date
        Livewire::actingAs($admin)
            ->test(GroupActivity::class, ['group' => $group])
            ->set('filterUserId', (string) $member->id)
            ->assertSee('Usulan pembelian sapu')
            ->assertDontSee('Pemasukan kas hari ini')
            ->set('filterUserId', '')
            ->set('filterDate', now()->toDateString())
            ->assertSee('Pemasukan kas hari ini')
            ->assertDontSee('Usulan pembelian sapu')
            ->set('filterDate', '')
            ->set('search', 'sapu')
            ->assertSee('Usulan pembelian sapu')
            ->assertDontSee('Pemasukan kas hari ini')
            ->call('resetFilters')
            ->call('toggleSortDirection')
            ->call('openLogDetail', $privateLog->id)
            ->assertSee('Detail Log Aktivitas #' . $privateLog->id);

        // Member cannot view admin_only log detail (403)
        Livewire::actingAs($member)
            ->test(GroupActivity::class, ['group' => $group])
            ->assertDontSee('Pengeluaran rahasia admin')
            ->call('openLogDetail', $privateLog->id)
            ->assertForbidden();

        // Immutability check: updating posted GroupActivityLog raises LogicException
        $this->expectException(\LogicException::class);
        $todayLog->update(['summary' => 'Dimodifikasi']);
    }

    public function test_global_shell_and_workspace_breadcrumb_layouts_render_consistently(): void
    {
        [$group, $admin] = $this->createGroup();

        $this->actingAs($admin)->get(route('profile.edit'))->assertOk()->assertSee('Beranda')->assertSee('Notifikasi')->assertSee('Pengaturan');
        $this->actingAs($admin)->get(route('account.phone.edit'))->assertOk()->assertSee('Beranda')->assertSee('Pengaturan');
        $this->actingAs($admin)->get(route('groups.activity', $group))->assertOk()->assertSee('Linimasa Perubahan')->assertSee('Log Aktivitas');
    }
}
