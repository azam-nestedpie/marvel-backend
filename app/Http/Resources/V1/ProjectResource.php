<?php

namespace App\Http\Resources\V1;

use App\Models\Project;
use App\Support\Media;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Project
 */
class ProjectResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'slug' => $this->slug,
            'client_name' => $this->client_name,
            'industry' => $this->industry,
            'summary' => $this->summary,
            'body' => $this->whenHas('body'),
            'cover_image_url' => Media::url($this->cover_image),
            'gallery_urls' => $this->whenHas('gallery', fn () => Media::urls($this->gallery)),
            'technologies' => $this->technologies ?? [],
            'project_url' => $this->project_url,
            'completed_on' => $this->completed_on?->toDateString(),
            'is_featured' => $this->is_featured,
            'seo' => SeoData::from($this->resource, $this->title, $this->summary),
            'department' => DepartmentResource::make($this->whenLoaded('department')),
            'services' => ServiceResource::collection($this->whenLoaded('services')),
            'testimonials' => TestimonialResource::collection($this->whenLoaded('testimonials')),
        ];
    }
}
