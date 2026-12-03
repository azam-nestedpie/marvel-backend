<?php

namespace Tests\Feature\Http\Controllers\Admin;

use App\Models\Attachment;
use App\Models\Inquiry;
use App\Models\NewsletterSubscriber;
use App\Models\ProjectRequest;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Dashboard, options, settings, uploads, attachment downloads and CSV export.
 */
class SupportEndpointsTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_dashboard_returns_stats_zero_filled_trend_and_recent_items(): void
    {
        $this->freezeTime();
        Inquiry::factory()->create(['created_at' => now()->subDays(2)]);
        ProjectRequest::factory()->create();

        $response = $this->actingAs(User::factory()->create())->getJson(route('admin.api.dashboard'))->assertOk();

        $response->assertJsonPath('data.stats.new_inquiries', 1)
            ->assertJsonPath('data.stats.open_project_requests', 1)
            ->assertJsonCount(30, 'data.submissions_trend')
            ->assertJsonPath('data.submissions_trend.27.inquiries', 1)
            ->assertJsonPath('data.submissions_trend.29.project_requests', 1)
            ->assertJsonPath('data.recent.0.type', 'project_request')
            ->assertJsonCount(8, 'data.project_requests_by_status');
    }

    public function test_options_return_related_records_and_enum_labels(): void
    {
        $this->actingAs(User::factory()->create())->getJson(route('admin.api.options'))
            ->assertOk()
            ->assertJsonPath('data.enums.project_request_status.4', ['value' => 'in_progress', 'label' => 'In Progress'])
            ->assertJsonStructure(['data' => ['departments', 'services', 'courses', 'post_categories', 'tags', 'users', 'currency']]);
    }

    public function test_settings_update_saves_known_keys_and_ignores_unknown_ones(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->putJson(route('admin.api.settings.update'), ['settings' => [
                'contact' => ['phone' => '+100 200', 'email' => 'hello@example.com'],
                'secret' => ['api_key' => 'nope'],
            ]])
            ->assertOk();

        $this->assertSame('+100 200', Setting::getValue('contact.phone'));
        $this->assertSame('hello@example.com', Setting::getValue('contact.email'));
        $this->assertNull(Setting::getValue('secret.api_key'));
    }

    public function test_settings_update_validates_urls(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->putJson(route('admin.api.settings.update'), ['settings' => ['social' => ['facebook' => 'javascript:alert(1)']]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['settings.social.facebook']);
    }

    public function test_image_upload_is_stored_on_the_public_disk(): void
    {
        Storage::fake('public');

        $path = $this->actingAs(User::factory()->create())
            ->postJson(route('admin.api.uploads.store'), ['file' => UploadedFile::fake()->image('logo.png'), 'folder' => 'products'])
            ->assertCreated()
            ->json('data.path');

        $this->assertStringStartsWith('products/', $path);
        Storage::disk('public')->assertExists($path);
    }

    public function test_upload_rejects_non_images_and_unknown_folders(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->create());

        $this->postJson(route('admin.api.uploads.store'), ['file' => UploadedFile::fake()->create('shell.php', 1, 'text/x-php'), 'folder' => 'products'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['file']);

        $this->postJson(route('admin.api.uploads.store'), ['file' => UploadedFile::fake()->image('a.png'), 'folder' => '../config'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['folder']);
    }

    public function test_attachment_downloads_with_its_original_name(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('project-requests/abc.pdf', 'PDF');
        $attachment = Attachment::factory()->create(['path' => 'project-requests/abc.pdf', 'original_name' => 'brief.pdf']);

        $this->actingAs(User::factory()->create())
            ->get(route('admin.api.attachments.download', $attachment))
            ->assertOk()
            ->assertDownload('brief.pdf');
    }

    public function test_subscriber_export_neutralises_spreadsheet_formulas(): void
    {
        NewsletterSubscriber::factory()->create(['email' => 'reader@example.com', 'name' => '=HYPERLINK("http://evil")']);
        NewsletterSubscriber::factory()->unsubscribed()->create(['email' => 'gone@example.com']);

        $csv = $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.api.newsletter-subscribers.export'))
            ->assertOk()
            ->streamedContent();

        $this->assertStringContainsString('reader@example.com', $csv);
        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringNotContainsString('gone@example.com', $csv);
    }
}
