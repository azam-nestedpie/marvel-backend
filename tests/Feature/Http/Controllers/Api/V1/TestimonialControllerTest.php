<?php

namespace Tests\Feature\Http\Controllers\Api\V1;

use App\Models\Testimonial;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\Concerns\AuthenticatesApiRequests;
use Tests\TestCase;

class TestimonialControllerTest extends TestCase
{
    use AuthenticatesApiRequests, LazilyRefreshDatabase;

    public function test_index_returns_published_testimonials_only(): void
    {
        $published = Testimonial::factory()->create();
        Testimonial::factory()->create(['is_published' => false]);

        $this->getJson(route('api.v1.testimonials.index'))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $published->id);
    }
}
