<?php

namespace App\Models;

use App\Notifications\ResetPasswordLinkNotification;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'country_iso',
        'country_dial_code',
        'phone_e164',
        'avatar_path',
        'locale',
        'theme_preference',
        'notification_preferences',
        'privacy_preferences',
        'accessibility_preferences',
        'last_visited_chat_group_id',
        'last_visited_chat_at',
        'password',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'notification_preferences' => 'array',
            'privacy_preferences' => 'array',
            'accessibility_preferences' => 'array',
            'last_visited_chat_at' => 'datetime',
        ];
    }

    public function lastVisitedChatGroup(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Group::class, 'last_visited_chat_group_id');
    }

    public function groupMemberships(): HasMany
    {
        return $this->hasMany(GroupMember::class);
    }

    public function groups(): BelongsToMany
    {
        return $this->belongsToMany(Group::class, 'group_members')
            ->withPivot(['role', 'status', 'joined_at', 'last_read_message_id', 'last_read_at'])
            ->withTimestamps();
    }

    public function groupNotifications(): HasMany
    {
        return $this->hasMany(GroupNotification::class);
    }

    public function sentMessages(): HasMany
    {
        return $this->hasMany(GroupMessage::class);
    }

    public function avatarUrl(): ?string
    {
        if (! $this->avatar_path) {
            return null;
        }

        return route('avatars.show', $this) . '?v=' . urlencode((string) ($this->updated_at?->timestamp ?? 1));
    }

    /**
     * @return array{group_messages: bool, invitations: bool, transaction_updates: bool, community_updates: bool}
     */
    public function notificationSettings(): array
    {
        return array_merge([
            'group_messages' => true,
            'invitations' => true,
            'transaction_updates' => true,
            'community_updates' => true,
        ], array_intersect_key($this->notification_preferences ?? [], array_flip([
            'group_messages',
            'invitations',
            'transaction_updates',
            'community_updates',
        ])));
    }

    /**
     * @return array{show_phone_to_group: bool, show_read_receipts: bool}
     */
    public function privacySettings(): array
    {
        return array_merge([
            'show_phone_to_group' => false,
            'show_read_receipts' => true,
        ], $this->privacy_preferences ?? []);
    }

    /**
     * @return array{text_scale: string, high_contrast: bool, reduce_motion: bool}
     */
    public function accessibilitySettings(): array
    {
        return array_merge([
            'text_scale' => 'normal',
            'high_contrast' => false,
            'reduce_motion' => false,
        ], $this->accessibility_preferences ?? []);
    }

    /**
     * Send a time-limited email password reset link notification.
     */
    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ResetPasswordLinkNotification($token));
    }
}
