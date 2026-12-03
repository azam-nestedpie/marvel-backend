<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\V1\ProductResource;
use App\Models\Product;
use App\Support\ContentCache;
use Illuminate\Http\JsonResponse;

class ProductController extends ApiController
{
    public function index(): JsonResponse
    {
        return ContentCache::response('products.index', fn () => ProductResource::collection(
            Product::query()
                ->published()
                ->ordered()
                ->select(['id', 'name', 'slug', 'tagline', 'summary', 'features', 'status', 'logo', 'cover_image', 'product_url', 'launch_date', 'is_featured', 'meta_title', 'meta_description'])
                ->get(),
        ));
    }

    public function show(Product $product): JsonResponse
    {
        abort_unless($product->is_published, 404);

        return ContentCache::response("products.show:{$product->id}", fn () => ProductResource::make($product));
    }
}
