<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Support\Facades\Schema;

class AuditLogService
{
    public function record(?int $userId, string $action, string $targetEntity, ?string $details = null): void
    {
        if (! $userId || ! Schema::hasTable('audit_logs')) {
            return;
        }

        AuditLog::create([
            'user_id' => $userId,
            'action' => strtoupper($action),
            'target_entity' => $targetEntity,
            'details' => $details,
        ]);
    }
}
