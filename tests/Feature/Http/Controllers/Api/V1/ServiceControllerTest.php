<?php

namespace Tests\Feature\Http\Controllers\Api\V1;

use App\Models\Department;
use App\Models\Project;
use App\Models\Service;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\Concerns\AuthenticatesApiRequests;
use Tests\TestCase;

class ServiceControllerTest extends TestCase
{
    use AuthenticatesApiRequests, LazilyRefreshDatabase;

    public function test_index_filters_services_by_department_slug(): void
    {
        $department = Department::factory()->create();
        $service = Service::factory()->for($department)->create();
        Service::factory()->create();

        $this->getJson(route('api.v1.services.index', ['department' => $department->slug]))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.slug', $service->slug)
            ->assertJsonPath('data.0.department.slug', $department->slug);
    }

    public function test_index_returns_only_featured_services_when_requested(): void
    {
        $featured = Service::factory()->featured()->create();
        Service::factory()->create(['is_featured' => false]);

        $this->getJson(route('api.v1.services.index', ['featured' => 1]))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.slug', $featured->slug);
    }

    public function test_index_hides_services_of_inactive_departments(): void
    {
        Service::factory()->for(Department::factory()->inactive())->create();

        $this->getJson(route('api.v1.services.index'))->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_show_returns_service_with_department_and_published_projects(): void
    {
        $service = Service::factory()->create();
        $project = Project::factory()->create();
        $hidden = Project::factory()->unpublished()->create();
        $service->projects()->attach([$project->id, $hidden->id]);

        $this->getJson(route('api.v1.services.show', $service))
            ->assertOk()
            ->assertJsonPath('data.department.slug', $service->department->slug)
            ->assertJsonCount(1, 'data.projects')
            ->assertJsonPath('data.projects.0.slug', $project->slug);
    }

    public function test_show_returns_404_for_inactive_service(): void
    {
        $service = Service::factory()->inactive()->create();

        $this->getJson(route('api.v1.services.show', $service))->assertNotFound();
    }

    public function test_show_returns_404_when_department_is_inactive(): void
    {
        $service = Service::factory()->for(Department::factory()->inactive())->create();

        $this->getJson(route('api.v1.services.show', $service))->assertNotFound();
    }
}
