<?php

namespace App\Services;

use App\Models\Group;
use App\Models\GroupActivityLog;
use App\Models\User;

class GroupActivityLogger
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
     * Record an immutable audit/activity log entry for a group action.
     *
     * @param array<string, mixed> $metadata
     */
    public function log(
        Group $group,
        ?User $actor,
        string $action,
        string $summary,
        array $metadata = [],
        string $visibility = 'admin_only',
        ?string $actorRole = null,
        ?string $targetType = null,
        ?int $targetId = null
    ): GroupActivityLog {
        $resolvedRole = $actorRole;
        if ($resolvedRole === null) {
            if ($actor) {
                $membership = $group->membershipFor($actor);
                $resolvedRole = $membership?->role ?? 'former_member';
            } else {
                $resolvedRole = str_contains($action, 'suggestion') ? 'anonymous' : 'system';
            }
        }

        $safeMeta = $this->sanitizeMetadata($metadata);

        return GroupActivityLog::create([
            'group_id' => $group->id,
            'actor_id' => $actor?->id,
            'actor_role' => $resolvedRole,
            'action' => $action,
            'target_type' => $targetType,
            'target_id' => $targetId,
            'visibility' => $visibility,
            'summary' => mb_substr($summary, 0, 255),
            'metadata' => $safeMeta,
            'created_at' => now(),
        ]);
    }

    /**
     * @param array<string, mixed> $metadata
     * @return array<string, mixed>
     */
    private function sanitizeMetadata(array $metadata): array
    {
        $clean = [];
        foreach ($metadata as $key => $value) {
            if (in_array(strtolower((string) $key), self::FORBIDDEN_METADATA_KEYS, true)) {
                continue;
            }
            $clean[$key] = $value;
        }

        return $clean;
    }
}
