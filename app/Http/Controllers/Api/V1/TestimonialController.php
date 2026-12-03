<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\V1\TestimonialResource;
use App\Models\Testimonial;
use App\Support\ContentCache;
use Illuminate\Http\JsonResponse;

class TestimonialController extends ApiController
{
    public function index(): JsonResponse
    {
        return ContentCache::response('testimonials.index', fn () => TestimonialResource::collection(
            Testimonial::query()
                ->published()
                ->orderBy('sort_order')
                ->latest()
                ->get(),
        ));
    }
}
