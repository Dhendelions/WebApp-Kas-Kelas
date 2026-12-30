<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GroupMessage extends Model
{
    use HasFactory;

    public const TYPE_TEXT = 'text';
    public const TYPE_ATTACHMENT = 'attachment';
    public const TYPE_SYSTEM = 'system';

    protected $fillable = [
        'group_id',
        'user_id',
        'reply_to_message_id',
        'body',
        'message_type',
        'edited_at',
        'pinned_at',
        'pinned_by',
    ];

    protected function casts(): array
    {
        return ['edited_at' => 'datetime', 'pinned_at' => 'datetime'];
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function replyTo(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reply_to_message_id');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(GroupMessageAttachment::class, 'group_message_id');
    }

    public function previewText(): string
    {
        $text = trim((string) $this->body);
        if ($text !== '') {
            return $text;
        }

        $firstAttachment = $this->attachments->first();
        if ($firstAttachment) {
            return $firstAttachment->is_image
                ? 'Mengirim gambar: ' . $firstAttachment->original_name
                : 'Mengirim lampiran: ' . $firstAttachment->original_name;
        }

        return 'Pesan baru';
    }
}
