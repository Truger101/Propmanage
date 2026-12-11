<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;

class AuditLogger
{
    /**
     * @param  array<string, mixed>  $metadata
     */
    public function record(string $action, ?Model $subject = null, array $metadata = []): void
    {
        $actor = auth()->user();
        $attributes = $subject?->getAttributes() ?? [];

        AuditLog::query()->create([
            'actor_user_id' => $actor?->getAuthIdentifier(),
            'action' => $action,
            'actor_phone' => $actor?->phone_number,
            'subject_type' => $subject ? $subject::class : null,
            'subject_id' => $subject?->getKey(),
            'subject_label' => $attributes['full_name'] ?? $attributes['name'] ?? null,
            'ip_address' => request()->ip(),
            'metadata' => $metadata === [] ? null : $metadata,
            'created_at' => now(),
        ]);
    }
}
