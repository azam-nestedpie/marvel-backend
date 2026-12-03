<?php

namespace Tests\Feature\Http\Middleware;

use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Str;
use Tests\Concerns\AuthenticatesApiRequests;
use Tests\TestCase;

class AssignRequestIdTest extends TestCase
{
    use AuthenticatesApiRequests, LazilyRefreshDatabase;

    public function test_response_carries_a_generated_request_id(): void
    {
        $response = $this->getJson(route('api.v1.faqs.index'));

        $this->assertTrue(Str::isUuid($response->headers->get('X-Request-Id')));
    }

    public function test_well_formed_upstream_request_id_is_reused(): void
    {
        $this->getJson(route('api.v1.faqs.index'), ['X-Request-Id' => 'lb-1234abcd'])
            ->assertHeader('X-Request-Id', 'lb-1234abcd');
    }

    public function test_malformed_upstream_request_id_is_replaced(): void
    {
        $response = $this->getJson(route('api.v1.faqs.index'), ['X-Request-Id' => "bad id\n<script>"]);

        $this->assertTrue(Str::isUuid($response->headers->get('X-Request-Id')));
    }

    public function test_error_responses_also_carry_the_request_id(): void
    {
        $response = $this->getJson('/api/v1/departments/missing');

        $response->assertNotFound();
        $this->assertTrue(Str::isUuid($response->headers->get('X-Request-Id')));
    }
}
