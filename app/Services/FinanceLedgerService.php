<?php

namespace App\Services;

use App\Models\Group;
use App\Models\GroupTransaction;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Enforces ledger integrity, visibility-aware financial queries, and atomic balance computation.
 */
class FinanceLedgerService
{
    public function __construct(
        private readonly GroupActivityLogger $activityLogger
    ) {}

    /**
     * Base query of transactions strictly scoped to the group and requesting user's authorization.
     */
    public function accessibleTransactionsQuery(Group $group, User $user): Builder
    {
        $membership = $group->membershipFor($user);
        if (! $membership) {
            return GroupTransaction::query()->whereRaw('1 = 0');
        }

        return GroupTransaction::query()->where('group_id', $group->id);
    }

    /**
     * Atomically record an income or expense transaction and recompute the group balance from ledger entries.
     *
     * @param array{
     *     type: string,
     *     amount_idr: int,
     *     occurred_at: CarbonImmutable|\DateTimeInterface|string,
     *     category: string,
     *     description: string,
     *     visibility: string,
     *     idempotency_key?: string|null,
     *     source_reference_type?: string|null,
     *     source_reference_id?: int|null
     * } $data
     */
    public function recordTransaction(Group $group, User $admin, array $data, ?UploadedFile $receipt = null): GroupTransaction
    {
        if (! $group->isAdmin($admin)) {
            abort(403, 'Hanya Admin yang dapat mencatat transaksi keuangan.');
        }

        $amount = (int) ($data['amount_idr'] ?? 0);
        if ($amount <= 0) {
            throw ValidationException::withMessages([
                'amount' => 'Nominal transaksi harus lebih besar dari Rp 0.',
            ]);
        }

        $type = $data['type'] ?? '';
        if (! in_array($type, [GroupTransaction::TYPE_INCOME, GroupTransaction::TYPE_EXPENSE], true)) {
            throw ValidationException::withMessages([
                'type' => 'Jenis transaksi tidak valid.',
            ]);
        }

        $occurredAt = CarbonImmutable::parse($data['occurred_at'] ?? now());
        $this->ensureWritablePeriod($occurredAt);

        $visibility = $data['visibility'] ?? GroupTransaction::VISIBILITY_PUBLIC;
        if (! in_array($visibility, [GroupTransaction::VISIBILITY_PUBLIC, GroupTransaction::VISIBILITY_ADMIN_ONLY], true)) {
            throw ValidationException::withMessages([
                'visibility' => 'Pilihan visibilitas transaksi tidak valid.',
            ]);
        }

        $storedReceipt = null;

        try {
            $transaction = DB::transaction(function () use ($group, $admin, $data, $amount, $type, $visibility, $occurredAt, $receipt, &$storedReceipt): GroupTransaction {
                /** @var Group $lockedGroup */
                $lockedGroup = Group::query()->whereKey($group->id)->lockForUpdate()->firstOrFail();

                $idempotencyKey = ! empty($data['idempotency_key']) ? (string) $data['idempotency_key'] : null;
                if ($idempotencyKey !== null) {
                    $existing = GroupTransaction::query()
                        ->where('group_id', $lockedGroup->id)
                        ->where('idempotency_key', $idempotencyKey)
                        ->first();
                    if ($existing) {
                        throw ValidationException::withMessages([
                            'amount' => 'Transaksi duplikat terdeteksi dan dicegah oleh sistem.',
                        ]);
                    }
                }

                $sourceType = ! empty($data['source_reference_type']) ? (string) $data['source_reference_type'] : null;
                $sourceId = isset($data['source_reference_id']) ? (int) $data['source_reference_id'] : null;
                if ($sourceType !== null && $sourceId !== null) {
                    $duplicateSource = GroupTransaction::query()
                        ->where('group_id', $lockedGroup->id)
                        ->where('source_reference_type', $sourceType)
                        ->where('source_reference_id', $sourceId)
                        ->exists();
                    if ($duplicateSource) {
                        throw ValidationException::withMessages([
                            'amount' => 'Pembayaran sumber ini sudah tercatat sebagai pemasukan.',
                        ]);
                    }
                }

                $receiptDisk = null;
                $receiptPath = null;
                $receiptOriginalName = null;
                $receiptMimeType = null;
                $receiptSizeBytes = null;

                if ($receipt) {
                    $receiptDisk = 'local';
                    $receiptPath = $receipt->store('group-receipts/' . $lockedGroup->id, 'local');
                    $storedReceipt = $receiptPath;
                    $receiptOriginalName = $receipt->getClientOriginalName();
                    $receiptMimeType = (string) ($receipt->getMimeType() ?: 'application/octet-stream');
                    $receiptSizeBytes = (int) $receipt->getSize();
                }

                $tx = GroupTransaction::create([
                    'group_id' => $lockedGroup->id,
                    'recorded_by' => $admin->id,
                    'type' => $type,
                    'entry_kind' => GroupTransaction::KIND_STANDARD,
                    'amount_idr' => $amount,
                    'occurred_at' => $occurredAt,
                    'category' => trim((string) $data['category']),
                    'description' => trim((string) $data['description']),
                    'visibility' => $visibility,
                    'receipt_disk' => $receiptDisk,
                    'receipt_path' => $receiptPath,
                    'receipt_original_name' => $receiptOriginalName,
                    'receipt_mime_type' => $receiptMimeType,
                    'receipt_size_bytes' => $receiptSizeBytes,
                    'idempotency_key' => $idempotencyKey,
                    'source_reference_type' => $sourceType,
                    'source_reference_id' => $sourceId,
                ]);

                $this->recalculateGroupBalance($lockedGroup);
                $lockedGroup->forceFill(['last_activity_at' => now()])->save();

                $label = $tx->isIncome() ? 'Pemasukan' : 'Pengeluaran';
                $this->activityLogger->log(
                    $lockedGroup,
                    $admin,
                    'transaction.created',
                    "{$label} {$tx->formattedAmount()} ({$tx->category}) dicatat.",
                    [
                        'transaction_id' => $tx->id,
                        'type' => $tx->type,
                        'amount_idr' => $tx->amount_idr,
                        'visibility' => $tx->visibility,
                    ],
                    $tx->visibility
                );

                return $tx;
            });
        } catch (UniqueConstraintViolationException $e) {
            throw ValidationException::withMessages([
                'amount' => 'Transaksi duplikat terdeteksi oleh database dan tidak dapat disimpan ulang.',
            ]);
        }

        return $transaction;
    }

    /**
     * Reverse a finalized transaction cleanly without deleting it, creating a compensating ledger entry.
     */
    public function reverseTransaction(
        Group $group,
        User $admin,
        GroupTransaction $original,
        string $reason,
        ?int $correctionAmountIdr = null
    ): GroupTransaction {
        if (! $group->isAdmin($admin)) {
            abort(403, 'Hanya Admin yang dapat membalikkan atau mengoreksi transaksi.');
        }

        if ($original->group_id !== $group->id) {
            abort(404);
        }

        $this->ensureWritablePeriod(CarbonImmutable::parse($original->occurred_at));

        $cleanReason = trim($reason);
        if ($cleanReason === '') {
            throw ValidationException::withMessages([
                'reversalReason' => 'Alasan koreksi/pembatalan wajib diisi untuk jejak audit.',
            ]);
        }

        return DB::transaction(function () use ($group, $admin, $original, $cleanReason, $correctionAmountIdr): GroupTransaction {
            /** @var Group $lockedGroup */
            $lockedGroup = Group::query()->whereKey($group->id)->lockForUpdate()->firstOrFail();

            /** @var GroupTransaction $lockedTx */
            $lockedTx = GroupTransaction::query()->whereKey($original->id)->lockForUpdate()->firstOrFail();

            if ($lockedTx->isReversed()) {
                throw ValidationException::withMessages([
                    'reversalReason' => 'Transaksi ini sudah dibatalkan/dikoreksi sebelumnya.',
                ]);
            }

            if ($lockedTx->isReversalEntry()) {
                throw ValidationException::withMessages([
                    'reversalReason' => 'Entri pembalikan tidak dapat dibatalkan ulang.',
                ]);
            }

            $oppositeType = $lockedTx->isIncome()
                ? GroupTransaction::TYPE_EXPENSE
                : GroupTransaction::TYPE_INCOME;

            $reversal = GroupTransaction::create([
                'group_id' => $lockedGroup->id,
                'recorded_by' => $admin->id,
                'type' => $oppositeType,
                'entry_kind' => GroupTransaction::KIND_REVERSAL,
                'amount_idr' => $lockedTx->amount_idr,
                'occurred_at' => now(),
                'category' => 'Koreksi / Reversal',
                'description' => "Pembatalan transaksi #{$lockedTx->id}: {$cleanReason}",
                'visibility' => $lockedTx->visibility,
                'reverses_transaction_id' => $lockedTx->id,
            ]);

            $lockedTx->forceFill([
                'reversed_at' => now(),
                'reversed_by' => $admin->id,
            ])->save();

            if ($correctionAmountIdr !== null && $correctionAmountIdr > 0) {
                GroupTransaction::create([
                    'group_id' => $lockedGroup->id,
                    'recorded_by' => $admin->id,
                    'type' => $lockedTx->type,
                    'entry_kind' => GroupTransaction::KIND_CORRECTION,
                    'amount_idr' => $correctionAmountIdr,
                    'occurred_at' => now(),
                    'category' => $lockedTx->category,
                    'description' => "Koreksi nominal transaksi #{$lockedTx->id}: {$cleanReason}",
                    'visibility' => $lockedTx->visibility,
                ]);
            }

            $this->recalculateGroupBalance($lockedGroup);
            $lockedGroup->forceFill(['last_activity_at' => now()])->save();

            $this->activityLogger->log(
                $lockedGroup,
                $admin,
                'transaction.reversed',
                "Transaksi #{$lockedTx->id} ({$lockedTx->formattedAmount()}) dibatalkan: {$cleanReason}",
                [
                    'original_transaction_id' => $lockedTx->id,
                    'original_amount_idr' => (int) $lockedTx->amount_idr,
                    'original_description' => $lockedTx->description,
                    'reversal_transaction_id' => $reversal->id,
                    'correction_amount_idr' => $correctionAmountIdr,
                    'reason' => $cleanReason,
                ],
                $lockedTx->visibility
            );

            return $reversal;
        });
    }

    /**
     * Recompute and store the authoritative group balance from all posted ledger entries.
     */
    public function recalculateGroupBalance(Group $group): int
    {
        $net = (int) GroupTransaction::query()
            ->where('group_id', $group->id)
            ->selectRaw("COALESCE(SUM(CASE WHEN type = 'income' THEN amount_idr WHEN type = 'expense' THEN -amount_idr ELSE 0 END), 0) as net_balance")
            ->value('net_balance');

        $group->forceFill(['cached_balance_idr' => $net])->save();

        return $net;
    }

    /**
     * Financial records from a completed calendar month are an archive. This
     * check lives in the ledger service so Livewire, jobs, and future callers
     * cannot bypass it.
     */
    public function ensureWritablePeriod(CarbonImmutable $date): void
    {
        if ($date->startOfMonth()->lessThan(CarbonImmutable::now()->startOfMonth())) {
            throw ValidationException::withMessages([
                'occurredAt' => 'Periode transaksi ini sudah diarsipkan dan tidak dapat diubah.',
            ]);
        }
    }

    /**
     * Resolve consistent [start, end, label, file_suffix] boundaries for daily, weekly, monthly, or custom periods.
     *
     * @param array<string, mixed> $params
     * @return array{period_type: string, start: CarbonImmutable, end: CarbonImmutable, label: string, file_suffix: string}
     */
    public function resolvePeriodRange(string $periodType, array $params = []): array
    {
        $now = CarbonImmutable::now();

        if ($periodType === 'daily') {
            $date = CarbonImmutable::parse((string) ($params['date'] ?? $now->toDateString()));
            return [
                'period_type' => 'daily',
                'start' => $date->startOfDay(),
                'end' => $date->endOfDay(),
                'label' => 'Harian: ' . $date->translatedFormat('d M Y'),
                'file_suffix' => $date->format('Y-m-d'),
            ];
        }

        if ($periodType === 'weekly') {
            $anchor = CarbonImmutable::parse((string) ($params['week_start'] ?? $now->startOfWeek()->toDateString()))->startOfDay();
            $end = $anchor->addDays(6)->endOfDay();
            return [
                'period_type' => 'weekly',
                'start' => $anchor,
                'end' => $end,
                'label' => 'Mingguan: ' . $anchor->translatedFormat('d M') . ' – ' . $end->translatedFormat('d M Y'),
                'file_suffix' => $anchor->format('Y-m-d') . '_to_' . $end->format('Y-m-d'),
            ];
        }

        if ($periodType === 'custom') {
            $start = CarbonImmutable::parse((string) ($params['start_date'] ?? $now->startOfMonth()->toDateString()))->startOfDay();
            $end = CarbonImmutable::parse((string) ($params['end_date'] ?? $now->toDateString()))->endOfDay();

            if ($start->greaterThan($end)) {
                throw ValidationException::withMessages([
                    'end_date' => 'Tanggal akhir tidak boleh lebih awal dari tanggal mulai.',
                ]);
            }

            return [
                'period_type' => 'custom',
                'start' => $start,
                'end' => $end,
                'label' => 'Rentang: ' . $start->translatedFormat('d M Y') . ' – ' . $end->translatedFormat('d M Y'),
                'file_suffix' => $start->format('Y-m-d') . '_to_' . $end->format('Y-m-d'),
            ];
        }

        // Default: monthly
        $month = max(1, min(12, (int) ($params['month'] ?? $now->month)));
        $year = max(2020, min(2100, (int) ($params['year'] ?? $now->year)));
        $start = CarbonImmutable::create($year, $month, 1)->startOfDay();
        $end = $start->endOfMonth();

        return [
            'period_type' => 'monthly',
            'start' => $start,
            'end' => $end,
            'label' => 'Bulanan: ' . $start->translatedFormat('F Y'),
            'file_suffix' => $start->format('Y-m'),
        ];
    }

    /**
     * Compute authorized period summary, opening/closing balance, weekly chart bars, and daily breakdown.
     *
     * @return array{
     *     can_view_summary: bool,
     *     opening_balance: int|null,
     *     total_income: int|null,
     *     total_expense: int|null,
     *     net_change: int|null,
     *     closing_balance: int|null,
     *     current_balance: int|null,
     *     transaction_count: int,
     *     weekly_series: array<int, array{label: string, income: int, expense: int}>,
     *     daily_summary: array<int, array{date: string, income: int, expense: int, net: int}>
     * }
     */
    public function summaryForPeriod(Group $group, User $user, CarbonImmutable $start, CarbonImmutable $end): array
    {
        $baseQuery = $this->accessibleTransactionsQuery($group, $user);
        $canViewSummary = $group->canViewBalance($user);

        $periodRows = (clone $baseQuery)
            ->whereBetween('occurred_at', [$start, $end])
            ->orderBy('occurred_at')
            ->orderBy('id')
            ->get();

        $transactionCount = $periodRows->count();

        if (! $canViewSummary) {
            return [
                'can_view_summary' => false,
                'opening_balance' => null,
                'total_income' => null,
                'total_expense' => null,
                'net_change' => null,
                'closing_balance' => null,
                'current_balance' => null,
                'transaction_count' => $transactionCount,
                'weekly_series' => [],
                'daily_summary' => [],
            ];
        }

        // Compute opening balance strictly from authorized transactions prior to $start.
        $openingBalance = (int) (clone $baseQuery)
            ->where('occurred_at', '<', $start)
            ->selectRaw("COALESCE(SUM(CASE WHEN type = 'income' THEN amount_idr WHEN type = 'expense' THEN -amount_idr ELSE 0 END), 0) as net")
            ->value('net');

        $currentBalance = (int) (clone $baseQuery)
            ->selectRaw("COALESCE(SUM(CASE WHEN type = 'income' THEN amount_idr WHEN type = 'expense' THEN -amount_idr ELSE 0 END), 0) as net")
            ->value('net');

        $totalIncome = (int) $periodRows->where('type', GroupTransaction::TYPE_INCOME)->sum('amount_idr');
        $totalExpense = (int) $periodRows->where('type', GroupTransaction::TYPE_EXPENSE)->sum('amount_idr');
        $netChange = $totalIncome - $totalExpense;
        $closingBalance = $openingBalance + $netChange;

        // Build 4-week comparison buckets within the selected period (M1..M4)
        $weeklyBuckets = [
            1 => ['label' => 'M1', 'income' => 0, 'expense' => 0],
            2 => ['label' => 'M2', 'income' => 0, 'expense' => 0],
            3 => ['label' => 'M3', 'income' => 0, 'expense' => 0],
            4 => ['label' => 'M4', 'income' => 0, 'expense' => 0],
        ];

        $dailyMap = [];

        foreach ($periodRows as $row) {
            $dayOfMonth = (int) $row->occurred_at->day;
            $bucket = min(4, max(1, (int) ceil($dayOfMonth / 7)));
            if ($row->isIncome()) {
                $weeklyBuckets[$bucket]['income'] += (int) $row->amount_idr;
            } else {
                $weeklyBuckets[$bucket]['expense'] += (int) $row->amount_idr;
            }

            $dateKey = $row->occurred_at->format('Y-m-d');
            if (! isset($dailyMap[$dateKey])) {
                $dailyMap[$dateKey] = ['date' => $dateKey, 'income' => 0, 'expense' => 0, 'net' => 0];
            }
            if ($row->isIncome()) {
                $dailyMap[$dateKey]['income'] += (int) $row->amount_idr;
                $dailyMap[$dateKey]['net'] += (int) $row->amount_idr;
            } else {
                $dailyMap[$dateKey]['expense'] += (int) $row->amount_idr;
                $dailyMap[$dateKey]['net'] -= (int) $row->amount_idr;
            }
        }

        return [
            'can_view_summary' => true,
            'opening_balance' => $openingBalance,
            'total_income' => $totalIncome,
            'total_expense' => $totalExpense,
            'net_change' => $netChange,
            'closing_balance' => $closingBalance,
            'current_balance' => $currentBalance,
            'transaction_count' => $transactionCount,
            'weekly_series' => array_values($weeklyBuckets),
            'daily_summary' => array_values($dailyMap),
        ];
    }

    /**
     * Compare selected month against previous calendar month (strictly respecting group privacy).
     *
     * @return array<string, mixed>
     */
    public function monthComparison(Group $group, User $user, int $month, int $year): array
    {
        if (! $group->canViewBalance($user)) {
            return ['can_view' => false];
        }

        $current = CarbonImmutable::create($year, $month, 1);
        $prev = $current->subMonth();

        $currStats = $this->accessibleTransactionsQuery($group, $user)
            ->whereBetween('occurred_at', [$current->startOfMonth(), $current->endOfMonth()])
            ->selectRaw("COALESCE(SUM(CASE WHEN type = 'income' THEN amount_idr ELSE 0 END), 0) as inc, COALESCE(SUM(CASE WHEN type = 'expense' THEN amount_idr ELSE 0 END), 0) as exp")
            ->first();

        $prevStats = $this->accessibleTransactionsQuery($group, $user)
            ->whereBetween('occurred_at', [$prev->startOfMonth(), $prev->endOfMonth()])
            ->selectRaw("COALESCE(SUM(CASE WHEN type = 'income' THEN amount_idr ELSE 0 END), 0) as inc, COALESCE(SUM(CASE WHEN type = 'expense' THEN amount_idr ELSE 0 END), 0) as exp")
            ->first();

        $currInc = (int) ($currStats?->inc ?? 0);
        $currExp = (int) ($currStats?->exp ?? 0);
        $prevInc = (int) ($prevStats?->inc ?? 0);
        $prevExp = (int) ($prevStats?->exp ?? 0);

        $pctDelta = static function (int $nowVal, int $oldVal): ?float {
            if ($oldVal === 0) {
                return $nowVal > 0 ? 100.0 : null;
            }

            return round((($nowVal - $oldVal) / $oldVal) * 100, 1);
        };

        return [
            'can_view' => true,
            'current_label' => $current->translatedFormat('M Y'),
            'previous_label' => $prev->translatedFormat('M Y'),
            'current_income' => $currInc,
            'previous_income' => $prevInc,
            'income_delta_pct' => $pctDelta($currInc, $prevInc),
            'current_expense' => $currExp,
            'previous_expense' => $prevExp,
            'expense_delta_pct' => $pctDelta($currExp, $prevExp),
        ];
    }

    /**
     * Breakdown of accessible expense categories in the selected period.
     *
     * @return array<int, array{category: string, total_idr: int, pct: float}>
     */
    public function expenseCategoriesForPeriod(Group $group, User $user, CarbonImmutable $start, CarbonImmutable $end): array
    {
        if (! $group->canViewBalance($user)) {
            return [];
        }

        $rows = $this->accessibleTransactionsQuery($group, $user)
            ->where('type', GroupTransaction::TYPE_EXPENSE)
            ->where('entry_kind', '!=', GroupTransaction::KIND_REVERSAL)
            ->whereBetween('occurred_at', [$start, $end])
            ->selectRaw('category, SUM(amount_idr) as total')
            ->groupBy('category')
            ->orderByDesc('total')
            ->get();

        $grandTotal = (int) $rows->sum('total');
        if ($grandTotal <= 0) {
            return [];
        }

        return $rows->map(fn ($r) => [
            'category' => (string) $r->category,
            'total_idr' => (int) $r->total,
            'pct' => round(((int) $r->total / $grandTotal) * 100, 1),
        ])->values()->all();
    }

    /**
     * Load budget plans for a month/year paired with actual spending computed from valid ledger records.
     *
     * @return array<int, array<string, mixed>>
     */
    public function budgetPlansWithActuals(Group $group, User $user, int $month, int $year): array
    {
        if (! $group->isActiveMember($user)) {
            return [];
        }

        $plans = \App\Models\GroupBudgetPlan::query()
            ->where('group_id', $group->id)
            ->where('period_month', $month)
            ->where('period_year', $year)
            ->orderBy('title')
            ->get();

        if ($plans->isEmpty()) {
            return [];
        }

        $start = CarbonImmutable::create($year, $month, 1)->startOfMonth();
        $end = $start->endOfMonth();

        // Compute actual expenses grouped by normalized lowercase category within visible ledger rows.
        $expenseRows = $this->accessibleTransactionsQuery($group, $user)
            ->where('type', GroupTransaction::TYPE_EXPENSE)
            ->where('entry_kind', '!=', GroupTransaction::KIND_REVERSAL)
            ->whereBetween('occurred_at', [$start, $end])
            ->whereNull('reversed_at')
            ->get(['category', 'amount_idr']);

        $spentByCategory = [];
        foreach ($expenseRows as $row) {
            $key = mb_strtolower(trim((string) $row->category));
            $spentByCategory[$key] = ($spentByCategory[$key] ?? 0) + (int) $row->amount_idr;
        }

        return $plans->map(function ($plan) use ($spentByCategory): array {
            $key = mb_strtolower(trim($plan->category));
            $actual = (int) ($spentByCategory[$key] ?? 0);
            $target = max(1, (int) $plan->target_amount_idr);
            $pct = round(($actual / $target) * 100, 1);
            $remaining = (int) $plan->target_amount_idr - $actual;

            return [
                'id' => $plan->id,
                'title' => $plan->title,
                'category' => $plan->category,
                'target_amount_idr' => (int) $plan->target_amount_idr,
                'actual_spent_idr' => $actual,
                'remaining_idr' => $remaining,
                'pct_used' => $pct,
                'warning_threshold_pct' => (int) $plan->warning_threshold_pct,
                'is_exceeded' => $actual > (int) $plan->target_amount_idr,
                'is_warning' => $pct >= (int) $plan->warning_threshold_pct,
                'notes' => $plan->notes,
            ];
        })->all();
    }

    public static function formatIdr(int $amount): string
    {
        $prefix = $amount < 0 ? '-Rp ' : 'Rp ';

        return $prefix . number_format(abs($amount), 0, ',', '.');
    }
}
