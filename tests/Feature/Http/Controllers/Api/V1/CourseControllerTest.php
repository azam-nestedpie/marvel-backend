<?php

namespace Tests\Feature\Http\Controllers\Api\V1;

use App\Enums\BatchStatus;
use App\Enums\CourseLevel;
use App\Models\Course;
use App\Models\CourseBatch;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\Concerns\AuthenticatesApiRequests;
use Tests\TestCase;

class CourseControllerTest extends TestCase
{
    use AuthenticatesApiRequests, LazilyRefreshDatabase;

    public function test_index_filters_published_courses_by_level(): void
    {
        $beginner = Course::factory()->create(['level' => CourseLevel::Beginner]);
        Course::factory()->create(['level' => CourseLevel::Advanced]);
        Course::factory()->unpublished()->create(['level' => CourseLevel::Beginner]);

        $this->getJson(route('api.v1.courses.index', ['level' => 'beginner']))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.slug', $beginner->slug)
            ->assertJsonPath('data.0.level_label', 'Beginner');
    }

    public function test_show_lists_only_batches_still_accepting_registrations(): void
    {
        $this->freezeTime();
        $course = Course::factory()->create();
        $later = CourseBatch::factory()->for($course)->create(['starts_on' => now()->addMonth(), 'status' => BatchStatus::Upcoming]);
        $sooner = CourseBatch::factory()->for($course)->create(['starts_on' => now()->addWeek(), 'status' => BatchStatus::Open]);
        CourseBatch::factory()->for($course)->create(['starts_on' => now()->addWeek(), 'status' => BatchStatus::Full]);
        CourseBatch::factory()->for($course)->completed()->create();

        $this->getJson(route('api.v1.courses.show', $course))
            ->assertOk()
            ->assertJsonCount(2, 'data.upcoming_batches')
            ->assertJsonPath('data.upcoming_batches.0.id', $sooner->id)
            ->assertJsonPath('data.upcoming_batches.1.id', $later->id);
    }

    public function test_show_returns_404_for_unpublished_course(): void
    {
        $course = Course::factory()->unpublished()->create();

        $this->getJson(route('api.v1.courses.show', $course))->assertNotFound();
    }
}
