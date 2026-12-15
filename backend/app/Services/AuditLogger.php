<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;

class AuditLogger
{
    /** Fields never written to the audit trail in clear text. */
    private const REDACT = ['password', 'remember_token', 'two_factor_secret', 'first_name', 'last_name', 'phone', 'national_id', 'key_hash', 'webhook_secret'];

    public static function log(string $event, ?Model $model = null, array $old = [], array $new = [], ?int $userId = null): void
    {
        $request = app()->runningInConsole() ? null : request();
        AuditLog::query()->create([
            'user_id' => $userId ?? auth()->id(),
            'event' => $event,
            'auditable_type' => $model ? class_basename($model) : null,
            'auditable_id' => $model?->getKey(),
            'old_values' => self::redact($old) ?: null,
            'new_values' => self::redact($new) ?: null,
            'ip_address' => $request?->ip(),
            'user_agent' => $request ? substr((string) $request->userAgent(), 0, 255) : null,
        ]);
    }

    private static function redact(array $values): array
    {
        foreach ($values as $k => $v) {
            if (in_array($k, self::REDACT, true)) {
                $values[$k] = '[redacted]';
            } elseif ($v instanceof \BackedEnum) {
                $values[$k] = $v->value;
            } elseif ($v instanceof \DateTimeInterface) {
                $values[$k] = $v->format(DATE_ATOM);
            }
        }

        return $values;
    }
}
