<?php

namespace Tests\Feature\Http\Controllers\Admin;

use App\Enums\InquiryStatus;
use App\Enums\RegistrationStatus;
use App\Models\CourseBatch;
use App\Models\Inquiry;
use App\Models\ProjectRequest;
use App\Models\StudentRegistration;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class InboxTest extends TestCase
{
    use LazilyRefreshDatabase;

    private User $editor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->editor = User::factory()->create();
        $this->actingAs($this->editor);
    }

    public function test_inquiries_can_be_filtered_by_status_and_searched(): void
    {
        Inquiry::factory()->create(['subject' => 'Website quote']);
        $match = Inquiry::factory()->create(['subject' => 'Website redesign', 'status' => InquiryStatus::Replied]);

        $this->getJson(route('admin.api.inquiries.index', ['search' => 'website', 'filter' => ['status' => 'replied']]))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $match->id)
            ->assertJsonMissingPath('data.0.ip_address');
    }

    public function test_marking_an_inquiry_replied_records_handler_and_time_once(): void
    {
        $this->freezeTime();
        $inquiry = Inquiry::factory()->create();

        $this->putJson(route('admin.api.inquiries.update', $inquiry->id), ['status' => 'replied'])->assertOk();
        $repliedAt = $inquiry->fresh()->replied_at;

        $this->travel(1)->hour();
        $this->putJson(route('admin.api.inquiries.update', $inquiry->id), ['status' => 'replied'])->assertOk();

        $inquiry->refresh();
        $this->assertSame($this->editor->id, $inquiry->handled_by);
        $this->assertTrue($inquiry->replied_at->equalTo($repliedAt));
    }

    public function test_staff_cannot_rewrite_what_the_client_submitted(): void
    {
        $inquiry = Inquiry::factory()->create(['message' => 'Original message']);

        $this->putJson(route('admin.api.inquiries.update', $inquiry->id), ['status' => 'read', 'message' => 'Tampered'])->assertOk();

        $this->assertSame('Original message', $inquiry->fresh()->message);
    }

    public function test_project_request_quote_requires_a_currency(): void
    {
        $request = ProjectRequest::factory()->create();

        $this->putJson(route('admin.api.project-requests.update', $request->id), ['status' => 'quoted', 'priority' => 'high', 'quoted_amount' => 1500])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['currency']);
    }

    public function test_project_request_detail_includes_attachments_and_assignee(): void
    {
        $request = ProjectRequest::factory()->create(['assigned_to' => $this->editor->id]);

        $this->getJson(route('admin.api.project-requests.show', $request->id))
            ->assertOk()
            ->assertJsonPath('data.assignee.name', $this->editor->name)
            ->assertJsonPath('data.attachments', []);
    }

    public function test_reviewing_a_registration_stamps_the_reviewer(): void
    {
        $registration = StudentRegistration::factory()->create();

        $this->putJson(route('admin.api.student-registrations.update', $registration->id), [
            'status' => RegistrationStatus::Approved->value,
            'payment_status' => 'partial',
            'amount_paid' => 25,
        ])->assertOk();

        $registration->refresh();
        $this->assertSame($this->editor->id, $registration->reviewed_by);
        $this->assertNotNull($registration->reviewed_at);
    }

    public function test_registration_can_only_move_to_an_intake_of_the_same_course(): void
    {
        $registration = StudentRegistration::factory()->create();
        $otherCourseBatch = CourseBatch::factory()->create();

        $this->putJson(route('admin.api.student-registrations.update', $registration->id), [
            'status' => 'pending',
            'payment_status' => 'unpaid',
            'amount_paid' => 0,
            'course_batch_id' => $otherCourseBatch->id,
        ])->assertUnprocessable()->assertJsonValidationErrors(['course_batch_id']);
    }

    public function test_inbox_counts_report_unhandled_items(): void
    {
        Inquiry::factory()->count(2)->create();
        Inquiry::factory()->replied()->create();
        StudentRegistration::factory()->create();

        $this->getJson(route('admin.api.inbox-counts'))
            ->assertOk()
            ->assertExactJson(['data' => ['inquiries' => 2, 'project-requests' => 0, 'student-registrations' => 1]]);
    }
}
