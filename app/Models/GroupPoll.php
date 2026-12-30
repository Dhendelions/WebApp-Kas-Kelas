<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GroupPoll extends Model
{
    use HasFactory;

    public const STATUS_ACTIVE = 'active';
    public const STATUS_CLOSED = 'closed';

    protected $fillable = [
        'group_id',
        'created_by',
        'suggestion_id',
        'title',
        'description',
        'closes_at',
        'status',
        'allow_change',
    ];

    protected function casts(): array
    {
        return [
            'closes_at' => 'datetime',
            'allow_change' => 'boolean',
        ];
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function suggestion(): BelongsTo
    {
        return $this->belongsTo(GroupSuggestion::class, 'suggestion_id');
    }

    public function options(): HasMany
    {
        return $this->hasMany(GroupPollOption::class, 'poll_id')->orderBy('sort_order')->orderBy('id');
    }

    public function votes(): HasMany
    {
        return $this->hasMany(GroupPollVote::class, 'poll_id');
    }

    public function isOpen(): bool
    {
        return $this->status === self::STATUS_ACTIVE
            && ($this->closes_at === null || $this->closes_at->isFuture());
    }
}
