<?php

namespace App\Models;

use App\Enums\PostStatus;
use App\Models\Concerns\FlushesContentCache;
use App\Models\Concerns\HasSlug;
use Database\Factories\PostFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\RouteKey;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A blog / technology insights article.
 */
#[Fillable([
    'author_id', 'post_category_id', 'title', 'slug', 'excerpt', 'body', 'cover_image', 'status',
    'published_at', 'reading_minutes', 'is_featured', 'meta_title', 'meta_description',
])]
#[RouteKey('slug')]
class Post extends Model
{
    /** @use HasFactory<PostFactory> */
    use FlushesContentCache, HasFactory, HasSlug, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => PostStatus::class,
            'published_at' => 'datetime',
            'reading_minutes' => 'integer',
            'views' => 'integer',
            'is_featured' => 'boolean',
        ];
    }

    protected function slugSourceColumn(): string
    {
        return 'title';
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    /**
     * @return BelongsTo<PostCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(PostCategory::class, 'post_category_id');
    }

    /**
     * @return BelongsToMany<Tag, $this>
     */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class);
    }

    /**
     * Whether this post is visible on the public site (mirrors the published scope).
     */
    public function isLive(): bool
    {
        return in_array($this->status, [PostStatus::Published, PostStatus::Scheduled], true)
            && $this->published_at !== null
            && $this->published_at->isPast();
    }

    /**
     * Posts that are live on the public site (scheduled posts appear once their time has passed).
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function published(Builder $query): void
    {
        $query->whereIn('status', [PostStatus::Published, PostStatus::Scheduled])
            ->where('published_at', '<=', now());
    }
}
