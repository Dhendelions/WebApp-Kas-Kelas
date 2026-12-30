<?php

namespace App\Services;

use App\Models\User;
use App\Models\UserActivityLog;

class UserActivityLogger
{
    /** @var list<string> */
    private const FORBIDDEN_METADATA_KEYS = [
        'password',
        'current_password',
        'password_confirmation',
        'token',
        'remember_token',
        'otp',
        'secret',
    ];

    /**
     * Record an immutable account-level security/settings log entry without sensitive fields.
     *
     * @param array<string, mixed> $metadata
     */
    public function log(
        User $user,
        string $action,
        string $summary,
        array $metadata = [],
        ?string $ipAddress = null
    ): UserActivityLog {
        $safeMeta = [];
        foreach ($metadata as $key => $value) {
            if (in_array(strtolower((string) $key), self::FORBIDDEN_METADATA_KEYS, true)) {
                continue;
            }
            $safeMeta[$key] = $value;
        }

        return UserActivityLog::create([
            'user_id' => $user->id,
            'action' => $action,
            'summary' => mb_substr($summary, 0, 255),
            'metadata' => $safeMeta,
            'ip_address' => $ipAddress,
            'created_at' => now(),
        ]);
    }
}
