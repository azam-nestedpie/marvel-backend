<?php

use App\Models\ActivityLog;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Remove API tokens that expired more than a day ago.
Schedule::command('sanctum:prune-expired --hours=24')->daily();

// Remove expired password reset tokens.
Schedule::command('auth:clear-resets')->daily();

// Delete activity log entries older than the retention period (marvel.auth.activity_retention_days).
Schedule::command('model:prune', ['--model' => [ActivityLog::class]])->daily();
