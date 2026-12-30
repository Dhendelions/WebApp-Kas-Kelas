<?php

namespace Tests\Feature;

use App\Livewire\GroupActivity;
use App\Livewire\GroupFinance;
use App\Livewire\GroupMembers;
use App\Livewire\GroupOverview;
use App\Livewire\GroupTransactions;
use App\Models\Group;
use App\Models\GroupMember;
use App\Models\GroupMessage;
use App\Models\GroupTransaction;
use App\Models\User;
use App\Services\FinanceLedgerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class Prompt3And4RegressionTest extends TestCase
{
    use RefreshDatabase;

    private function seedTwoGroupsForUser(): array
    {
        $admin = User::factory()->create(['name' => 'Admin A']);
        $otherUser = User::factory()->create(['name' => 'Anggota B']);

        $groupA = Group::create([
            'name' => 'XII IPA 1',
            'description' => 'Deskripsi lengkap kelas XII IPA 1 semester genap.',
            'balance_visibility' => Group::VISIBILITY_PUBLIC,
            'cached_balance_idr' => 950000,
            'created_by' => $admin->id,
            'last_activity_at' => now(),
        ]);

        $groupB = Group::create([
            'name' => 'XII IPS 2',
            'description' => 'Koordinasi kas dan acara kelas XII IPS 2.',
            'balance_visibility' => Group::VISIBILITY_PUBLIC,
            'cached_balance_idr' => 450000,
            'created_by' => $admin->id,
            'last_activity_at' => now()->subMinute(),
        ]);

        GroupMember::create(['group_id' => $groupA->id, 'user_id' => $admin->id, 'role' => Group::ROLE_ADMIN, 'status' => 'active']);
        GroupMember::create(['group_id' => $groupA->id, 'user_id' => $otherUser->id, 'role' => Group::ROLE_MEMBER, 'status' => 'active']);
        GroupMember::create(['group_id' => $groupB->id, 'user_id' => $admin->id, 'role' => Group::ROLE_ADMIN, 'status' => 'active']);

        GroupMessage::create([
            'group_id' => $groupA->id,
            'user_id' => $otherUser->id,
            'body' => 'Pesan rahasia chat yang tidak boleh tampil di halaman overview',
            'message_type' => 'text',
        ]);

        return [$admin, $otherUser, $groupA, $groupB];
    }

    public function test_iuran_feature_and_tables_are_completely_removed(): void
    {
        [$admin, , $groupA] = $this->seedTwoGroupsForUser();

        $this->assertFalse(Schema::hasTable('group_contribution_schedules'));
        $this->assertFalse(Schema::hasTable('group_contribution_payments'));
        $this->assertFalse(Schema::hasTable('group_contribution_reminders'));

        $this->actingAs($admin)
            ->get('/groups/' . $groupA->id . '/contributions')
            ->assertNotFound();

        $this->actingAs($admin)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertDontSee('Pengingat Iuran');
    }

    public function test_theme_toggle_is_removed_from_navbar_and_auth_and_only_lives_in_settings(): void
    {
        [$admin, , $groupA] = $this->seedTwoGroupsForUser();

        $this->get(route('login'))
            ->assertOk()
            ->assertDontSee('KasKelasTheme?.toggle()', false);

        $this->actingAs($admin)
            ->get(route('home'))
            ->assertOk()
            ->assertDontSee('KasKelasTheme?.toggle()', false);

        $this->actingAs($admin)
            ->get(route('groups.chat', $groupA))
            ->assertOk()
            ->assertDontSee('KasKelasTheme?.toggle()', false);

        $this->actingAs($admin)
            ->get(route('settings.index'))
            ->assertOk()
            ->assertSee("set('dark')", false)
            ->assertSee("set('light')", false);
    }

    public function test_finance_is_strictly_read_only_and_transactions_form_is_always_visible_with_merged_receipts(): void
    {
        [$admin, , $groupA] = $this->seedTwoGroupsForUser();

        Livewire::actingAs($admin)
            ->test(GroupFinance::class, ['group' => $groupA])
            ->assertSee('Baca Saja')
            ->assertDontSee('+ Pos Anggaran')
            ->assertDontSee('+ Catat / Kelola')
            ->assertDontSee('Kategori Pengeluaran');

        Livewire::actingAs($admin)
            ->test(GroupTransactions::class, ['group' => $groupA])
            ->assertSee('Catat Transaksi Kas')
            ->assertDontSee('+ Catat Transaksi')
            ->assertDontSee('Arsip Struk');
    }

    public function test_activity_log_has_no_unnecessary_breadcrumb(): void
    {
        [$admin, , $groupA] = $this->seedTwoGroupsForUser();

        Livewire::actingAs($admin)
            ->test(GroupActivity::class, ['group' => $groupA])
            ->assertSee('Log Aktivitas')
            ->assertDontSee('aria-label="Breadcrumb"', false);
    }

    public function test_group_overview_shows_only_description_without_balance_or_chat_preview(): void
    {
        [$admin, , $groupA] = $this->seedTwoGroupsForUser();

        app(FinanceLedgerService::class)->recordTransaction($groupA, $admin, [
            'type' => GroupTransaction::TYPE_INCOME,
            'amount_idr' => 950000,
            'occurred_at' => now(),
            'category' => 'Kas',
            'description' => 'Saldo awal',
            'visibility' => GroupTransaction::VISIBILITY_PUBLIC,
        ]);

        Livewire::actingAs($admin)
            ->test(GroupOverview::class, ['group' => $groupA])
            ->assertSee('XII IPA 1')
            ->assertDontSee('Deskripsi lengkap kelas XII IPA 1 semester genap.')
            ->assertDontSee('Tentang grup ini')
            ->assertDontSee('950.000')
            ->assertDontSee('Pesan rahasia chat yang tidak boleh tampil di halaman overview');
    }

    public function test_last_visited_chat_tracking_is_preserved_without_showing_chat_preview_on_home(): void
    {
        [$admin, $otherUser, $groupA, $groupB] = $this->seedTwoGroupsForUser();

        // Visiting GroupOverview MUST NOT mark group as last visited chat
        $this->actingAs($admin)
            ->get(route('groups.overview', $groupA))
            ->assertOk();

        $this->assertNull($admin->fresh()->last_visited_chat_group_id);

        // Authenticated GET / without visited chat goes to /home
        $this->actingAs($admin)
            ->get(route('root'))
            ->assertRedirect(route('home'));

        // Opening Chat in Group A updates last_visited_chat_group_id for $admin ONLY
        $this->actingAs($admin)
            ->get(route('groups.chat', $groupA))
            ->assertOk();

        $this->assertSame($groupA->id, $admin->fresh()->last_visited_chat_group_id);
        $this->assertNull($otherUser->fresh()->last_visited_chat_group_id);

        $this->actingAs($admin)
            ->get(route('home'))
            ->assertOk()
            ->assertDontSee('Chat Terakhir Dikunjungi')
            ->assertDontSee('Lanjutkan Chat');

        // Entering Group B Overview WITHOUT opening Chat preserves Group A as last visited chat
        $this->actingAs($admin)
            ->get(route('groups.overview', $groupB))
            ->assertOk();

        $this->assertSame($groupA->id, $admin->fresh()->last_visited_chat_group_id);
        $this->actingAs($admin)
            ->get(route('root'))
            ->assertRedirect(route('groups.chat', ['group' => $groupA->id]));

        // Opening Chat in Group B updates last_visited_chat_group_id to Group B
        $this->actingAs($admin)
            ->get(route('groups.chat', $groupB))
            ->assertOk();

        $this->assertSame($groupB->id, $admin->fresh()->last_visited_chat_group_id);
        $this->actingAs($admin)
            ->get(route('home'))
            ->assertOk()
            ->assertDontSee('Chat Terakhir Dikunjungi')
            ->assertDontSee('Lanjutkan Chat');
    }

    public function test_full_english_localization_updates_all_screens(): void
    {
        [$admin, , $groupA] = $this->seedTwoGroupsForUser();

        $this->actingAs($admin)
            ->put('/settings/preferences', [
                'section' => 'language',
                'locale' => 'en',
            ])
            ->assertRedirect();

        $this->actingAs($admin)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Create Group')
            ->assertSee('Join Group')
            ->assertSee('Your Groups');

        $this->actingAs($admin)
            ->get(route('groups.overview', $groupA))
            ->assertOk()
            ->assertSee('Kas Kelas')
            ->assertSee('Group Features');

        $this->actingAs($admin)
            ->get(route('groups.finance', $groupA))
            ->assertOk()
            ->assertSee('Read-Only')
            ->assertSee('Current Group Balance');

        $this->actingAs($admin)
            ->get(route('groups.transactions', $groupA))
            ->assertOk()
            ->assertSee('Record Cash Transaction');

        $this->actingAs($admin)
            ->get(route('groups.members', $groupA))
            ->assertOk()
            ->assertSee('Group Members');

        $this->actingAs($admin)
            ->get(route('settings.index'))
            ->assertOk()
            ->assertSee('Settings')
            ->assertSee('Log Out');
    }
}
