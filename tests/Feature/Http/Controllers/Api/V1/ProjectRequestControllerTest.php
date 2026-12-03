<?php

namespace Tests\Feature\Http\Controllers\Api\V1;

use App\Enums\ProjectRequestStatus;
use App\Models\Department;
use App\Models\ProjectRequest;
use App\Models\Service;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\AuthenticatesApiRequests;
use Tests\TestCase;

class ProjectRequestControllerTest extends TestCase
{
    use AuthenticatesApiRequests, LazilyRefreshDatabase;

    /**
     * @return array<string, mixed>
     */
    private function validPayload(array $overrides = []): array
    {
        return [
            'name' => 'Chidi Okeke',
            'email' => 'chidi@example.com',
            'phone' => '+100 555 0101',
            'company' => 'Okeke Stores',
            'project_title' => 'Inventory management app',
            'description' => 'We need an inventory application for our three retail branches.',
            'budget_range' => '2,000 – 10,000',
            'timeline' => '1–3 months',
            'consent' => true,
            ...$overrides,
        ];
    }

    public function test_valid_request_is_stored_with_reference_and_returns_201(): void
    {
        $service = Service::factory()->create();

        $response = $this->postJson(route('api.v1.project-requests.store'), $this->validPayload([
            'department_id' => $service->department_id,
            'service_id' => $service->id,
        ]));

        $projectRequest = ProjectRequest::sole();
        $response->assertCreated()->assertJsonPath('data.reference', $projectRequest->reference);
        $this->assertSame($service->id, $projectRequest->service_id);
        $this->assertSame(ProjectRequestStatus::New, $projectRequest->status);
        $this->assertNotNull($projectRequest->consented_at);
    }

    public function test_attachments_are_stored_privately_and_recorded(): void
    {
        Storage::fake('local');

        $this->post(route('api.v1.project-requests.store'), $this->validPayload([
            'attachments' => [UploadedFile::fake()->create('brief.pdf', 200, 'application/pdf')],
        ]), ['Accept' => 'application/json'])->assertCreated();

        $attachment = ProjectRequest::sole()->attachments()->sole();
        $this->assertSame('brief.pdf', $attachment->original_name);
        $this->assertSame('local', $attachment->disk);
        $this->assertStringNotContainsString('brief', $attachment->path);
        Storage::disk('local')->assertExists($attachment->path);
    }

    public function test_returns_422_for_disallowed_file_type(): void
    {
        Storage::fake('local');

        $this->post(route('api.v1.project-requests.store'), $this->validPayload([
            'attachments' => [UploadedFile::fake()->create('virus.exe', 10, 'application/x-msdownload')],
        ]), ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['attachments.0']);

        $this->assertDatabaseEmpty('project_requests');
    }

    public function test_returns_422_for_too_many_files(): void
    {
        Storage::fake('local');
        $files = array_map(fn (int $i) => UploadedFile::fake()->create("file{$i}.pdf", 10, 'application/pdf'), range(1, 4));

        $this->post(route('api.v1.project-requests.store'), $this->validPayload(['attachments' => $files]), ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['attachments']);
    }

    public function test_returns_422_without_privacy_consent(): void
    {
        $this->postJson(route('api.v1.project-requests.store'), $this->validPayload(['consent' => false]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['consent' => 'Please agree to our privacy policy so we can process your request.']);
    }

    public function test_returns_422_when_service_belongs_to_another_department(): void
    {
        $service = Service::factory()->create();
        $otherDepartment = Department::factory()->create();

        $this->postJson(route('api.v1.project-requests.store'), $this->validPayload([
            'department_id' => $otherDepartment->id,
            'service_id' => $service->id,
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['service_id' => 'The selected service does not belong to the selected department.']);
    }

    public function test_empty_payload_returns_422_with_required_fields(): void
    {
        $this->postJson(route('api.v1.project-requests.store'), [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email', 'phone', 'project_title', 'description', 'consent']);
    }
}
