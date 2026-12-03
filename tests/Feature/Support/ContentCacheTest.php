<?php

namespace Tests\Feature\Support;

use App\Models\Department;
use App\Support\ContentCache;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\AuthenticatesApiRequests;
use Tests\TestCase;

class ContentCacheTest extends TestCase
{
    use AuthenticatesApiRequests, LazilyRefreshDatabase;

    public function test_public_listing_is_served_from_cache_on_repeat_requests(): void
    {
        $department = Department::factory()->create(['name' => 'Original Name']);
        $this->getJson(route('api.v1.departments.index'))->assertJsonPath('data.0.name', 'Original Name');

        // A raw query fires no model events, so the cache is not invalidated.
        DB::table('departments')->where('id', $department->id)->update(['name' => 'Changed Silently']);

        $this->getJson(route('api.v1.departments.index'))->assertJsonPath('data.0.name', 'Original Name');
    }

    public function test_saving_a_content_model_invalidates_the_cache(): void
    {
        $department = Department::factory()->create(['name' => 'Original Name']);
        $this->getJson(route('api.v1.departments.index'))->assertJsonPath('data.0.name', 'Original Name');

        $department->update(['name' => 'Updated Name']);

        $this->getJson(route('api.v1.departments.index'))->assertJsonPath('data.0.name', 'Updated Name');
    }

    public function test_deleting_a_content_model_invalidates_the_cache(): void
    {
        $department = Department::factory()->create();
        $this->getJson(route('api.v1.departments.index'))->assertJsonCount(1, 'data');

        $department->delete();

        $this->getJson(route('api.v1.departments.index'))->assertJsonCount(0, 'data');
    }

    public function test_flush_moves_to_a_new_cache_version(): void
    {
        $before = ContentCache::versionedKey('departments.index');

        ContentCache::flush();

        $this->assertNotSame($before, ContentCache::versionedKey('departments.index'));
    }

    public function test_cache_is_bypassed_when_disabled(): void
    {
        config(['marvel.content_cache.enabled' => false]);
        $calls = 0;

        ContentCache::remember('key', function () use (&$calls) {
            return ++$calls;
        });
        ContentCache::remember('key', function () use (&$calls) {
            return ++$calls;
        });

        $this->assertSame(2, $calls);
    }

    public function test_key_ignores_parameter_order_and_empty_values(): void
    {
        $this->assertSame(
            ContentCache::key('projects.index', ['page' => 2, 'featured' => '1']),
            ContentCache::key('projects.index', ['featured' => '1', 'page' => 2, 'service' => '']),
        );
        $this->assertSame('projects.index', ContentCache::key('projects.index', ['service' => null]));
        $this->assertNotSame(
            ContentCache::key('projects.index', ['page' => 1]),
            ContentCache::key('projects.index', ['page' => 2]),
        );
    }
}
