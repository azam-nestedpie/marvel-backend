<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\V1\CourseResource;
use App\Models\Course;
use App\Support\ContentCache;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CourseController extends ApiController
{
    /**
     * Digital Academy catalogue. Filters: ?category=&level=&delivery_mode=
     */
    public function index(Request $request): JsonResponse
    {
        $key = ContentCache::key('courses.index', $this->listingParameters($request, ['category', 'level', 'delivery_mode']));

        return ContentCache::response($key, fn () => CourseResource::collection(
            Course::query()
                ->published()
                ->when($request->filled('category'), fn ($query) => $query->where('category', $request->string('category')->value()))
                ->when($request->filled('level'), fn ($query) => $query->where('level', $request->string('level')->value()))
                ->when($request->filled('delivery_mode'), fn ($query) => $query->where('delivery_mode', $request->string('delivery_mode')->value()))
                ->ordered()
                ->select(['id', 'title', 'slug', 'category', 'summary', 'level', 'delivery_mode', 'duration', 'fee', 'currency', 'cover_image', 'is_featured', 'meta_title', 'meta_description'])
                ->get(),
        ));
    }

    public function show(Course $course): JsonResponse
    {
        abort_unless($course->is_published, 404);

        return ContentCache::response("courses.show:{$course->id}", fn () => CourseResource::make(
            $course->load(['batches' => fn ($query) => $query->acceptingRegistrations()->orderBy('starts_on')]),
        ));
    }
}
