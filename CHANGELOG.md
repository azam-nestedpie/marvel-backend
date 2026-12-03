# Changelog

All notable changes to the Marvel Creative Tech Hub backend are documented here.

The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and the project uses [Semantic Versioning](https://semver.org/spec/v2.0.0.html):

- **MAJOR**: breaking change to a public API contract (ships as a new `/api/vN`).
- **MINOR**: new features, backwards compatible.
- **PATCH**: bug fixes.

## [Unreleased]

### Added
- **Central authentication & authorization** for every account type (staff,
  clients, associates, students):
  - Laravel Fortify (headless, under `/admin/api`): sign-in, password reset,
    email verification, password changes, TOTP two-factor with recovery codes.
    Self-registration is disabled.
  - Roles & permissions (spatie/laravel-permission). 17 permissions
    (`App\Enums\Permission`) and 8 system roles (`App\Enums\Role`): Super Admin,
    Administrator, Department Manager, Finance Manager, Content Editor,
    Project Associate, Client, Student. Custom roles from the admin panel.
    Every endpoint checks a permission, never a role name.
  - Invitation-only accounts: one-time, hashed, expiring links; invitees choose
    their own password. Privilege-escalation guards on invitations, role edits
    and staff edits.
  - `php artisan marvel:install {email}`: one-time first Super Admin setup.
  - `php artisan marvel:sync-permissions`: keeps roles/permissions in sync (run on deploy).
  - Two-factor required for Super Admin, Administrator and Finance Manager
    (`AUTH_ENFORCE_TWO_FACTOR`), enforced for both sessions and API tokens.
  - Password re-confirmation for sensitive actions; session list with
    "sign out other devices"; deactivation and role changes end all sessions/tokens.
  - Database activity log (`activity_logs`) of sign-ins, security events and
    every admin change, with a filterable admin page; pruned after
    `ACTIVITY_RETENTION_DAYS`.
  - Admin pages: Account security, Invitations, Roles & permissions, Activity log;
    accept-invitation, forgot/reset password and verify-email screens.
- **Resend** as the mail transport (`MAIL_MAILER=resend`, `RESEND_API_KEY`, `MAIL_FROM`).

- **Admin panel** at `/admin`: a Vue 3 single-page app served by Laravel
  (`resources/js/admin`), with light/dark themes, a ⌘K command palette,
  toasts, confirmation dialogs and a mobile layout.
  - Dashboard: KPI tiles, 30-day submissions chart, project pipeline, recent activity.
  - Inbox (split view) for inquiries, project requests (with attachment
    downloads) and student registrations, with status workflows and unread badges.
  - Create/edit/delete for departments, services, portfolio, products,
    testimonials, team, FAQs, courses, intakes, articles and categories:
    rich text editor, image and gallery uploads, list/tag inputs, live Google
    search preview, unsaved-changes guard and ⌘S to save.
  - Staff management, site settings and newsletter subscribers (CSV export), administrators only.
- Admin JSON API under `/admin/api` (`routes/admin.php`): session cookie auth
  with CSRF protection, `admin` gate for administrator-only actions, and an
  `admin` audit log channel recording logins and every change.
- `DemoSeeder` with realistic sample content and submissions for local demos.
- Token authentication for admin dashboard staff (Laravel Sanctum 4.5), under `/api/v1/auth`:
  - `POST login`: email + password → Bearer token (expires after 7 days by default).
  - `GET me`: the signed-in user's profile.
  - `PUT password`: change password; logs out every other device.
  - `POST logout` / `POST logout-all`: revoke the current token or all tokens.
  - `POST forgot-password` / `POST reset-password`: emailed reset link pointing to
    `FRONTEND_URL/reset-password`; a reset revokes all existing tokens.
- Deactivated accounts are refused at login and on every authenticated request
  (`active` middleware), and their token is revoked.
- Login throttling per email+IP and per IP; reset throttling per email+IP.
- Strong password policy (min 10, mixed case, numbers; breached-password check in production).
- `security` log channel recording logins, failures, logouts and password changes.
- Daily scheduled pruning of expired API tokens and password reset tokens.
- API guests always receive a `401` JSON response, never a redirect.

### Changed
- **Breaking:** all v1 content and submission endpoints now require a valid
  Bearer token from an active account (`auth:sanctum` + `active`). Only
  `auth/login`, `auth/forgot-password` and `auth/reset-password` remain public.
- Content responses send `Cache-Control: private` instead of `public`, so CDNs
  and proxies never serve authenticated content to clients without a token.
- Submission rate limits are counted per account instead of per IP.
- `users.role` column replaced by role/permission tables (data migrated).
- `DatabaseSeeder` no longer creates any user; demo logins moved to `DemoSeeder` (local only).
- Staff password reset links point to `APP_URL/admin/reset-password`; client and
  student links keep using `FRONTEND_URL`.
- Admin API endpoints are guarded by permissions instead of a single `admin` gate.

### Fixed
- Test runs no longer write to the real log files.

### Tests
- Route-level authentication test that inspects every `api.v1.*` route, so any
  new endpoint missing authentication fails the suite.

### Security
- Password reset link requests answer identically for unknown emails (no account enumeration).
- Deactivated accounts fail sign-in exactly like a wrong password.

### Removed
- Creating staff accounts with an admin-chosen password (replaced by invitations).
- `App\Enums\UserRole`.

## [0.2.0] - 2026-11-29

### Added
- Versioned public REST API under `/api/v1` (`routes/api/v1.php`); future
  breaking changes go in `/api/v2` while v1 keeps working.
- Read endpoints: `departments`, `services`, `projects`, `products`, `courses`,
  `posts`, `post-categories`, `faqs`, `testimonials`, `team-members`, `settings`.
  Listings support filters, and `projects` and `posts` are paginated (`per_page` capped at 50).
- Submission endpoints: `inquiries`, `project-requests` (with private file
  attachments), `student-registrations` (batch, capacity and duplicate checks),
  `newsletter-subscriptions`.
- Versioned API Resources (`App\Http\Resources\V1`) with SEO metadata fallbacks.
- **Content cache** (`App\Support\ContentCache`): stale-while-revalidate caching
  of public JSON payloads, invalidated automatically when any content model
  changes (`FlushesContentCache` trait). Works on every cache driver.
- HTTP caching headers (`Cache-Control: public`, `ETag`) on public GET endpoints.
- **Logging**:
  - `X-Request-Id` correlation ID on every request, attached to every log line.
  - `submissions` log channel: audit trail of form submissions (IDs only, no personal data).
  - `performance` log channel: slow requests and slow database queries.
- Rate limiting: `api` (120/min per IP) and `submissions` (5/min and 30/day per IP).
- N+1 query and mass-assignment protection in non-production environments.
- `config/marvel.php` with all tunables (currency, cache TTLs, limits, uploads),
  documented in `.env.example`.
- Feature tests for every endpoint, the cache, the middleware and logging.

## [0.1.0] - 2026-11-29

### Added
- Database schema: departments, services, portfolio projects, products, courses
  and batches, student registrations, inquiries, project requests, attachments,
  blog (posts, categories, tags), FAQs, testimonials, team members, newsletter
  subscribers, settings; staff roles on users.
- Eloquent models with relationships, scopes, enum casts, automatic unique slugs
  (`HasSlug`) and submission reference codes (`HasReference`).
- Factories for every model; seeders for the 8 departments, 45 services and
  Marvel Business Manager.
