<?php

namespace App\Http\Resources\V1;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Builds the SEO block shared by every public content resource,
 * falling back to the title/summary when the admin left meta fields empty.
 */
class SeoData
{
    /**
     * @return array{title: string, description: string|null}
     */
    public static function from(Model $model, string $fallbackTitle, ?string $fallbackDescription = null): array
    {
        $description = $model->getAttribute('meta_description') ?: $fallbackDescription;

        return [
            'title' => $model->getAttribute('meta_title') ?: Str::limit($fallbackTitle, 70, ''),
            'description' => $description ? Str::limit(strip_tags($description), 170) : null,
        ];
    }
}
