<?php

namespace Tests\Feature\Http\Controllers\Api\V1;

use App\Enums\InquiryStatus;
use App\Models\Department;
use App\Models\Inquiry;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Log;
use Mockery;
use Tests\Concerns\AuthenticatesApiRequests;
use Tests\TestCase;

class InquiryControllerTest extends TestCase
{
    use AuthenticatesApiRequests, LazilyRefreshDatabase;

    /**
     * @return array<string, mixed>
     */
    private function validPayload(array $overrides = []): array
    {
        return [
            'name' => 'Ada Obi',
            'email' => 'ada@example.com',
            'phone' => '+100 555 0100',
            'company' => 'Obi Ventures',
            'subject' => 'Website for my school',
            'message' => 'We need a website and a school management system.',
            ...$overrides,
        ];
    }

    public function test_valid_inquiry_is_stored_and_returns_201(): void
    {
        $department = Department::factory()->create();

        $this->postJson(route('api.v1.inquiries.store'), $this->validPayload(['department_id' => $department->id]), ['User-Agent' => 'PHPUnit'])
            ->assertCreated()
            ->assertJsonPath('message', 'Thank you for contacting Marvel Creative Tech Hub. We will get back to you shortly.');

        $inquiry = Inquiry::sole();
        $this->assertSame('ada@example.com', $inquiry->email);
        $this->assertSame($department->id, $inquiry->department_id);
        $this->assertSame(InquiryStatus::New, $inquiry->status);
        $this->assertSame('contact_page', $inquiry->source);
        $this->assertSame('127.0.0.1', $inquiry->ip_address);
        $this->assertSame('PHPUnit', $inquiry->user_agent);
    }

    public function test_submission_is_written_to_the_audit_log_without_personal_data(): void
    {
        Log::shouldReceive('channel')->once()->with('submissions')->andReturnSelf();
        Log::shouldReceive('info')->once()->with('Inquiry received.', Mockery::on(
            fn (array $context): bool => isset($context['inquiry_id']) && ! array_key_exists('email', $context),
        ));

        $this->postJson(route('api.v1.inquiries.store'), $this->validPayload())->assertCreated();
    }

    public function test_client_cannot_set_internal_fields(): void
    {
        $this->postJson(route('api.v1.inquiries.store'), $this->validPayload([
            'status' => InquiryStatus::Replied->value,
            'handled_by' => 1,
        ]))->assertCreated();

        $inquiry = Inquiry::sole();
        $this->assertSame(InquiryStatus::New, $inquiry->status);
        $this->assertNull($inquiry->handled_by);
    }

    public function test_empty_payload_returns_422_with_required_fields(): void
    {
        $this->postJson(route('api.v1.inquiries.store'), [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email', 'subject', 'message']);

        $this->assertDatabaseEmpty('inquiries');
    }

    public function test_returns_422_for_invalid_email(): void
    {
        $this->postJson(route('api.v1.inquiries.store'), $this->validPayload(['email' => 'not-an-email']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email' => 'The email field must be a valid email address.']);
    }

    public function test_returns_422_for_inactive_department(): void
    {
        $department = Department::factory()->inactive()->create();

        $this->postJson(route('api.v1.inquiries.store'), $this->validPayload(['department_id' => $department->id]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['department_id']);
    }

    public function test_returns_429_after_too_many_submissions_from_one_ip(): void
    {
        config(['marvel.rate_limits.submissions_per_minute' => 2]);

        $this->postJson(route('api.v1.inquiries.store'), $this->validPayload())->assertCreated();
        $this->postJson(route('api.v1.inquiries.store'), $this->validPayload())->assertCreated();
        $this->postJson(route('api.v1.inquiries.store'), $this->validPayload())->assertTooManyRequests();

        $this->assertDatabaseCount('inquiries', 2);
    }
}
