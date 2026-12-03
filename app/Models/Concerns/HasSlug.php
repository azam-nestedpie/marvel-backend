<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

/**
 * Fills the `slug` column from a source column when it is left blank,
 * appending -2, -3, ... until the slug is unique (soft-deleted rows included).
 *
 * @mixin Model
 */
trait HasSlug
{
    protected static function bootHasSlug(): void
    {
        static::saving(function (Model $model): void {
            if (blank($model->slug)) {
                $model->slug = $model->generateUniqueSlug();
            }
        });
    }

    /**
     * The column the slug is generated from.
     */
    protected function slugSourceColumn(): string
    {
        return 'name';
    }

    public function generateUniqueSlug(): string
    {
        $base = Str::limit(Str::slug((string) $this->{$this->slugSourceColumn()}), 180, '') ?: Str::lower(Str::random(8));
        $slug = $base;
        $suffix = 2;

        while ($this->slugExists($slug)) {
            $slug = "{$base}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }

    protected function slugExists(string $slug): bool
    {
        return static::query()
            ->when(in_array(SoftDeletes::class, class_uses_recursive(static::class), true), fn ($query) => $query->withTrashed())
            ->when($this->exists, fn ($query) => $query->whereKeyNot($this->getKey()))
            ->where('slug', $slug)
            ->exists();
    }
}
