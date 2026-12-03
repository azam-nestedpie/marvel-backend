<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\V1\PostCategoryResource;
use App\Models\PostCategory;
use App\Support\ContentCache;
use Illuminate\Http\JsonResponse;

class PostCategoryController extends ApiController
{
    public function index(): JsonResponse
    {
        return ContentCache::response('post-categories.index', fn () => PostCategoryResource::collection(
            PostCategory::query()
                ->withCount(['posts' => fn ($query) => $query->published()])
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(),
        ));
    }
}
