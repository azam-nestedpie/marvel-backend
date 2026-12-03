<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\V1\DepartmentResource;
use App\Models\Department;
use App\Support\ContentCache;
use Illuminate\Http\JsonResponse;

class DepartmentController extends ApiController
{
    public function index(): JsonResponse
    {
        return ContentCache::response('departments.index', fn () => DepartmentResource::collection(
            Department::query()
                ->active()
                ->ordered()
                ->select(['id', 'name', 'slug', 'tagline', 'summary', 'icon', 'image', 'meta_title', 'meta_description'])
                ->with(['services' => fn ($query) => $query->active()->ordered()
                    ->select(['id', 'department_id', 'name', 'slug', 'summary', 'icon', 'image', 'starting_price', 'is_featured', 'features'])])
                ->get(),
        ));
    }

    public function show(Department $department): JsonResponse
    {
        abort_unless($department->is_active, 404);

        return ContentCache::response("departments.show:{$department->id}", fn () => DepartmentResource::make(
            $department->load([
                'services' => fn ($query) => $query->active()->ordered(),
                'projects' => fn ($query) => $query->published()->ordered()->limit(6)
                    ->select(['id', 'department_id', 'title', 'slug', 'client_name', 'industry', 'summary', 'cover_image', 'technologies', 'project_url', 'completed_on', 'is_featured']),
                'faqs' => fn ($query) => $query->published()->ordered(),
            ]),
        ));
    }
}
