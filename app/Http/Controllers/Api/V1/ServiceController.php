<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\V1\ServiceResource;
use App\Models\Service;
use App\Support\ContentCache;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ServiceController extends ApiController
{
    /**
     * Filters: ?department={slug}&featured=1
     */
    public function index(Request $request): JsonResponse
    {
        $key = ContentCache::key('services.index', $this->listingParameters($request, ['department', 'featured']));

        return ContentCache::response($key, fn () => ServiceResource::collection(
            Service::query()
                ->active()
                ->whereHas('department', fn ($query) => $query->active())
                ->when($request->filled('department'), fn ($query) => $query->whereHas(
                    'department',
                    fn ($department) => $department->where('slug', $request->string('department')->value()),
                ))
                ->when($request->boolean('featured'), fn ($query) => $query->featured())
                ->ordered()
                ->select(['id', 'department_id', 'name', 'slug', 'summary', 'features', 'icon', 'image', 'starting_price', 'is_featured', 'meta_title', 'meta_description'])
                ->with('department:id,name,slug,tagline,summary,icon,image')
                ->get(),
        ));
    }

    public function show(Service $service): JsonResponse
    {
        abort_unless($service->is_active, 404);

        return ContentCache::response("services.show:{$service->id}", function () use ($service) {
            $service->load([
                'department',
                'projects' => fn ($query) => $query->published()->ordered()->limit(6)
                    ->select(['projects.id', 'department_id', 'title', 'slug', 'client_name', 'industry', 'summary', 'cover_image', 'technologies', 'project_url', 'completed_on', 'is_featured']),
            ]);

            abort_unless($service->department?->is_active, 404);

            return ServiceResource::make($service);
        });
    }
}
