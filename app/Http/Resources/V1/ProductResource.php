<?php

namespace App\Http\Resources\V1;

use App\Models\Product;
use App\Support\Media;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Product
 */
class ProductResource extends JsonResource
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
            'features' => $this->features ?? [],
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'logo_url' => Media::url($this->logo),
            'cover_image_url' => Media::url($this->cover_image),
            'product_url' => $this->product_url,
            'launch_date' => $this->launch_date?->toDateString(),
            'is_featured' => $this->is_featured,
            'seo' => SeoData::from($this->resource, $this->name, $this->summary),
        ];
    }
}
