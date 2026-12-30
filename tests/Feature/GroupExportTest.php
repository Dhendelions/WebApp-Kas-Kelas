<?php

namespace Tests\Feature;

use App\Models\Group;
use App\Models\GroupMember;
use App\Models\User;
use App\Services\FinanceLedgerService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use OpenSpout\Reader\XLSX\Reader;
use Tests\TestCase;

class GroupExportTest extends TestCase
{
    use RefreshDatabase;

    private function seedGroupWithTransactions(): array
    {
        Storage::fake('local');

        $admin = User::factory()->create(['name' => 'Admin Eksportir']);
        $member = User::factory()->create(['name' => 'Anggota Biasa']);
        $outsider = User::factory()->create(['name' => 'Orang Luar']);

        $group = Group::create([
            'name' => 'XII IPA / 2',
            'balance_visibility' => Group::VISIBILITY_PUBLIC,
            'created_by' => $admin->id,
        ]);

        GroupMember::create(['group_id' => $group->id, 'user_id' => $admin->id, 'role' => Group::ROLE_ADMIN, 'status' => 'active']);
        GroupMember::create(['group_id' => $group->id, 'user_id' => $member->id, 'role' => Group::ROLE_MEMBER, 'status' => 'active']);

        $ledger = app(FinanceLedgerService::class);
        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');

        // Prior month transaction (for opening balance = 100.000)
        $ledger->recordTransaction($group, $admin, [
            'type' => 'income',
            'amount_idr' => 100000,
            'occurred_at' => CarbonImmutable::create(2026, 11, 20, 10, 0),
            'category' => 'Saldo Awal',
            'description' => 'Sisa kas November',
            'visibility' => 'public',
        ]);

        // Current month public income (250.000)
        $ledger->recordTransaction($group, $admin, [
            'type' => 'income',
            'amount_idr' => 250000,
            'occurred_at' => CarbonImmutable::create(2026, 12, 10, 9, 30),
            'category' => 'Iuran',
            'description' => 'Iuran Desember Publik',
            'visibility' => 'public',
        ], UploadedFile::fake()->createWithContent('bukti.png', $pngBytes));

        // Current month admin-only expense (75.000)
        $ledger->recordTransaction($group, $admin, [
            'type' => 'expense',
            'amount_idr' => 75000,
            'occurred_at' => CarbonImmutable::create(2026, 12, 12, 14, 15),
            'category' => 'Privat',
            'description' => 'Pengeluaran Rahasia Admin',
            'visibility' => 'admin_only',
        ], UploadedFile::fake()->createWithContent('struk-admin.png', $pngBytes));

        return [$group, $admin, $member, $outsider];
    }

    public function test_pdf_export_generates_valid_pdf_and_enforces_authorization(): void
    {
        [$group, $admin, $member, $outsider] = $this->seedGroupWithTransactions();

        // Non-member forbidden
        $this->actingAs($outsider)
            ->get(route('groups.export', [
                'group' => $group,
                'format' => 'pdf',
                'period_type' => 'monthly',
                'month' => 12,
                'year' => 2026,
            ]))
            ->assertForbidden();

        // Admin gets valid PDF
        $adminResponse = $this->actingAs($admin)->get(route('groups.export', [
            'group' => $group,
            'format' => 'pdf',
            'period_type' => 'monthly',
            'month' => 12,
            'year' => 2026,
        ]));
        $adminResponse->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $adminResponse->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF-', $adminResponse->getContent());

        // Member gets valid PDF without private admin_only transaction
        $memberResponse = $this->actingAs($member)->get(route('groups.export', [
            'group' => $group,
            'format' => 'pdf',
            'period_type' => 'monthly',
            'month' => 12,
            'year' => 2026,
        ]));
        $memberResponse->assertOk();
        $this->assertStringStartsWith('%PDF-', $memberResponse->getContent());
    }

    public function test_xlsx_export_has_three_sheets_correct_totals_and_excludes_admin_only_for_members(): void
    {
        [$group, $admin, $member] = $this->seedGroupWithTransactions();

        // Admin XLSX
        $adminRes = $this->actingAs($admin)->get(route('groups.export', [
            'group' => $group,
            'format' => 'xlsx',
            'period_type' => 'monthly',
            'month' => 12,
            'year' => 2026,
        ]));
        $adminRes->assertOk();

        $tmpAdmin = tempnam(sys_get_temp_dir(), 'kk_admin_') . '.xlsx';
        file_put_contents($tmpAdmin, $adminRes->streamedContent());

        $reader = new Reader();
        $reader->open($tmpAdmin);
        $sheets = [];
        foreach ($reader->getSheetIterator() as $sheet) {
            $rows = [];
            foreach ($sheet->getRowIterator() as $row) {
                $rows[] = $row->toArray();
            }
            $sheets[$sheet->getName()] = $rows;
        }
        $reader->close();
        @unlink($tmpAdmin);

        $this->assertArrayHasKey('Ringkasan', $sheets);
        $this->assertArrayHasKey('Transaksi', $sheets);
        $this->assertArrayHasKey('Rekap Harian', $sheets);

        // Ringkasan totals for Admin: Opening 100.000, Income 250.000, Expense 75.000, Closing 275.000, Count 2
        $ringkasanMap = [];
        foreach ($sheets['Ringkasan'] as $row) {
            if (isset($row[0], $row[1])) {
                $ringkasanMap[$row[0]] = $row[1];
            }
        }
        $this->assertSame(100000, $ringkasanMap['Saldo Awal Periode']);
        $this->assertSame(250000, $ringkasanMap['Total Pemasukan']);
        $this->assertSame(75000, $ringkasanMap['Total Pengeluaran']);
        $this->assertSame(275000, $ringkasanMap['Saldo Akhir Periode']);
        $this->assertSame(2, $ringkasanMap['Jumlah Transaksi Terakses']);

        // Transaksi sheet: header + 2 rows; no private URLs leaked
        $this->assertCount(3, $sheets['Transaksi']);
        $this->assertSame('Terlampir (Privat)', $sheets['Transaksi'][1][10]);

        // Member XLSX: excludes admin_only row & totals!
        $memberRes = $this->actingAs($member)->get(route('groups.export', [
            'group' => $group,
            'format' => 'xlsx',
            'period_type' => 'monthly',
            'month' => 12,
            'year' => 2026,
        ]));
        $tmpMember = tempnam(sys_get_temp_dir(), 'kk_member_') . '.xlsx';
        file_put_contents($tmpMember, $memberRes->streamedContent());

        $reader2 = new Reader();
        $reader2->open($tmpMember);
        $memberSheets = [];
        foreach ($reader2->getSheetIterator() as $sheet) {
            $rows = [];
            foreach ($sheet->getRowIterator() as $row) {
                $rows[] = $row->toArray();
            }
            $memberSheets[$sheet->getName()] = $rows;
        }
        $reader2->close();
        @unlink($tmpMember);

        // Only 1 public transaction in Dec for Member (header + 1 row)
        $this->assertCount(2, $memberSheets['Transaksi']);
        $this->assertSame('Iuran Desember Publik', $memberSheets['Transaksi'][1][5]);
    }

    public function test_export_supports_daily_weekly_custom_empty_and_large_datasets(): void
    {
        [$group, $admin] = $this->seedGroupWithTransactions();
        $ledger = app(FinanceLedgerService::class);

        // Daily filter (Dec 10 only -> 1 tx)
        $dailyRes = $this->actingAs($admin)->get(route('groups.export', [
            'group' => $group,
            'format' => 'xlsx',
            'period_type' => 'daily',
            'date' => '2026-12-10',
        ]));
        $dailyRes->assertOk();

        // Weekly filter (Dec 7 - Dec 13 -> 2 tx)
        $weeklyRes = $this->actingAs($admin)->get(route('groups.export', [
            'group' => $group,
            'format' => 'xlsx',
            'period_type' => 'weekly',
            'week_start' => '2026-12-07',
        ]));
        $weeklyRes->assertOk();

        // Empty period (Jan 2026 -> 0 tx, handles gracefully)
        $emptyPdf = $this->actingAs($admin)->get(route('groups.export', [
            'group' => $group,
            'format' => 'pdf',
            'period_type' => 'monthly',
            'month' => 1,
            'year' => 2026,
        ]));
        $emptyPdf->assertOk();
        $this->assertStringStartsWith('%PDF-', $emptyPdf->getContent());

        // Custom range validation (start > end rejected)
        $this->actingAs($admin)
            ->from(route('groups.finance', $group))
            ->get(route('groups.export', [
                'group' => $group,
                'format' => 'pdf',
                'period_type' => 'custom',
                'start_date' => '2026-12-20',
                'end_date' => '2026-12-05',
            ]))
            ->assertSessionHasErrors('end_date');

        // Large export (120 transactions in Oct 2026)
        for ($i = 1; $i <= 120; $i++) {
            $ledger->recordTransaction($group, $admin, [
                'type' => $i % 3 === 0 ? 'expense' : 'income',
                'amount_idr' => 10000 + ($i * 100),
                'occurred_at' => CarbonImmutable::create(2026, 10, ($i % 28) + 1, 10, 0),
                'category' => 'Massal',
                'description' => "Transaksi massal #{$i}",
                'visibility' => 'public',
            ]);
        }

        $largeXlsx = $this->actingAs($admin)->get(route('groups.export', [
            'group' => $group,
            'format' => 'xlsx',
            'period_type' => 'monthly',
            'month' => 10,
            'year' => 2026,
        ]));
        $largeXlsx->assertOk();

        $largePdf = $this->actingAs($admin)->get(route('groups.export', [
            'group' => $group,
            'format' => 'pdf',
            'period_type' => 'monthly',
            'month' => 10,
            'year' => 2026,
        ]));
        $largePdf->assertOk();
        $this->assertStringStartsWith('%PDF-', $largePdf->getContent());
    }
}
