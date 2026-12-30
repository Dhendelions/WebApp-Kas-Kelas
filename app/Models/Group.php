<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Group extends Model
{
    use HasFactory;

    public const ROLE_ADMIN = 'admin';
    public const ROLE_MEMBER = 'member';

    public const VISIBILITY_PUBLIC = 'public';
    public const VISIBILITY_ADMIN_ONLY = 'admin_only';

    protected $attributes = [
        'balance_visibility' => self::VISIBILITY_PUBLIC,
        'cached_balance_idr' => 0,
    ];

    protected $fillable = [
        'name',
        'description',
        'avatar_path',
        'balance_visibility',
        'cached_balance_idr',
        'created_by',
        'last_activity_at',
    ];

    protected function casts(): array
    {
        return [
            'cached_balance_idr' => 'integer',
            'last_activity_at' => 'datetime',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function avatarUrl(): ?string
    {
        if (! $this->avatar_path) {
            return null;
        }

        return route('groups.avatar', $this) . '?v=' . urlencode((string) ($this->updated_at?->timestamp ?? 1));
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(GroupMember::class);
    }

    public function classCashStudents(): HasMany
    {
        return $this->hasMany(GroupClassCashStudent::class);
    }

    public function activeMemberships(): HasMany
    {
        return $this->hasMany(GroupMember::class)->where('status', 'active');
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'group_members')
            ->withPivot(['role', 'status', 'joined_at', 'last_read_message_id', 'last_read_at'])
            ->withTimestamps();
    }

    public function invitations(): HasMany
    {
        return $this->hasMany(GroupInvitation::class);
    }

    public function activeInvitations(): HasMany
    {
        return $this->hasMany(GroupInvitation::class)
            ->whereNull('revoked_at')
            ->where(function ($query) {
                $query->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->where(function ($query) {
                $query->whereNull('max_uses')->orWhereColumn('uses_count', '<', 'max_uses');
            });
    }

    public function messages(): HasMany
    {
        return $this->hasMany(GroupMessage::class);
    }

    public function latestMessage(): HasOne
    {
        return $this->hasOne(GroupMessage::class)->latestOfMany('id');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(GroupTransaction::class);
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(GroupActivityLog::class);
    }

    public function budgetPlans(): HasMany
    {
        return $this->hasMany(GroupBudgetPlan::class);
    }

    public function suggestions(): HasMany
    {
        return $this->hasMany(GroupSuggestion::class);
    }

    public function polls(): HasMany
    {
        return $this->hasMany(GroupPoll::class);
    }

    public function membershipFor(User $user): ?GroupMember
    {
        return $this->activeMemberships()
            ->where('user_id', $user->id)
            ->first();
    }

    public function isActiveMember(User $user): bool
    {
        return $this->membershipFor($user) !== null;
    }

    public function isGroupCreator(User $user): bool
    {
        return (int) $this->created_by === (int) $user->id;
    }

    public function isAdmin(User $user): bool
    {
        $membership = $this->membershipFor($user);

        return $membership !== null
            && ($membership->role === self::ROLE_ADMIN || $this->isGroupCreator($user));
    }

    public function canViewBalance(User $user): bool
    {
        return $this->isActiveMember($user);
    }

    public function formattedBalanceFor(User $user): ?string
    {
        if (! $this->canViewBalance($user)) {
            return null;
        }

        $balance = (int) $this->cached_balance_idr;

        $prefix = $balance < 0 ? '-Rp ' : 'Rp ';

        return $prefix . number_format(abs($balance), 0, ',', '.');
    }
}
