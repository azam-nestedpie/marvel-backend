<?php

namespace Tests\Feature\Http\Controllers\Api\V1;

use App\Models\Project;
use App\Models\Service;
use App\Models\Testimonial;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\Concerns\AuthenticatesApiRequests;
use Tests\TestCase;

class ProjectControllerTest extends TestCase
{
    use AuthenticatesApiRequests, LazilyRefreshDatabase;

    public function test_index_paginates_published_projects_only(): void
    {
        Project::factory()->count(3)->create();
        Project::factory()->unpublished()->create();

        $this->getJson(route('api.v1.projects.index', ['per_page' => 2]))
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.total', 3)
            ->assertJsonPath('meta.per_page', 2)
            ->assertJsonMissingPath('data.0.body');
    }

    public function test_index_caps_page_size_at_configured_maximum(): void
    {
        $this->getJson(route('api.v1.projects.index', ['per_page' => 1000]))
            ->assertOk()
            ->assertJsonPath('meta.per_page', config('marvel.pagination.max_per_page'));
    }

    public function test_index_filters_by_service_slug_and_featured_flag(): void
    {
        $service = Service::factory()->create();
        $match = Project::factory()->featured()->create();
        $match->services()->attach($service);
        Project::factory()->featured()->create();
        Project::factory()->create()->services()->attach($service);

        $this->getJson(route('api.v1.projects.index', ['service' => $service->slug, 'featured' => 1]))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.slug', $match->slug);
    }

    public function test_show_returns_project_with_services_and_published_testimonials(): void
    {
        $project = Project::factory()->create();
        $project->services()->attach(Service::factory()->create());
        Testimonial::factory()->for($project)->create();
        Testimonial::factory()->for($project)->create(['is_published' => false]);

        $this->getJson(route('api.v1.projects.show', $project))
            ->assertOk()
            ->assertJsonPath('data.body', $project->body)
            ->assertJsonCount(1, 'data.services')
            ->assertJsonCount(1, 'data.testimonials');
    }

    public function test_show_returns_404_for_unpublished_project(): void
    {
        $project = Project::factory()->unpublished()->create();

        $this->getJson(route('api.v1.projects.show', $project))->assertNotFound();
    }
}
