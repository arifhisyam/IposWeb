<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

class AuditLogService
{
    /**
     * Persist an immutable audit log entry.
     *
     * @param  class-string<Model>|Model  $auditable
     * @param  array<string, mixed>|null  $oldValues
     * @param  array<string, mixed>|null  $newValues
     */
    public function record(
        string $action,
        Model|string $auditable,
        string $summary,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?User $actor = null,
    ): AuditLog {
        $resolvedActor = $actor ?? Auth::user();
        $request = request();

        $auditableType = $auditable instanceof Model ? $auditable::class : $auditable;
        $auditableId = $auditable instanceof Model ? $auditable->getKey() : null;

        return AuditLog::create([
            'user_id' => $resolvedActor?->id,
            'action' => $action,
            'auditable_type' => $auditableType,
            'auditable_id' => $auditableId,
            'summary' => mb_substr($summary, 0, 255),
            'old_values' => $oldValues !== null ? $this->redactSensitive($oldValues) : null,
            'new_values' => $newValues !== null ? $this->redactSensitive($newValues) : null,
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent(),
            'created_at' => Carbon::now('Asia/Jakarta'),
        ]);
    }

    /**
     * Ensure sensitive credential fields are never persisted in audit diffs.
     *
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private function redactSensitive(array $values): array
    {
        $blocked = ['password', 'password_confirmation', 'remember_token'];

        foreach ($blocked as $key) {
            if (array_key_exists($key, $values)) {
                $values[$key] = '[TERLINDUNGI]';
            }
        }

        return $values;
    }
}
