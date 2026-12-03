<?php

namespace Tests\Feature\Http\Controllers\Api\V1;

use App\Enums\PaymentStatus;
use App\Enums\RegistrationStatus;
use App\Models\Course;
use App\Models\CourseBatch;
use App\Models\StudentRegistration;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\Concerns\AuthenticatesApiRequests;
use Tests\TestCase;

class StudentRegistrationControllerTest extends TestCase
{
    use AuthenticatesApiRequests, LazilyRefreshDatabase;

    /**
     * @return array<string, mixed>
     */
    private function validPayload(Course $course, array $overrides = []): array
    {
        return [
            'course_id' => $course->id,
            'full_name' => 'Ngozi Eze',
            'email' => 'ngozi@example.com',
            'phone' => '+100 555 0102',
            'preferred_mode' => 'onsite',
            'consent' => true,
            ...$overrides,
        ];
    }

    public function test_valid_registration_is_stored_as_pending_and_returns_reference(): void
    {
        $batch = CourseBatch::factory()->create();

        $response = $this->postJson(route('api.v1.student-registrations.store'), $this->validPayload($batch->course, [
            'course_batch_id' => $batch->id,
            'email' => '  Ngozi@Example.COM ',
        ]));

        $registration = StudentRegistration::sole();
        $response->assertCreated()->assertJsonPath('data.reference', $registration->reference);
        $this->assertSame('ngozi@example.com', $registration->email);
        $this->assertSame($batch->id, $registration->course_batch_id);
        $this->assertSame(RegistrationStatus::Pending, $registration->status);
        $this->assertSame(PaymentStatus::Unpaid, $registration->payment_status);
    }

    public function test_returns_422_for_unpublished_course(): void
    {
        $course = Course::factory()->unpublished()->create();

        $this->postJson(route('api.v1.student-registrations.store'), $this->validPayload($course))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['course_id']);
    }

    public function test_returns_422_for_batch_of_another_course(): void
    {
        $course = Course::factory()->create();
        $otherBatch = CourseBatch::factory()->create();

        $this->postJson(route('api.v1.student-registrations.store'), $this->validPayload($course, ['course_batch_id' => $otherBatch->id]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['course_batch_id' => 'The selected intake is not open for registration.']);
    }

    public function test_returns_422_for_completed_batch(): void
    {
        $batch = CourseBatch::factory()->completed()->create();

        $this->postJson(route('api.v1.student-registrations.store'), $this->validPayload($batch->course, ['course_batch_id' => $batch->id]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['course_batch_id' => 'The selected intake is not open for registration.']);
    }

    public function test_returns_422_when_batch_is_full(): void
    {
        $batch = CourseBatch::factory()->create(['capacity' => 1]);
        StudentRegistration::factory()->for($batch->course)->for($batch, 'batch')->create();

        $this->postJson(route('api.v1.student-registrations.store'), $this->validPayload($batch->course, ['course_batch_id' => $batch->id]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['course_batch_id' => 'The selected intake is full. Please choose another one.']);
    }

    public function test_rejected_registrations_do_not_take_up_seats(): void
    {
        $batch = CourseBatch::factory()->create(['capacity' => 1]);
        StudentRegistration::factory()->for($batch->course)->for($batch, 'batch')->create(['status' => RegistrationStatus::Rejected]);

        $this->postJson(route('api.v1.student-registrations.store'), $this->validPayload($batch->course, ['course_batch_id' => $batch->id]))
            ->assertCreated();
    }

    public function test_returns_422_for_duplicate_active_registration_ignoring_email_case(): void
    {
        $course = Course::factory()->create();
        StudentRegistration::factory()->for($course)->create(['email' => 'ngozi@example.com']);

        $this->postJson(route('api.v1.student-registrations.store'), $this->validPayload($course, ['email' => 'NGOZI@example.com']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email' => 'You have already registered for this course. We will contact you soon.']);
    }

    public function test_returns_422_without_privacy_consent(): void
    {
        $course = Course::factory()->create();

        $this->postJson(route('api.v1.student-registrations.store'), $this->validPayload($course, ['consent' => false]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['consent' => 'Please agree to our privacy policy to complete your registration.']);
    }
}
