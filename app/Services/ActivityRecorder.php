<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\User;

class ActivityRecorder
{
    public function record(?User $user, string $action, object $subject, ?array $before = null, ?array $after = null, ?string $reason = null): void
    {
        ActivityLog::create([
            'user_id' => $user?->id,
            'action' => $action,
            'subject_type' => $subject::class,
            'subject_id' => $subject->getKey(),
            'before_values' => $before,
            'after_values' => $after,
            'reason' => $reason,
            'created_at' => now(),
        ]);
    }
}
