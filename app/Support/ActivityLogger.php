<?php

namespace App\Support;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Records security events and admin actions to the activity_logs table (shown
 * in the admin panel) and to the "admin" log channel (for log shipping).
 *
 * Never put secrets (passwords, tokens, 2FA codes) in $properties.
 */
class ActivityLogger
{
    /**
     * @param  array<string, mixed>  $properties
     */
    public static function log(string $event, string $description, ?Model $subject = null, array $properties = [], ?User $user = null): ActivityLog
    {
        $request = request();
        $user ??= $request->user();

        $entry = ActivityLog::create([
            'user_id' => $user?->getKey(),
            'event' => $event,
            'description' => Str::limit($description, 250, ''),
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'properties' => $properties ?: null,
            'ip_address' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 250, ''),
            'request_id' => Context::get('request_id'),
            'created_at' => now(),
        ]);

        Log::channel('admin')->info($description, array_filter([
            'event' => $event,
            'user_id' => $user?->getKey(),
            'subject' => $subject ? class_basename($subject).':'.$subject->getKey() : null,
            ...$properties,
        ], fn (mixed $value): bool => $value !== null));

        return $entry;
    }
}
