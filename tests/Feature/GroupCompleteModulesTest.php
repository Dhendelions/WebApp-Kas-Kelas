<?php

namespace Tests\Feature;

use App\Livewire\GroupActivity;
use App\Livewire\GroupCommunity;
use App\Livewire\GroupTransactions;
use App\Models\Group;
use App\Models\GroupMember;
use App\Models\GroupNotification;
use App\Models\GroupPoll;
use App\Models\GroupSuggestion;
use App\Models\GroupTransaction;
use App\Models\User;
use App\Services\FinanceLedgerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class GroupCompleteModulesTest extends TestCase
{
    use RefreshDatabase;

    private function seedGroup(): array
    {
        $admin = User::factory()->create(['name' => 'Admin Nadya']);
        $memberA = User::factory()->create(['name' => 'Siswa Raka']);
        $memberB = User::factory()->create(['name' => 'Siswa Sinta']);
        $outsider = User::factory()->create(['name' => 'Orang Luar']);

        $group = Group::create([
            'name' => 'XI IPA 2',
            'balance_visibility' => Group::VISIBILITY_PUBLIC,
            'created_by' => $admin->id,
            'last_activity_at' => now(),
        ]);

        GroupMember::create(['group_id' => $group->id, 'user_id' => $admin->id, 'role' => Group::ROLE_ADMIN, 'status' => 'active']);
        GroupMember::create(['group_id' => $group->id, 'user_id' => $memberA->id, 'role' => Group::ROLE_MEMBER, 'status' => 'active']);
        GroupMember::create(['group_id' => $group->id, 'user_id' => $memberB->id, 'role' => Group::ROLE_MEMBER, 'status' => 'active']);

        return [$group, $admin, $memberA, $memberB, $outsider];
    }

    public function test_non_members_cannot_access_new_workspace_routes(): void
    {
        [$group, , , , $outsider] = $this->seedGroup();

        $this->actingAs($outsider)->get(route('groups.overview', $group))->assertForbidden();
        $this->actingAs($outsider)->get(route('groups.community', $group))->assertForbidden();
        $this->actingAs($outsider)->get(route('groups.activity', $group))->assertForbidden();
    }

    public function test_unified_transactions_and_receipts_detail_modal_respect_visibility(): void
    {
        Storage::fake('local');
        [$group, $admin, $memberA] = $this->seedGroup();
        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');

        $ledger = app(FinanceLedgerService::class);
        $publicWithReceipt = $ledger->recordTransaction($group, $admin, [
            'type' => GroupTransaction::TYPE_EXPENSE,
            'amount_idr' => 25000,
            'occurred_at' => now(),
            'category' => 'ATK',
            'description' => 'Struk Spidol Publik',
            'visibility' => GroupTransaction::VISIBILITY_PUBLIC,
        ], UploadedFile::fake()->createWithContent('publik.png', $pngBytes));

        $ledger->recordTransaction($group, $admin, [
            'type' => GroupTransaction::TYPE_INCOME,
            'amount_idr' => 50000,
            'occurred_at' => now(),
            'category' => 'Kas Masuk',
            'description' => 'Setoran Tunai Tanpa Nota',
            'visibility' => GroupTransaction::VISIBILITY_PUBLIC,
        ]);

        $privateWithReceipt = $ledger->recordTransaction($group, $admin, [
            'type' => GroupTransaction::TYPE_EXPENSE,
            'amount_idr' => 150000,
            'occurred_at' => now(),
            'category' => 'Sosial',
            'description' => 'Struk Bantuan Privat',
            'visibility' => GroupTransaction::VISIBILITY_ADMIN_ONLY,
        ], UploadedFile::fake()->createWithContent('privat.png', $pngBytes));

        // Member sees unified list with receipt indicator/absence & gets 403 trying to open private detail
        Livewire::actingAs($memberA)
            ->test(GroupTransactions::class, ['group' => $group])
            ->assertDontSee('Arsip Struk')
            ->assertSee('Struk Spidol Publik')
            ->assertSee('Lihat Bukti')
            ->assertSee('Setoran Tunai Tanpa Nota')
            ->assertSee('Tanpa struk')
            ->assertDontSee('Struk Bantuan Privat')
            ->call('openTransactionDetail', $publicWithReceipt->id)
            ->assertSee('Detail Transaksi #' . $publicWithReceipt->id)
            ->call('openTransactionDetail', $privateWithReceipt->id)
            ->assertForbidden();
    }

    public function test_community_anonymous_suggestions_and_single_vote_polls_work_with_role_guards(): void
    {
        [$group, $admin, $memberA, $memberB] = $this->seedGroup();

        // Member A submits anonymous suggestion
        Livewire::actingAs($memberA)
            ->test(GroupCommunity::class, ['group' => $group])
            ->call('setAnonymous', true)
            ->set('suggestionTitle', 'Kotak P3K Kelas')
            ->set('suggestionEstimate', '120000')
            ->set('suggestionDescription', 'Untuk keadaan darurat di kelas')
            ->call('submitSuggestion')
            ->assertHasNoErrors();

        $suggestion = GroupSuggestion::where('group_id', $group->id)->firstOrFail();

        // Viewing feed as Member B renders "Anggota Anonim", NEVER reveals Siswa Raka
        Livewire::actingAs($memberB)
            ->test(GroupCommunity::class, ['group' => $group])
            ->assertSee('Kotak P3K Kelas')
            ->assertSee('Anggota Anonim')
            ->assertDontSee($memberA->name)
            ->call('toggleSupport', $suggestion->id);

        $this->assertDatabaseCount('group_suggestion_supports', 1);

        // Member cannot open poll modal or respond as Admin
        Livewire::actingAs($memberA)
            ->test(GroupCommunity::class, ['group' => $group])
            ->call('openPollModal')
            ->assertForbidden();

        // Admin creates Poll from suggestion
        Livewire::actingAs($admin)
            ->test(GroupCommunity::class, ['group' => $group])
            ->call('openPollModal', $suggestion->id)
            ->set('pollTitle', 'Voting Kotak P3K')
            ->set('pollClosesAt', now()->addDays(2)->format('Y-m-d\TH:i'))
            ->set('pollOptions', ['Setuju beli Rp 120rb', 'Tunda bulan depan'])
            ->call('createPoll')
            ->assertHasNoErrors();

        $poll = GroupPoll::where('group_id', $group->id)->with('options')->firstOrFail();
        $opt1 = $poll->options->first();
        $opt2 = $poll->options->last();

        // Member A votes option 1; trying to double-vote option 2 is rejected when allow_change=false
        Livewire::actingAs($memberA)
            ->test(GroupCommunity::class, ['group' => $group])
            ->call('castVote', $poll->id, $opt1->id)
            ->call('castVote', $poll->id, $opt2->id);

        $this->assertDatabaseCount('group_poll_votes', 1);
        $this->assertDatabaseHas('group_poll_votes', [
            'poll_id' => $poll->id,
            'option_id' => $opt1->id,
            'user_id' => $memberA->id,
        ]);
    }

    public function test_activity_log_renders_correction_diff_and_isolates_admin_only_entries(): void
    {
        [$group, $admin, $memberA] = $this->seedGroup();
        $ledger = app(FinanceLedgerService::class);

        $publicTx = $ledger->recordTransaction($group, $admin, [
            'type' => GroupTransaction::TYPE_EXPENSE,
            'amount_idr' => 75000,
            'occurred_at' => now(),
            'category' => 'Fotokopi',
            'description' => 'Fotokopi LKS',
            'visibility' => GroupTransaction::VISIBILITY_PUBLIC,
        ]);
        $ledger->reverseTransaction($group, $admin, $publicTx, 'Penyesuaian struk', 85000);

        $ledger->recordTransaction($group, $admin, [
            'type' => GroupTransaction::TYPE_EXPENSE,
            'amount_idr' => 200000,
            'occurred_at' => now(),
            'category' => 'Privat',
            'description' => 'Santunan Rahasia',
            'visibility' => GroupTransaction::VISIBILITY_ADMIN_ONLY,
        ]);

        Livewire::actingAs($admin)
            ->test(GroupActivity::class, ['group' => $group])
            ->assertSee('75.000')
            ->assertSee('85.000')
            ->assertSee('200.000')
            ->assertSee('Privat');

        Livewire::actingAs($memberA)
            ->test(GroupActivity::class, ['group' => $group])
            ->assertSee('Nominal Sebelumnya')
            ->assertSee('75.000')
            ->assertSee('85.000')
            ->assertDontSee('Privat')
            ->assertDontSee('200.000');
    }

    public function test_notifications_categories_mark_read_and_small_accessibility_scale_work(): void
    {
        [$group, , $memberA, $memberB] = $this->seedGroup();

        $notif = GroupNotification::create([
            'user_id' => $memberA->id,
            'group_id' => $group->id,
            'type' => 'poll_created',
            'category' => 'voting',
            'title' => 'Voting Baru Dibuka',
            'body' => 'Voting pembelian kipas angin',
            'action_url' => route('groups.community', $group),
        ]);

        $this->actingAs($memberA)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Semua (1)')
            ->assertSee('Voting Baru Dibuka')
            ->assertDontSee('Pengingat Iuran')
            ->assertSee(route('groups.community', $group));

        // Another user cannot mark memberA's notification read
        $this->actingAs($memberB)
            ->post(route('notifications.read', $notif))
            ->assertForbidden();

        // Owner marks individual notification as read
        $this->actingAs($memberA)
            ->post(route('notifications.read', $notif))
            ->assertRedirect();
        $this->assertNotNull($notif->fresh()->read_at);

        $this->actingAs($memberA)
            ->put(route('settings.preferences.update'), [
                'section' => 'accessibility',
                'text_scale' => 'small',
                'high_contrast' => '1',
            ])
            ->assertRedirect();

        $this->assertSame('small', $memberA->fresh()->accessibilitySettings()['text_scale']);
        $this->actingAs($memberA)
            ->get(route('settings.index'))
            ->assertOk()
            ->assertSee('Pratinjau Tampilan');
    }

    public function test_suggestion_detail_modal_and_admin_delete_enforce_roles(): void
    {
        [$group, $admin, $memberA] = $this->seedGroup();

        $suggestion = GroupSuggestion::create([
            'group_id' => $group->id,
            'user_id' => $memberA->id,
            'title' => 'Whiteboard Baru',
            'description' => 'Papan tulis depan sudah buram dan sulit dibersihkan.',
            'estimated_amount_idr' => 250000,
            'is_anonymous' => false,
            'status' => GroupSuggestion::STATUS_REVIEWING,
        ]);

        Livewire::actingAs($memberA)
            ->test(GroupCommunity::class, ['group' => $group])
            ->call('openSuggestionDetail', $suggestion->id)
            ->assertSee('Papan tulis depan sudah buram')
            ->assertSee('250.000')
            ->call('requestDeleteSuggestion', $suggestion->id)
            ->assertSet('pendingDeleteSuggestionId', $suggestion->id)
            ->call('cancelDeleteSuggestion');

        $this->assertDatabaseHas('group_suggestions', ['id' => $suggestion->id]);

        Livewire::actingAs($admin)
            ->test(GroupCommunity::class, ['group' => $group])
            ->call('requestDeleteSuggestion', $suggestion->id)
            ->assertSet('pendingDeleteSuggestionId', $suggestion->id)
            ->call('confirmDeleteSuggestion')
            ->assertHasNoErrors();

        $this->assertDatabaseMissing('group_suggestions', ['id' => $suggestion->id]);
    }
}
