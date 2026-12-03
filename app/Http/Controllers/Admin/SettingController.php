<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Support\ActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

/**
 * Site settings, limited to the keys declared in config('marvel.settings_schema').
 */
class SettingController extends Controller
{
    public function index(): JsonResponse
    {
        $values = Setting::allCached();

        $settings = collect(config('marvel.settings_schema'))
            ->map(fn (array $definition, string $key): array => [
                'key' => $key,
                'group' => Str::before($key, '.'),
                'label' => $definition['label'],
                'type' => $definition['type'],
                'value' => $values[$key] ?? null,
            ])
            ->values();

        return response()->json(['data' => $settings]);
    }

    public function update(Request $request): JsonResponse
    {
        $schema = config('marvel.settings_schema');

        $rules = ['settings' => ['required', 'array']];
        foreach ($schema as $key => $definition) {
            $rules['settings.'.$key] = match ($definition['type']) {
                'email' => ['nullable', 'email:rfc', 'max:255'],
                'url' => ['nullable', 'url:http,https', 'max:255'],
                'text' => ['nullable', 'string', 'max:2000'],
                default => ['nullable', 'string', 'max:255'],
            };
        }

        // Input is nested ({"contact": {"email": ...}}); flatten back to "contact.email" keys.
        $submitted = Arr::dot($request->validate($rules)['settings']);

        $changed = [];
        foreach (array_intersect_key($submitted, $schema) as $key => $value) {
            Setting::setValue($key, $value, 'string', Str::before($key, '.'));
            $changed[] = $key;
        }

        ActivityLogger::log('settings.updated', 'Updated site settings.', properties: ['keys' => $changed]);

        return $this->index();
    }
}
