<?php

namespace App\Livewire;

use App\Models\Group;
use App\Models\GroupTransaction;
use App\Services\FinanceLedgerService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

#[Layout('components.layouts.app')]
class GroupTransactions extends Component
{
    use WithFileUploads;
    use WithPagination;

    public Group $group;

    public string $search = '';

    public string $typeFilter = 'all';

    public ?int $detailTransactionId = null;

    // Permanent Admin Transaction Form (always visible for Admins)
    public string $type = GroupTransaction::TYPE_INCOME;

    public string $amount = '';

    public string $occurredAt = '';

    public string $visibility = GroupTransaction::VISIBILITY_PUBLIC;

    public string $category = 'Kas Masuk';

    public string $description = '';

    public $receiptFile = null;

    public string $idempotencyKey = '';

    // Reversal / Correction Modal
    public ?int $reversingTransactionId = null;

    public string $reversalReason = '';

    public string $correctionAmount = '';

    public function mount(Group $group): void
    {
        Gate::authorize('view', $group);

        $this->group = $group;
        $this->occurredAt = now()->format('Y-m-d\TH:i');
        $this->idempotencyKey = (string) Str::uuid();
        $this->category = app()->getLocale() === 'en' ? 'Class Cash In' : 'Kas Masuk';
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function setTypeFilter(string $filter): void
    {
        if (in_array($filter, ['all', 'income', 'expense'], true)) {
            $this->typeFilter = $filter;
            $this->resetPage();
        }
    }

    public function setTransactionType(string $type): void
    {
        Gate::authorize('manageFinance', $this->group);
        if (in_array($type, [GroupTransaction::TYPE_INCOME, GroupTransaction::TYPE_EXPENSE], true)) {
            $this->type = $type;
            $en = app()->getLocale() === 'en';
            $this->category = $type === GroupTransaction::TYPE_INCOME
                ? ($en ? 'Class Cash In' : 'Kas Masuk')
                : ($en ? 'Supplies' : 'Perlengkapan');
        }
    }

    public function updatedReceiptFile(): void
    {
        Gate::authorize('manageFinance', $this->group);

        $this->validateOnly('receiptFile', [
            'receiptFile' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ], [
            'receiptFile.mimes' => app()->getLocale() === 'en'
                ? 'Supported receipt formats: JPG, PNG, WebP, or PDF.'
                : 'Format bukti transaksi yang didukung: JPG, PNG, WebP, atau PDF.',
            'receiptFile.max' => app()->getLocale() === 'en'
                ? 'Maximum receipt size is 5 MB.'
                : 'Ukuran bukti maksimal 5 MB.',
        ]);
    }

    public function saveTransaction(FinanceLedgerService $ledger): void
    {
        Gate::authorize('manageFinance', $this->group);

        $cleanDigits = preg_replace('/[^\d\-]/', '', $this->amount) ?? '';
        $parsedAmount = is_numeric($cleanDigits) ? (int) $cleanDigits : 0;
        $en = app()->getLocale() === 'en';

        $this->validate([
            'type' => ['required', 'in:income,expense'],
            'occurredAt' => ['required', 'date'],
            'visibility' => ['required', 'in:public,admin_only'],
            'category' => ['required', 'string', 'min:2', 'max:60'],
            'description' => ['required', 'string', 'min:2', 'max:500'],
            'receiptFile' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ], [
            'occurredAt.required' => $en ? 'Transaction date is required.' : 'Tanggal transaksi wajib diisi.',
            'category.required' => $en ? 'Category is required.' : 'Kategori wajib diisi.',
            'description.required' => $en ? 'Transaction description is required.' : 'Keterangan transaksi wajib diisi.',
            'receiptFile.mimes' => $en ? 'Receipt must be JPG, PNG, WebP, or PDF.' : 'Format bukti harus JPG, PNG, WebP, atau PDF.',
            'receiptFile.max' => $en ? 'Maximum receipt size is 5 MB.' : 'Ukuran bukti maksimal 5 MB.',
        ]);

        if ($parsedAmount <= 0 || $parsedAmount > 1000000000000) {
            $this->addError('amount', $en
                ? 'IDR amount must be between Rp 1 and Rp 1,000,000,000,000.'
                : 'Nominal IDR harus antara Rp 1 hingga Rp 1.000.000.000.000.');
            return;
        }

        $tx = $ledger->recordTransaction(
            $this->group,
            auth()->user(),
            [
                'type' => $this->type,
                'amount_idr' => $parsedAmount,
                'occurred_at' => $this->occurredAt,
                'category' => $this->category,
                'description' => $this->description,
                'visibility' => $this->visibility,
                'idempotency_key' => $this->idempotencyKey,
            ],
            $this->receiptFile
        );

        $this->amount = '';
        $this->description = '';
        $this->receiptFile = null;
        $this->occurredAt = now()->format('Y-m-d\TH:i');
        $this->idempotencyKey = (string) Str::uuid();
        $this->resetValidation();

        $this->dispatch(
            'toast',
            variant: 'success',
            title: $tx->isIncome() ? __('kaskelas.toasts.tx_income_title') : __('kaskelas.toasts.tx_expense_title'),
            message: __('kaskelas.toasts.tx_saved_msg', ['amount' => $tx->formattedAmount()])
        );
    }

    public function openTransactionDetail(int $transactionId): void
    {
        $tx = GroupTransaction::where('group_id', $this->group->id)->findOrFail($transactionId);
        Gate::authorize('viewTransaction', [$this->group, $tx]);
        $this->detailTransactionId = $tx->id;
    }

    public function closeTransactionDetail(): void
    {
        $this->detailTransactionId = null;
    }

    public function openReversalModal(int $transactionId): void
    {
        Gate::authorize('manageFinance', $this->group);
        $transaction = GroupTransaction::where('group_id', $this->group->id)->findOrFail($transactionId);
        app(FinanceLedgerService::class)->ensureWritablePeriod($transaction->occurred_at->toImmutable());
        $this->resetValidation();
        $this->reversingTransactionId = $transactionId;
        $this->reversalReason = '';
        $this->correctionAmount = '';
    }

    public function confirmReversal(FinanceLedgerService $ledger): void
    {
        Gate::authorize('manageFinance', $this->group);

        if (! $this->reversingTransactionId) {
            return;
        }

        $original = GroupTransaction::where('group_id', $this->group->id)
            ->findOrFail($this->reversingTransactionId);

        $cleanCorrection = preg_replace('/\D+/', '', $this->correctionAmount) ?? '';
        $correctionInt = $cleanCorrection !== '' ? (int) $cleanCorrection : null;

        $ledger->reverseTransaction(
            $this->group,
            auth()->user(),
            $original,
            $this->reversalReason,
            $correctionInt
        );

        $this->reversingTransactionId = null;
        $this->reversalReason = '';
        $this->correctionAmount = '';
        $this->resetValidation();

        $this->dispatch(
            'toast',
            variant: 'info',
            title: __('kaskelas.toasts.tx_corrected_title'),
            message: __('kaskelas.toasts.tx_corrected_msg')
        );
    }

    public function render(FinanceLedgerService $ledger)
    {
        Gate::authorize('view', $this->group);

        $user = auth()->user();
        $isAdmin = $this->group->isAdmin($user);
        $isArchive = $this->occurredAt !== ''
            && \Carbon\CarbonImmutable::parse($this->occurredAt)->startOfMonth()->lessThan(now()->startOfMonth());
        $memberCount = $this->group->activeMemberships()->count();
        $search = trim($this->search);

        $query = $ledger->accessibleTransactionsQuery($this->group, $user)
            ->with(['recorder:id,name', 'reversedByUser:id,name'])
            ->when($this->typeFilter === 'income', fn ($q) => $q->where('type', GroupTransaction::TYPE_INCOME))
            ->when($this->typeFilter === 'expense', fn ($q) => $q->where('type', GroupTransaction::TYPE_EXPENSE))
            ->when($search !== '', function ($q) use ($search) {
                $like = '%' . $search . '%';
                $q->where(function ($sub) use ($like) {
                    $sub->where('description', 'like', $like)
                        ->orWhere('category', 'like', $like)
                        ->orWhereHas('recorder', fn ($r) => $r->where('name', 'like', $like));
                });
            })
            ->orderByDesc('occurred_at')
            ->orderByDesc('id');

        $transactions = $query->paginate(12);

        $reversingTx = $this->reversingTransactionId
            ? GroupTransaction::where('group_id', $this->group->id)->find($this->reversingTransactionId)
            : null;

        $detailTx = null;
        if ($this->detailTransactionId) {
            $candidate = GroupTransaction::where('group_id', $this->group->id)
                ->with(['recorder:id,name', 'reversedByUser:id,name', 'reverses'])
                ->find($this->detailTransactionId);
            if ($candidate && Gate::allows('viewTransaction', [$this->group, $candidate])) {
                $detailTx = $candidate;
            }
        }

        return view('livewire.group-transactions', [
            'memberCount' => $memberCount,
            'isAdmin' => $isAdmin,
            'transactions' => $transactions,
            'reversingTx' => $reversingTx,
            'detailTx' => $detailTx,
            'isArchive' => $isArchive,
        ])->title($this->group->name . ' — ' . __('kaskelas.transactions.title') . ' | KasKelas');
    }
}
