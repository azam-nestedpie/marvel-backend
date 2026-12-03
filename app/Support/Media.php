<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Media
{
    /**
     * Resolve a stored public media path (or an absolute URL) into a URL.
     */
    public static function url(?string $path): ?string
    {
        if (blank($path)) {
            return null;
        }

        if (Str::startsWith($path, ['http://', 'https://'])) {
            return $path;
        }

        return Storage::disk('public')->url($path);
    }

    /**
     * @param  list<string>|null  $paths
     * @return list<string>
     */
    public static function urls(?array $paths): array
    {
        return array_values(array_filter(array_map(self::url(...), $paths ?? [])));
    }
}
