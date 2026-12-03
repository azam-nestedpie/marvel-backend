<?php

namespace App\Models\Concerns;

use App\Support\ContentCache;
use Illuminate\Database\Eloquent\Model;

/**
 * Invalidates the public content cache whenever a model is created, updated,
 * deleted or restored, so the website never shows stale content after an edit.
 *
 * Note: pivot changes (attach/detach/sync) do not fire model events. Call
 * ContentCache::flush() after changing a pivot without saving the parent.
 *
 * @mixin Model
 */
trait FlushesContentCache
{
    protected static function bootFlushesContentCache(): void
    {
        static::saved(fn () => ContentCache::flush());
        static::deleted(fn () => ContentCache::flush());

        if (method_exists(static::class, 'restored')) {
            static::restored(fn () => ContentCache::flush());
        }
    }
}
