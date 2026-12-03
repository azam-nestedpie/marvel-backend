<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ProductStatus;
use App\Models\Product;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * @extends ResourceController<Product>
 */
class ProductController extends ResourceController
{
    protected function model(): string
    {
        return Product::class;
    }

    protected function rules(Request $request, ?Model $model): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'slug' => $this->slugRules('products', $model),
            'tagline' => ['nullable', 'string', 'max:255'],
            'summary' => ['nullable', 'string', 'max:1000'],
            'description' => ['nullable', 'string', 'max:50000'],
            'features' => ['nullable', 'array', 'max:30'],
            'features.*' => ['string', 'max:255'],
            'status' => ['required', Rule::enum(ProductStatus::class)],
            'logo' => $this->mediaRules(),
            'cover_image' => $this->mediaRules(),
            'product_url' => ['nullable', 'url:http,https', 'max:255'],
            'launch_date' => ['nullable', 'date'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'is_featured' => ['boolean'],
            'is_published' => ['boolean'],
            ...$this->seoRules(),
        ];
    }

    protected function filterable(): array
    {
        return ['status', 'is_published'];
    }

    protected function sortable(): array
    {
        return ['id', 'name', 'sort_order', 'launch_date', 'created_at'];
    }

    protected function defaultSort(): string
    {
        return 'sort_order';
    }
}
