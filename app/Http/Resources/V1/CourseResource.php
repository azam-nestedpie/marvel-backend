<?php

namespace App\Http\Resources\V1;

use App\Models\Course;
use App\Support\Media;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Course
 */
class CourseResource extends JsonResource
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
            'category' => $this->category,
            'summary' => $this->summary,
            'description' => $this->whenHas('description'),
            'curriculum' => $this->whenHas('curriculum', fn () => $this->curriculum ?? []),
            'requirements' => $this->whenHas('requirements', fn () => $this->requirements ?? []),
            'level' => $this->level->value,
            'level_label' => $this->level->label(),
            'delivery_mode' => $this->delivery_mode->value,
            'delivery_mode_label' => $this->delivery_mode->label(),
            'duration' => $this->duration,
            'fee' => $this->fee,
            'currency' => $this->currency,
            'cover_image_url' => Media::url($this->cover_image),
            'is_featured' => $this->is_featured,
            'seo' => SeoData::from($this->resource, $this->title, $this->summary),
            'upcoming_batches' => CourseBatchResource::collection($this->whenLoaded('batches')),
        ];
    }
}
