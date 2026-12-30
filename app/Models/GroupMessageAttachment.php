<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GroupMessageAttachment extends Model
{
    use HasFactory;

    protected $fillable = [
        'group_message_id',
        'group_id',
        'uploaded_by',
        'disk',
        'path',
        'original_name',
        'mime_type',
        'size_bytes',
        'is_image',
    ];

    protected function casts(): array
    {
        return [
            'size_bytes' => 'integer',
            'is_image' => 'boolean',
        ];
    }

    public function message(): BelongsTo
    {
        return $this->belongsTo(GroupMessage::class, 'group_message_id');
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function humanSize(): string
    {
        $bytes = (int) $this->size_bytes;
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 1) . ' MB';
        }
        if ($bytes >= 1024) {
            return max(1, (int) round($bytes / 1024)) . ' KB';
        }

        return $bytes . ' B';
    }

    public function downloadUrl(): string
    {
        return route('groups.attachments.show', [
            'group' => $this->group_id,
            'attachment' => $this->id,
            'download' => 1,
        ]);
    }

    public function previewUrl(): string
    {
        return route('groups.attachments.show', [
            'group' => $this->group_id,
            'attachment' => $this->id,
        ]);
    }
}
