<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class AuditService
{
    public function log(string $action, string $entityType, ?int $entityId = null, array $meta = [], ?User $actor = null, ?string $ip = null): AuditLog
    {
        $actor ??= Auth::user();

        return AuditLog::create([
            'user_id' => $actor?->id,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'meta' => $meta ?: null,
            'ip_address' => $ip ?? request()->ip(),
        ]);
    }
}
