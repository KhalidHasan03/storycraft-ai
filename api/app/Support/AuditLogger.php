<?php

namespace App\Support;

use App\Models\AuditLog;
use Illuminate\Http\Request;

class AuditLogger
{
    public function record(
        Request $request,
        string $action,
        string $entityType,
        ?string $entityId = null,
        ?string $workspaceId = null,
        array $meta = []
    ): AuditLog {
        return AuditLog::create([
            'workspace_id' => $workspaceId,
            'actor_user_id' => $request->user()?->id,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'request_id' => $request->header('X-Request-Id'),
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'meta_json' => $meta,
        ]);
    }
}
