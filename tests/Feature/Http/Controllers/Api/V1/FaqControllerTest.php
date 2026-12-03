<?php

namespace Tests\Feature\Http\Controllers\Api\V1;

use App\Models\Department;
use App\Models\Faq;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\Concerns\AuthenticatesApiRequests;
use Tests\TestCase;

class FaqControllerTest extends TestCase
{
    use AuthenticatesApiRequests, LazilyRefreshDatabase;

    public function test_index_returns_published_faqs_filtered_by_group(): void
    {
        $academy = Faq::factory()->create(['group' => 'academy']);
        Faq::factory()->create(['group' => 'payments']);
        Faq::factory()->create(['group' => 'academy', 'is_published' => false]);

        $this->getJson(route('api.v1.faqs.index', ['group' => 'academy']))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $academy->id);
    }

    public function test_index_filters_by_department_slug(): void
    {
        $department = Department::factory()->create();
        $faq = Faq::factory()->for($department)->create();
        Faq::factory()->create();

        $this->getJson(route('api.v1.faqs.index', ['department' => $department->slug]))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $faq->id);
    }
}
