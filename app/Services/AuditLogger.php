<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;

class AuditLogger
{
    /**
     * @param  array<string, mixed>  $metadata
     */
    public function log(
        ?User $user,
        string $action,
        ?string $targetType = null,
        ?string $targetId = null,
        ?string $description = null,
        array $metadata = [],
        ?Request $request = null,
    ): AuditLog {
        $resolvedRequest = $request ?? (app()->bound('request') ? request() : null);

        return AuditLog::query()->create([
            'user_id' => $user?->getKey(),
            'user_name' => $user?->name ?? ($metadata['name'] ?? null),
            'user_email' => $user?->email ?? ($metadata['email'] ?? null),
            'action' => $action,
            'target_type' => $targetType,
            'target_id' => $targetId,
            'description' => $description,
            'metadata' => $metadata !== [] ? $metadata : null,
            'ip_address' => $resolvedRequest?->ip(),
            'user_agent' => $resolvedRequest?->userAgent(),
            'created_at' => now(),
        ]);
    }
}
