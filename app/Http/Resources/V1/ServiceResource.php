<?php

namespace App\Http\Resources\V1;

use App\Models\Service;
use App\Support\Media;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Service
 */
class ServiceResource extends JsonResource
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
            'summary' => $this->summary,
            'description' => $this->whenHas('description'),
            'features' => $this->features ?? [],
            'icon' => $this->icon,
            'image_url' => Media::url($this->image),
            'starting_price' => $this->starting_price,
            'is_featured' => $this->is_featured,
            'seo' => SeoData::from($this->resource, $this->name, $this->summary),
            'department' => DepartmentResource::make($this->whenLoaded('department')),
            'projects' => ProjectResource::collection($this->whenLoaded('projects')),
        ];
    }
}
