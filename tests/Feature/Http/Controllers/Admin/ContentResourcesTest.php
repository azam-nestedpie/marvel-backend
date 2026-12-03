<?php

namespace Tests\Feature\Http\Controllers\Admin;

use App\Enums\PostStatus;
use App\Models\Course;
use App\Models\Department;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\Project;
use App\Models\Service;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ContentResourcesTest extends TestCase
{
    use LazilyRefreshDatabase;

    private User $editor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->editor = User::factory()->create();
        $this->actingAs($this->editor);
    }

    /**
     * Each content endpoint with a minimal valid payload.
     *
     * @return array<string, array{string, string}>
     */
    public static function contentEndpoints(): array
    {
        return [
            'services' => ['services', 'service'],
            'projects' => ['projects', 'project'],
            'products' => ['products', 'product'],
            'courses' => ['courses', 'course'],
            'course batches' => ['course-batches', 'batch'],
            'posts' => ['posts', 'post'],
            'post categories' => ['post-categories', 'category'],
            'faqs' => ['faqs', 'faq'],
            'testimonials' => ['testimonials', 'testimonial'],
            'team members' => ['team-members', 'member'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(string $kind): array
    {
        return match ($kind) {
            'service' => ['department_id' => Department::factory()->create()->id, 'name' => 'Chatbots', 'features' => ['24/7 answers']],
            'project' => ['title' => 'School portal'],
            'product' => ['name' => 'Marvel POS', 'status' => 'beta'],
            'course' => ['title' => 'Excel Mastery', 'level' => 'beginner', 'delivery_mode' => 'online', 'fee' => 50, 'currency' => 'usd'],
            'batch' => ['course_id' => Course::factory()->create()->id, 'name' => 'March cohort', 'starts_on' => '2027-03-01', 'status' => 'open'],
            'post' => ['title' => 'Why AI matters', 'body' => '<p>Hello</p>', 'status' => 'draft'],
            'category' => ['name' => 'Tutorials'],
            'faq' => ['group' => 'general', 'question' => 'Do you build apps?', 'answer' => 'Yes.'],
            'testimonial' => ['author_name' => 'Ada', 'quote' => 'Brilliant team.', 'rating' => 5],
            'member' => ['name' => 'Chidi', 'position' => 'Project Lead', 'social_links' => ['linkedin' => 'https://linkedin.com/in/chidi']],
        };
    }

    #[DataProvider('contentEndpoints')]
    public function test_endpoint_lists_and_creates_records(string $uri, string $kind): void
    {
        $this->getJson("/admin/api/{$uri}")->assertOk()->assertJsonStructure(['data', 'meta']);

        $id = $this->postJson("/admin/api/{$uri}", $this->payload($kind))->assertCreated()->json('data.id');

        $this->getJson("/admin/api/{$uri}/{$id}")->assertOk()->assertJsonPath('data.id', $id);
    }

    public function test_project_services_are_synced_from_service_ids(): void
    {
        $project = Project::factory()->create();
        [$keep, $add] = Service::factory()->count(2)->create();
        $project->services()->attach([$keep->id, Service::factory()->create()->id]);

        $this->putJson(route('admin.api.projects.update', $project->id), ['title' => $project->title, 'service_ids' => [$keep->id, $add->id]])
            ->assertOk()
            ->assertJsonCount(2, 'data.services');

        $this->assertEqualsCanonicalizing([$keep->id, $add->id], $project->services()->pluck('services.id')->all());
    }

    public function test_post_gets_author_publish_time_reading_time_and_tags(): void
    {
        $this->freezeSecond();
        Tag::factory()->create(['name' => 'AI', 'slug' => 'ai']);
        $category = PostCategory::factory()->create();

        $response = $this->postJson(route('admin.api.posts.store'), [
            'title' => 'Automation for small businesses',
            'body' => '<p>'.str_repeat('word ', 450).'</p>',
            'status' => PostStatus::Published->value,
            'post_category_id' => $category->id,
            'tags' => ['ai', 'Automation', ' automation '],
        ])->assertCreated();

        $post = Post::findOrFail($response->json('data.id'));
        $this->assertSame($this->editor->id, $post->author_id);
        $this->assertTrue($post->published_at->equalTo(now()));
        $this->assertSame(3, $post->reading_minutes);
        $this->assertEqualsCanonicalizing(['AI', 'Automation'], $post->tags()->pluck('name')->all());
        $this->assertSame(2, Tag::count());
    }

    public function test_scheduled_post_requires_a_publish_date(): void
    {
        $this->postJson(route('admin.api.posts.store'), ['title' => 'Later', 'body' => 'Soon', 'status' => 'scheduled'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['published_at']);
    }

    public function test_course_currency_is_normalised_to_upper_case(): void
    {
        $id = $this->postJson(route('admin.api.courses.store'), $this->payload('course'))->assertCreated()->json('data.id');

        $this->assertSame('USD', Course::find($id)->currency);
    }

    public function test_batch_end_date_cannot_precede_start(): void
    {
        $this->postJson(route('admin.api.course-batches.store'), [...$this->payload('batch'), 'ends_on' => '2027-02-01'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['ends_on']);
    }

    public function test_media_paths_cannot_traverse_directories(): void
    {
        $this->postJson(route('admin.api.departments.store'), ['name' => 'X', 'image' => '../../.env'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['image']);
    }
}
