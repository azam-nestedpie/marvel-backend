<?php

namespace App\Support;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Versioned cache for public content payloads.
 *
 * Every key embeds a global content version. Flushing bumps the version, which
 * instantly orphans all old entries (they expire on their own). This works with
 * every cache driver, including "database" and "file", which lack cache tags.
 */
class ContentCache
{
    public const VERSION_KEY = 'content-cache:version';

    /**
     * Cache a JSON resource's serialized payload and return it as a response.
     *
     * @param  Closure(): JsonResource  $resolver
     */
    public static function response(string $key, Closure $resolver): JsonResponse
    {
        $payload = self::remember($key, fn (): array => $resolver()->response()->getData(true));

        return response()->json($payload);
    }

    /**
     * @template TValue
     *
     * @param  Closure(): TValue  $callback
     * @return TValue
     */
    public static function remember(string $key, Closure $callback): mixed
    {
        if (! config('marvel.content_cache.enabled')) {
            return $callback();
        }

        return Cache::flexible(
            self::versionedKey($key),
            [config('marvel.content_cache.fresh'), config('marvel.content_cache.stale')],
            $callback,
        );
    }

    /**
     * Build a deterministic key from a name and the query parameters that affect the result.
     *
     * @param  array<string, mixed>  $parameters
     */
    public static function key(string $name, array $parameters = []): string
    {
        $parameters = array_filter($parameters, fn (mixed $value): bool => $value !== null && $value !== '');

        if ($parameters === []) {
            return $name;
        }

        ksort($parameters);

        return $name.':'.md5(http_build_query($parameters));
    }

    public static function versionedKey(string $key): string
    {
        return 'content:v'.self::version().':'.$key;
    }

    public static function version(): int
    {
        return (int) Cache::get(self::VERSION_KEY, 1);
    }

    /**
     * Invalidate all cached content.
     */
    public static function flush(): void
    {
        $version = self::version() + 1;

        Cache::forever(self::VERSION_KEY, $version);

        Log::debug('Content cache flushed.', ['content_cache_version' => $version]);
    }
}
