<?php

namespace Tests\Feature\Http\Controllers\Api\V1;

use App\Enums\PostStatus;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\Tag;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\Concerns\AuthenticatesApiRequests;
use Tests\TestCase;

class PostControllerTest extends TestCase
{
    use AuthenticatesApiRequests, LazilyRefreshDatabase;

    public function test_index_returns_live_posts_newest_first_and_hides_drafts_and_future_posts(): void
    {
        $older = Post::factory()->create(['published_at' => now()->subWeek()]);
        $newer = Post::factory()->create(['published_at' => now()->subDay()]);
        Post::factory()->draft()->create();
        Post::factory()->scheduled()->create();

        $this->getJson(route('api.v1.posts.index'))
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.slug', $newer->slug)
            ->assertJsonPath('data.1.slug', $older->slug)
            ->assertJsonMissingPath('data.0.body');
    }

    public function test_index_filters_by_category_and_tag(): void
    {
        $category = PostCategory::factory()->create();
        $tag = Tag::factory()->create();
        $match = Post::factory()->for($category, 'category')->hasAttached($tag)->create();
        Post::factory()->for($category, 'category')->create();
        Post::factory()->hasAttached($tag)->create();

        $this->getJson(route('api.v1.posts.index', ['category' => $category->slug, 'tag' => $tag->slug]))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.slug', $match->slug);
    }

    public function test_index_searches_title_and_excerpt(): void
    {
        $byTitle = Post::factory()->create(['title' => 'Chatbots for small business']);
        $byExcerpt = Post::factory()->create(['excerpt' => 'How a chatbot answers customers at night.']);
        Post::factory()->create(['title' => 'Branding basics', 'excerpt' => 'Logos and colours.']);

        $slugs = $this->getJson(route('api.v1.posts.index', ['q' => 'chatbot']))
            ->assertOk()
            ->json('data.*.slug');

        $this->assertEqualsCanonicalizing([$byTitle->slug, $byExcerpt->slug], $slugs);
    }

    public function test_index_returns_422_for_overlong_search_term(): void
    {
        $this->getJson(route('api.v1.posts.index', ['q' => str_repeat('a', 101)]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['q']);
    }

    public function test_show_returns_post_with_author_category_and_tags(): void
    {
        $post = Post::factory()->hasAttached(Tag::factory()->count(2))->create();

        $this->getJson(route('api.v1.posts.show', $post))
            ->assertOk()
            ->assertJsonPath('data.body', $post->body)
            ->assertJsonPath('data.author.name', $post->author->name)
            ->assertJsonPath('data.category.slug', $post->category->slug)
            ->assertJsonCount(2, 'data.tags')
            ->assertJsonMissingPath('data.author.email');
    }

    public function test_show_returns_scheduled_post_once_its_publish_time_has_passed(): void
    {
        $post = Post::factory()->create(['status' => PostStatus::Scheduled, 'published_at' => now()->subMinute()]);

        $this->getJson(route('api.v1.posts.show', $post))->assertOk();
    }

    public function test_show_returns_404_for_draft_post(): void
    {
        $post = Post::factory()->draft()->create();

        $this->getJson(route('api.v1.posts.show', $post))->assertNotFound();
    }

    public function test_show_returns_404_for_post_scheduled_in_the_future(): void
    {
        $post = Post::factory()->scheduled()->create();

        $this->getJson(route('api.v1.posts.show', $post))->assertNotFound();
    }
}
