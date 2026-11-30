<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureModels();
        $this->configureAuthorization();
        $this->configureRateLimiting();
        $this->configurePerformanceLogging();
        $this->configureAuthentication();
    }

    private function configureAuthentication(): void
    {
        Password::defaults(function (): Password {
            $rule = Password::min(10)->letters()->mixedCase()->numbers();

            // Checks the Have I Been Pwned breach database (an outbound request), so production only.
            return $this->app->isProduction() ? $rule->uncompromised() : $rule;
        });

        // One password broker for every account type. Staff reset their password
        // in the admin panel (APP_URL/admin); everyone else on the website frontend.
        ResetPassword::createUrlUsing(function (User $user, string $token): string {
            $base = $user->canAccessAdmin()
                ? rtrim((string) config('app.url'), '/').'/admin'
                : config('marvel.frontend_url');

            return $base.'/reset-password?'.http_build_query(['token' => $token, 'email' => $user->getEmailForPasswordReset()]);
        });
    }

    /**
     * Catch N+1 queries and mass-assignment mistakes during development and testing.
     */
    private function configureModels(): void
    {
        Model::preventLazyLoading(! $this->app->isProduction());
        Model::preventSilentlyDiscardingAttributes(! $this->app->isProduction());
    }

    /**
     * Authorization is permission based (App\Enums\Permission, checked with
     * `can:` / Gate). Super Admins pass every check, so they can never be
     * locked out by a permission change.
     */
    private function configureAuthorization(): void
    {
        Gate::before(fn (User $user): ?bool => $user->isSuperAdmin() ? true : null);
    }

    private function configureRateLimiting(): void
    {
        // Runs before authentication (global API middleware), so it is keyed by IP and
        // also absorbs floods of unauthenticated requests.
        RateLimiter::for('api', fn (Request $request): Limit => Limit::perMinute(config('marvel.rate_limits.api_per_minute'))
            ->by($request->ip()));

        // Runs after authentication, so it is keyed by the account making the submissions.
        RateLimiter::for('submissions', fn (Request $request): array => [
            Limit::perMinute(config('marvel.rate_limits.submissions_per_minute'))->by('minute:'.$this->clientKey($request)),
            Limit::perDay(config('marvel.rate_limits.submissions_per_day'))->by('day:'.$this->clientKey($request)),
        ]);

        // Keyed by email + IP so one attacker cannot lock a real user out from elsewhere,
        // with a looser per-IP cap to slow down credential stuffing across many emails.
        RateLimiter::for('login', fn (Request $request): array => [
            Limit::perMinute(config('marvel.auth.login_attempts_per_minute'))->by($this->emailAndIp($request)),
            Limit::perMinute(config('marvel.auth.login_attempts_per_minute') * 4)->by('login-ip:'.$request->ip()),
        ]);

        RateLimiter::for('password-reset', fn (Request $request): Limit => Limit::perMinute(config('marvel.auth.password_reset_attempts_per_minute'))
            ->by($this->emailAndIp($request)));
    }

    private function clientKey(Request $request): string
    {
        return $request->user() ? 'user:'.$request->user()->getAuthIdentifier() : 'ip:'.$request->ip();
    }

    private function emailAndIp(Request $request): string
    {
        return Str::transliterate(Str::lower($request->string('email')->value())).'|'.$request->ip();
    }

    private function configurePerformanceLogging(): void
    {
        DB::listen(function (QueryExecuted $query): void {
            if ($query->time >= config('marvel.performance.slow_query_ms')) {
                Log::channel('performance')->warning('Slow database query.', [
                    'sql' => $query->sql,
                    'time_ms' => $query->time,
                    'connection' => $query->connectionName,
                ]);
            }
        });

        $kernel = $this->app->make(HttpKernel::class);

        if ($kernel instanceof Kernel) {
            $kernel->whenRequestLifecycleIsLongerThan(
                config('marvel.performance.slow_request_ms'),
                function (Carbon $startedAt, Request $request): void {
                    Log::channel('performance')->warning('Slow request.', [
                        'method' => $request->method(),
                        'path' => $request->path(),
                        'duration_ms' => (int) $startedAt->diffInMilliseconds(),
                    ]);
                },
            );
        }
    }
}
