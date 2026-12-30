<?php

namespace App\Livewire;

use App\Models\Group;
use App\Models\GroupTransaction;
use App\Services\FinanceLedgerService;
use App\Services\ReportExportService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class GroupFinance extends Component
{
    public Group $group;

    public int $month;

    public int $year;

    public string $typeFilter = 'all';

    // Read-only Report Export modal/sheet state
    public bool $showExportSheet = false;

    public string $exportFormat = 'pdf';

    public string $exportPeriodType = 'monthly';

    public string $exportDate = '';

    public string $exportWeekStart = '';

    public int $exportMonth;

    public int $exportYear;

    public string $exportStartDate = '';

    public string $exportEndDate = '';

    public function mount(Group $group): void
    {
        Gate::authorize('view', $group);

        $this->group = $group;
        $now = CarbonImmutable::now();

        $this->month = $now->month;
        $this->year = $now->year;

        $this->exportDate = $now->toDateString();
        $this->exportWeekStart = $now->startOfWeek()->toDateString();
        $this->exportMonth = $now->month;
        $this->exportYear = $now->year;
        $this->exportStartDate = $now->startOfMonth()->toDateString();
        $this->exportEndDate = $now->toDateString();
    }

    public function setTypeFilter(string $filter): void
    {
        if (in_array($filter, ['all', 'income', 'expense'], true)) {
            $this->typeFilter = $filter;
        }
    }

    public function openExportSheet(): void
    {
        Gate::authorize('exportReport', $this->group);
        $this->resetValidation();
        $this->exportMonth = $this->month;
        $this->exportYear = $this->year;
        $this->showExportSheet = true;
    }

    public function render(FinanceLedgerService $ledger, ReportExportService $exporter)
    {
        Gate::authorize('view', $this->group);

        $user = auth()->user();
        $isAdmin = $this->group->isAdmin($user);
        $memberCount = $this->group->activeMemberships()->count();

        $period = $ledger->resolvePeriodRange('monthly', [
            'month' => $this->month,
            'year' => $this->year,
        ]);

        $summary = $ledger->summaryForPeriod($this->group, $user, $period['start'], $period['end']);

        $historyQuery = $ledger->accessibleTransactionsQuery($this->group, $user)
            ->with('recorder:id,name')
            ->whereBetween('occurred_at', [$period['start'], $period['end']])
            ->when($this->typeFilter === 'income', fn ($q) => $q->where('type', GroupTransaction::TYPE_INCOME))
            ->when($this->typeFilter === 'expense', fn ($q) => $q->where('type', GroupTransaction::TYPE_EXPENSE))
            ->orderByDesc('occurred_at')
            ->orderByDesc('id');

        $filteredTotalCount = (clone $historyQuery)->count();
        $recentTransactions = (clone $historyQuery)->limit(20)->get();

        // Compute export preview safely
        $exportPreview = [
            'valid' => true,
            'error' => null,
            'period_label' => '',
            'accessible_count' => 0,
            'download_url' => '',
        ];

        if ($this->showExportSheet) {
            try {
                $params = [
                    'date' => $this->exportDate,
                    'week_start' => $this->exportWeekStart,
                    'month' => $this->exportMonth,
                    'year' => $this->exportYear,
                    'start_date' => $this->exportStartDate,
                    'end_date' => $this->exportEndDate,
                ];
                $exportPeriod = $ledger->resolvePeriodRange($this->exportPeriodType, $params);
                $count = $ledger->accessibleTransactionsQuery($this->group, $user)
                    ->whereBetween('occurred_at', [$exportPeriod['start'], $exportPeriod['end']])
                    ->count();

                $exportPreview = [
                    'valid' => true,
                    'error' => null,
                    'period_label' => $exportPeriod['label'],
                    'accessible_count' => $count,
                    'download_url' => route('groups.export', array_merge([
                        'group' => $this->group->id,
                        'format' => $this->exportFormat,
                        'period_type' => $this->exportPeriodType,
                    ], $params)),
                ];
            } catch (\Throwable $e) {
                $exportPreview['valid'] = false;
                $exportPreview['error'] = app()->getLocale() === 'en'
                    ? 'Invalid export date range. Ensure start date does not exceed end date.'
                    : 'Rentang tanggal ekspor tidak valid. Pastikan tanggal mulai tidak melebihi tanggal akhir.';
            }
        }

        $weeklyAvgNet = $summary['can_view_summary']
            ? (int) round(($summary['net_change'] ?? 0) / 4)
            : null;

        $totalFlow = $summary['can_view_summary']
            ? ((int) ($summary['total_income'] ?? 0) + (int) ($summary['total_expense'] ?? 0))
            : 0;
        $incomePct = $totalFlow > 0 ? round(((int) $summary['total_income'] / $totalFlow) * 100, 1) : 0.0;
        $expensePct = $totalFlow > 0 ? round(100.0 - $incomePct, 1) : 0.0;

        $comparison = $ledger->monthComparison($this->group, $user, $this->month, $this->year);
        $isArchive = $period['start']->lessThan(CarbonImmutable::now()->startOfMonth());

        return view('livewire.group-finance', [
            'memberCount' => $memberCount,
            'isAdmin' => $isAdmin,
            'summary' => $summary,
            'weeklyAvgNet' => $weeklyAvgNet,
            'incomePct' => $incomePct,
            'expensePct' => $expensePct,
            'filteredTotalCount' => $filteredTotalCount,
            'recentTransactions' => $recentTransactions,
            'periodLabel' => $period['label'],
            'comparison' => $comparison,
            'exportPreview' => $exportPreview,
            'isArchive' => $isArchive,
        ])->title($this->group->name . ' — ' . __('kaskelas.finance.title') . ' | KasKelas');
    }
}
