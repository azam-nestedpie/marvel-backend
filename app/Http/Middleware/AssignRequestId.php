<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Gives every request a correlation ID. It is added to the log context (so every
 * log line written during the request carries it) and returned in the
 * X-Request-Id header so a user-reported issue can be traced in the logs.
 */
class AssignRequestId
{
    public const HEADER = 'X-Request-Id';

    public function handle(Request $request, Closure $next): Response
    {
        $requestId = $this->incomingRequestId($request) ?? (string) Str::uuid();

        Context::add('request_id', $requestId);

        $response = $next($request);

        $response->headers->set(self::HEADER, $requestId);

        return $response;
    }

    /**
     * Accept an upstream ID (e.g. from a load balancer) only if it is well-formed.
     */
    private function incomingRequestId(Request $request): ?string
    {
        $value = $request->headers->get(self::HEADER);

        return is_string($value) && preg_match('/^[A-Za-z0-9\-_.]{8,64}$/', $value) === 1 ? $value : null;
    }
}
