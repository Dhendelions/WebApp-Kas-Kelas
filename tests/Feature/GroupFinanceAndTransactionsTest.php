<?php

namespace Tests\Feature;

use App\Livewire\GroupFinance;
use App\Livewire\GroupTransactions;
use App\Models\Group;
use App\Models\GroupMember;
use App\Models\GroupTransaction;
use App\Models\User;
use App\Services\FinanceLedgerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class GroupFinanceAndTransactionsTest extends TestCase
{
    use RefreshDatabase;

    private function createGroupWithAdminAndMember(string $visibility = Group::VISIBILITY_PUBLIC): array
    {
        $admin = User::factory()->create(['name' => 'Admin Alya']);
        $member = User::factory()->create(['name' => 'Anggota Raka']);

        $group = Group::create([
            'name' => 'XII IPA 2',
            'balance_visibility' => $visibility,
            'created_by' => $admin->id,
            'last_activity_at' => now(),
        ]);

        GroupMember::create(['group_id' => $group->id, 'user_id' => $admin->id, 'role' => Group::ROLE_ADMIN, 'status' => 'active']);
        GroupMember::create(['group_id' => $group->id, 'user_id' => $member->id, 'role' => Group::ROLE_MEMBER, 'status' => 'active']);

        return [$group, $admin, $member];
    }

    public function test_finance_transaction_and_class_cash_pages_render_their_feature_headers(): void
    {
        [$group, $admin] = $this->createGroupWithAdminAndMember();

        $this->actingAs($admin)
            ->get(route('groups.transactions', $group))
            ->assertOk()
            ->assertSee('id="transactions-page-title"', false)
            ->assertSee('Catat pemasukan dan pengeluaran grup.');

        $this->actingAs($admin)
            ->get(route('groups.finance', $group))
            ->assertOk()
            ->assertSee('id="finance-page-title"', false)
            ->assertSee('Ringkasan saldo dan laporan grup.');

        $this->actingAs($admin)
            ->get(route('groups.class-cash', $group))
            ->assertOk()
            ->assertSee('Kelola pembayaran dan tunggakan siswa.');
    }

    public function test_admin_can_create_income_and_expense_with_integer_idr_and_private_receipt(): void
    {
        Storage::fake('local');
        [$group, $admin] = $this->createGroupWithAdminAndMember();

        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        $receipt = UploadedFile::fake()->createWithContent('nota.png', $pngBytes);

        // Income Rp 500.000 (form permanently visible without toggle)
        Livewire::actingAs($admin)
            ->test(GroupTransactions::class, ['group' => $group])
            ->call('setTransactionType', 'income')
            ->set('amount', '500000')
            ->set('category', 'Iuran Kas')
            ->set('description', 'Iuran mingguan kelas')
            ->set('visibility', 'public')
            ->call('saveTransaction')
            ->assertHasNoErrors();

        // Expense Rp 125.000 with private receipt
        Livewire::actingAs($admin)
            ->test(GroupTransactions::class, ['group' => $group])
            ->call('setTransactionType', 'expense')
            ->set('amount', '125.000')
            ->set('category', 'Perlengkapan')
            ->set('description', 'Beli spidol dan penghapus')
            ->set('visibility', 'admin_only')
            ->set('receiptFile', $receipt)
            ->call('saveTransaction')
            ->assertHasNoErrors();

        $this->assertSame(375000, $group->fresh()->cached_balance_idr);
        $this->assertDatabaseHas('group_transactions', [
            'group_id' => $group->id,
            'type' => 'income',
            'amount_idr' => 500000,
        ]);

        $expenseTx = GroupTransaction::where('group_id', $group->id)->where('type', 'expense')->firstOrFail();
        $this->assertSame(125000, $expenseTx->amount_idr);
        $this->assertSame('local', $expenseTx->receipt_disk);
        Storage::disk('local')->assertExists($expenseTx->receipt_path);
    }

    public function test_invalid_or_negative_idr_amounts_are_rejected(): void
    {
        [$group, $admin] = $this->createGroupWithAdminAndMember();

        Livewire::actingAs($admin)
            ->test(GroupTransactions::class, ['group' => $group])
            ->set('amount', '-5000')
            ->set('category', 'Kas')
            ->set('description', 'Negatif')
            ->call('saveTransaction')
            ->assertHasErrors('amount');

        Livewire::actingAs($admin)
            ->test(GroupTransactions::class, ['group' => $group])
            ->set('amount', '0')
            ->set('category', 'Kas')
            ->set('description', 'Nol')
            ->call('saveTransaction')
            ->assertHasErrors('amount');

        $this->assertSame(0, GroupTransaction::where('group_id', $group->id)->count());
    }

    public function test_duplicate_payment_or_idempotency_key_cannot_create_duplicate_income(): void
    {
        [$group, $admin] = $this->createGroupWithAdminAndMember();
        $ledger = app(FinanceLedgerService::class);

        $ledger->recordTransaction($group, $admin, [
            'type' => 'income',
            'amount_idr' => 50000,
            'occurred_at' => now(),
            'category' => 'Iuran',
            'description' => 'Pembayaran iuran siswa #10',
            'visibility' => 'public',
            'idempotency_key' => 'idem-key-123',
            'source_reference_type' => 'dues_payment',
            'source_reference_id' => 10,
        ]);

        // Same idempotency_key rejected
        $caughtIdem = false;
        try {
            $ledger->recordTransaction($group, $admin, [
                'type' => 'income',
                'amount_idr' => 50000,
                'occurred_at' => now(),
                'category' => 'Iuran',
                'description' => 'Pembayaran iuran siswa #10 ulang',
                'visibility' => 'public',
                'idempotency_key' => 'idem-key-123',
            ]);
        } catch (ValidationException) {
            $caughtIdem = true;
        }
        $this->assertTrue($caughtIdem);

        // Same source_reference_type + source_reference_id rejected
        $caughtSource = false;
        try {
            $ledger->recordTransaction($group, $admin, [
                'type' => 'income',
                'amount_idr' => 50000,
                'occurred_at' => now(),
                'category' => 'Iuran',
                'description' => 'Pembayaran iuran siswa #10 lagi',
                'visibility' => 'public',
                'idempotency_key' => 'idem-key-456',
                'source_reference_type' => 'dues_payment',
                'source_reference_id' => 10,
            ]);
        } catch (ValidationException) {
            $caughtSource = true;
        }
        $this->assertTrue($caughtSource);

        $this->assertSame(1, GroupTransaction::where('group_id', $group->id)->count());
        $this->assertSame(50000, $group->fresh()->cached_balance_idr);
    }

    public function test_transaction_reversal_creates_compensating_entry_and_audit_log_without_deleting(): void
    {
        [$group, $admin] = $this->createGroupWithAdminAndMember();
        $ledger = app(FinanceLedgerService::class);

        $original = $ledger->recordTransaction($group, $admin, [
            'type' => 'income',
            'amount_idr' => 200000,
            'occurred_at' => now(),
            'category' => 'Iuran',
            'description' => 'Salah input 200rb',
            'visibility' => 'public',
        ]);

        Livewire::actingAs($admin)
            ->test(GroupTransactions::class, ['group' => $group])
            ->call('openReversalModal', $original->id)
            ->set('reversalReason', 'Seharusnya 150rb')
            ->set('correctionAmount', '150000')
            ->call('confirmReversal')
            ->assertHasNoErrors();

        $this->assertNotNull($original->fresh()->reversed_at);
        $this->assertSame(3, GroupTransaction::where('group_id', $group->id)->count());
        // Net: +200.000 - 200.000 + 150.000 = 150.000
        $this->assertSame(150000, $group->fresh()->cached_balance_idr);
        $this->assertDatabaseHas('group_activity_logs', [
            'group_id' => $group->id,
            'action' => 'transaction.reversed',
        ]);
    }

    public function test_member_is_read_only_and_cannot_see_admin_only_transactions_or_receipts(): void
    {
        Storage::fake('local');
        [$group, $admin, $member] = $this->createGroupWithAdminAndMember(Group::VISIBILITY_PUBLIC);
        $outsider = User::factory()->create();

        $ledger = app(FinanceLedgerService::class);

        $ledger->recordTransaction($group, $admin, [
            'type' => 'income',
            'amount_idr' => 300000,
            'occurred_at' => now(),
            'category' => 'Iuran',
            'description' => 'Kas Publik Terbuka',
            'visibility' => 'public',
        ]);

        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        $receipt = UploadedFile::fake()->createWithContent('rahasia.png', $pngBytes);

        $privateTx = $ledger->recordTransaction($group, $admin, [
            'type' => 'expense',
            'amount_idr' => 88000,
            'occurred_at' => now(),
            'category' => 'Dana Darurat',
            'description' => 'Pengeluaran Rahasia Admin',
            'visibility' => 'admin_only',
        ], $receipt);

        // Member cannot call write methods
        Livewire::actingAs($member)
            ->test(GroupTransactions::class, ['group' => $group])
            ->set('amount', '10000')
            ->set('description', 'Coba tulis')
            ->call('saveTransaction')
            ->assertForbidden();

        // Members can review the complete class ledger, but remain unable to mutate it.
        $this->actingAs($member)
            ->get(route('groups.finance', $group))
            ->assertOk()
            ->assertSee('Kas Publik Terbuka')
            ->assertSee('300.000')
            ->assertSee('Pengeluaran Rahasia Admin')
            ->assertSee('88.000')
            ->assertSee('212.000');

        // Member CANNOT download admin_only receipt; Admin CAN; Outsider gets 403
        $this->actingAs($admin)->get($privateTx->receiptUrl())->assertOk();
        $this->actingAs($member)->get($privateTx->receiptUrl())->assertForbidden();
        $this->actingAs($outsider)->get($privateTx->receiptUrl())->assertForbidden();
    }

    public function test_transactions_reject_excessive_amount_and_forbid_member_receipt_validation(): void
    {
        Storage::fake('local');
        [$group, $admin, $member] = $this->createGroupWithAdminAndMember();

        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        $receipt = UploadedFile::fake()->createWithContent('nota.png', $pngBytes);

        // Member cannot trigger updatedReceiptFile authorization
        Livewire::actingAs($member)
            ->test(GroupTransactions::class, ['group' => $group])
            ->set('receiptFile', $receipt)
            ->assertForbidden();

        // Admin cannot exceed upper IDR limit
        Livewire::actingAs($admin)
            ->test(GroupTransactions::class, ['group' => $group])
            ->set('amount', '9999999999999')
            ->set('description', 'Nominal tidak wajar')
            ->call('saveTransaction')
            ->assertHasErrors(['amount']);
    }

    public function test_finance_computes_real_proportion_percentages_and_handles_zero_flow(): void
    {
        [$group, $admin] = $this->createGroupWithAdminAndMember();

        // Empty state handles 0% without division-by-zero
        Livewire::actingAs($admin)
            ->test(GroupFinance::class, ['group' => $group])
            ->assertViewHas('incomePct', 0.0)
            ->assertViewHas('expensePct', 0.0)
            ->assertSee('0%');

        $ledger = app(FinanceLedgerService::class);
        $ledger->recordTransaction($group, $admin, [
            'type' => GroupTransaction::TYPE_INCOME,
            'amount_idr' => 300000,
            'category' => 'Iuran',
            'description' => 'Masuk',
            'visibility' => GroupTransaction::VISIBILITY_PUBLIC,
            'occurred_at' => now(),
        ]);
        $ledger->recordTransaction($group, $admin, [
            'type' => GroupTransaction::TYPE_EXPENSE,
            'amount_idr' => 100000,
            'category' => 'ATK',
            'description' => 'Keluar',
            'visibility' => GroupTransaction::VISIBILITY_PUBLIC,
            'occurred_at' => now(),
        ]);

        Livewire::actingAs($admin)
            ->test(GroupFinance::class, ['group' => $group])
            ->assertViewHas('incomePct', 75.0)
            ->assertViewHas('expensePct', 25.0)
            ->assertSee('75,0%')
            ->assertSee('25,0%');
    }

    public function test_previous_month_is_archived_while_current_and_next_month_remain_writable(): void
    {
        [$group, $admin] = $this->createGroupWithAdminAndMember();
        $ledger = app(FinanceLedgerService::class);

        $this->expectException(ValidationException::class);
        $ledger->recordTransaction($group, $admin, [
            'type' => 'income',
            'amount_idr' => 10000,
            'occurred_at' => now()->subMonth()->startOfMonth(),
            'category' => 'Iuran',
            'description' => 'Arsip tidak boleh berubah',
            'visibility' => 'public',
        ]);
    }

    public function test_current_and_next_month_transactions_are_writable(): void
    {
        [$group, $admin] = $this->createGroupWithAdminAndMember();
        $ledger = app(FinanceLedgerService::class);

        foreach ([now(), now()->addMonth()] as $date) {
            $ledger->recordTransaction($group, $admin, [
                'type' => 'income',
                'amount_idr' => 10000,
                'occurred_at' => $date,
                'category' => 'Iuran',
                'description' => 'Periode aktif',
                'visibility' => 'public',
            ]);
        }

        $this->assertSame(2, GroupTransaction::where('group_id', $group->id)->count());
    }
}
