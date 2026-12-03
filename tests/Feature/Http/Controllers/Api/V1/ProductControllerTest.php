<?php

namespace Tests\Feature\Http\Controllers\Api\V1;

use App\Enums\ProductStatus;
use App\Models\Product;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\Concerns\AuthenticatesApiRequests;
use Tests\TestCase;

class ProductControllerTest extends TestCase
{
    use AuthenticatesApiRequests, LazilyRefreshDatabase;

    public function test_index_returns_published_products_only(): void
    {
        $product = Product::factory()->create();
        Product::factory()->unpublished()->create();

        $this->getJson(route('api.v1.products.index'))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.slug', $product->slug);
    }

    public function test_show_returns_product_with_human_readable_status(): void
    {
        $product = Product::factory()->create(['status' => ProductStatus::InDevelopment]);

        $this->getJson(route('api.v1.products.show', $product))
            ->assertOk()
            ->assertJsonPath('data.status', 'in_development')
            ->assertJsonPath('data.status_label', 'In Development');
    }

    public function test_show_returns_404_for_unpublished_product(): void
    {
        $product = Product::factory()->unpublished()->create();

        $this->getJson(route('api.v1.products.show', $product))->assertNotFound();
    }
}
