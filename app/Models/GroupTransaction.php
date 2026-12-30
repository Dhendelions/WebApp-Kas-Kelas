<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class GroupTransaction extends Model
{
    use HasFactory;

    public const TYPE_INCOME = 'income';
    public const TYPE_EXPENSE = 'expense';

    public const KIND_STANDARD = 'standard';
    public const KIND_REVERSAL = 'reversal';
    public const KIND_CORRECTION = 'correction';

    public const VISIBILITY_PUBLIC = 'public';
    public const VISIBILITY_ADMIN_ONLY = 'admin_only';

    protected $fillable = [
        'group_id',
        'recorded_by',
        'type',
        'entry_kind',
        'amount_idr',
        'occurred_at',
        'category',
        'description',
        'visibility',
        'receipt_disk',
        'receipt_path',
        'receipt_original_name',
        'receipt_mime_type',
        'receipt_size_bytes',
        'reverses_transaction_id',
        'reversed_at',
        'reversed_by',
        'idempotency_key',
        'source_reference_type',
        'source_reference_id',
    ];

    protected function casts(): array
    {
        return [
            'amount_idr' => 'integer',
            'occurred_at' => 'datetime',
            'receipt_size_bytes' => 'integer',
            'reversed_at' => 'datetime',
        ];
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function reverses(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reverses_transaction_id');
    }

    public function reversedByTransaction(): HasOne
    {
        return $this->hasOne(self::class, 'reverses_transaction_id');
    }

    public function reversedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reversed_by');
    }

    public function isIncome(): bool
    {
        return $this->type === self::TYPE_INCOME;
    }

    public function isReversed(): bool
    {
        return $this->reversed_at !== null;
    }

    public function isReversalEntry(): bool
    {
        return $this->entry_kind === self::KIND_REVERSAL;
    }

    public function hasReceipt(): bool
    {
        return filled($this->receipt_path);
    }

    public function isImageReceipt(): bool
    {
        return $this->hasReceipt() && str_starts_with((string) $this->receipt_mime_type, 'image/');
    }

    public function receiptUrl(bool $download = false): ?string
    {
        if (! $this->hasReceipt()) {
            return null;
        }

        return route('groups.transactions.receipt', array_filter([
            'group' => $this->group_id,
            'transaction' => $this->id,
            'download' => $download ? 1 : null,
        ]));
    }

    public function formattedAmount(): string
    {
        return 'Rp ' . number_format((int) $this->amount_idr, 0, ',', '.');
    }

    public function visibilityLabel(): string
    {
        return $this->visibility === self::VISIBILITY_ADMIN_ONLY
            ? __('kaskelas.visibility.admin_only')
            : __('kaskelas.visibility.public');
    }
}
