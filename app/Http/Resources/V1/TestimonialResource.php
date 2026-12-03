<?php

namespace App\Http\Resources\V1;

use App\Models\Testimonial;
use App\Support\Media;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Testimonial
 */
class TestimonialResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'author_name' => $this->author_name,
            'author_title' => $this->author_title,
            'company' => $this->company,
            'avatar_url' => Media::url($this->avatar),
            'quote' => $this->quote,
            'rating' => $this->rating,
        ];
    }
}
