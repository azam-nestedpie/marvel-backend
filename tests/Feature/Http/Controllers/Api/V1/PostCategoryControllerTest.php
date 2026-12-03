<?php

namespace Tests\Feature\Http\Controllers\Api\V1;

use App\Models\Post;
use App\Models\PostCategory;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\Concerns\AuthenticatesApiRequests;
use Tests\TestCase;

class PostCategoryControllerTest extends TestCase
{
    use AuthenticatesApiRequests, LazilyRefreshDatabase;

    public function test_index_counts_only_live_posts_per_category(): void
    {
        $category = PostCategory::factory()->create();
        Post::factory()->count(2)->for($category, 'category')->create();
        Post::factory()->for($category, 'category')->draft()->create();

        $this->getJson(route('api.v1.post-categories.index'))
            ->assertOk()
            ->assertJsonPath('data.0.slug', $category->slug)
            ->assertJsonPath('data.0.posts_count', 2);
    }
}
