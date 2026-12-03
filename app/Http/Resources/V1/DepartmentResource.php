<?php

namespace App\Http\Resources\V1;

use App\Models\Department;
use App\Support\Media;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Department
 */
class DepartmentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'tagline' => $this->tagline,
            'summary' => $this->summary,
            'description' => $this->whenHas('description'),
            'icon' => $this->icon,
            'image_url' => Media::url($this->image),
            'seo' => SeoData::from($this->resource, $this->name, $this->summary),
            'services' => ServiceResource::collection($this->whenLoaded('services')),
            'projects' => ProjectResource::collection($this->whenLoaded('projects')),
            'faqs' => FaqResource::collection($this->whenLoaded('faqs')),
        ];
    }
}
