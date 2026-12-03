<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\V1\FaqResource;
use App\Models\Faq;
use App\Support\ContentCache;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FaqController extends ApiController
{
    /**
     * Filters: ?group={group}&department={slug}
     */
    public function index(Request $request): JsonResponse
    {
        $key = ContentCache::key('faqs.index', $this->listingParameters($request, ['group', 'department']));

        return ContentCache::response($key, fn () => FaqResource::collection(
            Faq::query()
                ->published()
                ->when($request->filled('group'), fn ($query) => $query->where('group', $request->string('group')->value()))
                ->when($request->filled('department'), fn ($query) => $query->whereHas(
                    'department',
                    fn ($department) => $department->where('slug', $request->string('department')->value()),
                ))
                ->ordered()
                ->get(),
        ));
    }
}
