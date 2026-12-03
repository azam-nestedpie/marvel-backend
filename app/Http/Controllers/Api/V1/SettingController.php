<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;

class SettingController extends ApiController
{
    /**
     * Public site settings (contact details, social links, SEO defaults).
     * Only keys prefixed with an allowed group, e.g. "contact.phone", are exposed.
     */
    public function index(): JsonResponse
    {
        $prefixes = array_map(fn (string $group): string => $group.'.', config('marvel.public_setting_groups'));

        $settings = array_filter(
            Setting::allCached(),
            fn (string $key): bool => Str::startsWith($key, $prefixes),
            ARRAY_FILTER_USE_KEY,
        );

        return response()->json(['data' => (object) $settings]);
    }
}
