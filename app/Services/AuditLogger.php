<?php

namespace App\Services;

use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

final class AuditLogger
{
    public function record(
        string $action,
        Model|string $subject,
        ?int $subjectId = null,
        ?array $before = null,
        ?array $after = null,
        ?Request $request = null,
        ?int $actorId = null,
    ): ActivityLog {
        if ($subject instanceof Model) {
            $subjectId = (int) $subject->getKey();
            $subject = $subject->getMorphClass();
        }

        return ActivityLog::query()->create([
            'user_id' => $actorId ?? $request?->user()?->id ?? auth()->id(),
            'action' => $action,
            'subject_type' => $subject,
            'subject_id' => $subjectId,
            'ip_address' => $request?->ip() ?? request()?->ip(),
            'before_value' => $this->withoutSensitiveValues($before),
            'after_value' => $this->withoutSensitiveValues($after),
        ]);
    }

    private function withoutSensitiveValues(?array $values): ?array
    {
        if ($values === null) {
            return null;
        }

        foreach ($values as $key => $value) {
            if (preg_match('/password|token|secret|credential|api[_-]?key/i', (string) $key)) {
                unset($values[$key]);
            } elseif (is_array($value)) {
                $values[$key] = $this->withoutSensitiveValues($value);
            }
        }

        return $values;
    }
}
