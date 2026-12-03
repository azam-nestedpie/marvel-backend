<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\V1\ProjectResource;
use App\Models\Project;
use App\Support\ContentCache;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProjectController extends ApiController
{
    /**
     * Paginated portfolio. Filters: ?department={slug}&service={slug}&featured=1
     */
    public function index(Request $request): JsonResponse
    {
        $key = ContentCache::key('projects.index', $this->listingParameters($request, ['department', 'service', 'featured'], paginated: true));

        return ContentCache::response($key, fn () => ProjectResource::collection(
            Project::query()
                ->published()
                ->when($request->filled('department'), fn ($query) => $query->whereHas(
                    'department',
                    fn ($department) => $department->where('slug', $request->string('department')->value()),
                ))
                ->when($request->filled('service'), fn ($query) => $query->whereHas(
                    'services',
                    fn ($service) => $service->where('slug', $request->string('service')->value()),
                ))
                ->when($request->boolean('featured'), fn ($query) => $query->featured())
                ->ordered()
                ->select(['id', 'department_id', 'title', 'slug', 'client_name', 'industry', 'summary', 'cover_image', 'technologies', 'project_url', 'completed_on', 'is_featured', 'meta_title', 'meta_description'])
                ->with('department:id,name,slug')
                ->paginate($this->perPage($request))
                ->withQueryString(),
        ));
    }

    public function show(Project $project): JsonResponse
    {
        abort_unless($project->is_published, 404);

        return ContentCache::response("projects.show:{$project->id}", fn () => ProjectResource::make(
            $project->load([
                'department:id,name,slug',
                'services' => fn ($query) => $query->active()->select(['services.id', 'name', 'slug', 'summary', 'icon']),
                'testimonials' => fn ($query) => $query->published(),
            ]),
        ));
    }
}
