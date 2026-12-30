<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GroupSuggestion extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';
    public const STATUS_REVIEWING = 'reviewing';
    public const STATUS_IN_VOTING = 'in_voting';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';

    protected $fillable = [
        'group_id',
        'user_id',
        'title',
        'description',
        'estimated_amount_idr',
        'is_anonymous',
        'status',
        'admin_response',
        'responded_by',
        'responded_at',
    ];

    protected function casts(): array
    {
        return [
            'estimated_amount_idr' => 'integer',
            'is_anonymous' => 'boolean',
            'responded_at' => 'datetime',
        ];
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function responder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responded_by');
    }

    public function supports(): HasMany
    {
        return $this->hasMany(GroupSuggestionSupport::class, 'suggestion_id');
    }

    public function polls(): HasMany
    {
        return $this->hasMany(GroupPoll::class, 'suggestion_id');
    }
}
