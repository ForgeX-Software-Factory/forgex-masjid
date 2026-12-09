<?php

namespace App\Modules\Audit\Application;

use App\Models\AuditLog;
use App\Models\UserProfile;

/**
 * Records privileged administrative actions. Metadata must never contain
 * tokens, passwords, answer payloads or other sensitive personal data.
 */
class AuditLogger
{
    /**
     * @param  array<string, mixed>  $metadata
     */
    public function record(
        ?UserProfile $actor,
        string $action,
        string $subjectType,
        ?string $subjectId,
        ?string $mosqueId = null,
        array $metadata = [],
    ): void {
        AuditLog::query()->create([
            'actor_user_profile_id' => $actor?->getKey(),
            'mosque_id' => $mosqueId,
            'action' => $action,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'metadata' => $metadata,
            'created_at' => now(),
        ]);
    }
}
