<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Currency
    |--------------------------------------------------------------------------
    |
    | ISO 4217 code used for course fees and quotes when none is given.
    |
    */

    'currency' => env('APP_CURRENCY', 'USD'),

    /*
    |--------------------------------------------------------------------------
    | Frontend URL
    |--------------------------------------------------------------------------
    |
    | Base URL of the website / admin dashboard frontend. Password reset emails
    | link to {frontend_url}/reset-password?token=...&email=...
    |
    */

    'frontend_url' => rtrim((string) env('FRONTEND_URL', 'http://localhost:3000'), '/'),

    /*
    |--------------------------------------------------------------------------
    | Authentication
    |--------------------------------------------------------------------------
    */

    'auth' => [
        'login_attempts_per_minute' => (int) env('LOGIN_ATTEMPTS_PER_MINUTE', 5),
        'password_reset_attempts_per_minute' => (int) env('PASSWORD_RESET_ATTEMPTS_PER_MINUTE', 3),

        // Require two-factor authentication for Super Admins, Administrators and Finance Managers.
        'enforce_two_factor' => (bool) env('AUTH_ENFORCE_TWO_FACTOR', true),

        // How long an account invitation link stays valid.
        'invitation_expiry_hours' => (int) env('INVITATION_EXPIRY_HOURS', 72),

        // Activity log entries older than this are pruned daily.
        'activity_retention_days' => (int) env('ACTIVITY_RETENTION_DAYS', 365),
    ],

    /*
    |--------------------------------------------------------------------------
    | Content Cache
    |--------------------------------------------------------------------------
    |
    | Public read endpoints cache their JSON payloads. Values are fresh for
    | "fresh" seconds, then served stale (while refreshing in the background)
    | until "stale" seconds. Any content change invalidates everything at once.
    |
    */

    'content_cache' => [
        'enabled' => (bool) env('CONTENT_CACHE_ENABLED', true),
        'fresh' => (int) env('CONTENT_CACHE_FRESH', 600),
        'stale' => (int) env('CONTENT_CACHE_STALE', 3600),
    ],

    /*
    |--------------------------------------------------------------------------
    | HTTP Cache Headers
    |--------------------------------------------------------------------------
    |
    | Max-age (seconds) sent with public GET responses so browsers and CDNs
    | can cache them. ETags let clients revalidate cheaply.
    |
    */

    'http_cache_max_age' => (int) env('HTTP_CACHE_MAX_AGE', 300),

    /*
    |--------------------------------------------------------------------------
    | Rate Limits
    |--------------------------------------------------------------------------
    */

    'rate_limits' => [
        'api_per_minute' => (int) env('API_RATE_LIMIT', 120),
        'submissions_per_minute' => (int) env('SUBMISSIONS_PER_MINUTE', 5),
        'submissions_per_day' => (int) env('SUBMISSIONS_PER_DAY', 30),
    ],

    /*
    |--------------------------------------------------------------------------
    | Pagination
    |--------------------------------------------------------------------------
    */

    'pagination' => [
        'per_page' => 12,
        'max_per_page' => 50,
    ],

    /*
    |--------------------------------------------------------------------------
    | Performance Logging
    |--------------------------------------------------------------------------
    |
    | Requests and individual queries slower than these thresholds (ms) are
    | written to the "performance" log channel.
    |
    */

    'performance' => [
        'slow_request_ms' => (int) env('SLOW_REQUEST_MS', 1000),
        'slow_query_ms' => (int) env('SLOW_QUERY_MS', 200),
    ],

    /*
    |--------------------------------------------------------------------------
    | Uploads
    |--------------------------------------------------------------------------
    |
    | Files submitted with public forms are stored on a private disk.
    |
    */

    'uploads' => [
        'disk' => env('UPLOADS_DISK', 'local'),
        'max_files' => 3,
        'max_kilobytes' => 5120,
        'mimes' => ['pdf', 'doc', 'docx', 'png', 'jpg', 'jpeg'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Public Settings
    |--------------------------------------------------------------------------
    |
    | Only settings in these groups are exposed by the public settings endpoint.
    |
    */

    'public_setting_groups' => ['contact', 'social', 'seo'],

    /*
    |--------------------------------------------------------------------------
    | Editable Settings
    |--------------------------------------------------------------------------
    |
    | The settings an administrator can edit from the admin panel. The key
    | prefix is the group. Only keys listed here can be written.
    |
    */

    'settings_schema' => [
        'contact.email' => ['label' => 'Contact email', 'type' => 'email'],
        'contact.phone' => ['label' => 'Phone number', 'type' => 'string'],
        'contact.whatsapp' => ['label' => 'WhatsApp number', 'type' => 'string'],
        'contact.address' => ['label' => 'Office address', 'type' => 'text'],
        'contact.office_hours' => ['label' => 'Office hours', 'type' => 'string'],
        'social.facebook' => ['label' => 'Facebook URL', 'type' => 'url'],
        'social.instagram' => ['label' => 'Instagram URL', 'type' => 'url'],
        'social.linkedin' => ['label' => 'LinkedIn URL', 'type' => 'url'],
        'social.x' => ['label' => 'X (Twitter) URL', 'type' => 'url'],
        'social.youtube' => ['label' => 'YouTube URL', 'type' => 'url'],
        'seo.default_title' => ['label' => 'Default page title', 'type' => 'string'],
        'seo.default_description' => ['label' => 'Default meta description', 'type' => 'text'],
        'notifications.admin_email' => ['label' => 'Send form notifications to', 'type' => 'email'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Admin Uploads
    |--------------------------------------------------------------------------
    |
    | Images uploaded from the admin panel go to the public disk, in one of
    | these folders.
    |
    */

    'admin_uploads' => [
        'folders' => ['departments', 'services', 'projects', 'products', 'courses', 'posts', 'testimonials', 'team', 'users', 'general'],
        'max_kilobytes' => 4096,
        'mimes' => ['jpg', 'jpeg', 'png', 'webp', 'gif'],
    ],

];
