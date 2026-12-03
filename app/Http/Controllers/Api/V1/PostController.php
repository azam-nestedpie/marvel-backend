<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\V1\PostResource;
use App\Models\Post;
use App\Support\ContentCache;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PostController extends ApiController
{
    /**
     * Paginated blog. Filters: ?category={slug}&tag={slug}&featured=1&q={search}
     */
    public function index(Request $request): JsonResponse
    {
        $request->validate(['q' => ['nullable', 'string', 'max:100']]);

        $key = ContentCache::key('posts.index', $this->listingParameters($request, ['category', 'tag', 'featured', 'q'], paginated: true));

        return ContentCache::response($key, fn () => PostResource::collection(
            Post::query()
                ->published()
                ->when($request->filled('category'), fn ($query) => $query->whereHas(
                    'category',
                    fn ($category) => $category->where('slug', $request->string('category')->value()),
                ))
                ->when($request->filled('tag'), fn ($query) => $query->whereHas(
                    'tags',
                    fn ($tag) => $tag->where('slug', $request->string('tag')->value()),
                ))
                ->when($request->boolean('featured'), fn ($query) => $query->where('is_featured', true))
                ->when($request->filled('q'), fn ($query) => $query->where(
                    fn ($search) => $search
                        ->where('title', 'like', '%'.$request->string('q')->value().'%')
                        ->orWhere('excerpt', 'like', '%'.$request->string('q')->value().'%'),
                ))
                ->latest('published_at')
                ->select(['id', 'author_id', 'post_category_id', 'title', 'slug', 'excerpt', 'cover_image', 'published_at', 'reading_minutes', 'is_featured', 'meta_title', 'meta_description'])
                ->with(['author:id,name', 'category:id,name,slug', 'tags:id,name,slug'])
                ->paginate($this->perPage($request))
                ->withQueryString(),
        ));
    }

    public function show(Post $post): JsonResponse
    {
        abort_unless($post->isLive(), 404);

        return ContentCache::response("posts.show:{$post->id}", fn () => PostResource::make(
            $post->load(['author:id,name', 'category:id,name,slug', 'tags:id,name,slug']),
        ));
    }
}
