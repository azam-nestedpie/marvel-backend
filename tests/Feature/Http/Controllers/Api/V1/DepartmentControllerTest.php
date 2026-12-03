<?php

namespace Tests\Feature\Http\Controllers\Api\V1;

use App\Models\Department;
use App\Models\Faq;
use App\Models\Project;
use App\Models\Service;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\Concerns\AuthenticatesApiRequests;
use Tests\TestCase;

class DepartmentControllerTest extends TestCase
{
    use AuthenticatesApiRequests, LazilyRefreshDatabase;

    public function test_index_returns_active_departments_in_order_with_their_active_services(): void
    {
        $second = Department::factory()->create(['name' => 'Branding', 'sort_order' => 2]);
        $first = Department::factory()->create(['name' => 'AI', 'sort_order' => 1]);
        Department::factory()->inactive()->create();
        $activeService = Service::factory()->for($first)->create();
        Service::factory()->for($first)->inactive()->create();

        $response = $this->getJson(route('api.v1.departments.index'));

        $response->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.slug', $first->slug)
            ->assertJsonPath('data.1.slug', $second->slug)
            ->assertJsonCount(1, 'data.0.services')
            ->assertJsonPath('data.0.services.0.slug', $activeService->slug)
            ->assertJsonMissingPath('data.0.description');
    }

    public function test_show_returns_department_with_services_published_projects_and_faqs(): void
    {
        $department = Department::factory()->create();
        Service::factory()->for($department)->create();
        $published = Project::factory()->for($department)->create();
        Project::factory()->for($department)->unpublished()->create();
        Faq::factory()->for($department)->create();
        Faq::factory()->for($department)->create(['is_published' => false]);

        $response = $this->getJson(route('api.v1.departments.show', $department));

        $response->assertOk()
            ->assertJsonPath('data.slug', $department->slug)
            ->assertJsonPath('data.description', $department->description)
            ->assertJsonCount(1, 'data.services')
            ->assertJsonCount(1, 'data.projects')
            ->assertJsonPath('data.projects.0.slug', $published->slug)
            ->assertJsonCount(1, 'data.faqs');
    }

    public function test_show_falls_back_to_name_and_summary_for_seo(): void
    {
        $department = Department::factory()->create([
            'summary' => 'Smart chatbots and automation for growing businesses.',
            'meta_title' => null,
            'meta_description' => null,
        ]);

        $this->getJson(route('api.v1.departments.show', $department))
            ->assertJsonPath('data.seo.title', $department->name)
            ->assertJsonPath('data.seo.description', 'Smart chatbots and automation for growing businesses.');
    }

    public function test_show_truncates_long_seo_descriptions_for_search_engines(): void
    {
        $department = Department::factory()->create(['meta_description' => null, 'summary' => str_repeat('word ', 100)]);

        $description = $this->getJson(route('api.v1.departments.show', $department))->json('data.seo.description');

        $this->assertLessThanOrEqual(173, mb_strlen($description));
        $this->assertStringEndsWith('...', $description);
    }

    public function test_show_returns_404_for_inactive_department(): void
    {
        $department = Department::factory()->inactive()->create();

        $this->getJson(route('api.v1.departments.show', $department))->assertNotFound();
    }

    public function test_show_returns_404_for_unknown_slug(): void
    {
        $this->getJson(route('api.v1.departments.show', 'does-not-exist'))
            ->assertNotFound()
            ->assertJsonStructure(['message']);
    }

    public function test_responses_are_cacheable_by_the_client_but_not_by_shared_caches(): void
    {
        $response = $this->getJson(route('api.v1.departments.index'));

        $response->assertOk()->assertHeader('ETag');
        $this->assertStringContainsString('private', $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('max-age='.config('marvel.http_cache_max_age'), $response->headers->get('Cache-Control'));
    }
}
