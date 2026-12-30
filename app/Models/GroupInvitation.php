<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class GroupInvitation extends Model
{
    use HasFactory;

    protected $fillable = [
        'group_id',
        'created_by',
        'code',
        'expires_at',
        'max_uses',
        'uses_count',
        'revoked_at',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'max_uses' => 'integer',
            'uses_count' => 'integer',
            'revoked_at' => 'datetime',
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

    /**
     * Extract an invitation code from either a raw code or a full/partial invite URL.
     */
    public static function extractCode(string $input): string
    {
        $trimmed = trim($input);
        if ($trimmed === '') {
            return '';
        }

        if (str_contains($trimmed, '/')) {
            $path = parse_url($trimmed, PHP_URL_PATH) ?: $trimmed;
            $segments = array_values(array_filter(explode('/', $path)));
            $last = end($segments);
            if (is_string($last) && $last !== '') {
                $trimmed = $last;
            }
        }

        if (str_contains($trimmed, 'invite=')) {
            parse_str((string) parse_url($trimmed, PHP_URL_QUERY), $query);
            if (! empty($query['invite']) && is_string($query['invite'])) {
                $trimmed = $query['invite'];
            }
        }

        return strtoupper(preg_replace('/[^A-Za-z0-9\-]/', '', $trimmed) ?? '');
    }

    public static function generateUniqueCode(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $max = strlen($alphabet) - 1;

        do {
            $token = '';
            for ($i = 0; $i < 10; $i++) {
                $token .= $alphabet[random_int(0, $max)];
            }
            $code = 'KLS-' . $token;
        } while (self::where('code', $code)->exists());

        return $code;
    }

    public function statusReason(): string
    {
        if ($this->revoked_at !== null) {
            return 'revoked';
        }

        if ($this->expires_at !== null && $this->expires_at->isPast()) {
            return 'expired';
        }

        if ($this->max_uses !== null && $this->uses_count >= $this->max_uses) {
            return 'exhausted';
        }

        return 'valid';
    }

    public function isUsable(): bool
    {
        return $this->statusReason() === 'valid';
    }
}
