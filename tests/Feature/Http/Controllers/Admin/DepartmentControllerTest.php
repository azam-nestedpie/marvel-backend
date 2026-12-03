<?php

namespace Tests\Feature\Http\Controllers\Admin;

use App\Models\Department;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

/**
 * Exercises the shared ResourceController behaviour (search, filters, sorting,
 * validation, audit logging) through one concrete resource.
 */
class DepartmentControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    public function test_index_includes_inactive_records_and_service_counts(): void
    {
        $department = Department::factory()->inactive()->create();
        Service::factory()->count(2)->for($department)->create();

        $this->getJson(route('admin.api.departments.index'))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.services_count', 2)
            ->assertJsonPath('data.0.is_active', false)
            ->assertJsonStructure(['meta' => ['total', 'current_page', 'last_page']]);
    }

    public function test_index_searches_filters_and_sorts(): void
    {
        Department::factory()->create(['name' => 'Graphic Design', 'sort_order' => 1]);
        $match = Department::factory()->create(['name' => 'Web Design', 'sort_order' => 2, 'is_active' => true]);
        Department::factory()->inactive()->create(['name' => 'Design Lab']);

        $this->getJson(route('admin.api.departments.index', ['search' => 'design', 'filter' => ['is_active' => 'true'], 'sort' => '-sort_order']))
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $match->id);
    }

    public function test_index_ignores_unknown_sort_and_filter_columns(): void
    {
        Department::factory()->create();

        $this->getJson(route('admin.api.departments.index', ['sort' => 'password', 'filter' => ['deleted_at' => '1']]))
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_store_creates_record_with_generated_slug_and_writes_activity_log(): void
    {
        $id = $this->postJson(route('admin.api.departments.store'), ['name' => 'Cloud Solutions', 'is_active' => true])
            ->assertCreated()
            ->assertJsonPath('data.slug', 'cloud-solutions')
            ->json('data.id');

        $this->assertDatabaseHas('activity_logs', ['event' => 'department.created', 'subject_id' => $id, 'user_id' => auth()->id()]);
    }

    public function test_store_returns_422_with_required_fields(): void
    {
        $this->postJson(route('admin.api.departments.store'), [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name']);
    }

    public function test_store_rejects_a_slug_already_used_by_a_deleted_record(): void
    {
        Department::factory()->create(['slug' => 'taken'])->delete();

        $this->postJson(route('admin.api.departments.store'), ['name' => 'New', 'slug' => 'taken'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['slug']);
    }

    public function test_update_keeps_own_slug_and_returns_fresh_record(): void
    {
        $department = Department::factory()->create(['slug' => 'ai']);

        $this->putJson(route('admin.api.departments.update', $department->id), ['name' => 'AI & Automation', 'slug' => 'ai'])
            ->assertOk()
            ->assertJsonPath('data.name', 'AI & Automation');
    }

    public function test_destroy_soft_deletes(): void
    {
        $department = Department::factory()->create();

        $this->deleteJson(route('admin.api.departments.destroy', $department->id))->assertNoContent();

        $this->assertSoftDeleted($department);
    }

    public function test_show_returns_404_for_missing_record(): void
    {
        $this->getJson(route('admin.api.departments.show', 999))->assertNotFound();
    }
}
