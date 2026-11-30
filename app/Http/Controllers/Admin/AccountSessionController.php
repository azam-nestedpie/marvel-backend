<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\ActivityLogger;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * The signed-in user's active browser sessions (database session driver),
 * with the ability to sign out other devices. Session IDs are never exposed;
 * clients refer to sessions by a hash of the ID.
 */
class AccountSessionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        if (config('session.driver') !== 'database') {
            return response()->json(['data' => [], 'meta' => ['supported' => false]]);
        }

        $current = $request->session()->getId();

        $sessions = DB::connection(config('session.connection'))
            ->table(config('session.table', 'sessions'))
            ->where('user_id', $request->user()->getAuthIdentifier())
            ->orderByDesc('last_activity')
            ->get(['id', 'ip_address', 'user_agent', 'last_activity'])
            ->map(fn (object $session): array => [
                'id' => self::publicId($session->id),
                'ip_address' => $session->ip_address,
                'device' => self::describeAgent((string) $session->user_agent),
                'last_active_at' => date(DATE_ATOM, (int) $session->last_activity),
                'is_current' => hash_equals($session->id, $current),
            ]);

        return response()->json(['data' => $sessions, 'meta' => ['supported' => true]]);
    }

    public function destroy(Request $request, string $id): Response
    {
        $session = $this->sessions($request)->get(['id'])->first(fn (object $session): bool => hash_equals(self::publicId($session->id), $id));

        abort_if($session === null, 404);
        abort_if(hash_equals($session->id, $request->session()->getId()), 422, 'Use "Sign out" to end your current session.');

        $this->sessions($request)->where('id', $session->id)->delete();

        ActivityLogger::log('auth.session_revoked', "{$request->user()->email} signed out another device.");

        return response()->noContent();
    }

    public function destroyOthers(Request $request): Response
    {
        $count = $this->sessions($request)->where('id', '!=', $request->session()->getId())->delete();

        ActivityLogger::log('auth.sessions_revoked', "{$request->user()->email} signed out of all other devices.", properties: ['sessions' => $count]);

        return response()->noContent();
    }

    private function sessions(Request $request): Builder
    {
        return DB::connection(config('session.connection'))
            ->table(config('session.table', 'sessions'))
            ->where('user_id', $request->user()->getAuthIdentifier());
    }

    private static function publicId(string $sessionId): string
    {
        return substr(hash_hmac('sha256', $sessionId, (string) config('app.key')), 0, 32);
    }

    /**
     * A friendly "Chrome on macOS" style label, without a parsing dependency.
     */
    private static function describeAgent(string $agent): string
    {
        $browser = match (true) {
            Str::contains($agent, 'Edg/') => 'Edge',
            Str::contains($agent, 'OPR/') => 'Opera',
            Str::contains($agent, 'Chrome/') => 'Chrome',
            Str::contains($agent, 'Firefox/') => 'Firefox',
            Str::contains($agent, 'Safari/') => 'Safari',
            default => 'Browser',
        };

        $platform = match (true) {
            Str::contains($agent, ['iPhone', 'iPad']) => 'iOS',
            Str::contains($agent, 'Android') => 'Android',
            Str::contains($agent, 'Windows') => 'Windows',
            Str::contains($agent, 'Mac OS') => 'macOS',
            Str::contains($agent, 'Linux') => 'Linux',
            default => 'unknown device',
        };

        return "{$browser} on {$platform}";
    }
}
