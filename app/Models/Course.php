<?php

namespace App\Models;

use App\Enums\CourseLevel;
use App\Enums\DeliveryMode;
use App\Models\Concerns\FlushesContentCache;
use App\Models\Concerns\HasSlug;
use Database\Factories\CourseFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\RouteKey;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A Digital Academy course.
 */
#[Fillable([
    'title', 'slug', 'category', 'summary', 'description', 'curriculum', 'requirements', 'level',
    'delivery_mode', 'duration', 'fee', 'currency', 'cover_image', 'meta_title', 'meta_description',
    'sort_order', 'is_featured', 'is_published',
])]
#[RouteKey('slug')]
class Course extends Model
{
    /** @use HasFactory<CourseFactory> */
    use FlushesContentCache, HasFactory, HasSlug, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'curriculum' => 'array',
            'requirements' => 'array',
            'level' => CourseLevel::class,
            'delivery_mode' => DeliveryMode::class,
            'fee' => 'decimal:2',
            'sort_order' => 'integer',
            'is_featured' => 'boolean',
            'is_published' => 'boolean',
        ];
    }

    protected function slugSourceColumn(): string
    {
        return 'title';
    }

    /**
     * @return HasMany<CourseBatch, $this>
     */
    public function batches(): HasMany
    {
        return $this->hasMany(CourseBatch::class);
    }

    /**
     * @return HasMany<StudentRegistration, $this>
     */
    public function registrations(): HasMany
    {
        return $this->hasMany(StudentRegistration::class);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('is_published', true);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ordered(Builder $query): void
    {
        $query->orderBy('sort_order')->orderBy('title');
    }
}
