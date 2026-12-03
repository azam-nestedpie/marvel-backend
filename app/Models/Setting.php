<?php

namespace App\Models;

use Database\Factories\SettingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * Admin-editable site settings. All settings are loaded with one query and cached;
 * the cache is cleared whenever a setting changes.
 *
 * type: string | text | boolean | integer | json
 */
#[Fillable(['group', 'key', 'value', 'type'])]
class Setting extends Model
{
    /** @use HasFactory<SettingFactory> */
    use HasFactory;

    public const CACHE_KEY = 'site_settings';

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget(self::CACHE_KEY));
        static::deleted(fn () => Cache::forget(self::CACHE_KEY));
    }

    /**
     * Read a setting by key, e.g. Setting::getValue('contact.phone').
     */
    public static function getValue(string $key, mixed $default = null): mixed
    {
        return self::allCached()[$key] ?? $default;
    }

    /**
     * Create or update a setting, e.g. Setting::setValue('contact.phone', '+234...').
     */
    public static function setValue(string $key, mixed $value, string $type = 'string', string $group = 'general'): self
    {
        return self::updateOrCreate(
            ['key' => $key],
            [
                'value' => is_array($value) ? json_encode($value) : (is_bool($value) ? (int) $value : $value),
                'type' => is_array($value) ? 'json' : $type,
                'group' => $group,
            ],
        );
    }

    /**
     * @return array<string, mixed>
     */
    public static function allCached(): array
    {
        return Cache::rememberForever(self::CACHE_KEY, fn (): array => self::query()
            ->get(['key', 'value', 'type'])
            ->mapWithKeys(fn (Setting $setting): array => [$setting->key => $setting->typedValue()])
            ->all());
    }

    public function typedValue(): mixed
    {
        return match ($this->type) {
            'boolean' => (bool) $this->value,
            'integer' => (int) $this->value,
            'json' => json_decode((string) $this->value, true),
            default => $this->value,
        };
    }
}
